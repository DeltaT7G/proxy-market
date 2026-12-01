<?php
/**
 * api/relational_crud.php - CRUD Completo Parametrizado sobre 3 Tablas Relacionadas (Reto 1)
 *
 * Implementa Altas (INSERT), Consultas (SELECT), Modificaciones (UPDATE) y Bajas (DELETE)
 * sobre las tres tablas relacionales vinculadas por claves foráneas:
 *   1. `users`        (Tabla padre de clientes y proveedores)
 *   2. `tickets`      (FK `fk_tickets_user` -> `users.id`)
 *   3. `ticket_items` (FK `fk_items_ticket` -> `tickets.ticket_id` + vínculo lógico con MongoDB)
 *
 * Cumplimiento estricto de Reto 1.2 y Reto 1.3:
 * - Todas las sentencias SQL utilizan consultas preparadas (`PDO::prepare` con `ATTR_EMULATE_PREPARES = false`).
 * - Ningún texto del usuario se concatena jamás dentro de una sentencia SQL.
 * - Respeta claves foráneas, restricciones de integridad y transacciones ACID.
 */

ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    if (!empty(sys_get_temp_dir()) && is_writable(sys_get_temp_dir())) {
        @ini_set('session.save_path', sys_get_temp_dir());
    }
    @session_start();
}

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../database/mongo_db.php';

