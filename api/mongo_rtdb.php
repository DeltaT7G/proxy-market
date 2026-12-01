<?php
/**
 * api/mongo_rtdb.php - REST Gateway para Base de Datos No Relacional (MongoDB Atlas / Local)
 *
 * Cumple con Reto 2 y Reto 3.3:
 * - Ejecuta Altas (`push` / `set`), Consultas (`get`), Modificaciones (`update`) y Bajas (`delete` / `set null`)
 *   sobre las colecciones documentales de `ProxyMarket` en MongoDB Atlas.
 * - Ante caída del servidor MongoDB en modo nube o fallo simulado, devuelve HTTP 503 con
 *   `error_code: "NOSQL_DB_UNAVAILABLE"` para manejo controlado en la interfaz.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../database/mongo_db.php';

$mongo = MongoDatabase::getInstance();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        $action = $_GET['action'] ?? '';
        if ($action === 'status') {
            $ping = $mongo->ping();
            $counts = [];
            foreach (MongoDatabase::COLLECTIONS as $col) {
                $map = $mongo->findAllAsMap($col);
                $counts[$col] = is_array($map) ? count($map) : 0;
            }
            $mysqlUsers = $mongo->findAllAsMap('users');
            echo json_encode([
                'success'     => !empty($ping['connected']) || !$mongo->isStrictCloud(),
                'mongodb'     => $ping,
                'collections' => $counts,
                'mysql_users' => is_array($mysqlUsers) ? count($mysqlUsers) : 0
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            exit;
        }

        $path = $_GET['path'] ?? '';
        $data = $mongo->getPath($path);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    $rawBody = file_get_contents('php://input');
    if ((empty($rawBody) || trim($rawBody) === '') && (PHP_SAPI === 'cli' || !isset($_SERVER['HTTP_HOST']))) {
        $rawBody = file_get_contents('php://stdin');
    }
    $payload = json_decode($rawBody, true);
    if (!is_array($payload)) {
        $payload = [];
    }

    $action = strtolower($payload['action'] ?? $_GET['action'] ?? '');
    $path   = $payload['path'] ?? $_GET['path'] ?? '';
    $value  = $payload['value'] ?? null;

    if ($method === 'PUT' || $action === 'set') {
        $ok = $mongo->setPath($path, $value);
        echo json_encode([
            'success' => $ok,
            'path'    => $path,
            'data'    => $value
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'PATCH' || $action === 'update') {
        $ok = is_array($value) ? $mongo->updatePath($path, $value) : $mongo->setPath($path, $value);
        echo json_encode([
            'success' => $ok,
            'path'    => $path,
            'data'    => $value
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'DELETE' || $action === 'delete') {
        $ok = $mongo->setPath($path, null);
        echo json_encode([
            'success' => $ok,
            'deleted' => $ok,
            'path'    => $path
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'push') {
        $newKey = $mongo->pushPath($path, $value);
        echo json_encode([
            'success' => true,
            'key'     => $newKey,
            'name'    => $newKey,
            'path'    => rtrim($path, '/') . '/' . $newKey
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'get') {
        $data = $mongo->getPath($path);
        echo json_encode([
            'success' => true,
            'exists'  => ($data !== null),
            'data'    => $data
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($path !== '') {
        $newKey = $mongo->pushPath($path, $payload);
        echo json_encode(['name' => $newKey, 'key' => $newKey], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error'   => 'Acción o ruta no especificada en api/mongo_rtdb.php'
    ], JSON_UNESCAPED_UNICODE);

} catch (RuntimeException $re) {
    http_response_code($re->getCode() === 503 ? 503 : 500);
    echo json_encode([
        'success'    => false,
        'error_code' => 'NOSQL_DB_UNAVAILABLE',
        'error'      => $re->getMessage(),
        'message'    => $re->getMessage()
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success'    => false,
        'error_code' => 'NOSQL_OPERATION_ERROR',
        'error'      => $e->getMessage(),
        'message'    => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
