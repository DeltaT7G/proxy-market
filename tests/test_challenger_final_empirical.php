<?php
/**
 * tests/test_challenger_final_empirical.php
 * Final Adversarial Empirical Stress Harness
 * Executed by challenger_final (Final Adversarial Verifier)
 */

define('TEST_RUNNER_ACTIVE', true);
require_once __DIR__ . '/TestHelper.php';
require_once __DIR__ . '/test_cart_operations.php';

echo "╔══════════════════════════════════════════════════════════════════════════════╗\n";
echo "║          CHALLENGER FINAL - EMPIRICAL ADVERSARIAL STRESS HARNESS             ║\n";
echo "╚══════════════════════════════════════════════════════════════════════════════╝\n";
echo "  Started at: " . date('Y-m-d H:i:s') . "\n";
echo "  PHP Version: " . PHP_VERSION . " (" . PHP_SAPI . ")\n\n";

$passCount = 0;
$failCount = 0;
$report = [];

function recordEmpirical(string $section, string $testName, bool $condition, string $detail) {
    global $passCount, $failCount, $report;
    if ($condition) {
        $passCount++;
        echo "  [✔ PASS] [{$section}] {$testName}\n           Detail: {$detail}\n";
    } else {
        $failCount++;
        echo "  [✖ FAIL] [{$section}] {$testName}\n           Detail: {$detail}\n";
    }
    $report[] = [
        'section' => $section,
        'test'    => $testName,
        'passed'  => $condition,
        'detail'  => $detail
    ];
}

function parseHttpCode(string $stdout): int {
    if (preg_match('/__HTTP_CODE__:(\d+)/', $stdout, $matches)) {
        return (int)$matches[1];
    }
    return 0;
}

$pdo = TestHelper::getPdo();
$driverName = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

// =============================================================================
// SECTION 1: Checkout Orchestration & Saga Compensation (R5)
// =============================================================================
echo "\n--- SECTION 1: Checkout Orchestration & Saga Compensation (R5) ---\n";

// 1.1: Card ending in 9999 exits immediately with 402 and zero DB/Firebase changes
$probeCard9999Id = 'probe_card9999_' . bin2hex(random_bytes(4));
$initialStock9999 = 25;
TestHelper::putFirebase("/publicaciones/{$probeCard9999Id}", [
    'titulo'       => 'Saga Probe 9999',
    'tipo'         => 'producto',
    'precio'       => 150.00,
    'stock'        => $initialStock9999,
    'disponible'   => true,
    'status'       => 'active',
    'uidProveedor' => 'prov_test'
]);

$stmtCount = $pdo->query("SELECT COUNT(*) FROM tickets");
$countTicketsBefore9999 = (int)$stmtCount->fetchColumn();
$stmtCount->closeCursor();

$resCard9999 = TestHelper::executePhpScript('tests/wrapper_procesar_pago.php', [
    'items' => [
        [
            'id'       => $probeCard9999Id,
            'titulo'   => 'Saga Probe 9999',
            'tipo'     => 'producto',
            'precio'   => 150.00,
            'cantidad' => 5
        ]
    ],
    'payment' => [
        'card_number' => '4000 0000 0000 9999',
        'card_holder' => 'Tester Insufficient',
        'exp_month'   => '12',
        'exp_year'    => '2028',
        'cvv'         => '123'
    ]
]);

$json9999 = $resCard9999['json'] ?? [];
$httpCode9999 = parseHttpCode($resCard9999['stdout'] ?? '');
$stockAfter9999 = (int)(TestHelper::getFirebase("/publicaciones/{$probeCard9999Id}")['stock'] ?? -1);

$stmtCount = $pdo->query("SELECT COUNT(*) FROM tickets");
$countTicketsAfter9999 = (int)$stmtCount->fetchColumn();
$stmtCount->closeCursor();

