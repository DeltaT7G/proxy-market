<?php
/**
 * TestHelper.php - Test Automation & Assertion Framework for Proxy Marketplace
 *
 * Provides:
 * - Assertion library with clean ANSI CLI color output.
 * - Test suite lifecycle management and statistical reporting.
 * - Firebase RTDB REST API client wrappers.
 * - Centralized MySQL PDO connection helper.
 * - Robust PHP subprocess executor for testing REST APIs via CLI.
 * - Test fixture and probe generators.
 */

if (!defined('TEST_RUNNER_ACTIVE')) {
    define('TEST_RUNNER_ACTIVE', true);
}

class TestHelper {
    // ANSI Color Escape Codes
    public const COLOR_RESET   = "\033[0m";
    public const COLOR_BOLD    = "\033[1m";
    public const COLOR_DIM     = "\033[2m";
    public const COLOR_RED     = "\033[31m";
    public const COLOR_GREEN   = "\033[32m";
    public const COLOR_YELLOW  = "\033[33m";
    public const COLOR_BLUE    = "\033[34m";
    public const COLOR_MAGENTA = "\033[35m";
    public const COLOR_CYAN    = "\033[36m";
    public const COLOR_WHITE   = "\033[37m";
    public const COLOR_BG_RED  = "\033[41m";
    public const COLOR_BG_GRN  = "\033[42m";

    // Global Statistics
    private static int $totalAssertions = 0;
    private static int $passedAssertions = 0;
    private static int $failedAssertions = 0;
    private static array $failures = [];
    private static float $globalStartTime = 0.0;

    // Current Suite Tracking
    private static string $currentSuite = 'Default Suite';
    private static float $suiteStartTime = 0.0;
    private static int $suiteTotal = 0;
    private static int $suitePassed = 0;
    private static int $suiteFailed = 0;

    // All Suites History
    private static array $suiteHistory = [];

    // Firebase Base URL
    public const FIREBASE_BASE_URL = 'https://proxy-8f384-default-rtdb.firebaseio.com';

    /**
     * Determine if output terminal supports ANSI color formatting.
     */
    public static function supportsColor(): bool {
        if (DIRECTORY_SEPARATOR === '\\') {
            return (function_exists('sapi_windows_vt100_support') && @sapi_windows_vt100_support(STDOUT))
                || false !== getenv('ANSICON')
                || 'ON' === getenv('ConEmuANSI')
                || 'xterm' === getenv('TERM');
        }
        return function_exists('posix_isatty') && @posix_isatty(STDOUT);
    }

    /**
     * Colorize a string if ANSI is supported.
     */
    public static function color(string $text, string $colorCode): string {
        return $colorCode . $text . self::COLOR_RESET;
    }

    /**
     * Start the global testing timer.
     */
    public static function init(): void {
        if (self::$globalStartTime === 0.0) {
            self::$globalStartTime = microtime(true);
        }
    }

    /**
     * Start a new test suite.
     */
    public static function startSuite(string $suiteName, string $description = ''): void {
        self::init();
        self::$currentSuite = $suiteName;
        self::$suiteStartTime = microtime(true);
        self::$suiteTotal = 0;
        self::$suitePassed = 0;
        self::$suiteFailed = 0;

        echo "\n" . self::color("================================================================================", self::COLOR_CYAN) . "\n";
        echo self::color("  SUITE: {$suiteName}", self::COLOR_BOLD . self::COLOR_WHITE) . "\n";
        if (!empty($description)) {
            echo self::color("  {$description}", self::COLOR_DIM) . "\n";
        }
        echo self::color("================================================================================", self::COLOR_CYAN) . "\n\n";
    }

