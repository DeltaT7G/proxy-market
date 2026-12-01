<?php
/**
 * api/health_status.php - Diagnóstico Seguro de Conexión Dual (MySQL + MongoDB Atlas)
 *
 * Útil para Evidencias 4, 6 y 8 (Reto 3 y Reto 5):
 * - Verifica en tiempo real el estado de la base relacional (MySQL) y de la no relacional (MongoDB).
 * - Muestra las cadenas de conexión ENMASCARADAS (sin contraseñas visibles).
 * - Informa el usuario de BD activo (`CURRENT_USER()`) para demostrar el mínimo privilegio (`usr_app_proxy`).
 * - Expone configuración pública opcional de cliente (sin revelar secretos).
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../database/mongo_db.php';

$mysqlReport = Database::getConnectionMeta();
$mysqlReport['connected'] = false;

try {
    $pdo = Database::getConnection();
    $mysqlReport['connected'] = true;
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $mysqlReport['pdo_driver'] = $driver;

    if ($driver === 'mysql') {
        $mysqlReport['current_user'] = (string)$pdo->query("SELECT CURRENT_USER()")->fetchColumn();
        $mysqlReport['server_version'] = (string)$pdo->query("SELECT VERSION()")->fetchColumn();
    } else {
        $mysqlReport['current_user'] = $mysqlReport['user'];
    }

    $mysqlReport['tables'] = [
        'users'        => (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'tickets'      => (int)$pdo->query("SELECT COUNT(*) FROM tickets")->fetchColumn(),
        'ticket_items' => (int)$pdo->query("SELECT COUNT(*) FROM ticket_items")->fetchColumn(),
    ];
} catch (Throwable $e) {
    $mysqlReport['connected'] = false;
    $mysqlReport['error'] = $e->getMessage();
}

$mongo = MongoDatabase::getInstance();
$mongoReport = $mongo->getConnectionMeta();
$mongoReport['collections'] = [];

try {
    foreach (MongoDatabase::COLLECTIONS as $col) {
        $docs = $mongo->findAllAsMap($col);
        $mongoReport['collections'][$col] = is_array($docs) ? count($docs) : 0;
    }
} catch (Throwable $me) {
    $mongoReport['connected'] = false;
    $mongoReport['error'] = $me->getMessage();
}

$bothHealthy = !empty($mysqlReport['connected']) && (!empty($mongoReport['connected']) || !$mongo->isStrictCloud());
if (!$bothHealthy) {
    http_response_code(503);
}

echo json_encode([
    'success'            => $bothHealthy,
    'timestamp'          => date('c'),
    'architecture'       => 'Hybrid Cloud Architecture (PHP + MySQL 8 + MongoDB Atlas)',
    'relational_mysql'   => $mysqlReport,
    'non_relational_nosql' => $mongoReport,
    'realtime_config'    => [
        'ably_configured' => trim((string)proxy_env('ABLY_API_KEY', '')) !== ''
    ]
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