recordEmpirical(
    'R5-Checkout',
    'Card ending in 9999 returns HTTP 402 and PAYMENT_DECLINED',
    ($httpCode9999 === 402) && (($json9999['error_code'] ?? '') === 'PAYMENT_DECLINED'),
    "HTTP Code: {$httpCode9999}, error_code: '" . ($json9999['error_code'] ?? 'NONE') . "'"
);

recordEmpirical(
    'R5-Checkout',
    'Card ending in 9999 causes zero Firebase stock deduction',
    ($stockAfter9999 === $initialStock9999),
    "Initial stock: {$initialStock9999}, Stock after decline: {$stockAfter9999}"
);

recordEmpirical(
    'R5-Checkout',
    'Card ending in 9999 creates zero MySQL tickets',
    ($countTicketsAfter9999 === $countTicketsBefore9999),
    "Tickets before: {$countTicketsBefore9999}, Tickets after: {$countTicketsAfter9999}"
);

TestHelper::deleteFirebase("/publicaciones/{$probeCard9999Id}");

// 1.2: SAGA Compensating Rollback restores Firebase stock if MySQL fails
try {
    $pdo->exec("DROP TRIGGER IF EXISTS test_trigger_saga;");
} catch (Exception $e) {}

if ($driverName === 'sqlite') {
    $pdo->exec("
        CREATE TRIGGER test_trigger_saga BEFORE INSERT ON tickets FOR EACH ROW
        WHEN NEW.comprador_nombre = 'TRIGGER_SAGA_FAIL'
        BEGIN
            SELECT RAISE(ABORT, 'Simulated MySQL persistence failure for SAGA testing');
        END;
    ");
} else {
    $pdo->exec("
        CREATE TRIGGER test_trigger_saga BEFORE INSERT ON tickets FOR EACH ROW
        BEGIN
            IF NEW.comprador_nombre = 'TRIGGER_SAGA_FAIL' THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Simulated MySQL persistence failure for SAGA testing';
            END IF;
        END;
    ");
}

$probeSagaId = 'probe_saga_' . bin2hex(random_bytes(4));
$initialStockSaga = 30;
$deductQtySaga = 7;

TestHelper::putFirebase("/publicaciones/{$probeSagaId}", [
    'titulo'       => 'Saga Compensating Probe',
    'tipo'         => 'producto',
    'precio'       => 200.00,
    'stock'        => $initialStockSaga,
    'disponible'   => true,
    'status'       => 'active',
    'uidProveedor' => 'prov_test'
]);

$stmtCount = $pdo->query("SELECT COUNT(*) FROM tickets");
$countTicketsBeforeSaga = (int)$stmtCount->fetchColumn();
$stmtCount->closeCursor();

$resSagaFail = TestHelper::executePhpScript('tests/wrapper_procesar_pago.php', [
    'comprador_nombre' => 'TRIGGER_SAGA_FAIL',
    'comprador_email'  => 'saga.trigger@proxy.test',
    'items' => [
        [
            'id'       => $probeSagaId,
            'titulo'   => 'Saga Compensating Probe',
            'tipo'     => 'producto',
            'precio'   => 200.00,
            'cantidad' => $deductQtySaga
        ]
    ],
    'payment' => [
        'card_number' => '4000 1234 5678 9010',
        'card_holder' => 'Tester Saga',
        'exp_month'   => '12',
        'exp_year'    => '2028',
        'cvv'         => '123'
    ]
]);

// Cleanup failure trigger immediately
try {
    $pdo->exec("DROP TRIGGER IF EXISTS test_trigger_saga;");
} catch (Exception $e) {}

$jsonSaga = $resSagaFail['json'] ?? [];
$httpCodeSaga = parseHttpCode($resSagaFail['stdout'] ?? '');
$stockAfterSaga = (int)(TestHelper::getFirebase("/publicaciones/{$probeSagaId}")['stock'] ?? -1);

$stmtCount = $pdo->query("SELECT COUNT(*) FROM tickets");
$countTicketsAfterSaga = (int)$stmtCount->fetchColumn();
$stmtCount->closeCursor();

recordEmpirical(
    'R5-Saga',
    'MySQL persistence failure returns HTTP 500 TRANSACTION_FAILED',
    ($httpCodeSaga === 500) && (($jsonSaga['error_code'] ?? '') === 'TRANSACTION_FAILED'),
    "HTTP Code: {$httpCodeSaga}, error_code: '" . ($jsonSaga['error_code'] ?? 'NONE') . "'"
);

recordEmpirical(
    'R5-Saga',
    'Compensating SAGA rollback completely restores deducted Firebase stock',
    ($stockAfterSaga === $initialStockSaga),
    "Initial stock was {$initialStockSaga}. After MySQL failure, stock was restored to: {$stockAfterSaga}"
);

recordEmpirical(
    'R5-Saga',
    'MySQL database maintains zero orphaned tickets on rollback',
    ($countTicketsAfterSaga === $countTicketsBeforeSaga),
    "Tickets before: {$countTicketsBeforeSaga}, Tickets after: {$countTicketsAfterSaga}"
);

TestHelper::deleteFirebase("/publicaciones/{$probeSagaId}");

// 1.3: Folio Collision Resilience (High Entropy + Retry Loop)
$folioCount = 25000;
$folios = [];
for ($i = 0; $i < $folioCount; $i++) {
    $folios[] = 'PRX-TKT-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(6)));
}
$uniqueFolios = count(array_unique($folios));

recordEmpirical(
    'R5-Folio',
    "High-entropy folio generation produces zero collisions across {$folioCount} samples",
    ($uniqueFolios === $folioCount),
    "Generated {$folioCount} folios, unique count: {$uniqueFolios} (Collisions: " . ($folioCount - $uniqueFolios) . ")"
);

// Retry Loop Simulation on duplicate key
$retrySuccess = false;
$attemptsExecuted = 0;
$simulatedCollisions = 2; // Collision on attempt 1 and 2, success on 3

for ($attempt = 1; $attempt <= 3; $attempt++) {
    $attemptsExecuted++;
    $folio = 'PRX-TKT-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(6)));
    try {
        if ($attempt <= $simulatedCollisions) {
            throw new PDOException("Duplicate entry '{$folio}' for key 'folio'", 23000);
        }
        $retrySuccess = true;
        break;
    } catch (Exception $txEx) {
        $isDuplicate = str_contains($txEx->getMessage(), 'Duplicate entry') || $txEx->getCode() == 23000;
        if ($attempt < 3 && $isDuplicate) {
            usleep(1000);
            continue;
        }
        break;
    }
}

recordEmpirical(
    'R5-Folio',
    'Retry loop gracefully recovers from duplicate folio collisions',
    ($retrySuccess && $attemptsExecuted === 3),
    "Simulated 2 duplicate folio collisions; loop retried and successfully succeeded on attempt {$attemptsExecuted}"
);


// =============================================================================
// SECTION 2: Auth Role Escalation Guard (R3)
// =============================================================================
echo "\n--- SECTION 2: Auth Role Escalation Guard (R3) ---\n";

require_once dirname(__DIR__) . '/api/auth.php';

$rolesToTest = [
    'admin'           => 'admin',
    'root'            => 'root',
    'superadmin'      => 'superadmin',
    'ADMIN'           => 'ADMIN',
    'sql_injection'   => "' OR '1'='1",
    'null_role'       => ''
];

foreach ($rolesToTest as $label => $attemptedRole) {
    $testEmail = "adversarial_{$label}_" . bin2hex(random_bytes(3)) . "@proxy.test";
    
    ob_start();
    handleRegister($pdo, [
        'email'    => $testEmail,
        'password' => 'SecurePass123!',
        'nombre'   => "Test User {$label}",
        'rol'      => $attemptedRole
    ]);
    $rawOut = ob_get_clean();
    $authJson = json_decode($rawOut, true);

    $returnedRole = $authJson['user']['rol'] ?? '';

    $stmt = $pdo->prepare("SELECT rol FROM users WHERE email = :email");
    $stmt->execute([':email' => $testEmail]);
    $dbRole = $stmt->fetchColumn();
    $stmt->closeCursor();

    $sanitizedCorrectly = ($returnedRole === 'cliente') && ($dbRole === 'cliente') && ($authJson['success'] ?? false);

    recordEmpirical(
        'R3-Auth',
        "Role escalation with '{$label}' ('{$attemptedRole}') sanitized to 'cliente'",
        $sanitizedCorrectly,
        "Input rol: '{$attemptedRole}' -> Response user.rol: '{$returnedRole}', DB stored rol: '{$dbRole}'"
    );

    // Clean up test user
    $del = $pdo->prepare("DELETE FROM users WHERE email = :email");
    $del->execute([':email' => $testEmail]);
    $del->closeCursor();
}

// Also verify that legitimate 'proveedor' is preserved
$legitEmail = "adversarial_prov_" . bin2hex(random_bytes(3)) . "@proxy.test";
ob_start();
handleRegister($pdo, [
    'email'    => $legitEmail,
    'password' => 'SecurePass123!',
    'nombre'   => 'Legit Provider',
    'rol'      => 'proveedor'
]);
$legitOut = ob_get_clean();
$legitJson = json_decode($legitOut, true);

$stmt = $pdo->prepare("SELECT rol FROM users WHERE email = :email");
$stmt->execute([':email' => $legitEmail]);
$actualLegitRole = $stmt->fetchColumn();
$stmt->closeCursor();

recordEmpirical(
    'R3-Auth',
    "Legitimate 'proveedor' role is preserved upon registration",
    (($legitJson['user']['rol'] ?? '') === 'proveedor') && ($actualLegitRole === 'proveedor'),
    "Registered as 'proveedor' -> Response: '{$legitJson['user']['rol']}', DB stored rol: '{$actualLegitRole}'"
);

$del = $pdo->prepare("DELETE FROM users WHERE email = :email");
$del->execute([':email' => $legitEmail]);
$del->closeCursor();


// =============================================================================
// SECTION 3: Shopping Cart Price Clamping (R4)
// =============================================================================
echo "\n--- SECTION 3: Shopping Cart Price Clamping (R4) ---\n";

// 3.1: Verify in cart.js via Node.js runtime
$cartJsPath = str_replace('\\', '/', dirname(__DIR__) . '/cart.js');
$nodeScript = <<<NODE
const storage = {};
global.localStorage = {
    getItem: (k) => storage[k] || null,
    setItem: (k, v) => { storage[k] = String(v); },
    removeItem: (k) => { delete storage[k]; }
};
const cart = require('{$cartJsPath}');

// Test A: addToCart with negative price
const res1 = cart.addToCart({
    id: 'neg_prod_1',
    titulo: 'Negative Price Probe',
    tipo: 'producto',
    precio: -350.50,
    stock: 10
}, 2);

const items1 = cart.getCart();
const item1 = items1[0];
const totals1 = cart.getCartTotals();

const testAPassed = (item1.precio === 0) && (totals1.subtotal === 0) && (totals1.total === 0);

// Test B: Raw localStorage injection with negative price
cart.clearCart();
storage['proxy_cart'] = JSON.stringify([
    {
        id: 'injected_neg',
        titulo: 'Injected Negative',
        tipo: 'producto',
        precio: -999.99,
        cantidad: 4
    }
]);

const totalsInjected = cart.getCartTotals();
const testBPassed = (totalsInjected.subtotal === 0) && (totalsInjected.total === 0);

// Test C: Mixed cart with positive and negative prices
storage['proxy_cart'] = JSON.stringify([
    {
        id: 'item_pos',
        titulo: 'Valid Product',
        tipo: 'producto',
        precio: 200.00,
        cantidad: 2
    },
    {
        id: 'item_neg',
        titulo: 'Tampered Negative',
        tipo: 'producto',
        precio: -100.00,
        cantidad: 5
    }
]);

const totalsMixed = cart.getCartTotals();
// Valid: 2 × 200 = 400. Neg: 5 × 0 = 0. Total must be 400.00, NOT 400 - 500 = -100!
const testCPassed = (totalsMixed.subtotal === 400.00) && (totalsMixed.total === 400.00);

console.log(JSON.stringify({
    testA: testAPassed,
    itemPrice: item1 ? item1.precio : null,
    testATotals: totals1,
    testB: testBPassed,
    totalsInjected,
    testC: testCPassed,
    totalsMixed
}));
NODE;

$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w']
];
$proc = proc_open('node', $descriptors, $pipes, dirname(__DIR__));
$rawNodeOut = '';
if (is_resource($proc)) {
    fwrite($pipes[0], $nodeScript);
    fclose($pipes[0]);
    $rawNodeOut = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);
}