    /**
     * End the current test suite and record its summary.
     */
    public static function endSuite(): array {
        $duration = microtime(true) - self::$suiteStartTime;
        $suiteData = [
            'name'     => self::$currentSuite,
            'total'    => self::$suiteTotal,
            'passed'   => self::$suitePassed,
            'failed'   => self::$suiteFailed,
            'duration' => $duration,
            'status'   => (self::$suiteFailed === 0) ? 'PASSED' : 'FAILED'
        ];

        self::$suiteHistory[] = $suiteData;

        $statusColor = ($selfFailed = self::$suiteFailed === 0) ? self::COLOR_GREEN : self::COLOR_RED;
        $statusText  = $selfFailed ? "✔ SUITE PASSED" : "✖ SUITE FAILED";

        echo "\n" . self::color("  [{$statusText}]", self::COLOR_BOLD . $statusColor);
        echo " {$suiteData['name']} — {$suiteData['passed']}/{$suiteData['total']} passed in " . number_format($duration, 3) . "s\n\n";

        return $suiteData;
    }

    /**
     * Assert a condition evaluates to true.
     */
    public static function assertCondition(bool $condition, string $description, ?string $failureDetail = null): bool {
        self::$totalAssertions++;
        self::$suiteTotal++;

        if ($condition) {
            self::$passedAssertions++;
            self::$suitePassed++;
            echo "  " . self::color("✔ PASS", self::COLOR_BOLD . self::COLOR_GREEN) . " " . $description . "\n";
            return true;
        } else {
            self::$failedAssertions++;
            self::$suiteFailed++;
            $errorMsg = "  " . self::color("✖ FAIL", self::COLOR_BOLD . self::COLOR_RED) . " " . $description;
            if ($failureDetail !== null) {
                $errorMsg .= "\n    " . self::color("Detail: {$failureDetail}", self::COLOR_YELLOW);
            }
            echo $errorMsg . "\n";

            self::$failures[] = [
                'suite'       => self::$currentSuite,
                'description' => $description,
                'detail'      => $failureDetail
            ];
            return false;
        }
    }

    /**
     * Assert equality between expected and actual values.
     */
    public static function assertEquals($expected, $actual, string $description): bool {
        $pass = ($expected === $actual);
        $detail = null;
        if (!$pass) {
            $detail = "Expected: " . var_export($expected, true) . ", got: " . var_export($actual, true);
        }
        return self::assertCondition($pass, $description, $detail);
    }

    /**
     * Assert value is strictly true.
     */
    public static function assertTrue($actual, string $description): bool {
        return self::assertEquals(true, $actual, $description);
    }

    /**
     * Assert value is strictly false.
     */
    public static function assertFalse($actual, string $description): bool {
        return self::assertEquals(false, $actual, $description);
    }

    /**
     * Assert value is not null.
     */
    public static function assertNotNull($actual, string $description): bool {
        $pass = ($actual !== null);
        $detail = $pass ? null : "Expected non-null value, got null";
        return self::assertCondition($pass, $description, $detail);
    }

    /**
     * Assert array contains a specified key.
     */
    public static function assertArrayHasKey($key, array $array, string $description): bool {
        $pass = array_key_exists($key, $array);
        $detail = $pass ? null : "Key '{$key}' does not exist in array [" . implode(', ', array_keys($array)) . "]";
        return self::assertCondition($pass, $description, $detail);
    }

    /**
     * Assert a string contains a substring.
     */
    public static function assertStringContains(string $needle, string $haystack, string $description): bool {
        $pass = str_contains($haystack, $needle);
        $detail = $pass ? null : "Substring '{$needle}' was not found in: '" . substr($haystack, 0, 100) . "...'";
        return self::assertCondition($pass, $description, $detail);
    }

    /**
     * Assert a number is greater than or equal to an expected minimum.
     */
    public static function assertGreaterThanOrEqual($expectedMin, $actual, string $description): bool {
        $pass = ($actual >= $expectedMin);
        $detail = $pass ? null : "Expected >= {$expectedMin}, got {$actual}";
        return self::assertCondition($pass, $description, $detail);
    }

    // -------------------------------------------------------------------------
    // DATABASE HELPER (MySQL / MariaDB via db.php)
    // -------------------------------------------------------------------------
    // DATABASE HELPER (MySQL / MariaDB with SQLite Fallback)
    // -------------------------------------------------------------------------

    private static ?PDO $sqlitePdo = null;

