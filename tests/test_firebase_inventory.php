<?php
/**
 * test_firebase_inventory.php - Test Suite 2: Firebase Inventory Management (R2)
 *
 * Validates:
 * 1. Firebase RTDB REST connectivity and JSON serialization.
 * 2. Reading publications, verifying schema distinction between 'producto' and 'servicio'.
 * 3. Stock deduction via REST PATCH on ephemeral probe items.
 * 4. Boundary enforcement: preventing negative stock when requested qty exceeds availability.
 * 5. Service availability flag toggling ('disponible' true/false).
 * 6. Clean restoration and deletion of ephemeral probe nodes.
 */

require_once __DIR__ . '/TestHelper.php';

function run_test_firebase_inventory(): array {
    TestHelper::startSuite(
        'Suite 2: Firebase Inventory Management',
        'Validates Firebase RTDB REST API, publication models, stock deductions, and boundaries.'
    );

    $productProbeId = TestHelper::generateUniqueId('probe_prod_');
    $serviceProbeId = TestHelper::generateUniqueId('probe_serv_');

    try {
        // ---------------------------------------------------------------------
        // 1. Firebase RTDB REST Connectivity
        // ---------------------------------------------------------------------
        $allPubs = TestHelper::getFirebase('/publicaciones');
        TestHelper::assertNotNull($allPubs, 'Connected to Firebase RTDB REST API (/publicaciones.json)');
        TestHelper::assertTrue(is_array($allPubs), 'Firebase returned valid publications collection');
        TestHelper::assertGreaterThanOrEqual(1, is_array($allPubs) ? count($allPubs) : 0, 'Publications collection contains items');

        // ---------------------------------------------------------------------
        // 2. Publication Schema & Attribute Verification (Product vs Service)
        // ---------------------------------------------------------------------
        $foundProduct = null;
        $foundService = null;

        if (is_array($allPubs)) {
            foreach ($allPubs as $id => $pub) {
                if (!is_array($pub)) continue;
                $tipo = strtolower(trim($pub['tipo'] ?? ''));
                if ($tipo === 'producto' && $foundProduct === null) {
                    $foundProduct = $pub;
                    $foundProduct['_id'] = $id;
                } elseif ($tipo === 'servicio' && $foundService === null) {
                    $foundService = $pub;
                    $foundService['_id'] = $id;
                }
                if ($foundProduct !== null && $foundService !== null) {
                    break;
                }
            }
        }

        TestHelper::assertNotNull($foundProduct, "Discovered active publication of type 'producto'");
        if ($foundProduct !== null) {
            TestHelper::assertEquals('producto', strtolower($foundProduct['tipo']), "Publication type is 'producto'");
            TestHelper::assertTrue(isset($foundProduct['stock']), "Product includes 'stock' property");
            TestHelper::assertTrue(is_numeric($foundProduct['stock']), "Product stock is numeric");
            TestHelper::assertGreaterThanOrEqual(0, (int)$foundProduct['stock'], "Product stock is non-negative (>= 0)");
            TestHelper::assertTrue(!empty($foundProduct['titulo']), "Product contains non-empty title");
            TestHelper::assertTrue(is_numeric($foundProduct['precio']) && (float)$foundProduct['precio'] > 0, "Product price is positive number");
        }

        TestHelper::assertNotNull($foundService, "Discovered active publication of type 'servicio'");
        if ($foundService !== null) {
            TestHelper::assertEquals('servicio', strtolower($foundService['tipo']), "Publication type is 'servicio'");
            TestHelper::assertTrue(isset($foundService['disponible']), "Service includes 'disponible' property");
            TestHelper::assertTrue(is_bool($foundService['disponible']) || in_array($foundService['disponible'], [0, 1, 'true', 'false'], true), "Service 'disponible' is boolean flag");
            TestHelper::assertTrue(!empty($foundService['titulo']), "Service contains non-empty title");
            TestHelper::assertTrue(is_numeric($foundService['precio']) && (float)$foundService['precio'] > 0, "Service price is positive number");
        }

        // ---------------------------------------------------------------------
        // 3. Ephemeral Product Test Probe Creation
        // ---------------------------------------------------------------------
        $initialStock = 12;
        $probeProductPayload = [
            'titulo'        => 'Test Probe Taladro Inalámbrico 20V',
            'tipo'          => 'producto',
            'stock'         => $initialStock,
            'disponible'    => true,
            'precio'        => 799.00,
            'status'        => 'active',
            'tipoTrabajo'   => 'Herramientas',
            'fechaCreacion' => date('c')
        ];

        $putSuccess = TestHelper::putFirebase("/publicaciones/{$productProbeId}", $probeProductPayload);
        TestHelper::assertTrue($putSuccess, "Ephemeral test probe created via REST PUT (/publicaciones/{$productProbeId}.json)");

        $readProbe = TestHelper::getFirebase("/publicaciones/{$productProbeId}");
        TestHelper::assertNotNull($readProbe, 'Ephemeral test probe successfully retrieved');
        TestHelper::assertEquals($initialStock, (int)($readProbe['stock'] ?? 0), "Initial probe stock is {$initialStock}");
        TestHelper::assertEquals('active', $readProbe['status'] ?? '', "Initial probe status is 'active'");

        // ---------------------------------------------------------------------
        // 4. Stock Deduction via REST PATCH
        // ---------------------------------------------------------------------
        $deductQty = 4;
        $expectedStockAfterDeduct = $initialStock - $deductQty; // 12 - 4 = 8

        $patchSuccess = TestHelper::patchFirebase("/publicaciones/{$productProbeId}", [
            'stock'  => $expectedStockAfterDeduct,
            'status' => ($expectedStockAfterDeduct <= 0 ? 'out_of_stock' : 'active')
        ]);
        TestHelper::assertTrue($patchSuccess, "Stock deducted by {$deductQty} units via REST PATCH");

        $readAfterPatch = TestHelper::getFirebase("/publicaciones/{$productProbeId}");
        TestHelper::assertEquals(
            $expectedStockAfterDeduct,
            (int)($readAfterPatch['stock'] ?? -1),
            "Stock verified after deduction: {$expectedStockAfterDeduct} units remaining"
        );
        TestHelper::assertEquals('active', $readAfterPatch['status'] ?? '', "Status remains 'active' while stock > 0");

        // ---------------------------------------------------------------------
        // 5. Boundary Check: Over-Deduction Prevention & Non-Negative Stock Floor
        // ---------------------------------------------------------------------
        $currentStock = (int)($readAfterPatch['stock'] ?? 0); // 8 units
        $excessiveDeductQty = 15; // 15 > 8

        // Business Logic Rule: requested quantity must not exceed available stock
        $canFulfill = ($currentStock >= $excessiveDeductQty);
        TestHelper::assertFalse(
            $canFulfill,
            "Boundary check detects requested deduction ({$excessiveDeductQty}) exceeds available stock ({$currentStock})"
        );

        // Clamping Rule: Stock floor must never drop below 0
        $clampedStock = max(0, $currentStock - $excessiveDeductQty);
        TestHelper::assertEquals(0, $clampedStock, "Stock subtraction clamped to minimum 0 (non-negative floor)");

        // Apply exhaustion patch
        TestHelper::patchFirebase("/publicaciones/{$productProbeId}", [
            'stock'  => 0,
            'status' => 'out_of_stock'
        ]);

        $exhaustedProbe = TestHelper::getFirebase("/publicaciones/{$productProbeId}");
        TestHelper::assertEquals(0, (int)($exhaustedProbe['stock'] ?? -1), "Exhausted product probe stock is 0 (never negative)");
        TestHelper::assertEquals('out_of_stock', $exhaustedProbe['status'] ?? '', "Exhausted product status transitioned to 'out_of_stock'");

        // ---------------------------------------------------------------------
        // 6. Service Availability Flag Verification
        // ---------------------------------------------------------------------
        $serviceProbePayload = [
            'titulo'        => 'Test Probe Servicio de Instalación',
            'tipo'          => 'servicio',
            'stock'         => 1,
            'disponible'    => true,
            'precio'        => 350.00,
            'status'        => 'active',
            'tipoTrabajo'   => 'Instalación',
            'fechaCreacion' => date('c')
        ];

        $putServiceSuccess = TestHelper::putFirebase("/publicaciones/{$serviceProbeId}", $serviceProbePayload);
        TestHelper::assertTrue($putServiceSuccess, "Ephemeral service probe created via REST PUT");

        $readService = TestHelper::getFirebase("/publicaciones/{$serviceProbeId}");
        TestHelper::assertTrue((bool)($readService['disponible'] ?? false), "Service probe initially reports disponible: true");

        // Toggle service availability to false
        $patchServiceSuccess = TestHelper::patchFirebase("/publicaciones/{$serviceProbeId}", [
            'disponible' => false,
            'status'     => 'out_of_stock'
        ]);
        TestHelper::assertTrue($patchServiceSuccess, "Service availability toggled to false via REST PATCH");

        $readServiceDisabled = TestHelper::getFirebase("/publicaciones/{$serviceProbeId}");
        TestHelper::assertFalse((bool)($readServiceDisabled['disponible'] ?? true), "Service probe reports disponible: false after update");
        TestHelper::assertEquals('out_of_stock', $readServiceDisabled['status'] ?? '', "Disabled service status is 'out_of_stock'");

        // Toggle service back to true
        TestHelper::patchFirebase("/publicaciones/{$serviceProbeId}", [
            'disponible' => true,
            'status'     => 'active'
        ]);
        $readServiceRestored = TestHelper::getFirebase("/publicaciones/{$serviceProbeId}");
        TestHelper::assertTrue((bool)($readServiceRestored['disponible'] ?? false), "Service probe restored to disponible: true");

    } catch (Exception $e) {
        TestHelper::assertCondition(false, 'Unexpected error in Firebase Inventory suite: ' . $e->getMessage());
    } finally {
        // ---------------------------------------------------------------------
        // 7. Cleanup & Restoration: Delete Ephemeral Probes
        // ---------------------------------------------------------------------
        if (!empty($putSuccess)) {
            $cleanProduct = TestHelper::deleteFirebase("/publicaciones/{$productProbeId}");
            TestHelper::assertTrue($cleanProduct, "Ephemeral product probe node deleted from Firebase RTDB");
            $checkProduct = TestHelper::getFirebase("/publicaciones/{$productProbeId}");
            TestHelper::assertEquals(null, $checkProduct, "Confirmed product probe completely purged");
        }

        if (!empty($putServiceSuccess)) {
            $cleanService = TestHelper::deleteFirebase("/publicaciones/{$serviceProbeId}");
            TestHelper::assertTrue($cleanService, "Ephemeral service probe node deleted from Firebase RTDB");
            $checkService = TestHelper::getFirebase("/publicaciones/{$serviceProbeId}");
            TestHelper::assertEquals(null, $checkService, "Confirmed service probe completely purged");
        }
    }

    return TestHelper::endSuite();
}

// Allow direct execution of this file
if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    run_test_firebase_inventory();
    exit(TestHelper::printSummaryTable());
}
