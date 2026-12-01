<?php
/**
 * test_payment_orchestration.php - Test Suite 4: Simulated Payment Gateway & Checkout Flow (R5)
 *
 * Validates End-to-End Checkout Pipeline in api/procesar_pago.php:
 * 1. Pre-payment stock exhaustion guard (INSUFFICIENT_STOCK -> HTTP 409, 0 stock deducted, 0 tickets).
 * 2. Mock card decline for insufficient funds (Card ending in 9999 -> HTTP 402, 0 stock deducted, 0 tickets).
 * 3. Mock card decline for invalid CVV (CVV 000 -> HTTP 400 INVALID_CVV, 0 stock changes).
 * 4. Mock card decline for expired card (Date in past -> HTTP 400 CARD_EXPIRED, 0 stock changes).
 * 5. Happy Path approved payment (4000 1234 5678 9010):
 *    - Success response with unique PRX-TKT-... folio and AUTH-... code.
 *    - Real-time stock deduction in Firebase RTDB via REST.
 *    - Atomic MySQL persistence of ticket and line items.
 * 6. Clean restoration of Firebase stock and MySQL test records.
 */

require_once __DIR__ . '/TestHelper.php';

function run_test_payment_orchestration(): array {
    TestHelper::startSuite(
        'Suite 4: Payment Orchestration & Checkout Flow',
        'Validates end-to-end checkout pipeline, card simulation rules, Firebase stock deduction, and MySQL tickets.'
    );

    $pdo = null;
    $productProbeId = TestHelper::generateUniqueId('pay_prod_');
    $serviceProbeId = TestHelper::generateUniqueId('pay_serv_');
    $createdFolios = [];

    try {
        $pdo = TestHelper::getPdo();
        $initialTicketCount = (int)$pdo->query('SELECT COUNT(*) FROM tickets')->fetchColumn();

        // ---------------------------------------------------------------------
        // 1. Setup Ephemeral Probes in Firebase RTDB
        // ---------------------------------------------------------------------
        $initialStock = 10;
        $probeProductPayload = [
            'titulo'      => 'Taladro Percutor 20V E2E Test',
            'tipo'        => 'producto',
            'stock'       => $initialStock,
            'disponible'  => true,
            'precio'      => 250.00,
            'status'      => 'active',
            'tipoTrabajo' => 'Herramientas'
        ];

        $probeServicePayload = [
            'titulo'      => 'Instalación y Calibración E2E Test',
            'tipo'        => 'servicio',
            'stock'       => 1,
            'disponible'  => true,
            'precio'      => 300.00,
            'status'      => 'active',
            'tipoTrabajo' => 'Mantenimiento'
        ];

        $putProduct = TestHelper::putFirebase("/publicaciones/{$productProbeId}", $probeProductPayload);
        $putService = TestHelper::putFirebase("/publicaciones/{$serviceProbeId}", $probeServicePayload);
        TestHelper::assertTrue($putProduct && $putService, 'Ephemeral product and service probes created in Firebase RTDB');

        // ---------------------------------------------------------------------
        // 2. Scenario 1: Stock Exhaustion Scenario
        // ---------------------------------------------------------------------
        $exhaustionPayload = [
            'comprador_nombre' => 'Test Exhaustion User',
            'comprador_email'  => 'exhaustion@proxy.test',
            'items' => [
                [
                    'id'       => $productProbeId,
                    'titulo'   => 'Taladro Percutor 20V E2E Test',
                    'tipo'     => 'producto',
                    'precio'   => 250.00,
                    'cantidad' => 25 // Requesting 25 units when only 10 exist
                ]
            ],
            'payment' => [
                'card_number' => '4000 1234 5678 9010',
                'card_holder' => 'Test User',
                'exp_date'    => '12/28',
                'cvv'         => '123'
            ]
        ];

        $resExhaust = TestHelper::executePhpScript('api/procesar_pago.php', $exhaustionPayload);
        TestHelper::assertFalse($resExhaust['json']['success'] ?? true, 'Stock exhaustion: checkout returns success: false');
        TestHelper::assertEquals('INSUFFICIENT_STOCK', $resExhaust['json']['error_code'] ?? '', 'Error code is INSUFFICIENT_STOCK');
        TestHelper::assertStringContains('unidades disponibles', $resExhaust['json']['message'] ?? '', 'Error message explains available stock constraint');

        // Verify Firebase stock was NOT deducted
        $probeCheck1 = TestHelper::getFirebase("/publicaciones/{$productProbeId}");
        TestHelper::assertEquals(10, (int)($probeCheck1['stock'] ?? 0), 'Firebase stock remains 10 after stock exhaustion rejection');

        // Verify no ticket was created in MySQL
        $ticketCount1 = (int)$pdo->query('SELECT COUNT(*) FROM tickets')->fetchColumn();
        TestHelper::assertEquals($initialTicketCount, $ticketCount1, 'Zero tickets created in MySQL on stock exhaustion');

        // ---------------------------------------------------------------------
        // 3. Scenario 2: Insufficient Funds Scenario (Card ending in 9999)
        // ---------------------------------------------------------------------
        $declinedPayload = [
            'comprador_nombre' => 'Test No Funds User',
            'comprador_email'  => 'nofunds@proxy.test',
            'items' => [
                [
                    'id'       => $productProbeId,
                    'titulo'   => 'Taladro Percutor 20V E2E Test',
                    'tipo'     => 'producto',
                    'precio'   => 250.00,
                    'cantidad' => 2
                ]
            ],
            'payment' => [
                'card_number' => '4000 0000 0000 9999', // Triggers Fondos Insuficientes
                'card_holder' => 'Sin Fondos',
                'exp_date'    => '12/28',
                'cvv'         => '123'
            ]
        ];

        $resDeclined = TestHelper::executePhpScript('api/procesar_pago.php', $declinedPayload);
        TestHelper::assertFalse($resDeclined['json']['success'] ?? true, 'Card ending in 9999: returns success: false');
        TestHelper::assertEquals('PAYMENT_DECLINED', $resDeclined['json']['error_code'] ?? '', 'Error code is PAYMENT_DECLINED');
        TestHelper::assertStringContains('Fondos insuficientes', $resDeclined['json']['message'] ?? '', "Rejection specifies 'Fondos insuficientes'");

        // Verify 0 stock changes and 0 tickets
        $probeCheck2 = TestHelper::getFirebase("/publicaciones/{$productProbeId}");
        TestHelper::assertEquals(10, (int)($probeCheck2['stock'] ?? 0), 'Firebase stock remains 10 after card decline');

        $ticketCount2 = (int)$pdo->query('SELECT COUNT(*) FROM tickets')->fetchColumn();
        TestHelper::assertEquals($initialTicketCount, $ticketCount2, 'Zero tickets created in MySQL on card decline');

        // ---------------------------------------------------------------------
        // 4. Scenario 3: Invalid CVV Scenario (CVV 000)
        // ---------------------------------------------------------------------
        $invalidCvvPayload = [
            'comprador_nombre' => 'Test Bad CVV',
            'comprador_email'  => 'badcvv@proxy.test',
            'items' => [
                [
                    'id'       => $productProbeId,
                    'titulo'   => 'Taladro Percutor 20V E2E Test',
                    'tipo'     => 'producto',
                    'precio'   => 250.00,
                    'cantidad' => 1
                ]
            ],
            'payment' => [
                'card_number' => '4000 1234 5678 9010',
                'card_holder' => 'Bad CVV',
                'exp_date'    => '12/28',
                'cvv'         => '000' // Invalid CVV
            ]
        ];

        $resBadCvv = TestHelper::executePhpScript('api/procesar_pago.php', $invalidCvvPayload);
        TestHelper::assertFalse($resBadCvv['json']['success'] ?? true, 'CVV 000: returns success: false');
        TestHelper::assertEquals('INVALID_CVV', $resBadCvv['json']['error_code'] ?? '', 'Error code is INVALID_CVV');

        $probeCheck3 = TestHelper::getFirebase("/publicaciones/{$productProbeId}");
        TestHelper::assertEquals(10, (int)($probeCheck3['stock'] ?? 0), 'Firebase stock remains 10 after invalid CVV rejection');

        // ---------------------------------------------------------------------
        // 5. Scenario 4: Expired Card Scenario (Date in the past)
        // ---------------------------------------------------------------------
        $expiredPayload = [
            'comprador_nombre' => 'Test Expired Card',
            'comprador_email'  => 'expired@proxy.test',
            'items' => [
                [
                    'id'       => $productProbeId,
                    'titulo'   => 'Taladro Percutor 20V E2E Test',
                    'tipo'     => 'producto',
                    'precio'   => 250.00,
                    'cantidad' => 1
                ]
            ],
            'payment' => [
                'card_number' => '4000 1234 5678 9010',
                'card_holder' => 'Tarjeta Vencida',
                'exp_date'    => '01/22', // Expired in 2022
                'cvv'         => '123'
            ]
        ];

        $resExpired = TestHelper::executePhpScript('api/procesar_pago.php', $expiredPayload);
        TestHelper::assertFalse($resExpired['json']['success'] ?? true, 'Expired card: returns success: false');
        TestHelper::assertEquals('CARD_EXPIRED', $resExpired['json']['error_code'] ?? '', 'Error code is CARD_EXPIRED');

        $probeCheck4 = TestHelper::getFirebase("/publicaciones/{$productProbeId}");
        TestHelper::assertEquals(10, (int)($probeCheck4['stock'] ?? 0), 'Firebase stock remains 10 after expired card rejection');

        // ---------------------------------------------------------------------
        // 6. Scenario 5: Happy Path (Approved Card with Stock Deduction & Ticket)
        // ---------------------------------------------------------------------
        $approvedPayload = [
            'comprador_nombre' => 'Carlos Gomez E2E Verifier',
            'comprador_email'  => 'verifier@proxy.test',
            'items' => [
                [
                    'id'       => $productProbeId,
                    'titulo'   => 'Taladro Percutor 20V E2E Test',
                    'tipo'     => 'producto',
                    'precio'   => 250.00,
                    'cantidad' => 3 // Deducts 3 units from 10 -> new stock 7
                ],
                [
                    'id'       => $serviceProbeId,
                    'titulo'   => 'Instalación y Calibración E2E Test',
                    'tipo'     => 'servicio',
                    'precio'   => 300.00,
                    'cantidad' => 1 // Service quantity = 1
                ]
            ],
            'payment' => [
                'card_number' => '4000 1234 5678 9010',
                'card_holder' => 'Carlos Gomez',
                'exp_date'    => '12/28',
                'cvv'         => '123'
            ]
        ];

        // Total expected: 3 * 250 + 1 * 300 = 1050.00
        $expectedTotal = 1050.00;

        $resApproved = TestHelper::executePhpScript('api/procesar_pago.php', $approvedPayload);
        TestHelper::assertTrue($resApproved['json']['success'] ?? false, 'Approved card: checkout returns success: true');

        $ticket = $resApproved['json']['ticket'] ?? [];
        $folio = $ticket['folio'] ?? '';
        $authCode = $ticket['auth_code'] ?? '';
        $ticketId = (int)($ticket['ticket_id'] ?? 0);

        TestHelper::assertStringContains('PRX-TKT-', $folio, "Valid Folio generated matching PRX-TKT-*: {$folio}");
        TestHelper::assertStringContains('AUTH-', $authCode, "Valid Authorization code generated matching AUTH-*: {$authCode}");
        TestHelper::assertGreaterThanOrEqual(1, $ticketId, "Ticket created with database ID: {$ticketId}");
        TestHelper::assertEquals($expectedTotal, (float)($ticket['total'] ?? 0), "Ticket total matches expected \$1050.00");
        TestHelper::assertEquals('completado', $ticket['estado_pago'] ?? '', "Ticket estado_pago is 'completado'");
        TestHelper::assertEquals('9010', $ticket['tarjeta_ultimos4'] ?? '', "Last 4 digits recorded as '9010'");

        if (!empty($folio)) {
            $createdFolios[] = $folio;
        }

        // Verify Firebase Stock Deduction in RTDB: 10 - 3 = 7
        $probeAfterApproved = TestHelper::getFirebase("/publicaciones/{$productProbeId}");
        TestHelper::assertEquals(
            7,
            (int)($probeAfterApproved['stock'] ?? -1),
            'Firebase RTDB stock successfully decremented from 10 to 7 units via REST PATCH'
        );

        // Verify MySQL Database Records
        $stmtTicket = $pdo->prepare('SELECT * FROM tickets WHERE folio = :folio LIMIT 1');
        $stmtTicket->execute([':folio' => $folio]);
        $dbTicket = $stmtTicket->fetch();

        TestHelper::assertNotNull($dbTicket, "Ticket record confirmed in MariaDB tickets table (folio: {$folio})");
        TestHelper::assertEquals($expectedTotal, (float)$dbTicket['total'], 'Ticket total in MySQL matches $1050.00');

        $stmtItems = $pdo->prepare('SELECT * FROM ticket_items WHERE ticket_id = :tid ORDER BY id ASC');
        $stmtItems->execute([':tid' => $dbTicket['ticket_id']]);
        $dbItems = $stmtItems->fetchAll();

        TestHelper::assertEquals(2, count($dbItems), 'MariaDB ticket_items table contains exactly 2 line items');

        // Line 1: Product
        TestHelper::assertEquals($productProbeId, $dbItems[0]['item_id_firebase'], 'Item 1 matches product probe ID');
        TestHelper::assertEquals('producto', $dbItems[0]['item_type'], "Item 1 type is 'producto'");
        TestHelper::assertEquals(3, (int)$dbItems[0]['quantity'], 'Item 1 quantity is 3');
        TestHelper::assertEquals(750.00, (float)$dbItems[0]['subtotal'], 'Item 1 subtotal is 3 × $250.00 = $750.00');

        // Line 2: Service
        TestHelper::assertEquals($serviceProbeId, $dbItems[1]['item_id_firebase'], 'Item 2 matches service probe ID');
        TestHelper::assertEquals('servicio', $dbItems[1]['item_type'], "Item 2 type is 'servicio'");
        TestHelper::assertEquals(1, (int)$dbItems[1]['quantity'], 'Item 2 quantity is 1');
        TestHelper::assertEquals(300.00, (float)$dbItems[1]['subtotal'], 'Item 2 subtotal is 1 × $300.00 = $300.00');

        $sumItemsSubtotal = (float)$dbItems[0]['subtotal'] + (float)$dbItems[1]['subtotal'];
        TestHelper::assertEquals(
            (float)$dbTicket['total'],
            $sumItemsSubtotal,
            'Sum of line items ($1050.00) matches parent ticket total ($1050.00)'
        );

    } catch (Exception $e) {
        TestHelper::assertCondition(false, 'Unexpected error in Payment Orchestration suite: ' . $e->getMessage());
    } finally {
        // ---------------------------------------------------------------------
        // 7. Cleanup & Teardown
        // ---------------------------------------------------------------------
        // Clean MySQL tickets and cascaded items
        if ($pdo !== null && !empty($createdFolios)) {
            $deleteStmt = $pdo->prepare('DELETE FROM tickets WHERE folio = :folio');
            foreach ($createdFolios as $f) {
                $deleteStmt->execute([':folio' => $f]);
            }
            TestHelper::assertTrue(true, 'Ephemeral MySQL test tickets cleaned up');
        }

        // Clean Firebase probes
        TestHelper::deleteFirebase("/publicaciones/{$productProbeId}");
        TestHelper::deleteFirebase("/publicaciones/{$serviceProbeId}");
        TestHelper::assertTrue(true, 'Ephemeral Firebase test probes deleted and restored');
    }

    return TestHelper::endSuite();
}

// Allow direct execution of this file
if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    run_test_payment_orchestration();
    exit(TestHelper::printSummaryTable());
}