    /**
     * Get active PDO connection from db.php with transparent SQLite fallback on socket errors.
     */
    public static function getPdo(): PDO {
        try {
            $dbFile = dirname(__DIR__) . '/db.php';
            if (file_exists($dbFile)) {
                require_once $dbFile;
                return Database::getConnection();
            }
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            $isSocketError = str_contains($msg, '2002')
                || str_contains($msg, '10013')
                || str_contains($msg, 'WSAEACCES')
                || str_contains(strtolower($msg), 'socket')
                || str_contains(strtolower($msg), 'permisos de acceso');

            if ($isSocketError) {
                return self::getSqliteFallbackPdo();
            }
            throw $e;
        }

        return self::getSqliteFallbackPdo();
    }

    /**
     * Internal SQLite PDO provider for resilient execution in socket-restricted environments.
     */
    public static function getSqliteFallbackPdo(): PDO {
        if (self::$sqlitePdo !== null) {
            return self::$sqlitePdo;
        }

        $sqlitePath = getenv('PROXY_SQLITE_FILE');
        if (empty($sqlitePath)) {
            $sqlitePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'proxy_marketplace_resilience.sqlite';
        }

        $dsn = (getenv('PROXY_SQLITE_MEMORY') === '1') ? 'sqlite::memory:' : ('sqlite:' . str_replace('\\', '/', $sqlitePath));

        self::$sqlitePdo = new PDO($dsn, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false
        ]);

        self::$sqlitePdo->exec("PRAGMA foreign_keys = ON;");

        if (method_exists(self::$sqlitePdo, 'sqliteCreateFunction')) {
            self::$sqlitePdo->sqliteCreateFunction('NOW', fn() => date('Y-m-d H:i:s'));
            self::$sqlitePdo->sqliteCreateFunction('DATABASE', fn() => 'proxy_marketplace');
        }

        self::initSqliteSchema(self::$sqlitePdo);