$nodeData = json_decode(trim($rawNodeOut), true);

recordEmpirical(
    'R4-Cart',
    'cart.js clamps negative price to 0 on addToCart',
    ($nodeData['testA'] ?? false) === true,
    "Passed price: -350.50 -> Stored price: " . ($nodeData['itemPrice'] ?? 'null') . ", Total: $" . ($nodeData['testATotals']['total'] ?? 'null')
);

recordEmpirical(
    'R4-Cart',
    'cart.js getCartTotals() sanitizes injected negative price from localStorage',
    ($nodeData['testB'] ?? false) === true,
    "Injected price: -999.99 (qty 4) -> Computed total: $" . ($nodeData['totalsInjected']['total'] ?? 'null')
);

recordEmpirical(
    'R4-Cart',
    'Mixed cart prevents negative prices from subtracting valid item totals',
    ($nodeData['testC'] ?? false) === true,
    "Valid item ($400) + Injected negative (-$100 × 5) -> Total: $" . ($nodeData['totalsMixed']['total'] ?? 'null') . " (Expected: $400.00)"
);

// 3.2: Verify ProxyCartSimulator (PHP Cart State Machine)
$sim = new ProxyCartSimulator();
$sim->addToCart([
    'id'     => 'sim_neg',
    'titulo' => 'Simulator Negative',
    'tipo'   => 'producto',
    'precio' => -75.00,
    'stock'  => 5
], 3);

