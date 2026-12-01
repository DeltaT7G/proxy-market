<?php
/**
 * database/config.php - Configuración externa de conexiones (Sin credenciales en código)
 *
 * Cumple con Reto 1.4 y Reto 4.2:
 * - Todas las cadenas de conexión, usuarios y contraseñas se leen desde variables de entorno
 *   del servidor en la nube o desde el archivo local `.env` / `database/config.local.php`
 *   (excluidos del repositorio mediante `.gitignore`).
 * - Ninguna contraseña ni llave secreta está escrita en el código fuente.
 */

require_once __DIR__ . '/env.php';
EnvLoader::load();

// Soporte opcional para archivo local no versionado en hosting compartido sin variables de entorno
$localConfigFile = __DIR__ . '/config.local.php';
if (is_file($localConfigFile)) {
    $localOverrides = require $localConfigFile;
    if (is_array($localOverrides)) {
        return $localOverrides;
    }
}

$httpHost = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
$appEnv   = strtolower((string)proxy_env('APP_ENV', ''));
$dbHost   = (string)proxy_env('DB_HOST', '');

$isLocalEnv = ($appEnv === 'local' || $appEnv === 'development' || $appEnv === 'testing')
    || ($dbHost === '' && (
        PHP_SAPI === 'cli'
        || in_array($httpHost, ['localhost', '127.0.0.1', '::1'], true)
        || str_starts_with($httpHost, 'localhost:')
        || str_starts_with($httpHost, '127.0.0.1:')
    ));

if ($isLocalEnv && $dbHost === '') {
    return [
        'env'                   => 'local',
        'host'                  => '127.0.0.1',
        'port'                  => (string)proxy_env('DB_PORT', '3306'),
        'dbname'                => (string)proxy_env('DB_NAME', 'proxy_marketplace'),
        // En entorno local se recomienda definir DB_USER=usr_app_proxy y DB_PASS en .env
        'user'                  => (string)proxy_env('DB_USER', 'root'),
        'pass'                  => (string)proxy_env('DB_PASS', ''),
        'charset'               => (string)proxy_env('DB_CHARSET', 'utf8mb4'),
        'ssl_ca'                => (string)proxy_env('DB_SSL_CA', ''),
        'ssl_verify'            => filter_var(proxy_env('DB_SSL_VERIFY', 'false'), FILTER_VALIDATE_BOOLEAN),
        'allow_create_database' => filter_var(proxy_env('DB_ALLOW_CREATE', 'true'), FILTER_VALIDATE_BOOLEAN),
    ];
}

// Configuración para Servidor en la Nube (Render, Railway, Azure, AWS, TiDB Cloud, Aiven, etc.)
// Requiere definir DB_HOST, DB_NAME, DB_USER (ej. usr_app_proxy) y DB_PASS en variables de entorno o .env
return [
    'env'                   => $appEnv ?: 'production',
    'host'                  => $dbHost,
    'port'                  => (string)proxy_env('DB_PORT', '3306'),
    'dbname'                => (string)proxy_env('DB_NAME', 'ProxyMarket'),
    'user'                  => (string)proxy_env('DB_USER', 'usr_app_proxy'),
    'pass'                  => (string)proxy_env('DB_PASS', ''),
    'charset'               => (string)proxy_env('DB_CHARSET', 'utf8mb4'),
    'ssl_ca'                => (string)proxy_env('DB_SSL_CA', ''),
    'ssl_verify'            => filter_var(proxy_env('DB_SSL_VERIFY', 'false'), FILTER_VALIDATE_BOOLEAN),
    'allow_create_database' => false,
];