        return self::$sqlitePdo;
    }

    /**
     * Initialize DDL schema and seed data in SQLite database matching schema.sql
     */
    public static function initSqliteSchema(PDO $pdo): void {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                nombre TEXT NOT NULL,
                apellidop TEXT DEFAULT NULL,
                apellidom TEXT DEFAULT NULL,
                telefono TEXT DEFAULT NULL,
                domicilio TEXT DEFAULT NULL,
                sexo TEXT DEFAULT NULL,
                servicio TEXT DEFAULT NULL,
                rol TEXT NOT NULL DEFAULT 'cliente',
                firebase_uid TEXT DEFAULT NULL UNIQUE,
                fecha_registro TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS tickets (
                ticket_id INTEGER PRIMARY KEY AUTOINCREMENT,
                folio TEXT NOT NULL UNIQUE,
                user_id INTEGER NOT NULL,
                comprador_nombre TEXT NOT NULL,
                comprador_email TEXT NOT NULL,
                subtotal REAL NOT NULL DEFAULT 0.00,
                impuestos REAL NOT NULL DEFAULT 0.00,
                total REAL NOT NULL DEFAULT 0.00,
                moneda TEXT NOT NULL DEFAULT 'MXN',
                estado_pago TEXT NOT NULL DEFAULT 'completado',
                metodo_pago TEXT NOT NULL DEFAULT 'tarjeta_simulada',
                tarjeta_ultimos4 TEXT DEFAULT NULL,
                auth_code TEXT DEFAULT NULL,
                transaccion_id TEXT DEFAULT NULL,
                fecha TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE
            );

            CREATE TABLE IF NOT EXISTS ticket_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ticket_id INTEGER NOT NULL,
                item_id_firebase TEXT NOT NULL,
                item_title TEXT NOT NULL,
                item_type TEXT NOT NULL,
                unit_price REAL NOT NULL,
                quantity INTEGER NOT NULL DEFAULT 1,
                subtotal REAL NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (ticket_id) REFERENCES tickets (ticket_id) ON DELETE CASCADE ON UPDATE CASCADE
            );

            CREATE INDEX IF NOT EXISTS idx_users_rol ON users (rol);
            CREATE INDEX IF NOT EXISTS idx_users_firebase_uid ON users (firebase_uid);
            CREATE INDEX IF NOT EXISTS idx_tickets_fecha ON tickets (fecha);
            CREATE INDEX IF NOT EXISTS idx_tickets_estado ON tickets (estado_pago);
            CREATE INDEX IF NOT EXISTS idx_items_firebase ON ticket_items (item_id_firebase);
            CREATE INDEX IF NOT EXISTS idx_items_type ON ticket_items (item_type);
        ");

        // Seed users if table is empty
        $userCount = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        if ($userCount === 0) {
            $pdo->exec("
                INSERT OR IGNORE INTO users (id, email, password_hash, nombre, apellidop, apellidom, telefono, domicilio, sexo, servicio, rol, firebase_uid, fecha_registro)
                VALUES
                (1, 'cliente.demo@proxy.test', '\$2y\$10\$ESIrLBqKvCQY.X9F0/Qy1.vJhvVBRuweMVNr43xpSYNz59lL0fmV.', 'Carlos', 'Gómez', 'Martínez', '3312345678', 'Av. Juárez 450, Guadalajara', 'H', NULL, 'cliente', 'fb_demo_cliente_001', CURRENT_TIMESTAMP),
                (2, 'proveedor.demo@proxy.test', '\$2y\$10\$ESIrLBqKvCQY.X9F0/Qy1.vJhvVBRuweMVNr43xpSYNz59lL0fmV.', 'Ana Sofía', 'López', 'Ramos', '3398765432', 'Calle Hidalgo 120, Zapopan', 'M', 'Carpintería Fina', 'proveedor', 'fb_demo_proveedor_002', CURRENT_TIMESTAMP);
            ");
        }

        // Seed reference tickets if table is empty
        $ticketCount = (int)$pdo->query("SELECT COUNT(*) FROM tickets")->fetchColumn();
        if ($ticketCount === 0) {
            $pdo->exec("
                INSERT OR IGNORE INTO tickets (ticket_id, folio, user_id, comprador_nombre, comprador_email, subtotal, impuestos, total, moneda, estado_pago, metodo_pago, tarjeta_ultimos4, auth_code, transaccion_id, fecha)
                VALUES
                (1001, 'PRX-TKT-20261103-0001', 1, 'Carlos Gómez Martínez', 'cliente.demo@proxy.test', 1399.00, 0.00, 1399.00, 'MXN', 'completado', 'tarjeta_simulada', '9010', 'AUTH-849201', 'SIM-TXN-984321', CURRENT_TIMESTAMP);

                INSERT OR IGNORE INTO ticket_items (id, ticket_id, item_id_firebase, item_title, item_type, unit_price, quantity, subtotal, created_at)
                VALUES
                (1, 1001, 'prod_demo_herramienta_01', 'Kit Taladro Percutor 20V', 'producto', 899.00, 1, 899.00, CURRENT_TIMESTAMP),
                (2, 1001, 'serv_demo_instalacion_02', 'Servicio de Armado de Muebles', 'servicio', 500.00, 1, 500.00, CURRENT_TIMESTAMP);
            ");
        }
    }

    // -------------------------------------------------------------------------
    // FIREBASE RTDB REST CLIENT & IN-MEMORY FALLBACK STORE
    // -------------------------------------------------------------------------

    public static function getFirebaseStorePath(): string {
        $path = getenv('PROXY_FIREBASE_STORE');
        if (empty($path)) {
            $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'proxy_firebase_mock_store.json';
        }
        return $path;
    }

    public static function getInitialFirebaseStoreData(): array {
        return [
            'publicaciones' => [
                '-OoTaWWlIZtmQbeuaBCg' => [
                    'titulo'            => 'Taladro Inalámbrico 20V Profesional',
                    'tipo'              => 'producto',
                    'stock'             => 15,
                    'disponible'        => true,
                    'precio'            => 899.50,
                    'tipoTrabajo'       => 'Herramientas',
                    'descripcion'       => 'Taladro percutor atornillador inalámbrico de 20V con 2 baterías de litio.',
                    'horario'           => 'Lunes a Sábado 9:00 - 18:00',
                    'imagen'            => 'https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&fit=crop&w=800&q=80',
                    'uidProveedor'      => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
                    'status'            => 'active',
                    'visitas'           => 58,
                    'fechaCreacion'     => '2026-04-12T07:50:22.000Z'
                ],
                '-OoTbXXlJAmkQceuaFDh' => [
                    'titulo'            => 'Instalación Eléctrica Residencial Certificada',
                    'tipo'              => 'servicio',
                    'stock'             => 1,
                    'disponible'        => true,
                    'precio'            => 450.00,
                    'tipoTrabajo'       => 'Electricidad',
                    'descripcion'       => 'Servicio integral de diagnóstico y balanceo de fases.',
                    'horario'           => 'Lunes a Viernes 8:00 - 17:00',
                    'imagen'            => 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?auto=format&fit=crop&w=800&q=80',
                    'uidProveedor'      => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
                    'status'            => 'active',
                    'visitas'           => 34,
                    'fechaCreacion'     => '2026-04-13T10:00:00.000Z'
                ],
                '-OoTcYYlKAmkQdeuaGHi' => [
                    'titulo'            => 'Kit de Destornilladores de Precisión 32 en 1',
                    'tipo'              => 'producto',
                    'stock'             => 25,
                    'disponible'        => true,
                    'precio'            => 280.00,
                    'tipoTrabajo'       => 'Herramientas',
                    'descripcion'       => 'Juego de puntas imantadas de acero S2.',
                    'horario'           => 'Lunes a Sábado 9:00 - 19:00',
                    'imagen'            => 'https://images.unsplash.com/photo-1581783898377-1c85bf937427?auto=format&fit=crop&w=800&q=80',
                    'uidProveedor'      => 'bKM3Y7h3iUdURpS70iMSzfI7uUO2',
                    'status'            => 'active',
                    'visitas'           => 21,
                    'fechaCreacion'     => '2026-04-14T11:20:00.000Z'
                ]
            ]
        ];
    }

    public static function loadFirebaseStore(): array {
        $file = self::getFirebaseStorePath();
        if (file_exists($file)) {
            $raw = @file_get_contents($file);
            if ($raw !== false && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && isset($decoded['publicaciones'])) {
                    return $decoded;
                }
            }
        }
        $initial = self::getInitialFirebaseStoreData();
        self::saveFirebaseStore($initial);
        return $initial;
    }

    public static function saveFirebaseStore(array $data): void {
        $file = self::getFirebaseStorePath();
        @file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    }

    private static function handleMockFirebaseRequest(string $path, string $method = 'GET', ?array $data = null): array {
        $clean = trim($path, '/');
        $clean = preg_replace('/\.json$/', '', $clean);
        $segments = explode('/', $clean);
        $root = $segments[0] ?? '';

        $store = self::loadFirebaseStore();
        $method = strtoupper($method);

        if ($root === 'publicaciones') {
            if (count($segments) === 1) {
                // /publicaciones
                if ($method === 'GET') {
                    $pubs = $store['publicaciones'] ?? [];
                    return [
                        'http_code' => 200,
                        'response'  => json_encode($pubs),
                        'data'      => $pubs,
                        'error'     => ''
                    ];
                } elseif ($method === 'PUT') {
                    $store['publicaciones'] = $data ?? [];
                    self::saveFirebaseStore($store);
                    return [
                        'http_code' => 200,
                        'response'  => json_encode($data),
                        'data'      => $data,
                        'error'     => ''
                    ];
                }
            } elseif (count($segments) === 2) {
                $id = $segments[1];
                if ($method === 'GET') {
                    $item = $store['publicaciones'][$id] ?? null;
                    return [
                        'http_code' => 200,
                        'response'  => json_encode($item),
                        'data'      => $item,
                        'error'     => ''
                    ];
                } elseif ($method === 'PUT') {
                    $store['publicaciones'][$id] = $data ?? [];
                    self::saveFirebaseStore($store);
                    return [
                        'http_code' => 200,
                        'response'  => json_encode($data),
                        'data'      => $data,
                        'error'     => ''
                    ];
                } elseif ($method === 'PATCH') {
                    $current = $store['publicaciones'][$id] ?? [];
                    $updated = array_merge($current, $data ?? []);
                    $store['publicaciones'][$id] = $updated;
                    self::saveFirebaseStore($store);
                    return [
                        'http_code' => 200,
                        'response'  => json_encode($updated),
                        'data'      => $updated,
                        'error'     => ''
                    ];
                } elseif ($method === 'DELETE') {
                    unset($store['publicaciones'][$id]);
                    self::saveFirebaseStore($store);
                    return [
                        'http_code' => 200,
                        'response'  => 'null',
                        'data'      => null,
                        'error'     => ''
                    ];
                }
            }
        }

        // Generic mock response
        if ($method === 'GET') {
            return ['http_code' => 200, 'response' => 'null', 'data' => null, 'error' => ''];
        }
        return ['http_code' => 200, 'response' => json_encode($data), 'data' => $data, 'error' => ''];
    }

    /**
     * Perform request against local MongoDB (ProxyMarket) replacing Firebase RTDB.
     */
    private static function firebaseRequest(string $path, string $method = 'GET', ?array $data = null): array {
        require_once __DIR__ . '/../database/mongo_db.php';
        $mongo = MongoDatabase::getInstance();
        $method = strtoupper($method);

        if ($method === 'GET') {
            $resData = $mongo->getPath($path);
            if ($resData === null) {
                // Ensure initial store seed is loaded if publicaciones is empty
                $clean = trim(preg_replace('/\.json$/', '', $path), '/');
                if (str_starts_with($clean, 'publicaciones')) {
                    $initial = self::getInitialFirebaseStoreData();
                    foreach ($initial['publicaciones'] as $pubId => $pubDoc) {
                        $mongo->replaceById('publicaciones', (string)$pubId, $pubDoc);
                    }
                    $resData = $mongo->getPath($path);
                }
            }
            return [
                'http_code' => 200,
                'response'  => json_encode($resData, JSON_UNESCAPED_UNICODE),
                'data'      => $resData,
                'error'     => ''
            ];
        }

        if ($method === 'PUT') {
            $mongo->setPath($path, $data);
            return [
                'http_code' => 200,
                'response'  => json_encode($data, JSON_UNESCAPED_UNICODE),
                'data'      => $data,
                'error'     => ''
            ];
        }

        if ($method === 'PATCH') {
            if (is_array($data)) {
                $mongo->updatePath($path, $data);
            } else {
                $mongo->setPath($path, $data);
            }
            $updated = $mongo->getPath($path);
            return [
                'http_code' => 200,
                'response'  => json_encode($updated, JSON_UNESCAPED_UNICODE),
                'data'      => $updated,
                'error'     => ''
            ];
        }

        if ($method === 'DELETE') {
            $mongo->setPath($path, null);
            return [
                'http_code' => 200,
                'response'  => 'null',
                'data'      => null,
                'error'     => ''
            ];
        }

        return [
            'http_code' => 200,
            'response'  => json_encode($data),
            'data'      => $data,
            'error'     => ''
        ];
    }

    /**
     * GET data from Firebase RTDB.
     */
    public static function getFirebase(string $path): ?array {
        $res = self::firebaseRequest($path, 'GET');
        return is_array($res['data']) ? $res['data'] : ($res['data'] === null ? null : ['value' => $res['data']]);
    }

    /**
     * PATCH data into Firebase RTDB.
     */
    public static function patchFirebase(string $path, array $data): bool {
        $res = self::firebaseRequest($path, 'PATCH', $data);
        return ($res['http_code'] >= 200 && $res['http_code'] < 300);
    }

    /**
     * PUT data into Firebase RTDB.
     */
    public static function putFirebase(string $path, array $data): bool {
        $res = self::firebaseRequest($path, 'PUT', $data);
        return ($res['http_code'] >= 200 && $res['http_code'] < 300);
    }

    /**
     * DELETE node from Firebase RTDB.
     */
    public static function deleteFirebase(string $path): bool {
        $res = self::firebaseRequest($path, 'DELETE');
        return ($res['http_code'] >= 200 && $res['http_code'] < 300);
    }

    // -------------------------------------------------------------------------
    // SUBPROCESS PHP SCRIPT EXECUTOR (for api/procesar_pago.php and other APIs)
    // -------------------------------------------------------------------------

    /**
     * Execute a PHP script in an isolated subprocess with simulated environment & payload.
     *
     * @param string $scriptRelativePath e.g. 'api/procesar_pago.php'
     * @param array $payload JSON payload delivered via stdin
     * @param array $extraEnv Extra environment variables (e.g. REQUEST_METHOD => 'POST')
     * @return array ['stdout', 'stderr', 'exitCode', 'json', 'http_code']
     */
    public static function executePhpScript(
        string $scriptRelativePath,
        array $payload = [],
        array $extraEnv = []
    ): array {
        $rootDir = dirname(__DIR__);
        $phpBinary = 'C:\\xampp\\php\\php.exe';
        if (!file_exists($phpBinary)) {
            $phpBinary = 'php';
        }

        // Clean env array of non-scalar values for Windows proc_open compatibility
        $cleanEnv = [];
        foreach ($_SERVER as $k => $v) {
            if (is_string($v) || is_numeric($v)) {
                $cleanEnv[$k] = (string)$v;
            }
        }

        $defaultEnv = [
            'REQUEST_METHOD'       => 'POST',
            'CONTENT_TYPE'         => 'application/json',
            'SERVER_NAME'          => 'localhost',
            'SERVER_PORT'          => '80',
            'HTTP_HOST'            => 'localhost',
            'PROXY_SQLITE_FILE'    => sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'proxy_marketplace_resilience.sqlite',
            'PROXY_FIREBASE_STORE' => sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'proxy_firebase_mock_store.json'
        ];

        $env = array_merge($cleanEnv, $defaultEnv, $extraEnv);

        $descriptors = [
            0 => ['pipe', 'r'], // stdin
            1 => ['pipe', 'w'], // stdout
            2 => ['pipe', 'w'], // stderr
        ];

        $command = "\"{$phpBinary}\" \"{$scriptRelativePath}\"";

        $process = proc_open($command, $descriptors, $pipes, $rootDir, $env);

        if (!is_resource($process)) {
            return [
                'error'     => 'Failed to spawn process',
                'stdout'    => '',
                'stderr'    => 'Process creation failed',
                'exitCode'  => -1,
                'json'      => null,
                'http_code' => 500
            ];
        }

        // Write payload to stdin
        if (!empty($payload)) {
            fwrite($pipes[0], json_encode($payload, JSON_UNESCAPED_UNICODE));
        }
        fclose($pipes[0]);

        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);
        $decodedJson = null;

        $jsonStart = strpos($stdout, '{');
        if ($jsonStart !== false) {
            $jsonEnd = strrpos($stdout, '}');
            if ($jsonEnd !== false && $jsonEnd >= $jsonStart) {
                $rawJson = substr($stdout, $jsonStart, $jsonEnd - $jsonStart + 1);
                $decodedJson = json_decode($rawJson, true);
            }
        }
        if (!is_array($decodedJson)) {
            $decodedJson = json_decode($stdout, true);
        }

        return [
            'stdout'    => $stdout,
            'stderr'    => $stderr,
            'exitCode'  => $exitCode,
            'json'      => is_array($decodedJson) ? $decodedJson : null
        ];
    }

    // -------------------------------------------------------------------------
    // TEST FIXTURE GENERATORS
    // -------------------------------------------------------------------------

    public static function generateUniqueId(string $prefix = 'test_'): string {
        return $prefix . substr(bin2hex(random_bytes(6)), 0, 10);
    }

    public static function generateEmail(string $prefix = 'user'): string {
        return $prefix . '_' . substr(bin2hex(random_bytes(4)), 0, 8) . '@proxy-test.local';
    }

    public static function generateFolio(): string {
        return 'PRX-TKT-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(6)));
    }

    // -------------------------------------------------------------------------
    // REPORTING & SUMMARY PRINTER
    // -------------------------------------------------------------------------

    public static function getAllStats(): array {
        return [
            'total_assertions'  => self::$totalAssertions,
            'passed_assertions' => self::$passedAssertions,
            'failed_assertions' => self::$failedAssertions,
            'duration'          => microtime(true) - self::$globalStartTime,
            'suites'            => self::$suiteHistory,
            'failures'          => self::$failures
        ];
    }

    public static function printSummaryTable(): int {
        $stats = self::getAllStats();
        $allPassed = ($stats['failed_assertions'] === 0 && $stats['total_assertions'] > 0);

        echo "\n" . self::color("================================================================================", self::COLOR_BOLD . self::COLOR_WHITE) . "\n";
        echo self::color("                    PROXY MARKETPLACE - TEST SUITE SUMMARY                     ", self::COLOR_BOLD . self::COLOR_WHITE) . "\n";
        echo self::color("================================================================================", self::COLOR_BOLD . self::COLOR_WHITE) . "\n";

        printf("  %-42s | %-7s | %-6s | %-6s | %-10s\n", "SUITE NAME", "TOTAL", "PASS", "FAIL", "DURATION");
        echo "  " . str_repeat("-", 76) . "\n";

        foreach ($stats['suites'] as $s) {
            $statusBadge = ($s['failed'] === 0)
                ? self::color("✔ PASS", self::COLOR_BOLD . self::COLOR_GREEN)
                : self::color("✖ FAIL", self::COLOR_BOLD . self::COLOR_RED);

            $durStr = number_format($s['duration'], 3) . "s";
            printf("  %-42s | %-7d | %-6d | %-6d | %-10s %s\n",
                substr($s['name'], 0, 42),
                $s['total'],
                $s['passed'],
                $s['failed'],
                $durStr,
                $statusBadge
            );
        }

        echo "  " . str_repeat("-", 76) . "\n";
        printf("  %-42s | %-7d | %-6d | %-6d | %-10s\n",
            "TOTAL ASSERTIONS",
            $stats['total_assertions'],
            $stats['passed_assertions'],
            $stats['failed_assertions'],
            number_format($stats['duration'], 3) . "s"
        );
        echo self::color("================================================================================", self::COLOR_BOLD . self::COLOR_WHITE) . "\n\n";

        if ($allPassed) {
            echo self::color("  ╔══════════════════════════════════════════════════════════════════════════╗\n", self::COLOR_BOLD . self::COLOR_GREEN);
            echo self::color("  ║              ALL TEST SUITES PASSED CLEANLY (EXIT CODE 0)                ║\n", self::COLOR_BOLD . self::COLOR_GREEN);
            echo self::color("  ╚══════════════════════════════════════════════════════════════════════════╝\n\n", self::COLOR_BOLD . self::COLOR_GREEN);
            return 0;
        } else {
            echo self::color("  ╔══════════════════════════════════════════════════════════════════════════╗\n", self::COLOR_BOLD . self::COLOR_RED);
            echo self::color("  ║             ONE OR MORE TESTS FAILED (EXIT CODE 1)                       ║\n", self::COLOR_BOLD . self::COLOR_RED);
            echo self::color("  ╚══════════════════════════════════════════════════════════════════════════╝\n\n", self::COLOR_BOLD . self::COLOR_RED);

            if (!empty($stats['failures'])) {
                echo self::color("  FAILURES DETAIL:\n", self::COLOR_BOLD . self::COLOR_YELLOW);
                foreach ($stats['failures'] as $idx => $f) {
                    echo "  " . ($idx + 1) . ") [" . $f['suite'] . "] " . $f['description'] . "\n";
                    if (!empty($f['detail'])) {
                        echo "     " . $f['detail'] . "\n";
                    }
                }
                echo "\n";
            }
            return 1;
        }
    }
}