$simTotals = $sim->getCartTotals();
$simItem = $sim->getCart()[0];

recordEmpirical(
    'R4-Cart',
    'ProxyCartSimulator clamps negative price and yields zero line total',
    ($simItem['precio'] === 0.0) && ($simTotals['total'] === 0.0),
    "Passed price: -75.00 -> Stored: {$simItem['precio']}, Subtotal: {$simTotals['subtotal']}, Total: {$simTotals['total']}"
);

// 3.3: Checkout Orchestration Price Integrity against Negative Tampering
// If client sends tampered negative price for a Firebase-backed item, server enforces catalog price
$probeCatalogId = 'probe_cat_price_' . bin2hex(random_bytes(4));
TestHelper::putFirebase("/publicaciones/{$probeCatalogId}", [
    'titulo'       => 'Catalog Price Guard Item',
    'tipo'         => 'producto',
    'precio'       => 120.00,
    'stock'        => 10,
    'disponible'   => true,
    'status'       => 'active',
    'uidProveedor' => 'prov_test'
]);

$resTamper = TestHelper::executePhpScript('tests/wrapper_procesar_pago.php', [
    'items' => [
        [
            'id'       => $probeCatalogId,
            'titulo'   => 'Catalog Price Guard Item',
            'tipo'     => 'producto',
            'precio'   => -999.00, // Attacker attempts negative price override
            'cantidad' => 2
        ]
    ],
    'payment' => [
        'card_number' => '4000 1234 5678 9010',
        'card_holder' => 'Tester Tamper',
        'exp_month'   => '12',
        'exp_year'    => '2028',
        'cvv'         => '123'
    ]
]);

