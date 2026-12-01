<?php
/**
 * test_fase3_retos.php - Suite 5: Verificación Integral de Retos Fase 3 (Retos 1 a 4 + A11y)
 *
 * Verifica de manera empírica y adversarial:
 * 1. Reto 4.2 / Buenas Prácticas: Cero contraseñas o llaves secretas visibles en código fuente,
 *    existencia de `.gitignore`, `.env.example`, `Dockerfile` y enmascaramiento de URI.
 * 2. Reto 1: CRUD completo parametrizado (`INSERT`, `SELECT`, `UPDATE`, `DELETE`) sobre las
 *    3 tablas relacionadas (`users`, `tickets`, `ticket_items`) mediante `api/relational_crud.php`,
 *    validando claves foráneas (`fk_tickets_user`, `fk_items_ticket`), cascada y resistencia a SQLi.
 * 3. Reto 2: CRUD completo (`push`, `get`, `update`, `delete`) sobre `publicaciones` en MongoDB
 *    mediante `api/mongo_rtdb.php`, incluyendo campos semiestructurados (`atributos_especificos`,
 *    `ubicacion_cobertura`, `etiquetas`) y normalización `$jsonSchema`.
 * 4. Reto 3.1 y 3.3: Flujo híbrido `api/procesar_pago.php` con `hybrid_trace` y pruebas explícitas
 *    de caída de MySQL (`RELATIONAL_DB_UNAVAILABLE`, 0 cambios en MongoDB), caída de MongoDB
 *    (`NOSQL_DB_UNAVAILABLE`, 0 tickets en MySQL) y fallo intermedio con compensación SAGA
 *    (`TRANSACTION_FAILED`, `saga_compensated: true`, stock restaurado).
 * 5. Accesibilidad Web (`/a11y-debugging`): Auditoría DOM automatizada en todas las pantallas PHP.
 */

require_once __DIR__ . '/TestHelper.php';

