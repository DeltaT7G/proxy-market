<?php
/**
 * run_tests.php - Master Test Automation Runner for Proxy Marketplace
 *
 * Requerimiento R6: Pruebas y Verificación Automatizada
 * Executes all four verification test suites:
 * 1. Suite 1: MySQL Operations (Users, BCrypt, Tickets, Ticket Items, FK Integrity)
 * 2. Suite 2: Firebase Inventory Management (REST RTDB, Models, Deductions, Boundaries)
 * 3. Suite 3: Shopping Cart Operations (Rules, Clamping, Service Max 1, Dynamic Totals)
 * 4. Suite 4: Simulated Payment Orchestration (Scenarios, Stock Sync, MySQL Persistence)
 *
 * Zero external composer or npm dependencies.
 * Run directly via: C:\xampp\php\php.exe tests/run_tests.php
 * Exit Code: 0 on success, 1 on any failure.
 */

define('TEST_RUNNER_ACTIVE', true);

require_once __DIR__ . '/TestHelper.php';
require_once __DIR__ . '/test_mysql_operations.php';
require_once __DIR__ . '/test_firebase_inventory.php';
require_once __DIR__ . '/test_cart_operations.php';
require_once __DIR__ . '/test_payment_orchestration.php';
require_once __DIR__ . '/test_fase3_retos.php';

function run_all_marketplace_tests(): int {
    TestHelper::init();

    echo "\n";
    echo TestHelper::color("╔══════════════════════════════════════════════════════════════════════════════╗\n", TestHelper::COLOR_CYAN);
    echo TestHelper::color("║              PROXY MARKETPLACE - AUTOMATED VERIFICATION SUITE (R6)           ║\n", TestHelper::COLOR_BOLD . TestHelper::COLOR_CYAN);
    echo TestHelper::color("║               Executing Milestones M2, M3, M4, and M5 Verifications          ║\n", TestHelper::COLOR_CYAN);
    echo TestHelper::color("╚══════════════════════════════════════════════════════════════════════════════╝\n", TestHelper::COLOR_CYAN);
    echo "  Started at: " . date('Y-m-d H:i:s') . "\n";
    echo "  PHP Version: " . PHP_VERSION . " (" . PHP_SAPI . ")\n";
    echo "  Working Dir: " . dirname(__DIR__) . "\n";

    // 1. Suite 1: MySQL Operations
    run_test_mysql_operations();

    // 2. Suite 2: Firebase Inventory Management
    run_test_firebase_inventory();

    // 3. Suite 3: Shopping Cart Operations
    run_test_cart_operations();

    // 4. Suite 4: Simulated Payment Gateway & Checkout Flow
    run_test_payment_orchestration();

    // 5. Suite 5: Fase 3 Challenges (CRUD 3 Tables, MongoDB CRUD, SAGA Faults, Secrets & A11y)
    run_test_fase3_retos();

    // Print Consolidated Summary Table & Determine Exit Code
    return TestHelper::printSummaryTable();
}

$exitCode = run_all_marketplace_tests();
exit($exitCode);