function sendCrudJson(int $statusCode, array $payload): void {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Conecta a MySQL respetando fallos reales en producción/web y permitiendo el arnés CLI en pruebas.
 */
function resolveRelationalPdo(): PDO {
    if (proxy_env('SIMULATE_MYSQL_FAILURE', '0') === '1') {
        sendCrudJson(503, [
            'success'    => false,
            'error_code' => 'RELATIONAL_DB_UNAVAILABLE',
            'message'    => 'La base de datos relacional (MySQL) no responde en este momento. Operación cancelada de forma segura.'
        ]);
    }

    try {
        return Database::getConnection();
    } catch (Throwable $e) {
        $allowCliFallback = (defined('TEST_RUNNER_ACTIVE') || PHP_SAPI === 'cli')
            && proxy_env('SIMULATE_MYSQL_FAILURE', '0') !== '1'
            && file_exists(__DIR__ . '/../tests/TestHelper.php');

        if ($allowCliFallback) {
            require_once __DIR__ . '/../tests/TestHelper.php';
            return TestHelper::getPdo();
        }

        sendCrudJson(503, [
            'success'    => false,
            'error_code' => 'RELATIONAL_DB_UNAVAILABLE',
            'message'    => 'No fue posible conectar con la base de datos relacional MySQL: ' . $e->getMessage()
        ]);
    }
}

/**
 * Ajusta el stock en MongoDB (`publicaciones`) de forma segura cuando se modifican o eliminan líneas de ticket.
 * $delta > 0 devuelve unidades al inventario; $delta < 0 descuenta unidades adicionales.
 */
function adjustMongoProductStock(string $pubId, int $delta): ?array {
    $cleanId = trim($pubId);
    if ($cleanId === '' || $delta === 0) {
        return null;
    }
    try {
        $mongo = MongoDatabase::getInstance();
        return $mongo->adjustProductStockAtomic($cleanId, $delta);
    } catch (RuntimeException $re) {
        if ($re->getCode() === 409 || str_starts_with($re->getMessage(), 'Stock insuficiente')) {
            throw $re;
        }
        return null;
    } catch (Throwable $ignore) {
        return null;
    }
}

/**
 * Recalcula `subtotal` y `total` del encabezado `tickets` a partir de sus líneas en `ticket_items`.
 */
function recalculateTicketTotals(PDO $pdo, int $ticketId): array {
    $sumStmt = $pdo->prepare("SELECT COALESCE(SUM(subtotal), 0) AS sum_sub, COUNT(*) AS cnt FROM ticket_items WHERE ticket_id = :tid");
    $sumStmt->execute([':tid' => $ticketId]);
    $agg = $sumStmt->fetch(PDO::FETCH_ASSOC);

    $subtotal = round((float)($agg['sum_sub'] ?? 0.0), 2);
    $itemCount = (int)($agg['cnt'] ?? 0);

    $taxStmt = $pdo->prepare("SELECT impuestos FROM tickets WHERE ticket_id = :tid LIMIT 1");
    $taxStmt->execute([':tid' => $ticketId]);
    $taxRow = $taxStmt->fetch(PDO::FETCH_ASSOC);
    $impuestos = round((float)($taxRow['impuestos'] ?? 0.0), 2);
    $total = round($subtotal + $impuestos, 2);

    $updTicket = $pdo->prepare("UPDATE tickets SET subtotal = :subtotal, total = :total WHERE ticket_id = :tid");
    $updTicket->execute([
        ':subtotal' => $subtotal,
        ':total'    => $total,
        ':tid'      => $ticketId
    ]);

    return [
        'subtotal'   => $subtotal,
        'impuestos'  => $impuestos,
        'total'      => $total,
        'item_count' => $itemCount
    ];
}

// Parseo unificado de parámetros (GET, POST, JSON body)
$rawInput = file_get_contents('php://input');
if ((empty($rawInput) || trim($rawInput) === '') && (PHP_SAPI === 'cli' || !isset($_SERVER['HTTP_HOST']))) {
    $rawInput = file_get_contents('php://stdin');
}
$jsonBody = [];
if (!empty($rawInput)) {
    $decoded = json_decode($rawInput, true);
    if (is_array($decoded)) {
        $jsonBody = $decoded;
    }
}

$req = array_merge($_GET, $_POST, $jsonBody);
$action = strtolower(trim((string)($req['action'] ?? '')));

if ($action === '') {
    sendCrudJson(400, [
        'success'    => false,
        'error_code' => 'MISSING_ACTION',
        'message'    => 'Especifique el parámetro action (get_user, update_user, delete_user, create_ticket, get_ticket, update_ticket, delete_ticket, add_ticket_item, get_ticket_items, update_ticket_item, delete_ticket_item).'
    ]);
}

$pdo = resolveRelationalPdo();

// =============================================================================
// TABLA 1: `users` (CONSULTA, MODIFICACIÓN Y BAJA; ALTA EN api/auth.php o create_user)
// =============================================================================

if ($action === 'create_user') {
    $email     = trim((string)($req['email'] ?? ''));
    $password  = (string)($req['password'] ?? '');
    $nombre    = trim((string)($req['nombre'] ?? ''));
    $apellidop = trim((string)($req['apellidop'] ?? '')) ?: null;
    $apellidom = trim((string)($req['apellidom'] ?? '')) ?: null;
    $telefono  = trim((string)($req['telefono'] ?? '')) ?: null;
    $domicilio = trim((string)($req['domicilio'] ?? '')) ?: null;
    $sexo      = in_array($req['sexo'] ?? '', ['H', 'M', 'O'], true) ? $req['sexo'] : null;
    $servicio  = trim((string)($req['servicio'] ?? '')) ?: null;
    $rol       = in_array($req['rol'] ?? '', ['cliente', 'proveedor'], true) ? $req['rol'] : 'cliente';

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendCrudJson(400, ['success' => false, 'error_code' => 'INVALID_EMAIL', 'message' => 'Correo electrónico inválido.']);
    }
    if (strlen($password) < 6) {
        sendCrudJson(400, ['success' => false, 'error_code' => 'WEAK_PASSWORD', 'message' => 'La contraseña debe tener al menos 6 caracteres.']);
    }
    if ($nombre === '') {
        sendCrudJson(400, ['success' => false, 'error_code' => 'MISSING_NAME', 'message' => 'El nombre es obligatorio.']);
    }

    $chk = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
    $chk->execute([':email' => $email]);
    if ($chk->fetch()) {
        sendCrudJson(409, ['success' => false, 'error_code' => 'DUPLICATE_EMAIL', 'message' => 'El correo ya está registrado.']);
    }

    $uid = 'usr_' . bin2hex(random_bytes(10));
    $hash = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $pdo->prepare("
        INSERT INTO users (email, password_hash, nombre, apellidop, apellidom, telefono, domicilio, sexo, servicio, rol, firebase_uid)
        VALUES (:email, :pwd, :nombre, :apellidop, :apellidom, :telefono, :domicilio, :sexo, :servicio, :rol, :uid)
    ");
    $stmt->execute([
        ':email'     => $email,
        ':pwd'       => $hash,
        ':nombre'    => $nombre,
        ':apellidop' => $apellidop,
        ':apellidom' => $apellidom,
        ':telefono'  => $telefono,
        ':domicilio' => $domicilio,
        ':sexo'      => $sexo,
        ':servicio'  => $servicio,
        ':rol'       => $rol,
        ':uid'       => $uid
    ]);
    $newId = (int)$pdo->lastInsertId();

    sendCrudJson(201, [
        'success' => true,
        'message' => 'Usuario creado exitosamente en MySQL.',
        'user_id' => $newId,
        'uid'     => $uid
    ]);
}

if ($action === 'get_user') {
    $userId = isset($req['user_id']) ? (int)$req['user_id'] : (int)($_SESSION['user_id'] ?? 0);
    $uid    = trim((string)($req['uid'] ?? ''));

    if ($userId > 0) {
        $stmt = $pdo->prepare("
            SELECT id, email, nombre, apellidop, apellidom, telefono, domicilio, acerca_de,
                   sexo, servicio, rol, firebase_uid, rating_average, rating_count, fecha_registro, updated_at
            FROM users WHERE id = :id LIMIT 1
        ");
        $stmt->execute([':id' => $userId]);
    } elseif ($uid !== '') {
        $stmt = $pdo->prepare("
            SELECT id, email, nombre, apellidop, apellidom, telefono, domicilio, acerca_de,
                   sexo, servicio, rol, firebase_uid, rating_average, rating_count, fecha_registro, updated_at
            FROM users WHERE firebase_uid = :uid LIMIT 1
        ");
        $stmt->execute([':uid' => $uid]);
    } else {
        sendCrudJson(400, ['success' => false, 'error_code' => 'MISSING_USER_ID', 'message' => 'Especifique user_id o uid.']);
    }

    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        sendCrudJson(404, ['success' => false, 'error_code' => 'USER_NOT_FOUND', 'message' => 'Usuario no encontrado en MySQL.']);
    }

    $tktStmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE user_id = :uid");
    $tktStmt->execute([':uid' => (int)$user['id']]);
    $user['tickets_count'] = (int)$tktStmt->fetchColumn();

    sendCrudJson(200, ['success' => true, 'user' => $user]);
}

if ($action === 'update_user') {
    $userId = isset($req['user_id']) ? (int)$req['user_id'] : (int)($_SESSION['user_id'] ?? 0);
    $uid    = trim((string)($req['uid'] ?? ($_SESSION['firebase_uid'] ?? '')));

    if ($userId <= 0 && $uid !== '') {
        $findStmt = $pdo->prepare("SELECT id FROM users WHERE firebase_uid = :uid LIMIT 1");
        $findStmt->execute([':uid' => $uid]);
        $found = $findStmt->fetch(PDO::FETCH_ASSOC);
        if ($found) {
            $userId = (int)$found['id'];
        }
    }

    if ($userId <= 0) {
        sendCrudJson(400, ['success' => false, 'error_code' => 'MISSING_USER_ID', 'message' => 'No se identificó el usuario a modificar.']);
    }

    // Seguridad de sesión en entorno web: un usuario autenticado solo puede editar su propio perfil (salvo admin)
    if (!empty($_SESSION['user_id']) && ($_SESSION['user_rol'] ?? '') !== 'admin' && (int)$_SESSION['user_id'] !== $userId) {
        sendCrudJson(403, ['success' => false, 'error_code' => 'FORBIDDEN', 'message' => 'No tiene permiso para modificar otro usuario.']);
    }

    $curStmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
    $curStmt->execute([':id' => $userId]);
    $current = $curStmt->fetch(PDO::FETCH_ASSOC);
    if (!$current) {
        sendCrudJson(404, ['success' => false, 'error_code' => 'USER_NOT_FOUND', 'message' => 'El usuario no existe en MySQL.']);
    }

    $nombre    = array_key_exists('nombre', $req) ? trim((string)$req['nombre']) : (string)$current['nombre'];
    $email     = array_key_exists('email', $req) ? trim((string)$req['email']) : (string)$current['email'];
    $apellidop = array_key_exists('apellidop', $req) ? (trim((string)$req['apellidop']) ?: null) : $current['apellidop'];
    $apellidom = array_key_exists('apellidom', $req) ? (trim((string)$req['apellidom']) ?: null) : $current['apellidom'];
    $telefono  = array_key_exists('telefono', $req) ? (trim((string)$req['telefono']) ?: null) : $current['telefono'];
    $domicilio = array_key_exists('domicilio', $req) ? (trim((string)$req['domicilio']) ?: null) : $current['domicilio'];
    $servicio  = array_key_exists('servicio', $req) ? (trim((string)$req['servicio']) ?: null) : $current['servicio'];
    $acercaDe  = array_key_exists('acerca_de', $req) ? (trim((string)$req['acerca_de']) ?: null) : ($current['acerca_de'] ?? null);
    $sexo      = array_key_exists('sexo', $req)
        ? (in_array($req['sexo'], ['H', 'M', 'O'], true) ? $req['sexo'] : null)
        : $current['sexo'];

    if ($nombre === '') {
        sendCrudJson(400, ['success' => false, 'error_code' => 'INVALID_NAME', 'message' => 'El nombre del usuario no puede quedar vacío.']);
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendCrudJson(400, ['success' => false, 'error_code' => 'INVALID_EMAIL', 'message' => 'El correo electrónico proporcionado no es válido.']);
    }

    if (strcasecmp($email, (string)$current['email']) !== 0) {
        $dupStmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND id <> :id LIMIT 1");
        $dupStmt->execute([':email' => $email, ':id' => $userId]);
        if ($dupStmt->fetch()) {
            sendCrudJson(409, ['success' => false, 'error_code' => 'DUPLICATE_EMAIL', 'message' => 'Ese correo electrónico ya pertenece a otra cuenta.']);
        }
    }

    $newPassword = (string)($req['new_password'] ?? '');
    if ($newPassword !== '') {
        if (strlen($newPassword) < 6) {
            sendCrudJson(400, ['success' => false, 'error_code' => 'WEAK_PASSWORD', 'message' => 'La nueva contraseña debe tener mínimo 6 caracteres.']);
        }
        $pwdHash = password_hash($newPassword, PASSWORD_BCRYPT);
        $upd = $pdo->prepare("
            UPDATE users SET
                email = :email,
                password_hash = :pwd,
                nombre = :nombre,
                apellidop = :apellidop,
                apellidom = :apellidom,
                telefono = :telefono,
                domicilio = :domicilio,
                sexo = :sexo,
                servicio = :servicio,
                acerca_de = :acerca_de
            WHERE id = :id
        ");
        $upd->execute([
            ':email'     => $email,
            ':pwd'       => $pwdHash,
            ':nombre'    => $nombre,
            ':apellidop' => $apellidop,
            ':apellidom' => $apellidom,
            ':telefono'  => $telefono,
            ':domicilio' => $domicilio,
            ':sexo'      => $sexo,
            ':servicio'  => $servicio,
            ':acerca_de' => $acercaDe,
            ':id'        => $userId
        ]);
    } else {
        $upd = $pdo->prepare("
            UPDATE users SET
                email = :email,
                nombre = :nombre,
                apellidop = :apellidop,
                apellidom = :apellidom,
                telefono = :telefono,
                domicilio = :domicilio,
                sexo = :sexo,
                servicio = :servicio,
                acerca_de = :acerca_de
            WHERE id = :id
        ");
        $upd->execute([
            ':email'     => $email,
            ':nombre'    => $nombre,
            ':apellidop' => $apellidop,
            ':apellidom' => $apellidom,
            ':telefono'  => $telefono,
            ':domicilio' => $domicilio,
            ':sexo'      => $sexo,
            ':servicio'  => $servicio,
            ':acerca_de' => $acercaDe,
            ':id'        => $userId
        ]);
    }

    if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === $userId) {
        $_SESSION['user_nombre'] = $nombre;
        $_SESSION['user_email']  = $email;
    }

    $freshStmt = $pdo->prepare("
        SELECT id, email, nombre, apellidop, apellidom, telefono, domicilio, acerca_de, sexo, servicio, rol, firebase_uid
        FROM users WHERE id = :id LIMIT 1
    ");
    $freshStmt->execute([':id' => $userId]);
    $updatedUser = $freshStmt->fetch(PDO::FETCH_ASSOC);
    if ($updatedUser) {
        $updatedUser['uid'] = $updatedUser['firebase_uid'] ?: ('usr_mysql_' . $updatedUser['id']);
    }

    sendCrudJson(200, [
        'success' => true,
        'message' => 'Perfil actualizado correctamente en MySQL (`users`).',
        'user'    => $updatedUser
    ]);
}

if ($action === 'delete_user') {
    $userId = isset($req['user_id']) ? (int)$req['user_id'] : (int)($_SESSION['user_id'] ?? 0);
    $uid    = trim((string)($req['uid'] ?? ''));

    if ($userId <= 0 && $uid !== '') {
        $findStmt = $pdo->prepare("SELECT id FROM users WHERE firebase_uid = :uid LIMIT 1");
        $findStmt->execute([':uid' => $uid]);
        $found = $findStmt->fetch(PDO::FETCH_ASSOC);
        if ($found) {
            $userId = (int)$found['id'];
        }
    }

    if ($userId <= 0) {
        sendCrudJson(400, ['success' => false, 'error_code' => 'MISSING_USER_ID', 'message' => 'Especifique el usuario a dar de baja.']);
    }

    if (!empty($_SESSION['user_id']) && ($_SESSION['user_rol'] ?? '') !== 'admin' && (int)$_SESSION['user_id'] !== $userId) {
        sendCrudJson(403, ['success' => false, 'error_code' => 'FORBIDDEN', 'message' => 'No puede eliminar una cuenta ajena.']);
    }

    $curStmt = $pdo->prepare("SELECT id, email, nombre FROM users WHERE id = :id LIMIT 1");
    $curStmt->execute([':id' => $userId]);
    $userRow = $curStmt->fetch(PDO::FETCH_ASSOC);
    if (!$userRow) {
        sendCrudJson(404, ['success' => false, 'error_code' => 'USER_NOT_FOUND', 'message' => 'El usuario no existe en MySQL.']);
    }

    // Verificar integridad referencial con `tickets` (fk_tickets_user)
    $tktStmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE user_id = :uid");
    $tktStmt->execute([':uid' => $userId]);
    $ticketCount = (int)$tktStmt->fetchColumn();
    $confirmCascade = filter_var($req['confirm_cascade'] ?? true, FILTER_VALIDATE_BOOLEAN);

    if ($ticketCount > 0 && !$confirmCascade) {
        sendCrudJson(409, [
            'success'       => false,
            'error_code'    => 'FK_HAS_RELATED_TICKETS',
            'tickets_count' => $ticketCount,
            'message'       => "El usuario tiene {$ticketCount} ticket(s) asociados por clave foránea (fk_tickets_user). Confirme eliminación en cascada."
        ]);
    }

    try {
        $pdo->beginTransaction();

        // Contar líneas hijas que se eliminarán por cascada referencial
        $itemsCountStmt = $pdo->prepare("
            SELECT COUNT(*) FROM ticket_items ti
            INNER JOIN tickets t ON ti.ticket_id = t.ticket_id
            WHERE t.user_id = :uid
        ");
        $itemsCountStmt->execute([':uid' => $userId]);
        $cascadeItems = (int)$itemsCountStmt->fetchColumn();

        // Si la BD tiene ON DELETE RESTRICT en algún esquema previo, eliminamos hijos explícitamente dentro de la transacción
        $delTicketsStmt = $pdo->prepare("DELETE FROM tickets WHERE user_id = :uid");
        $delTicketsStmt->execute([':uid' => $userId]);

        $delUserStmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
        $delUserStmt->execute([':id' => $userId]);

        $pdo->commit();

        if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === $userId) {
            $_SESSION = [];
            @session_destroy();
        }

        sendCrudJson(200, [
            'success'                => true,
            'message'                => 'Cuenta de usuario eliminada en MySQL respetando integridad referencial.',
            'deleted_user_id'        => $userId,
            'cascade_tickets_removed'=> $ticketCount,
            'cascade_items_removed'  => $cascadeItems
        ]);
    } catch (Throwable $txErr) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        sendCrudJson(500, [
            'success'    => false,
            'error_code' => 'DELETE_USER_FAILED',
            'message'    => 'Error al eliminar usuario: ' . $txErr->getMessage()
        ]);
    }
}

// =============================================================================
// TABLA 2: `tickets` (ALTA, CONSULTA, MODIFICACIÓN Y BAJA CON FK A `users`)
// =============================================================================

if ($action === 'create_ticket') {
    $userId = isset($req['user_id']) ? (int)$req['user_id'] : (int)($_SESSION['user_id'] ?? 0);
    $nombre = trim((string)($req['comprador_nombre'] ?? ($_SESSION['user_nombre'] ?? '')));
    $email  = trim((string)($req['comprador_email'] ?? ($_SESSION['user_email'] ?? '')));
    $metodo = trim((string)($req['metodo_pago'] ?? 'tarjeta_simulada'));
    $estado = strtolower(trim((string)($req['estado_pago'] ?? 'completado')));
    $items  = isset($req['items']) && is_array($req['items']) ? $req['items'] : [];

    if ($userId <= 0) {
        sendCrudJson(400, ['success' => false, 'error_code' => 'INVALID_USER_ID', 'message' => 'Se requiere un user_id válido existente en users.']);
    }

    // Verificar clave foránea fk_tickets_user antes de insertar
    $uChk = $pdo->prepare("SELECT id, nombre, email FROM users WHERE id = :id LIMIT 1");
    $uChk->execute([':id' => $userId]);
    $userRow = $uChk->fetch(PDO::FETCH_ASSOC);
    if (!$userRow) {
        sendCrudJson(409, [
            'success'    => false,
            'error_code' => 'FK_USER_NOT_FOUND',
            'message'    => "Violación de clave foránea fk_tickets_user: el usuario #{$userId} no existe en la tabla users."
        ]);
    }

    if ($nombre === '') $nombre = $userRow['nombre'];
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $email = $userRow['email'];
    if (!in_array($estado, ['aprobado', 'completado', 'pendiente', 'rechazado', 'cancelado'], true)) {
        $estado = 'completado';
    }

    $folio = 'PRX-TKT-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(4)));
    $authCode = 'AUTH-' . strtoupper(bin2hex(random_bytes(3)));
    $txnId = 'TXN-' . strtoupper(bin2hex(random_bytes(5)));

    try {
        $pdo->beginTransaction();

        $insTicket = $pdo->prepare("
            INSERT INTO tickets (
                folio, user_id, comprador_nombre, comprador_email,
                subtotal, impuestos, total, moneda, estado_pago,
                metodo_pago, tarjeta_ultimos4, auth_code, transaccion_id
            ) VALUES (
                :folio, :user_id, :nombre, :email,
                0.00, 0.00, 0.00, 'MXN', :estado,
                :metodo, :last4, :auth, :txn
            )
        ");
        $insTicket->execute([
            ':folio'   => $folio,
            ':user_id' => $userId,
            ':nombre'  => $nombre,
            ':email'   => $email,
            ':estado'  => $estado,
            ':metodo'  => $metodo,
            ':last4'   => substr(preg_replace('/\D/', '', (string)($req['tarjeta_ultimos4'] ?? '9010')), -4) ?: '9010',
            ':auth'    => $authCode,
            ':txn'     => $txnId
        ]);
        $ticketId = (int)$pdo->lastInsertId();

        $insItem = $pdo->prepare("
            INSERT INTO ticket_items (ticket_id, item_id_firebase, item_title, item_type, unit_price, quantity, subtotal)
            VALUES (:tid, :item_id, :title, :type, :price, :qty, :sub)
        ");

        foreach ($items as $it) {
            $qty   = max(1, (int)($it['quantity'] ?? $it['cantidad'] ?? 1));
            $price = max(0.0, round((float)($it['unit_price'] ?? $it['precio'] ?? 0.0), 2));
            $type  = (($it['item_type'] ?? $it['tipo'] ?? 'producto') === 'servicio') ? 'servicio' : 'producto';
            if ($type === 'servicio') $qty = 1;
            $sub   = round($price * $qty, 2);

            $insItem->execute([
                ':tid'     => $ticketId,
                ':item_id' => trim((string)($it['item_id_firebase'] ?? $it['id'] ?? 'item_manual')),
                ':title'   => trim((string)($it['item_title'] ?? $it['titulo'] ?? 'Concepto')),
                ':type'    => $type,
                ':price'   => $price,
                ':qty'     => $qty,
                ':sub'     => $sub
            ]);
        }

        $totals = recalculateTicketTotals($pdo, $ticketId);
        $pdo->commit();

        sendCrudJson(201, [
            'success'   => true,
            'message'   => 'Ticket creado en MySQL exitosamente.',
            'ticket_id' => $ticketId,
            'folio'     => $folio,
            'totals'    => $totals
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        sendCrudJson(500, ['success' => false, 'error_code' => 'CREATE_TICKET_FAILED', 'message' => $e->getMessage()]);
    }
}

if ($action === 'get_ticket') {
    $ticketId = isset($req['ticket_id']) ? (int)$req['ticket_id'] : 0;
    $folio    = trim((string)($req['folio'] ?? ''));

    if ($folio !== '') {
        $stmt = $pdo->prepare("SELECT * FROM tickets WHERE folio = :folio LIMIT 1");
        $stmt->execute([':folio' => $folio]);
    } elseif ($ticketId > 0) {
        $stmt = $pdo->prepare("SELECT * FROM tickets WHERE ticket_id = :tid LIMIT 1");
        $stmt->execute([':tid' => $ticketId]);
    } else {
        sendCrudJson(400, ['success' => false, 'error_code' => 'MISSING_TICKET_KEY', 'message' => 'Especifique ticket_id o folio.']);
    }

    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$ticket) {
        sendCrudJson(404, ['success' => false, 'error_code' => 'TICKET_NOT_FOUND', 'message' => 'Ticket no encontrado en MySQL.']);
    }

    $itStmt = $pdo->prepare("SELECT * FROM ticket_items WHERE ticket_id = :tid ORDER BY id ASC");
    $itStmt->execute([':tid' => (int)$ticket['ticket_id']]);
    $ticket['items'] = $itStmt->fetchAll(PDO::FETCH_ASSOC);

    sendCrudJson(200, ['success' => true, 'ticket' => $ticket]);
}

if ($action === 'update_ticket') {
    $ticketId = isset($req['ticket_id']) ? (int)$req['ticket_id'] : 0;
    $folio    = trim((string)($req['folio'] ?? ''));

    if ($ticketId > 0) {
        $curStmt = $pdo->prepare("SELECT * FROM tickets WHERE ticket_id = :tid LIMIT 1");
        $curStmt->execute([':tid' => $ticketId]);
    } elseif ($folio !== '') {
        $curStmt = $pdo->prepare("SELECT * FROM tickets WHERE folio = :folio LIMIT 1");
        $curStmt->execute([':folio' => $folio]);
    } else {
        sendCrudJson(400, ['success' => false, 'error_code' => 'MISSING_TICKET_ID', 'message' => 'Indique ticket_id o folio para actualizar.']);
    }

    $current = $curStmt->fetch(PDO::FETCH_ASSOC);
    if (!$current) {
        sendCrudJson(404, ['success' => false, 'error_code' => 'TICKET_NOT_FOUND', 'message' => 'El ticket no existe en MySQL.']);
    }
    $ticketId = (int)$current['ticket_id'];

    $nombre = array_key_exists('comprador_nombre', $req) ? trim((string)$req['comprador_nombre']) : (string)$current['comprador_nombre'];
    $email  = array_key_exists('comprador_email', $req) ? trim((string)$req['comprador_email']) : (string)$current['comprador_email'];
    $metodo = array_key_exists('metodo_pago', $req) ? trim((string)$req['metodo_pago']) : (string)$current['metodo_pago'];
    $estado = array_key_exists('estado_pago', $req) ? strtolower(trim((string)$req['estado_pago'])) : (string)$current['estado_pago'];

    if ($nombre === '') {
        sendCrudJson(400, ['success' => false, 'error_code' => 'INVALID_BUYER_NAME', 'message' => 'El nombre del comprador es obligatorio.']);
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendCrudJson(400, ['success' => false, 'error_code' => 'INVALID_BUYER_EMAIL', 'message' => 'El correo del comprador no es válido.']);
    }
    $allowedStates = ['aprobado', 'completado', 'pendiente', 'rechazado'];
    if (!in_array($estado, $allowedStates, true)) {
        // Algunos esquemas incluyen 'cancelado'; validamos de forma segura
        if ($estado !== 'cancelado') {
            sendCrudJson(400, ['success' => false, 'error_code' => 'INVALID_STATUS', 'message' => 'Estado de pago no permitido.']);
        }
    }

    try {
        $upd = $pdo->prepare("
            UPDATE tickets SET
                comprador_nombre = :nombre,
                comprador_email  = :email,
                metodo_pago      = :metodo,
                estado_pago      = :estado
            WHERE ticket_id = :tid
        ");
        $upd->execute([
            ':nombre' => $nombre,
            ':email'  => $email,
            ':metodo' => $metodo !== '' ? $metodo : 'tarjeta_simulada',
            ':estado' => $estado,
            ':tid'    => $ticketId
        ]);
    } catch (PDOException $pe) {
        // Si el ENUM local solo admite (aprobado, completado, pendiente, rechazado) y se envió 'cancelado', mapear a 'rechazado'
        if ($estado === 'cancelado') {
            $updFallback = $pdo->prepare("
                UPDATE tickets SET
                    comprador_nombre = :nombre,
                    comprador_email  = :email,
                    metodo_pago      = :metodo,
                    estado_pago      = 'rechazado'
                WHERE ticket_id = :tid
            ");
            $updFallback->execute([
                ':nombre' => $nombre,
                ':email'  => $email,
                ':metodo' => $metodo !== '' ? $metodo : 'tarjeta_simulada',
                ':tid'    => $ticketId
            ]);
        } else {
            throw $pe;
        }
    }

    $fresh = $pdo->prepare("SELECT * FROM tickets WHERE ticket_id = :tid LIMIT 1");
    $fresh->execute([':tid' => $ticketId]);

    sendCrudJson(200, [
        'success' => true,
        'message' => 'Encabezado del ticket actualizado en MySQL (`tickets`).',
        'ticket'  => $fresh->fetch(PDO::FETCH_ASSOC)
    ]);
}

if ($action === 'delete_ticket') {
    $ticketId = isset($req['ticket_id']) ? (int)$req['ticket_id'] : 0;
    $folio    = trim((string)($req['folio'] ?? ''));

    if ($ticketId > 0) {
        $curStmt = $pdo->prepare("SELECT * FROM tickets WHERE ticket_id = :tid LIMIT 1");
        $curStmt->execute([':tid' => $ticketId]);
    } elseif ($folio !== '') {
        $curStmt = $pdo->prepare("SELECT * FROM tickets WHERE folio = :folio LIMIT 1");
        $curStmt->execute([':folio' => $folio]);
    } else {
        sendCrudJson(400, ['success' => false, 'error_code' => 'MISSING_TICKET_ID', 'message' => 'Especifique ticket_id o folio para eliminar.']);
    }

    $ticket = $curStmt->fetch(PDO::FETCH_ASSOC);
    if (!$ticket) {
        sendCrudJson(404, ['success' => false, 'error_code' => 'TICKET_NOT_FOUND', 'message' => 'El ticket ya no existe en MySQL.']);
    }
    $ticketId = (int)$ticket['ticket_id'];

    $itemsStmt = $pdo->prepare("SELECT * FROM ticket_items WHERE ticket_id = :tid");
    $itemsStmt->execute([':tid' => $ticketId]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

    try {
        $pdo->beginTransaction();

        // Al eliminar el registro padre en `tickets`, la restricción `fk_items_ticket` (ON DELETE CASCADE)
        // elimina automáticamente todas las filas hijas en `ticket_items`.
        $delStmt = $pdo->prepare("DELETE FROM tickets WHERE ticket_id = :tid");
        $delStmt->execute([':tid' => $ticketId]);

        $pdo->commit();

        // Devolver stock en MongoDB para mantener consistencia híbrida
        $restoredMongo = [];
        $restoreStock = filter_var($req['restore_stock'] ?? true, FILTER_VALIDATE_BOOLEAN);
        if ($restoreStock) {
            foreach ($items as $it) {
                if (($it['item_type'] ?? '') === 'producto') {
                    $adj = adjustMongoProductStock((string)$it['item_id_firebase'], (int)$it['quantity']);
                    if ($adj !== null) {
                        $restoredMongo[] = $adj;
                    }
                }
            }
        }

        sendCrudJson(200, [
            'success'               => true,
            'message'               => 'Ticket eliminado en MySQL (`tickets`) junto con sus conceptos (`ON DELETE CASCADE` en `ticket_items`).',
            'deleted_ticket_id'     => $ticketId,
            'deleted_folio'         => $ticket['folio'],
            'deleted_items_cascade' => count($items),
            'mongodb_stock_restored'=> $restoredMongo
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        sendCrudJson(500, ['success' => false, 'error_code' => 'DELETE_TICKET_FAILED', 'message' => $e->getMessage()]);
    }
}

// =============================================================================
// TABLA 3: `ticket_items` (ALTA, CONSULTA, MODIFICACIÓN Y BAJA CON FK A `tickets`)
// =============================================================================

if ($action === 'get_ticket_items') {
    $ticketId = isset($req['ticket_id']) ? (int)$req['ticket_id'] : 0;
    if ($ticketId <= 0) {
        sendCrudJson(400, ['success' => false, 'error_code' => 'MISSING_TICKET_ID', 'message' => 'Se requiere ticket_id.']);
    }

    $stmt = $pdo->prepare("SELECT * FROM ticket_items WHERE ticket_id = :tid ORDER BY id ASC");
    $stmt->execute([':tid' => $ticketId]);
    sendCrudJson(200, [
        'success' => true,
        'items'   => $stmt->fetchAll(PDO::FETCH_ASSOC)
    ]);
}

if ($action === 'add_ticket_item') {
    $ticketId = isset($req['ticket_id']) ? (int)$req['ticket_id'] : 0;
    $pubId    = trim((string)($req['item_id_firebase'] ?? $req['pub_id'] ?? ''));
    $title    = trim((string)($req['item_title'] ?? ''));
    $type     = (($req['item_type'] ?? 'producto') === 'servicio') ? 'servicio' : 'producto';
    $price    = isset($req['unit_price']) ? round((float)$req['unit_price'], 2) : -1.0;
    $qty      = max(1, (int)($req['quantity'] ?? 1));

    if ($ticketId <= 0) {
        sendCrudJson(400, ['success' => false, 'error_code' => 'MISSING_TICKET_ID', 'message' => 'Se requiere ticket_id válido.']);
    }

    // Verificar clave foránea fk_items_ticket hacia `tickets`
    $tChk = $pdo->prepare("SELECT ticket_id, folio FROM tickets WHERE ticket_id = :tid LIMIT 1");
    $tChk->execute([':tid' => $ticketId]);
    $parentTicket = $tChk->fetch(PDO::FETCH_ASSOC);
    if (!$parentTicket) {
        sendCrudJson(409, [
            'success'    => false,
            'error_code' => 'FK_TICKET_NOT_FOUND',
            'message'    => "Violación de clave foránea fk_items_ticket: el ticket #{$ticketId} no existe en MySQL."
        ]);
    }

    // Si se indicó un documento de MongoDB `publicaciones`, sincronizar datos reales y stock
    $mongoSync = null;
    if ($pubId !== '') {
        try {
            $mongo = MongoDatabase::getInstance();
            $pubDoc = $mongo->findById('publicaciones', $pubId);
            if (is_array($pubDoc)) {
                if ($title === '') $title = (string)($pubDoc['titulo'] ?? 'Concepto Proxy');
                if ($price < 0) $price = round((float)($pubDoc['precio'] ?? 0.0), 2);
                $type = (strtolower((string)($pubDoc['tipo'] ?? $type)) === 'servicio') ? 'servicio' : 'producto';
            }
        } catch (Throwable $ignore) {}
    } else {
        $pubId = 'item_custom_' . bin2hex(random_bytes(4));
    }

    if ($title === '' || $price < 0) {
        sendCrudJson(400, ['success' => false, 'error_code' => 'INVALID_ITEM_DATA', 'message' => 'Especifique título y precio unitario válido (>= 0).']);
    }
    if ($type === 'servicio') {
        $qty = 1;
    }
    $lineSubtotal = round($price * $qty, 2);

    try {
        if ($type === 'producto' && filter_var($req['sync_stock'] ?? true, FILTER_VALIDATE_BOOLEAN)) {
            $mongoSync = adjustMongoProductStock($pubId, -$qty);
        }

        $pdo->beginTransaction();

        $ins = $pdo->prepare("
            INSERT INTO ticket_items (ticket_id, item_id_firebase, item_title, item_type, unit_price, quantity, subtotal)
            VALUES (:tid, :pub_id, :title, :type, :price, :qty, :sub)
        ");
        $ins->execute([
            ':tid'    => $ticketId,
            ':pub_id' => $pubId,
            ':title'  => $title,
            ':type'   => $type,
            ':price'  => $price,
            ':qty'    => $qty,
            ':sub'    => $lineSubtotal
        ]);
        $newItemId = (int)$pdo->lastInsertId();

        $totals = recalculateTicketTotals($pdo, $ticketId);
        $pdo->commit();

        sendCrudJson(201, [
            'success'    => true,
            'message'    => 'Concepto agregado en MySQL (`ticket_items`) y total del ticket recalculado.',
            'item_id'    => $newItemId,
            'totals'     => $totals,
            'mongo_sync' => $mongoSync
        ]);
    } catch (RuntimeException $stockEx) {
        sendCrudJson(409, ['success' => false, 'error_code' => 'INSUFFICIENT_STOCK', 'message' => $stockEx->getMessage()]);
    } catch (Throwable $txErr) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($mongoSync !== null) {
            adjustMongoProductStock($pubId, $qty);
        }
        sendCrudJson(500, ['success' => false, 'error_code' => 'ADD_ITEM_FAILED', 'message' => $txErr->getMessage()]);
    }
}

if ($action === 'update_ticket_item') {
    $itemId   = isset($req['item_id']) ? (int)$req['item_id'] : (isset($req['id']) ? (int)$req['id'] : 0);
    $ticketId = isset($req['ticket_id']) ? (int)$req['ticket_id'] : 0;

    if ($itemId <= 0) {
        sendCrudJson(400, ['success' => false, 'error_code' => 'MISSING_ITEM_ID', 'message' => 'Especifique item_id de ticket_items.']);
    }

    $curStmt = $pdo->prepare("SELECT * FROM ticket_items WHERE id = :id LIMIT 1");
    $curStmt->execute([':id' => $itemId]);
    $current = $curStmt->fetch(PDO::FETCH_ASSOC);
    if (!$current) {
        sendCrudJson(404, ['success' => false, 'error_code' => 'ITEM_NOT_FOUND', 'message' => 'El concepto no existe en ticket_items.']);
    }
    if ($ticketId > 0 && (int)$current['ticket_id'] !== $ticketId) {
        sendCrudJson(409, ['success' => false, 'error_code' => 'TICKET_MISMATCH', 'message' => 'El concepto no pertenece al ticket indicado.']);
    }
    $ticketId = (int)$current['ticket_id'];

    $newTitle = array_key_exists('item_title', $req) ? trim((string)$req['item_title']) : (string)$current['item_title'];
    $newPrice = array_key_exists('unit_price', $req) ? round((float)$req['unit_price'], 2) : (float)$current['unit_price'];
    $newQty   = array_key_exists('quantity', $req) ? (int)$req['quantity'] : (int)$current['quantity'];

    if ($newTitle === '') {
        sendCrudJson(400, ['success' => false, 'error_code' => 'INVALID_TITLE', 'message' => 'El nombre del concepto no puede estar vacío.']);
    }
    if ($newQty < 1) {
        sendCrudJson(400, ['success' => false, 'error_code' => 'INVALID_QUANTITY', 'message' => 'La cantidad debe ser mayor o igual a 1.']);
    }
    if ($newPrice < 0) {
        sendCrudJson(400, ['success' => false, 'error_code' => 'INVALID_PRICE', 'message' => 'El precio unitario no puede ser negativo.']);
    }
    if ($current['item_type'] === 'servicio') {
        $newQty = 1;
    }

    $oldQty = (int)$current['quantity'];
    $qtyDiff = $newQty - $oldQty; // >0 consume más stock; <0 devuelve stock
    $newSubtotal = round($newPrice * $newQty, 2);
    $mongoSync = null;

    try {
        if ($current['item_type'] === 'producto' && $qtyDiff !== 0 && filter_var($req['sync_stock'] ?? true, FILTER_VALIDATE_BOOLEAN)) {
            $mongoSync = adjustMongoProductStock((string)$current['item_id_firebase'], -$qtyDiff);
        }

        $pdo->beginTransaction();

        $upd = $pdo->prepare("
            UPDATE ticket_items SET
                item_title = :title,
                unit_price = :price,
                quantity   = :qty,
                subtotal   = :sub
            WHERE id = :id AND ticket_id = :tid
        ");
        $upd->execute([
            ':title' => $newTitle,
            ':price' => $newPrice,
            ':qty'   => $newQty,
            ':sub'   => $newSubtotal,
            ':id'    => $itemId,
            ':tid'   => $ticketId
        ]);

        $totals = recalculateTicketTotals($pdo, $ticketId);
        $pdo->commit();

        sendCrudJson(200, [
            'success'    => true,
            'message'    => 'Concepto modificado en MySQL (`ticket_items`) y encabezado `tickets` actualizado.',
            'item'       => [
                'id'         => $itemId,
                'ticket_id'  => $ticketId,
                'item_title' => $newTitle,
                'unit_price' => $newPrice,
                'quantity'   => $newQty,
                'subtotal'   => $newSubtotal
            ],
            'totals'     => $totals,
            'mongo_sync' => $mongoSync
        ]);
    } catch (RuntimeException $stockEx) {
        sendCrudJson(409, ['success' => false, 'error_code' => 'INSUFFICIENT_STOCK', 'message' => $stockEx->getMessage()]);
    } catch (Throwable $txErr) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($mongoSync !== null && $qtyDiff !== 0) {
            adjustMongoProductStock((string)$current['item_id_firebase'], $qtyDiff);
        }
        sendCrudJson(500, ['success' => false, 'error_code' => 'UPDATE_ITEM_FAILED', 'message' => $txErr->getMessage()]);
    }
}

if ($action === 'delete_ticket_item') {
    $itemId   = isset($req['item_id']) ? (int)$req['item_id'] : (isset($req['id']) ? (int)$req['id'] : 0);
    $ticketId = isset($req['ticket_id']) ? (int)$req['ticket_id'] : 0;

    if ($itemId <= 0) {
        sendCrudJson(400, ['success' => false, 'error_code' => 'MISSING_ITEM_ID', 'message' => 'Especifique item_id a eliminar.']);
    }

    $curStmt = $pdo->prepare("SELECT * FROM ticket_items WHERE id = :id LIMIT 1");
    $curStmt->execute([':id' => $itemId]);
    $current = $curStmt->fetch(PDO::FETCH_ASSOC);
    if (!$current) {
        sendCrudJson(404, ['success' => false, 'error_code' => 'ITEM_NOT_FOUND', 'message' => 'El concepto ya no existe en ticket_items.']);
    }
    $ticketId = (int)$current['ticket_id'];

    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM ticket_items WHERE ticket_id = :tid");
    $cntStmt->execute([':tid' => $ticketId]);
    $siblingCount = (int)$cntStmt->fetchColumn();
    $allowEmpty = filter_var($req['allow_empty_ticket'] ?? false, FILTER_VALIDATE_BOOLEAN);

    if ($siblingCount <= 1 && !$allowEmpty) {
        sendCrudJson(409, [
            'success'    => false,
            'error_code' => 'LAST_TICKET_ITEM',
            'message'    => 'Este es el único concepto del ticket. Para anular la orden completa, utilice "Eliminar Ticket" (o confirme allow_empty_ticket).'
        ]);
    }

    try {
        $pdo->beginTransaction();

        $del = $pdo->prepare("DELETE FROM ticket_items WHERE id = :id AND ticket_id = :tid");
        $del->execute([':id' => $itemId, ':tid' => $ticketId]);

        $totals = recalculateTicketTotals($pdo, $ticketId);
        $pdo->commit();

        $mongoSync = null;
        if (($current['item_type'] ?? '') === 'producto' && filter_var($req['restore_stock'] ?? true, FILTER_VALIDATE_BOOLEAN)) {
            $mongoSync = adjustMongoProductStock((string)$current['item_id_firebase'], (int)$current['quantity']);
        }

        sendCrudJson(200, [
            'success'         => true,
            'message'         => 'Concepto eliminado de MySQL (`ticket_items`) y total del ticket actualizado.',
            'deleted_item_id' => $itemId,
            'ticket_id'       => $ticketId,
            'totals'          => $totals,
            'mongo_sync'      => $mongoSync
        ]);
    } catch (Throwable $txErr) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        sendCrudJson(500, ['success' => false, 'error_code' => 'DELETE_ITEM_FAILED', 'message' => $txErr->getMessage()]);
    }
}

sendCrudJson(400, [
    'success'    => false,
    'error_code' => 'UNKNOWN_ACTION',
    'message'    => "Acción '{$action}' no reconocida en api/relational_crud.php."
]);