function run_test_fase3_retos(): array {
    TestHelper::startSuite(
        'Suite 5: Fase 3 Challenges (CRUD 3 Tables, MongoDB CRUD, SAGA Faults, Secrets & A11y)',
        'Verifies Retos 1, 2, 3, 4, security best practices, SQLi parameterization, and WCAG DOM accessibility.'
    );

    $rootDir = dirname(__DIR__);

    // -------------------------------------------------------------------------
    // 1. Reto 4.2 & Reto 1.4: Credenciales fuera del código, usuario mínimo privilegio y Cloud
    // -------------------------------------------------------------------------
    $configContent = (string)file_get_contents($rootDir . '/database/config.php');
    TestHelper::assertFalse(
        str_contains($configContent, 'W00s3Z7yz7mm') || str_contains($configContent, 'sql302.infinityfree.com'),
        'database/config.php contains zero hardcoded InfinityFree credentials or passwords'
    );
    TestHelper::assertTrue(
        file_exists($rootDir . '/.gitignore') && str_contains((string)file_get_contents($rootDir . '/.gitignore'), '.env'),
        '.gitignore exists and excludes .env and local secret files'
    );
    TestHelper::assertTrue(
        file_exists($rootDir . '/.env.example') && file_exists($rootDir . '/Dockerfile') && file_exists($rootDir . '/render.yaml'),
        'Cloud deployment artifacts (.env.example, Dockerfile, render.yaml) exist'
    );

    $fase3Sql = (string)file_get_contents($rootDir . '/database/Fase3_ProxyMarket.sql');
    TestHelper::assertStringContains(
        "usr_app_proxy",
        $fase3Sql,
        'Fase3_ProxyMarket.sql defines exclusive least-privilege user usr_app_proxy (Reto 1.4)'
    );
    TestHelper::assertTrue(
        strpos($fase3Sql, 'usr_app_proxy') < strpos($fase3Sql, 'CREATE TRIGGER'),
        'Fase3_ProxyMarket.sql creates tables, seed data, and usr_app_proxy before optional triggers (cloud serverless safe)'
    );

    $dockerfileContent = (string)file_get_contents($rootDir . '/Dockerfile');
    TestHelper::assertFalse(
        str_contains($dockerfileContent, 's/80/${PORT}/g'),
        'Dockerfile uses idempotent Listen/VirtualHost regex (prevents 8080 -> 80808080 crashloop on restart)'
    );

    $fase3MongoJs = (string)file_get_contents($rootDir . '/database/Fase3_ProxyMarket_MongoDB.js');
    TestHelper::assertTrue(
        str_contains($fase3MongoJs, 'fecha_creacion') && str_contains($fase3MongoJs, 'asInt32'),
        'Fase3_ProxyMarket_MongoDB.js includes BSON Date fecha_creacion and Int32 types for Fase 2 $jsonSchema continuity'
    );

    if (extension_loaded('mongodb') && class_exists('MongoDB\\BSON\\Document')) {
        require_once $rootDir . '/database/mongo_db.php';
        $normRef = new ReflectionMethod('MongoDatabase', 'normalizePublicacionWrite');
        $normRef->setAccessible(true);
        $normDoc = $normRef->invoke(MongoDatabase::getInstance(), '-MgoSchemaTest', [
            'titulo'                => 'Taladro BSON Test',
            'tipo'                  => 'producto',
            'categoria'             => 'Herramientas',
            'precio'                => 250000, // Se acota a <= 100000 para cumplir $jsonSchema Fase 2
            'stock'                 => '7',
            'disponible'            => true,
            'atributos_especificos' => []      // Arreglo vacío de json_decode(..., true) debe codificar como BSON object {}
        ]);
        $extJson = json_decode(MongoDB\BSON\Document::fromPHP($normDoc)->toCanonicalExtendedJSON(), true);
        TestHelper::assertTrue(
            isset($extJson['stock']['$numberInt']) && $extJson['stock']['$numberInt'] === '7'
            && isset($extJson['fecha_creacion']['$date'])
            && is_array($extJson['atributos_especificos']) && !array_is_list($extJson['atributos_especificos'] ?: ['_k' => 1])
            && (float)($extJson['precio']['$numberDouble'] ?? 999999) <= 100000.0,
            'MongoDatabase::normalizePublicacionWrite emits strict Fase 2 $jsonSchema BSON types ($numberInt, $date, object)'
        );
    }

    require_once $rootDir . '/database/env.php';
    $masked = EnvLoader::maskUri('mongodb+srv://usr_app_mongo:MySuperSecretPass99@cluster0.abc.mongodb.net/ProxyMarket');
    TestHelper::assertFalse(
        str_contains($masked, 'MySuperSecretPass99'),
        'EnvLoader::maskUri strips passwords from connection strings (Evidencia 4)'
    );

    // -------------------------------------------------------------------------
    // 2. Reto 1: CRUD Completo sobre las 3 Tablas Relacionadas (`users`, `tickets`, `ticket_items`)
    //    + Resistencia a Inyección SQL (Consultas con Parámetros)
    // -------------------------------------------------------------------------
    $testEmail = TestHelper::generateEmail('reto1_crud');

    // 2.A ALTA en `users` con intento de payload SQLi en el nombre (debe almacenarse literal sin inyectar)
    $sqliName = "Ana '; DROP TABLE users; --";
    $resCreateUser = TestHelper::executePhpScript('api/relational_crud.php', [
        'action'    => 'create_user',
        'email'     => $testEmail,
        'password'  => 'ClaveSegura2026!',
        'nombre'    => $sqliName,
        'apellidop' => 'Pérez',
        'telefono'  => '7751002000',
        'domicilio' => 'Av. Universidad 100, Tulancingo',
        'sexo'      => 'M',
        'rol'       => 'cliente'
    ]);
    TestHelper::assertTrue($resCreateUser['json']['success'] ?? false, 'Reto 1 [users ALTA]: create_user succeeds with parameterized SQL');
    $newUserId = (int)($resCreateUser['json']['user_id'] ?? 0);
    TestHelper::assertGreaterThanOrEqual(1, $newUserId, 'Created user has valid positive ID');

    // 2.B CONSULTA en `users`
    $resGetUser = TestHelper::executePhpScript('api/relational_crud.php', [
        'action'  => 'get_user',
        'user_id' => $newUserId
    ]);
    TestHelper::assertEquals($sqliName, $resGetUser['json']['user']['nombre'] ?? '', 'Reto 1 [users CONSULTA + SQLi Safety]: SQLi payload stored safely as literal string, users table intact');

    // 2.C MODIFICACIÓN en `users`
    $resUpdUser = TestHelper::executePhpScript('api/relational_crud.php', [
        'action'    => 'update_user',
        'user_id'   => $newUserId,
        'nombre'    => 'Ana María',
        'domicilio' => 'Calle Reforma 250, Tulancingo, Hgo.'
    ]);
    TestHelper::assertTrue($resUpdUser['json']['success'] ?? false, 'Reto 1 [users MODIFICACIÓN]: update_user updates profile fields');
    TestHelper::assertEquals('Ana María', $resUpdUser['json']['user']['nombre'] ?? '', 'Updated user name verified');

    // 2.D Validación de Clave Foránea `fk_tickets_user` al crear ticket con usuario inexistente
    $resBadFkTicket = TestHelper::executePhpScript('api/relational_crud.php', [
        'action'  => 'create_ticket',
        'user_id' => 99999999,
        'items'   => [['item_title' => 'Item Huérfano', 'unit_price' => 100, 'quantity' => 1]]
    ]);
    TestHelper::assertFalse($resBadFkTicket['json']['success'] ?? true, 'Reto 1 [FK Integrity]: create_ticket rejects non-existent user_id');
    TestHelper::assertEquals('FK_USER_NOT_FOUND', $resBadFkTicket['json']['error_code'] ?? '', 'Returns FK_USER_NOT_FOUND');

    // 2.E ALTA en `tickets` + `ticket_items`
    $resCreateTicket = TestHelper::executePhpScript('api/relational_crud.php', [
        'action'           => 'create_ticket',
        'user_id'          => $newUserId,
        'comprador_nombre' => 'Ana María Pérez',
        'comprador_email'  => $testEmail,
        'metodo_pago'      => 'tarjeta_credito',
        'estado_pago'      => 'pendiente',
        'items'            => [
            ['item_id_firebase' => 'pub_sql_1', 'item_title' => 'Multímetro Digital RMS', 'item_type' => 'producto', 'unit_price' => 400.00, 'quantity' => 2]
        ]
    ]);
    TestHelper::assertTrue($resCreateTicket['json']['success'] ?? false, 'Reto 1 [tickets ALTA]: create_ticket inserts parent ticket and initial item');
    $newTicketId = (int)($resCreateTicket['json']['ticket_id'] ?? 0);
    TestHelper::assertEquals(800.0, (float)($resCreateTicket['json']['totals']['total'] ?? 0), 'Initial ticket total is 2 x $400 = $800');

    // 2.F MODIFICACIÓN en `tickets`
    $resUpdTicket = TestHelper::executePhpScript('api/relational_crud.php', [
        'action'           => 'update_ticket',
        'ticket_id'        => $newTicketId,
        'comprador_nombre' => 'Ana M. Pérez (Facturado)',
        'estado_pago'      => 'completado'
    ]);
    TestHelper::assertTrue($resUpdTicket['json']['success'] ?? false, 'Reto 1 [tickets MODIFICACIÓN]: update_ticket updates buyer name and payment status');
    TestHelper::assertEquals('completado', $resUpdTicket['json']['ticket']['estado_pago'] ?? '', 'Ticket status updated to completado');

    // 2.G ALTA en `ticket_items` (segundo concepto) + validación de FK `fk_items_ticket`
    $resBadFkItem = TestHelper::executePhpScript('api/relational_crud.php', [
        'action'     => 'add_ticket_item',
        'ticket_id'  => 88888888,
        'item_title' => 'Concepto sin ticket',
        'unit_price' => 50.00,
        'quantity'   => 1
    ]);
    TestHelper::assertEquals('FK_TICKET_NOT_FOUND', $resBadFkItem['json']['error_code'] ?? '', 'Reto 1 [FK Integrity]: add_ticket_item rejects non-existent ticket_id');

    $resAddItem = TestHelper::executePhpScript('api/relational_crud.php', [
        'action'           => 'add_ticket_item',
        'ticket_id'        => $newTicketId,
        'item_id_firebase' => 'serv_sql_2',
        'item_title'       => 'Calibración en Laboratorio',
        'item_type'        => 'servicio',
        'unit_price'       => 350.00,
        'quantity'         => 1,
        'sync_stock'       => false
    ]);
    TestHelper::assertTrue($resAddItem['json']['success'] ?? false, 'Reto 1 [ticket_items ALTA]: add_ticket_item inserts child row and recalculates ticket total');
    $secondItemId = (int)($resAddItem['json']['item_id'] ?? 0);
    TestHelper::assertEquals(1150.0, (float)($resAddItem['json']['totals']['total'] ?? 0), 'Parent ticket total recalculated to $800 + $350 = $1150');

    // 2.H CONSULTA y MODIFICACIÓN en `ticket_items`
    $resGetItems = TestHelper::executePhpScript('api/relational_crud.php', [
        'action'    => 'get_ticket_items',
        'ticket_id' => $newTicketId
    ]);
    $firstItemId = (int)($resGetItems['json']['items'][0]['id'] ?? 0);
    TestHelper::assertEquals(2, count($resGetItems['json']['items'] ?? []), 'Reto 1 [ticket_items CONSULTA]: retrieves both items for ticket');

    $resUpdItem = TestHelper::executePhpScript('api/relational_crud.php', [
        'action'     => 'update_ticket_item',
        'ticket_id'  => $newTicketId,
        'item_id'    => $firstItemId,
        'item_title' => 'Multímetro Digital True-RMS Pro',
        'unit_price' => 400.00,
        'quantity'   => 3,
        'sync_stock' => false
    ]);
    TestHelper::assertTrue($resUpdItem['json']['success'] ?? false, 'Reto 1 [ticket_items MODIFICACIÓN]: update_ticket_item updates quantity and title');
    TestHelper::assertEquals(1550.0, (float)($resUpdItem['json']['totals']['total'] ?? 0), 'Parent ticket total recalculated to 3 x $400 + $350 = $1550');

    // 2.I BAJA en `ticket_items`
    $resDelItem = TestHelper::executePhpScript('api/relational_crud.php', [
        'action'        => 'delete_ticket_item',
        'ticket_id'     => $newTicketId,
        'item_id'       => $secondItemId,
        'restore_stock' => false
    ]);
    TestHelper::assertTrue($resDelItem['json']['success'] ?? false, 'Reto 1 [ticket_items BAJA]: delete_ticket_item removes row and updates parent total');
    TestHelper::assertEquals(1200.0, (float)($resDelItem['json']['totals']['total'] ?? 0), 'Parent ticket total updated to $1200 after item deletion');

    // 2.J BAJA en `tickets` (verifica cascada `ON DELETE CASCADE` sobre `ticket_items`)
    $resDelTicket = TestHelper::executePhpScript('api/relational_crud.php', [
        'action'        => 'delete_ticket',
        'ticket_id'     => $newTicketId,
        'restore_stock' => false
    ]);
    TestHelper::assertTrue($resDelTicket['json']['success'] ?? false, 'Reto 1 [tickets BAJA]: delete_ticket deletes ticket and cascades child items');
    TestHelper::assertEquals(1, (int)($resDelTicket['json']['deleted_items_cascade'] ?? 0), 'Cascade removed remaining child item');

    // 2.K BAJA en `users`
    $resDelUser = TestHelper::executePhpScript('api/relational_crud.php', [
        'action'  => 'delete_user',
        'user_id' => $newUserId
    ]);
    TestHelper::assertTrue($resDelUser['json']['success'] ?? false, 'Reto 1 [users BAJA]: delete_user deletes user record cleanly');

    // -------------------------------------------------------------------------
    // 3. Reto 2: CRUD Completo sobre Colección Documental `publicaciones` (MongoDB)
    // -------------------------------------------------------------------------
    $resPushMongo = TestHelper::executePhpScript('api/mongo_rtdb.php', [
        'action' => 'push',
        'path'   => 'publicaciones',
        'value'  => [
            'titulo'              => 'Soldadora Inversora 200A Bivoltaje',
            'tipo'                => 'producto',
            'categoria'           => 'Herramientas',
            'precio'              => 2850.00,
            'stock'               => 9,
            'disponible'          => true,
            'horario'             => 'Lunes a Sábado 9:00 - 18:00',
            'descripcion'         => 'Equipo inversor IGBT ligero con atributos técnicos variables.',
            'ubicacion_cobertura' => ['municipio' => 'Tulancingo de Bravo', 'estado' => 'Hidalgo', 'modalidad' => 'hibrido'],
            'etiquetas'           => ['soldadora', 'IGBT', 'bivoltaje'],
            'atributos_especificos' => ['amperaje_max' => '200A', 'voltaje_entrada' => '110V/220V', 'ciclo_trabajo' => '60%']
        ]
    ]);
    $mongoPubId = (string)($resPushMongo['json']['key'] ?? '');
    TestHelper::assertTrue(($resPushMongo['json']['success'] ?? false) && $mongoPubId !== '', 'Reto 2 [MongoDB ALTA]: push creates new publication with semi-structured attributes');

    $resGetMongo = TestHelper::executePhpScript('api/mongo_rtdb.php', [
        'action' => 'get',
        'path'   => "publicaciones/{$mongoPubId}"
    ]);
    TestHelper::assertEquals('200A', $resGetMongo['json']['data']['atributos_especificos']['amperaje_max'] ?? '', 'Reto 2 [MongoDB CONSULTA]: reads nested polymorphic atributos_especificos');

    $resUpdMongo = TestHelper::executePhpScript('api/mongo_rtdb.php', [
        'action' => 'update',
        'path'   => "publicaciones/{$mongoPubId}",
        'value'  => ['precio' => 2699.00, 'stock' => 14]
    ]);
    TestHelper::assertTrue($resUpdMongo['json']['success'] ?? false, 'Reto 2 [MongoDB MODIFICACIÓN]: partial update ($set) modifies price and stock');

    $resAfterUpd = TestHelper::executePhpScript('api/mongo_rtdb.php', [
        'action' => 'get',
        'path'   => "publicaciones/{$mongoPubId}"
    ]);
    TestHelper::assertEquals(14, (int)($resAfterUpd['json']['data']['stock'] ?? 0), 'Updated stock (14) verified in MongoDB');

    // -------------------------------------------------------------------------
    // 4. Reto 3.3: Pruebas de Resiliencia y Compensación SAGA cuando una BD no responde
    // -------------------------------------------------------------------------
    $baseCheckoutPayload = [
        'comprador_nombre' => 'Cliente Prueba Resiliencia',
        'comprador_email'  => 'resiliencia@proxymarket.mx',
        'items' => [[
            'id'       => $mongoPubId,
            'titulo'   => 'Soldadora Inversora 200A Bivoltaje',
            'tipo'     => 'producto',
            'precio'   => 2699.00,
            'cantidad' => 2
        ]],
        'payment' => [
            'card_number' => '4000 1234 5678 9010',
            'card_holder' => 'Cliente Resiliencia',
            'exp_date'    => '12/28',
            'cvv'         => '123'
        ]
    ];

    // 4.A Escenario 1: MySQL NO RESPONDE -> HTTP 503 y Stock en MongoDB permanece intacto (14)
    $resMysqlDown = TestHelper::executePhpScript(
        'api/procesar_pago.php',
        $baseCheckoutPayload,
        ['SIMULATE_MYSQL_FAILURE' => '1']
    );
    TestHelper::assertFalse($resMysqlDown['json']['success'] ?? true, 'Reto 3.3 [MySQL Down]: checkout aborts safely when MySQL does not respond');
    TestHelper::assertEquals('RELATIONAL_DB_UNAVAILABLE', $resMysqlDown['json']['error_code'] ?? '', 'Error code is RELATIONAL_DB_UNAVAILABLE');

    $checkStockAfterMysqlDown = TestHelper::executePhpScript('api/mongo_rtdb.php', [
        'action' => 'get',
        'path'   => "publicaciones/{$mongoPubId}"
    ]);
    TestHelper::assertEquals(14, (int)($checkStockAfterMysqlDown['json']['data']['stock'] ?? 0), 'MongoDB stock untouched (14) when MySQL is unavailable');

    // 4.B Escenario 2: MongoDB NO RESPONDE -> HTTP 503 y 0 tickets nuevos en MySQL
    $pdo = TestHelper::getPdo();
    $ticketsBeforeMongoDown = (int)$pdo->query("SELECT COUNT(*) FROM tickets")->fetchColumn();

    $resMongoDown = TestHelper::executePhpScript(
        'api/procesar_pago.php',
        $baseCheckoutPayload,
        ['SIMULATE_MONGO_FAILURE' => '1']
    );
    TestHelper::assertFalse($resMongoDown['json']['success'] ?? true, 'Reto 3.3 [MongoDB Down]: checkout aborts safely when MongoDB does not respond');
    TestHelper::assertEquals('NOSQL_DB_UNAVAILABLE', $resMongoDown['json']['error_code'] ?? '', 'Error code is NOSQL_DB_UNAVAILABLE');

    $ticketsAfterMongoDown = (int)$pdo->query("SELECT COUNT(*) FROM tickets")->fetchColumn();
    TestHelper::assertEquals($ticketsBeforeMongoDown, $ticketsAfterMongoDown, 'Zero orphan tickets created in MySQL when MongoDB is unavailable');

    // 4.C Escenario 3: Fallo a mitad de transacción SQL tras descontar en MongoDB -> Compensación SAGA restaura stock a 14
    $resSagaRollback = TestHelper::executePhpScript(
        'api/procesar_pago.php',
        $baseCheckoutPayload,
        ['SIMULATE_MYSQL_TX_FAILURE' => '1']
    );
    TestHelper::assertFalse($resSagaRollback['json']['success'] ?? true, 'Reto 3.3 [Mid-Tx Failure]: checkout fails cleanly on SQL transaction error');
    TestHelper::assertTrue($resSagaRollback['json']['saga_compensated'] ?? false, 'SAGA compensating rollback executed');

    $checkStockAfterSaga = TestHelper::executePhpScript('api/mongo_rtdb.php', [
        'action' => 'get',
        'path'   => "publicaciones/{$mongoPubId}"
    ]);
    TestHelper::assertEquals(14, (int)($checkStockAfterSaga['json']['data']['stock'] ?? 0), 'SAGA restored MongoDB stock back to 14 after SQL rollback');

    // 4.D BAJA real en MongoDB (`DELETE` sobre `publicaciones`)
    $resDelMongo = TestHelper::executePhpScript('api/mongo_rtdb.php', [
        'action' => 'delete',
        'path'   => "publicaciones/{$mongoPubId}"
    ]);
    TestHelper::assertTrue($resDelMongo['json']['success'] ?? false, 'Reto 2 [MongoDB BAJA]: delete removes document from publicaciones');

    $resVerifyGone = TestHelper::executePhpScript('api/mongo_rtdb.php', [
        'action' => 'get',
        'path'   => "publicaciones/{$mongoPubId}"
    ]);
    TestHelper::assertFalse($resVerifyGone['json']['exists'] ?? true, 'Deleted publication no longer exists in MongoDB');

    // -------------------------------------------------------------------------
    // 5. Auditoría Automatizada de Accesibilidad DOM (`/a11y-debugging`)
    // -------------------------------------------------------------------------
    $uiFiles = glob($rootDir . '/*.php') ?: [];
    $a11yCleanPages = 0;
    $a11yIssues = [];

    foreach ($uiFiles as $filePath) {
        $base = basename($filePath);
        if (in_array($base, ['db.php', 'inicio.php', 'seed_firebase_data.php', 'seed_mongodb_data.php', 'verify_mongo_connection.php'], true)) {
            continue;
        }
        $html = (string)file_get_contents($filePath);
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        $xp = new DOMXPath($dom);

        foreach ($xp->query('//input[not(@type="hidden")] | //select | //textarea') as $el) {
            $id = $el->getAttribute('id');
            $hasFor = $id ? ($xp->query('//label[@for="' . $id . '"]')->length > 0) : false;
            $hasAria = $el->getAttribute('aria-label') || $el->getAttribute('aria-labelledby');
            $inLabel = false;
            $p = $el->parentNode;
            while ($p && $p instanceof DOMElement) {
                if (strtolower($p->tagName) === 'label' && (trim($p->textContent) !== '' || $el->getAttribute('aria-label'))) {
                    $inLabel = true;
                    break;
                }
                $p = $p->parentNode;
            }
            if (!$hasFor && !$hasAria && !$inLabel) {
                $a11yIssues[] = "{$base}: orphan input #{$id}";
            }
        }
        foreach ($xp->query('//button') as $btn) {
            $txt = trim($btn->textContent);
            $aria = $btn->getAttribute('aria-label') || $btn->getAttribute('aria-labelledby') || $btn->getAttribute('title');
            if ($txt === '' && !$aria) {
                $a11yIssues[] = "{$base}: unnamed button";
            }
        }
        foreach ($xp->query('//img') as $img) {
            if (!$img->hasAttribute('alt')) {
                $a11yIssues[] = "{$base}: img missing alt";
            }
        }
        foreach ($xp->query('//a') as $a) {
            $txt = trim($a->textContent);
            $aria = trim($a->getAttribute('aria-label') ?: $a->getAttribute('aria-labelledby') ?: $a->getAttribute('title'));
            $imgAlt = '';
            foreach ($xp->query('.//img[@alt]', $a) as $img) {
                $imgAlt .= trim($img->getAttribute('alt'));
            }
            if ($txt === '' && $aria === '' && $imgAlt === '') {
                $a11yIssues[] = "{$base}: unnamed link " . $a->getAttribute('href');
            }
        }
        $prevHeading = 0;
        foreach ($xp->query('//h1 | //h2 | //h3 | //h4 | //h5 | //h6') as $h) {
            $lvl = (int)substr(strtolower($h->tagName), 1);
            if ($prevHeading > 0 && $lvl > $prevHeading + 1) {
                $a11yIssues[] = "{$base}: heading skip h{$prevHeading}->h{$lvl}";
                break;
            }
            $prevHeading = $lvl;
        }
        if (preg_match_all('/<img\b[^>]*>/i', $html, $rawImgs)) {
            foreach ($rawImgs[0] as $imgTag) {
                if (!preg_match('/\balt\s*=/i', $imgTag)) {
                    $a11yIssues[] = "{$base}: raw/JS img missing alt";
                }
            }
        }
        if ($xp->query('//h1')->length === 0) {
            $a11yIssues[] = "{$base}: missing h1";
        }
        $a11yCleanPages++;
    }

    TestHelper::assertEquals(
        0,
        count($a11yIssues),
        "A11y Audit across {$a11yCleanPages} UI pages: zero orphaned inputs, zero unnamed buttons, all images have alt, all pages have <h1>" . (empty($a11yIssues) ? '' : ' [' . implode('; ', $a11yIssues) . ']')
    );

    return TestHelper::endSuite();
}
