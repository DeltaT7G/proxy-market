<?php
/**
 * database/db.php - Conexión centralizada PDO MySQL para Proxy Marketplace (Fase 3)
 *
 * Cumple con Reto 1 y Reto 4:
 * - Lee todas las credenciales desde variables de entorno / `.env` mediante `database/config.php`.
 * - Desactiva `PDO::ATTR_EMULATE_PREPARES` para garantizar sentencias parametrizadas reales en el motor SQL.
 * - Soporta conexiones cifradas TLS/SSL hacia proveedores MySQL en la nube (Aiven, TiDB Cloud, Azure, Railway).
 * - Nunca expone contraseñas en mensajes de error ni metadatos de diagnóstico.
 */

require_once __DIR__ . '/env.php';

class Database {
    private static ?PDO $instance = null;
    private static ?array $cachedConfig = null;

    /**
     * Carga la configuración desde database/config.php.
     */
    public static function getConfig(): array {
        if (self::$cachedConfig === null) {
            self::$cachedConfig = require __DIR__ . '/config.php';
        }
        return self::$cachedConfig;
    }

    /**
     * Devuelve metadatos seguros de la cadena de conexión sin exponer contraseñas (Evidencia 4).
     */
    public static function getConnectionMeta(): array {
        $cfg  = self::getConfig();
        $host = $cfg['host'] ?: '(DB_HOST no configurado)';
        $port = $cfg['port'] ?? '3306';
        $db   = $cfg['dbname'] ?? 'ProxyMarket';
        $user = $cfg['user'] ?? 'usr_app_proxy';
        $passMask = ($cfg['pass'] ?? '') !== '' ? '***' : '(vacío/local)';

        return [
            'driver'     => 'pdo_mysql',
            'env'        => $cfg['env'] ?? 'production',
            'host'       => $host,
            'port'       => $port,
            'database'   => $db,
            'user'       => $user,
            'tls_active' => !empty($cfg['ssl_ca']),
            'masked_dsn' => "mysql://{$user}:{$passMask}@{$host}:{$port}/{$db}?charset=" . ($cfg['charset'] ?? 'utf8mb4'),
        ];
    }

    /**
     * Obtiene la instancia activa de PDO hacia MySQL.
     *
     * @return PDO
     * @throws Exception
     */
    public static function getConnection(): PDO {
        if (proxy_env('SIMULATE_MYSQL_FAILURE', '0') === '1') {
            throw new Exception('Fallo simulado: El servidor relacional MySQL no responde (timeout / desconectado).', 2002);
        }

        if (self::$instance !== null) {
            return self::$instance;
        }

        $cfg     = self::getConfig();
        $host    = trim((string)($cfg['host'] ?? ''));
        $port    = trim((string)($cfg['port'] ?? '3306'));
        $dbname  = trim((string)($cfg['dbname'] ?? ''));
        $user    = (string)($cfg['user'] ?? '');
        $pass    = (string)($cfg['pass'] ?? '');
        $charset = (string)($cfg['charset'] ?? 'utf8mb4');

        if ($host === '' || $dbname === '') {
            throw new Exception(
                'Configuración MySQL incompleta: defina DB_HOST, DB_NAME, DB_USER y DB_PASS en las variables de entorno o en el archivo .env.'
            );
        }

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 8,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$charset} COLLATE {$charset}_unicode_ci",
        ];

        // Soporte TLS/SSL para bases de datos MySQL en la nube (Aiven, TiDB Cloud, Azure, PlanetScale)
        if (!empty($cfg['ssl_ca']) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $cfg['ssl_ca'];
            if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = !empty($cfg['ssl_verify']);
            }
        } elseif (filter_var(proxy_env('DB_SSL_REQUIRED', 'false'), FILTER_VALIDATE_BOOLEAN)) {
            if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            }
        }

        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";

        try {
            self::$instance = new PDO($dsn, $user, $pass, $options);

            // Solo en desarrollo local verificamos si las tablas aún no han sido creadas;
            // en producción con usuario de mínimo privilegio (usr_app_proxy) el esquema se carga vía Fase3_ProxyMarket.sql.
            if (!empty($cfg['allow_create_database'])) {
                try {
                    $stmt = self::$instance->query("SHOW TABLES LIKE 'users'");
                    if ($stmt && $stmt->rowCount() === 0) {
                        self::runSchemaSql(self::$instance);
                    }
                } catch (Throwable $ignorePerm) {
                    // Si el usuario tiene permisos mínimos (sin CREATE), continuamos normalmente
                }
            }
        } catch (PDOException $e) {
            $isUnknownDb = ($e->getCode() == 1049) || (strpos($e->getMessage(), 'Unknown database') !== false);

            if ($isUnknownDb && !empty($cfg['allow_create_database'])) {
                try {
                    $serverDsn = "mysql:host={$host};port={$port};charset={$charset}";
                    $serverPdo = new PDO($serverDsn, $user, $pass, $options);
                    $safeDb = preg_replace('/[^a-zA-Z0-9_]/', '', $dbname);
                    $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    self::$instance = new PDO($dsn, $user, $pass, $options);
                    self::runSchemaSql(self::$instance);
                } catch (Exception $initEx) {
                    throw new Exception("Error al inicializar la base de datos '{$dbname}': " . $initEx->getMessage(), (int)$initEx->getCode(), $initEx);
                }
            } else {
                throw new Exception("Error de conexión a la base de datos MySQL: " . $e->getMessage(), (int)$e->getCode(), $e);
            }
        }

        return self::$instance;
    }

    /**
     * Ejecuta sentencias DDL/DML iniciales de database/schema.sql (solo entorno local de desarrollo).
     */
    public static function runSchemaSql(PDO $pdo): void {
        $schemaPath = __DIR__ . '/schema.sql';
        if (!file_exists($schemaPath)) {
            throw new Exception("No se encontró el archivo schema.sql en: {$schemaPath}");
        }

        $sqlContent = file_get_contents($schemaPath);
        if ($sqlContent === false || trim($sqlContent) === '') {
            throw new Exception("El archivo schema.sql está vacío o no se puede leer.");
        }

        $queries = self::splitSqlStatements($sqlContent);
        foreach ($queries as $query) {
            $query = trim($query);
            if ($query === '') {
                continue;
            }
            if (preg_match('/^(CREATE\s+DATABASE|USE\s)/i', $query)) {
                continue;
            }
            $pdo->exec($query);
        }
    }

    private static function splitSqlStatements(string $sql): array {
        $lines = explode("\n", $sql);
        $cleanLines = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if (str_starts_with($trimmed, '--') || (str_starts_with($trimmed, '/*') && str_ends_with($trimmed, '*/'))) {
                continue;
            }
            $cleanLines[] = $line;
        }
        $cleanSql = implode("\n", $cleanLines);
        $statements = explode(';', $cleanSql);
        return array_filter(array_map('trim', $statements));
    }

    public static function getDatabaseName(): string {
        return (string)(self::getConfig()['dbname'] ?? 'ProxyMarket');
    }

    public static function resetConnection(): void {
        self::$instance = null;
        self::$cachedConfig = null;
    }
}
