<?php
/**
 * test_mysql_operations.php - Test Suite 1: MySQL Users & Tickets Persistence (R3)
 *
 * Validates:
 * 1. PDO connection and database schema integrity (users, tickets, ticket_items).
 * 2. User registration, BCrypt password hashing, and email uniqueness constraint.
 * 3. Ticket generation with unique folio, totals, and payment status.
 * 4. Line items persistence with foreign keys and accurate subtotal calculations.
 * 5. Complete ticket retrieval with line-item breakdown matching parent total.
 * 6. Foreign key cascade behavior and ephemeral test records cleanup.
 */

require_once __DIR__ . '/TestHelper.php';

function run_test_mysql_operations(): array {
    TestHelper::startSuite(
        'Suite 1: MySQL Operations (Users & Tickets)',
        'Verifies MariaDB relational tables, schemas, BCrypt hashing, FKs, and order tickets.'
    );

    $pdo = null;
    $ephemeralUserId = null;
    $ephemeralTicketId = null;
    $ephemeralFolio = null;

    try {
        // ---------------------------------------------------------------------
        // 1. Connection & Active Database
        // ---------------------------------------------------------------------
        $pdo = TestHelper::getPdo();
        TestHelper::assertNotNull($pdo, 'PDO connection established successfully via Database::getConnection()');

        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $expectedDb = Database::getDatabaseName();
        if ($driver === 'sqlite') {
            $dbName = $expectedDb;
        } else {
            $dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();
        }

        TestHelper::assertEquals(
            $expectedDb,
            $dbName,
            "Connected database is '{$expectedDb}'"
        );

        // ---------------------------------------------------------------------
        // 2. Schema Integrity: Table Existence & Column Definitions
        // ---------------------------------------------------------------------
        if ($driver === 'sqlite') {
            $existingTables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
            $userCols = array_column($pdo->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_ASSOC), 'name');
            $ticketCols = array_column($pdo->query('PRAGMA table_info(tickets)')->fetchAll(PDO::FETCH_ASSOC), 'name');
            $itemCols = array_column($pdo->query('PRAGMA table_info(ticket_items)')->fetchAll(PDO::FETCH_ASSOC), 'name');
        } else {
            $existingTables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
            $userCols = $pdo->query('DESCRIBE users')->fetchAll(PDO::FETCH_COLUMN);
            $ticketCols = $pdo->query('DESCRIBE tickets')->fetchAll(PDO::FETCH_COLUMN);
            $itemCols = $pdo->query('DESCRIBE ticket_items')->fetchAll(PDO::FETCH_COLUMN);
        }

        TestHelper::assertTrue(
            in_array('users', $existingTables, true),
            "Table 'users' exists in schema"
        );
        TestHelper::assertTrue(
            in_array('tickets', $existingTables, true),
            "Table 'tickets' exists in schema"
        );
        TestHelper::assertTrue(
            in_array('ticket_items', $existingTables, true),
            "Table 'ticket_items' exists in schema"
        );

        // Verify users columns
        foreach (['id', 'email', 'password_hash', 'nombre', 'rol', 'firebase_uid', 'fecha_registro'] as $col) {
            TestHelper::assertTrue(
                in_array($col, $userCols, true),
                "Table 'users' contains expected column '{$col}'"
            );
        }

        // Verify tickets columns
        foreach (['ticket_id', 'folio', 'user_id', 'comprador_nombre', 'comprador_email', 'subtotal', 'total', 'estado_pago', 'auth_code'] as $col) {
            TestHelper::assertTrue(
                in_array($col, $ticketCols, true),
                "Table 'tickets' contains expected column '{$col}'"
            );
        }

        // Verify ticket_items columns
        foreach (['id', 'ticket_id', 'item_id_firebase', 'item_title', 'item_type', 'unit_price', 'quantity', 'subtotal'] as $col) {
            TestHelper::assertTrue(
                in_array($col, $itemCols, true),
                "Table 'ticket_items' contains expected column '{$col}'"
            );
        }

        // ---------------------------------------------------------------------
        // 3. User Creation & BCrypt Password Hashing
        // ---------------------------------------------------------------------
        $rawPassword = 'SecureUserTest#2026!';
        $passwordHash = password_hash($rawPassword, PASSWORD_BCRYPT);
        $testEmail = TestHelper::generateEmail('usr_test');
        $testName = 'Test User Automatizado';

        $insertUserStmt = $pdo->prepare('
            INSERT INTO users (email, password_hash, nombre, apellidop, telefono, rol, firebase_uid)
            VALUES (:email, :pwd, :nombre, :apellidop, :telefono, :rol, :fb_uid)
        ');

        $fbUid = 'fb_' . substr(md5(uniqid((string)mt_rand(), true)), 0, 16);
        $insertUserStmt->execute([
            ':email'     => $testEmail,
            ':pwd'       => $passwordHash,
            ':nombre'    => $testName,
            ':apellidop' => 'QA Engineer',
            ':telefono'  => '5551234567',
            ':rol'       => 'cliente',
            ':fb_uid'    => $fbUid
        ]);

        $ephemeralUserId = (int)$pdo->lastInsertId();
        TestHelper::assertGreaterThanOrEqual(1, $ephemeralUserId, "User inserted with positive auto-increment ID ({$ephemeralUserId})");

        // Verify inserted user attributes
        $selectUserStmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $selectUserStmt->execute([':id' => $ephemeralUserId]);
        $fetchedUser = $selectUserStmt->fetch();

        TestHelper::assertNotNull($fetchedUser, 'Inserted user retrieved by primary key');
        TestHelper::assertEquals($testEmail, $fetchedUser['email'], 'User email matches generated test email');
        TestHelper::assertEquals('cliente', $fetchedUser['rol'], "User rol defaults or sets to 'cliente'");
        TestHelper::assertTrue(
            password_verify($rawPassword, $fetchedUser['password_hash']),
            'BCrypt password verification succeeds with correct password'
        );
        TestHelper::assertFalse(
            password_verify('IncorrectPassword#999', $fetchedUser['password_hash']),
            'BCrypt password verification rejects invalid credentials'
        );

        // ---------------------------------------------------------------------
        // 4. Email Uniqueness Constraint Validation
        // ---------------------------------------------------------------------
        $duplicateAttemptBlocked = false;
        try {
            $dupStmt = $pdo->prepare('
                INSERT INTO users (email, password_hash, nombre, rol)
                VALUES (:email, :pwd, "Duplicate User", "cliente")
            ');
            $dupStmt->execute([
                ':email' => $testEmail,
                ':pwd'   => password_hash('AnotherPass123!', PASSWORD_BCRYPT)
            ]);
        } catch (PDOException $dupEx) {
            // Error code 23000 indicates integrity constraint violation (duplicate key)
            if ($dupEx->getCode() == 23000 || str_contains($dupEx->getMessage(), 'Duplicate entry') || str_contains($dupEx->getMessage(), 'UNIQUE constraint failed')) {
                $duplicateAttemptBlocked = true;
            }
        }

        TestHelper::assertTrue(
            $duplicateAttemptBlocked,
            "Unique constraint on 'users.email' strictly prevents duplicate registrations"
        );

        // ---------------------------------------------------------------------
        // 5. Ticket Creation with Unique Folio & Financial Totals
        // ---------------------------------------------------------------------
        $ephemeralFolio = TestHelper::generateFolio();
        $subtotal = 1250.50;
        $impuestos = 0.00;
        $total = 1250.50;
        $authCode = 'AUTH-' . strtoupper(substr(md5(uniqid()), 0, 6));

        $insertTicketStmt = $pdo->prepare('
            INSERT INTO tickets (
                folio, user_id, comprador_nombre, comprador_email,
                subtotal, impuestos, total, moneda, estado_pago,
                metodo_pago, tarjeta_ultimos4, auth_code, transaccion_id, fecha
            ) VALUES (
                :folio, :user_id, :nombre, :email,
                :subtotal, :impuestos, :total, "MXN", "completado",
                "tarjeta_simulada", "9010", :auth_code, :tx_id, NOW()
            )
        ');

        $insertTicketStmt->execute([
            ':folio'     => $ephemeralFolio,
            ':user_id'   => $ephemeralUserId,
            ':nombre'    => $testName,
            ':email'     => $testEmail,
            ':subtotal'  => $subtotal,
            ':impuestos' => $impuestos,
            ':total'     => $total,
            ':auth_code' => $authCode,
            ':tx_id'     => 'TXN-TEST-' . bin2hex(random_bytes(4))
        ]);

        $ephemeralTicketId = (int)$pdo->lastInsertId();
        TestHelper::assertGreaterThanOrEqual(1, $ephemeralTicketId, "Ticket created with ID {$ephemeralTicketId}");

        // Verify ticket record in DB
        $selectTicketStmt = $pdo->prepare('SELECT * FROM tickets WHERE ticket_id = :id');
        $selectTicketStmt->execute([':id' => $ephemeralTicketId]);
        $ticketRecord = $selectTicketStmt->fetch();

        TestHelper::assertEquals($ephemeralFolio, $ticketRecord['folio'], "Ticket folio persisted matches: {$ephemeralFolio}");
        TestHelper::assertEquals('completado', $ticketRecord['estado_pago'], "Ticket payment status is 'completado'");
        TestHelper::assertEquals((float)$total, (float)$ticketRecord['total'], "Ticket total matches: {$total}");

        // ---------------------------------------------------------------------
        // 6. Ticket Items Foreign Key Persistence & Subtotal Calculation
        // ---------------------------------------------------------------------
        $itemsData = [
            [
                'id_fb'      => 'prod_test_01',
                'title'      => 'Taladro Percutor 20V Profesional Test',
                'type'       => 'producto',
                'unit_price' => 500.00,
                'quantity'   => 2,
                'subtotal'   => 1000.00
            ],
            [
                'id_fb'      => 'serv_test_02',
                'title'      => 'Servicio de Mantenimiento Preventivo Test',
                'type'       => 'servicio',
                'unit_price' => 250.50,
                'quantity'   => 1,
                'subtotal'   => 250.50
            ]
        ];

        $insertItemStmt = $pdo->prepare('
            INSERT INTO ticket_items (
                ticket_id, item_id_firebase, item_title, item_type,
                unit_price, quantity, subtotal
            ) VALUES (
                :ticket_id, :item_id, :item_title, :item_type,
                :unit_price, :quantity, :subtotal
            )
        ');

        foreach ($itemsData as $it) {
            $calculatedSubtotal = round($it['unit_price'] * $it['quantity'], 2);
            TestHelper::assertEquals(
                $it['subtotal'],
                $calculatedSubtotal,
                "Line subtotal calculation: {$it['quantity']} × \${$it['unit_price']} = \${$calculatedSubtotal}"
            );

            $insertItemStmt->execute([
                ':ticket_id'   => $ephemeralTicketId,
                ':item_id'     => $it['id_fb'],
                ':item_title'  => $it['title'],
                ':item_type'   => $it['type'],
                ':unit_price'  => $it['unit_price'],
                ':quantity'    => $it['quantity'],
                ':subtotal'    => $calculatedSubtotal
            ]);
        }

        // ---------------------------------------------------------------------
        // 7. Foreign Key Constraint Enforcement
        // ---------------------------------------------------------------------
        $fkViolationBlocked = false;
        try {
            $invalidFkStmt = $pdo->prepare('
                INSERT INTO ticket_items (ticket_id, item_id_firebase, item_title, item_type, unit_price, quantity, subtotal)
                VALUES (999999999, "invalid_item", "Ghost Item", "producto", 10.00, 1, 10.00)
            ');
            $invalidFkStmt->execute();
        } catch (PDOException $fkEx) {
            if ($fkEx->getCode() == 23000 || $fkEx->getCode() == 19 || str_contains(strtolower($fkEx->getMessage()), 'foreign key')) {
                $fkViolationBlocked = true;
            }
        }
        TestHelper::assertTrue($fkViolationBlocked, 'Foreign key constraint fk_items_ticket rejects orphaned items');

        // ---------------------------------------------------------------------
        // 8. Ticket Retrieval with Line Items Breakdown Matching Parent Total
        // ---------------------------------------------------------------------
        $queryItemsStmt = $pdo->prepare('SELECT * FROM ticket_items WHERE ticket_id = :tid ORDER BY id ASC');
        $queryItemsStmt->execute([':tid' => $ephemeralTicketId]);
        $retrievedItems = $queryItemsStmt->fetchAll();

        TestHelper::assertEquals(2, count($retrievedItems), 'Ticket has exactly 2 persisted items in ticket_items');

        $aggregatedSubtotal = 0.00;
        foreach ($retrievedItems as $row) {
            $aggregatedSubtotal += (float)$row['subtotal'];
        }

        TestHelper::assertEquals(
            (float)$subtotal,
            round($aggregatedSubtotal, 2),
            "Sum of item subtotals (\${$aggregatedSubtotal}) exactly matches ticket subtotal (\${$subtotal})"
        );
        TestHelper::assertEquals(
            (float)$total,
            round($aggregatedSubtotal + (float)$ticketRecord['impuestos'], 2),
            "Line items plus taxes matches grand total (\${$total})"
        );

    } catch (Exception $e) {
        TestHelper::assertCondition(false, 'Unexpected error in MySQL operations suite: ' . $e->getMessage());
    } finally {
        // ---------------------------------------------------------------------
        // 9. Ephemeral Test Records Cleanup & Cascading Verification
        // ---------------------------------------------------------------------
        if ($pdo !== null) {
            if ($ephemeralTicketId !== null) {
                // Delete ticket and assert cascading deletion of ticket_items
                $delTicket = $pdo->prepare('DELETE FROM tickets WHERE ticket_id = :id');
                $delTicket->execute([':id' => $ephemeralTicketId]);

                $checkOrphans = $pdo->prepare('SELECT COUNT(*) FROM ticket_items WHERE ticket_id = :id');
                $checkOrphans->execute([':id' => $ephemeralTicketId]);
                $orphanCount = (int)$checkOrphans->fetchColumn();

                TestHelper::assertEquals(
                    0,
                    $orphanCount,
                    "ON DELETE CASCADE cleanly removed child ticket_items when parent ticket was deleted"
                );
            }

            if ($ephemeralUserId !== null) {
                $delUser = $pdo->prepare('DELETE FROM users WHERE id = :id');
                $delUser->execute([':id' => $ephemeralUserId]);

                $checkUser = $pdo->prepare('SELECT COUNT(*) FROM users WHERE id = :id');
                $checkUser->execute([':id' => $ephemeralUserId]);
                $userExists = (int)$checkUser->fetchColumn();

                TestHelper::assertEquals(0, $userExists, 'Ephemeral test user record cleanly deleted');
            }
        }
    }

    return TestHelper::endSuite();
}

// Allow direct execution of this file
if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    run_test_mysql_operations();
    exit(TestHelper::printSummaryTable());
}