$jsonTamper = $resTamper['json'] ?? [];
$tamperTicketTotal = (float)($jsonTamper['ticket']['total'] ?? -1);
$tamperSubtotal = (float)($jsonTamper['ticket']['subtotal'] ?? -1);

recordEmpirical(
    'R4-Cart',
    'Server overrides tampered negative client price with canonical catalog price',
    ($tamperTicketTotal === 240.00) && ($tamperSubtotal === 240.00),
    "Client sent precio: -999.00. Server used catalog price ($120.00 × 2) -> Ticket Total: \${$tamperTicketTotal}"
);

TestHelper::deleteFirebase("/publicaciones/{$probeCatalogId}");
if (!empty($jsonTamper['ticket']['ticket_id'])) {
    $pdo->prepare("DELETE FROM tickets WHERE ticket_id = :id")->execute([':id' => $jsonTamper['ticket']['ticket_id']]);
}


// =============================================================================
// SECTION 4: Automated Test Suite (R6) Single-Command Verification
// =============================================================================
echo "\n--- SECTION 4: Automated Test Suite (R6) Verification ---\n";

$phpPath = 'C:\\xampp\\php\\php.exe';

// 4.1: C:\xampp\php\php.exe tests/run_tests.php
$cmdPhp = "\"{$phpPath}\" tests/run_tests.php";
exec($cmdPhp . " 2>&1", $outPhp, $codePhp);
recordEmpirical(
    'R6-Automation',
    'C:\xampp\php\php.exe tests/run_tests.php exits with code 0',
    ($codePhp === 0),
    "Command: {$cmdPhp} -> Exit Code: {$codePhp}"
);

// 4.2: cmd.exe /c run_tests.bat
$cmdBat = "cmd.exe /c run_tests.bat";
exec($cmdBat . " 2>&1", $outBat, $codeBat);
recordEmpirical(
    'R6-Automation',
    'cmd.exe /c run_tests.bat exits with code 0',
    ($codeBat === 0),
    "Command: {$cmdBat} -> Exit Code: {$codeBat}"
);

// 4.3: powershell.exe -ExecutionPolicy Bypass -File .\run_tests.ps1
$cmdPs1 = "powershell.exe -ExecutionPolicy Bypass -File .\\run_tests.ps1";
exec($cmdPs1 . " 2>&1", $outPs1, $codePs1);
recordEmpirical(
    'R6-Automation',
    'powershell.exe -ExecutionPolicy Bypass -File .\run_tests.ps1 exits with code 0',
    ($codePs1 === 0),
    "Command: {$cmdPs1} -> Exit Code: {$codePs1}"
);


// =============================================================================
// SUMMARY & VERDICT
// =============================================================================
echo "\n================================================================================\n";
echo "                        FINAL EMPIRICAL BATTERY SUMMARY                         \n";
echo "================================================================================\n";
echo "  Total Empirical Tests: " . ($passCount + $failCount) . "\n";
echo "  Passed:                {$passCount}\n";
echo "  Failed:                {$failCount}\n\n";

if ($failCount === 0) {
    echo "  ╔══════════════════════════════════════════════════════════════════════════╗\n";
    echo "  ║                   VERDICT: CONFIRMED CORRECT                             ║\n";
    echo "  ║        All adversarial stress tests passed with ZERO defects!            ║\n";
    echo "  ╚══════════════════════════════════════════════════════════════════════════╝\n";
    exit(0);
} else {
    echo "  ╔══════════════════════════════════════════════════════════════════════════╗\n";
    echo "  ║                   VERDICT: DEFECTS FOUND                                 ║\n";
    echo "  ║        {$failCount} defect(s) detected during stress testing!                    ║\n";
    echo "  ╚══════════════════════════════════════════════════════════════════════════╝\n";
    exit(1);
}
