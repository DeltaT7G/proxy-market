<?php
/**
 * database/mongo_db.php - Conector Híbrido MongoDB Atlas (Nube SRV/TLS) y MongoDB Local
 *
 * Cumple con Reto 2, Reto 3 y Reto 4:
 * 1. Conecta de forma nativa a **MongoDB Atlas en la nube** (`mongodb+srv://...` con TLS y
 *    autenticación SCRAM-SHA-256) mediante la extensión oficial `ext-mongodb` (`MongoDB\Driver\Manager`),
 *    leyendo `MONGO_URI` y `MONGO_DB` desde variables de entorno o `.env` sin contraseñas en código.
 * 2. Incluye respaldo por protocolo binario `OP_MSG` para `mongod` local si `ext-mongodb` no estuviera activa.
 * 3. Cuando opera en modo nube (`MONGO_URI` remoto o `MONGO_STRICT_CLOUD=1`) o ante fallo simulado
 *    (`SIMULATE_MONGO_FAILURE=1`), propaga cualquier caída de MongoDB de forma explícita para que la
 *    aplicación aplique control de errores y compensación SAGA (Reto 3.3).
 * 4. Normaliza documentos de `publicaciones` bidireccionalmente para compatibilidad total entre los
 *    scripts de Fase 2/Fase 3 (`mongosh` con `$jsonSchema`, `atributos_especificos`, `ubicacion_cobertura`)
 *    y las pantallas PHP/JS de la aplicación.
 */

require_once __DIR__ . '/env.php';

class BsonCodec {
    public static function encode(array $doc): string {
        $body = '';
        foreach ($doc as $key => $value) {
            $body .= self::encodeElement((string)$key, $value);
        }
        $body .= "\x00";
        return pack('V', strlen($body) + 4) . $body;
    }

    private static function isSequentialArray(array $arr): bool {
        if ($arr === []) return true;
        return array_keys($arr) === range(0, count($arr) - 1);
    }

    private static function encodeElement(string $name, $value): string {
        $cname = $name . "\x00";
        if ($value === null) return "\x0A" . $cname;
        if (is_bool($value)) return "\x08" . $cname . ($value ? "\x01" : "\x00");
        if (is_int($value)) {
            if ($value >= -2147483648 && $value <= 2147483647) {
                return "\x10" . $cname . pack('l', $value);
            }
            return "\x12" . $cname . pack('q', $value);
        }
        if (is_float($value)) return "\x01" . $cname . pack('e', $value);
        if (is_string($value)) {
            return "\x02" . $cname . pack('V', strlen($value) + 1) . $value . "\x00";
        }
        if (is_array($value)) {
            if (self::isSequentialArray($value)) {
                $indexed = [];
                foreach ($value as $idx => $item) {
                    $indexed[(string)$idx] = $item;
                }
                return "\x04" . $cname . self::encode($indexed);
            }
            return "\x03" . $cname . self::encode($value);
        }
        if (is_object($value)) {
            return "\x03" . $cname . self::encode((array)$value);
        }
        $strVal = (string)$value;
        return "\x02" . $cname . pack('V', strlen($strVal) + 1) . $strVal . "\x00";
    }

    public static function decode(string $bson, int &$offset = 0): array {
        $startOffset = $offset;
        if ($offset + 4 > strlen($bson)) return [];
        $docLen = unpack('Vlen', substr($bson, $offset, 4))['len'];
        $endOffset = $startOffset + $docLen;
        $offset += 4;

        $result = [];
        while ($offset < $endOffset - 1) {
            $type = ord($bson[$offset]);
            $offset++;
            if ($type === 0) break;
            $nullPos = strpos($bson, "\x00", $offset);
            if ($nullPos === false) break;
            $name = substr($bson, $offset, $nullPos - $offset);
            $offset = $nullPos + 1;
            $result[$name] = self::decodeValue($type, $bson, $offset);
        }
        $offset = $endOffset;
        return $result;
    }

    private static function decodeValue(int $type, string $bson, int &$offset) {
        switch ($type) {
            case 0x01:
                $val = unpack('eval', substr($bson, $offset, 8))['val'];
                $offset += 8;
                return $val;
            case 0x02:
            case 0x0D:
            case 0x0E:
                $len = unpack('Vlen', substr($bson, $offset, 4))['len'];
                $offset += 4;
                $str = substr($bson, $offset, $len - 1);
                $offset += $len;
                return $str;
            case 0x03:
                return self::decode($bson, $offset);
            case 0x04:
                return array_values(self::decode($bson, $offset));
            case 0x05:
                $len = unpack('Vlen', substr($bson, $offset, 4))['len'];
                $offset += 5;
                $bin = substr($bson, $offset, $len);
                $offset += $len;
                return bin2hex($bin);
            case 0x06:
            case 0x0A:
            case 0x7F:
            case 0xFF:
                return null;
            case 0x07:
                $hex = bin2hex(substr($bson, $offset, 12));
                $offset += 12;
                return $hex;
            case 0x08:
                $bool = (ord($bson[$offset]) !== 0);
                $offset += 1;
                return $bool;
            case 0x09:
                $ms = unpack('qval', substr($bson, $offset, 8))['val'];
                $offset += 8;
                return gmdate('Y-m-d\TH:i:s\Z', (int)floor($ms / 1000));
            case 0x10:
                $val = unpack('lval', substr($bson, $offset, 4))['val'];
                $offset += 4;
                return $val;
            case 0x11:
            case 0x12:
                $val = unpack('qval', substr($bson, $offset, 8))['val'];
                $offset += 8;
                return $val;
            case 0x13:
                $offset += 16;
                return 0.0;
            default:
                return null;
        }
    }
}

class MongoDatabase {
    public const DEFAULT_HOST = '127.0.0.1';
    public const DEFAULT_PORT = 27017;
    public const DEFAULT_DB   = 'ProxyMarket';

    public const COLLECTIONS = [
        'chats',
        'chats_usuarios',
        'favorites',
        'historial',
        'notificaciones',
        'publicaciones',
        'ratings',
        'solicitudes'
    ];

    public const ALLOWED_CATEGORIAS_SCHEMA = [
        'Herramientas',
        'Electricidad',
        'Mantenimiento',
        'Tecnología',
        'Seguridad',
        'Plomería',
        'Carpintería'
    ];

    private static ?self $instance = null;
    private static bool $mysqlSchemaChecked = false;

    private string $uri;
    private string $host;
    private int $port;
    private string $dbName;
    private bool $isRemoteUri = false;
    private bool $strictCloud = false;
    private bool $useExtDriver = false;
    private $extManager = null;
    private ?bool $extConnected = null;
    private ?string $lastError = null;

    private $socket = null;
    private int $requestId = 1;
    private bool $usingFallbackStore = false;

    private function __construct(string $host = self::DEFAULT_HOST, int $port = self::DEFAULT_PORT, string $dbName = self::DEFAULT_DB) {
        EnvLoader::load();

        $envUri  = trim((string)(proxy_env('MONGO_URI', '') ?: proxy_env('MONGODB_URI', '')));
        $envHost = trim((string)proxy_env('MONGO_HOST', $host));
        $envPort = (int)proxy_env('MONGO_PORT', (string)$port);
        $envDb   = trim((string)proxy_env('MONGO_DB', ''));
        $envUser = trim((string)proxy_env('MONGO_USER', ''));
        $envPass = (string)proxy_env('MONGO_PASS', '');

        $this->host = $envHost ?: self::DEFAULT_HOST;
        $this->port = $envPort > 0 ? $envPort : self::DEFAULT_PORT;

        if ($envUri !== '') {
            $this->uri = $envUri;
            if ($envDb !== '') {
                $this->dbName = $envDb;
            } elseif (preg_match('#^mongodb(?:\+srv)?://[^/]+/([^?]+)#i', $envUri, $m) && trim($m[1]) !== '') {
                $this->dbName = trim($m[1]);
            } else {
                $this->dbName = $dbName;
            }
        } else {
            $this->dbName = $envDb !== '' ? $envDb : $dbName;
            if ($envUser !== '') {
                $authPart = rawurlencode($envUser) . ':' . rawurlencode($envPass) . '@';
                $this->uri = "mongodb://{$authPart}{$this->host}:{$this->port}/{$this->dbName}?authSource=admin";
            } else {
                $this->uri = "mongodb://{$this->host}:{$this->port}/{$this->dbName}";
            }
        }

        $this->isRemoteUri = !preg_match('#^mongodb://(127\.0\.0\.1|localhost|\[::1\])(?::\d+)?(/|$|\?)#i', $this->uri);

        $strictEnv = proxy_env('MONGO_STRICT_CLOUD', null);
        if (proxy_env('SIMULATE_MONGO_FAILURE', '0') === '1') {
            $this->strictCloud = true;
        } elseif ($strictEnv !== null && $strictEnv !== '') {
            $this->strictCloud = filter_var($strictEnv, FILTER_VALIDATE_BOOLEAN);
        } else {
            $this->strictCloud = $this->isRemoteUri;
        }

        $this->useExtDriver = extension_loaded('mongodb') && class_exists('MongoDB\\Driver\\Manager');
    }

    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function resetInstance(): void {
        self::$instance = null;
    }

    public function getDatabaseName(): string {
        return $this->dbName;
    }

    public function isStrictCloud(): bool {
        return $this->strictCloud;
    }

    public function getLastError(): ?string {
        return $this->lastError;
    }

    public function isUsingFallbackStore(): bool {
        return $this->usingFallbackStore;
    }

    /**
     * Metadatos seguros de conexión sin contraseñas visibles (Evidencia 4 y diagnóstico).
     */
    public function getConnectionMeta(): array {
        $ping = $this->ping();
        return [
            'driver'         => $this->useExtDriver ? 'ext-mongodb (MongoDB\\Driver\\Manager)' : 'pure-php-wire-protocol',
            'masked_uri'     => EnvLoader::maskUri($this->uri),
            'database'       => $this->dbName,
            'is_cloud_atlas' => str_starts_with(strtolower($this->uri), 'mongodb+srv://') || $this->isRemoteUri,
            'strict_cloud'   => $this->strictCloud,
            'connected'      => (bool)($ping['connected'] ?? false),
            'mode'           => $ping['mode'] ?? 'unknown',
            'last_error'     => $this->lastError,
        ];
    }

    /**
     * Verifica disponibilidad real o respaldo permitido. En modo nube estricto lanza excepción si MongoDB cae.
     */
    public function ensureAvailableOrThrow(): void {
        if (proxy_env('SIMULATE_MONGO_FAILURE', '0') === '1') {
            $this->lastError = 'Fallo simulado: El clúster no relacional MongoDB no responde (timeout / desconectado).';
            $this->usingFallbackStore = false;
            throw new RuntimeException($this->lastError, 503);
        }

        if ($this->strictCloud) {
            $ping = $this->ping();
            if (empty($ping['connected'])) {
                throw new RuntimeException(
                    'Error de conexión con MongoDB en la nube: ' . ($this->lastError ?: 'Servidor no disponible'),
                    503
                );
            }
        }
    }

    // =========================================================================
    // CAPA 1: EXTENSIÓN OFICIAL PHP MONGODB (SOPORTA MONGODB ATLAS SRV + TLS)
    // =========================================================================

    private function ensureExtConnected(): bool {
        if (proxy_env('SIMULATE_MONGO_FAILURE', '0') === '1') {
            $this->lastError = 'Fallo simulado: El clúster no relacional MongoDB no responde.';
            $this->extConnected = false;
            $this->usingFallbackStore = !$this->strictCloud;
            return false;
        }

        if (!$this->useExtDriver) {
            return false;
        }

        if ($this->extConnected !== null) {
            return $this->extConnected;
        }

        try {
            $uriOptions = [
                'connectTimeoutMS'         => 3500,
                'serverSelectionTimeoutMS' => 3500,
                'socketTimeoutMS'          => 8000,
            ];
            $managerClass = 'MongoDB\\Driver\\Manager';
            $cmdClass     = 'MongoDB\\Driver\\Command';
            $this->extManager = new $managerClass($this->uri, $uriOptions);
            $cursor = $this->extManager->executeCommand($this->dbName, new $cmdClass(['ping' => 1]));
            $arr = $cursor->toArray();
            $first = !empty($arr) ? self::bsonToPhp($arr[0]) : [];
            if (!empty($first['ok'])) {
                $this->extConnected = true;
                $this->usingFallbackStore = false;
                $this->lastError = null;
                return true;
            }
        } catch (Throwable $e) {
            $this->lastError = $e->getMessage();
            $this->extConnected = false;
            $this->extManager = null;
            $this->usingFallbackStore = !$this->strictCloud;
        }

        return false;
    }

    private static function bsonToPhp($val) {
        if ($val === null || is_scalar($val)) {
            return $val;
        }
        if (is_object($val)) {
            $cls = get_class($val);
            if ($cls === 'MongoDB\\BSON\\ObjectId') {
                return (string)$val;
            }
            if ($cls === 'MongoDB\\BSON\\UTCDateTime') {
                return $val->toDateTime()->format('Y-m-d\TH:i:s.v\Z');
            }
            if ($cls === 'MongoDB\\BSON\\Decimal128') {
                return (float)(string)$val;
            }
            $vars = get_object_vars($val);
            $out = [];
            foreach ($vars as $k => $v) {
                $out[$k] = self::bsonToPhp($v);
            }
            return $out;
        }
        if (is_array($val)) {
            $out = [];
            foreach ($val as $k => $v) {
                $out[$k] = self::bsonToPhp($v);
            }
            return $out;
        }
        return $val;
    }

    /**
     * Construye el filtro de búsqueda por identificador soportando `_id` string,
     * `ObjectId` hexadecimal de 24 caracteres y `codigo_publicacion` de Fase 2.
     */
    private function buildIdFilter(string $collection, string $id): array {
        $or = [['_id' => $id]];
        if ($collection === 'publicaciones') {
            $or[] = ['codigo_publicacion' => $id];
        }
        if ($this->useExtDriver && preg_match('/^[a-f0-9]{24}$/i', $id) && class_exists('MongoDB\\BSON\\ObjectId')) {
            $oidClass = 'MongoDB\\BSON\\ObjectId';
            $or[] = ['_id' => new $oidClass($id)];
        }
        return count($or) === 1 ? $or[0] : ['$or' => $or];
    }

    // =========================================================================
    // NORMALIZACIÓN SEMÁNTICA DE `publicaciones` (COMPATIBILIDAD FASE 2 <-> APP)
    // =========================================================================

    public static function normalizePublicacionRead(string $id, array $doc): array {
        $tipo = strtolower((string)($doc['tipo'] ?? (isset($doc['stock']) ? 'producto' : 'servicio')));
        if (!in_array($tipo, ['producto', 'servicio'], true)) {
            $tipo = 'producto';
        }
        $doc['tipo'] = $tipo;
        $doc['codigo_publicacion'] = (string)($doc['codigo_publicacion'] ?? $id);

        if (empty($doc['tipoTrabajo']) && !empty($doc['categoria'])) {
            $doc['tipoTrabajo'] = $doc['categoria'];
        } elseif (empty($doc['categoria']) && !empty($doc['tipoTrabajo'])) {
            $doc['categoria'] = $doc['tipoTrabajo'];
        }

        if (empty($doc['horario']) && !empty($doc['horario_atencion'])) {
            $doc['horario'] = $doc['horario_atencion'];
        } elseif (empty($doc['horario_atencion']) && !empty($doc['horario'])) {
            $doc['horario_atencion'] = $doc['horario'];
        }

        if (empty($doc['imagen']) && !empty($doc['galeria_multimedia']) && is_array($doc['galeria_multimedia'])) {
            $firstMedia = reset($doc['galeria_multimedia']);
            if (is_array($firstMedia) && !empty($firstMedia['url'])) {
                $doc['imagen'] = $firstMedia['url'];
            }
        }

        if (empty($doc['uidProveedor']) && !empty($doc['uid_proveedor_legacy'])) {
            $doc['uidProveedor'] = $doc['uid_proveedor_legacy'];
        }

        if (empty($doc['status']) && !empty($doc['estado'])) {
            $doc['status'] = $doc['estado'];
        } elseif (empty($doc['estado']) && !empty($doc['status'])) {
            $doc['estado'] = $doc['status'];
        }

        if (empty($doc['fechaCreacion']) && !empty($doc['fecha_creacion'])) {
            $doc['fechaCreacion'] = is_string($doc['fecha_creacion']) ? $doc['fecha_creacion'] : date('c');
        }

        return $doc;
    }

    private function normalizePublicacionWrite(string $id, array $data): array {
        $doc = $data;
        $doc['codigo_publicacion'] = (string)($doc['codigo_publicacion'] ?? $id);

        $titulo = trim((string)($doc['titulo'] ?? 'Publicación Proxy'));
        if (mb_strlen($titulo) < 5) {
            $titulo = str_pad($titulo, 5, '.');
        }
        $doc['titulo'] = $titulo;

        $tipo = strtolower((string)($doc['tipo'] ?? 'producto'));
        $doc['tipo'] = in_array($tipo, ['producto', 'servicio'], true) ? $tipo : 'producto';

        $rawCat = trim((string)($doc['categoria'] ?? $doc['tipoTrabajo'] ?? 'Herramientas'));
        $doc['tipoTrabajo'] = $rawCat !== '' ? $rawCat : 'Herramientas';
        if (in_array($rawCat, self::ALLOWED_CATEGORIAS_SCHEMA, true)) {
            $doc['categoria'] = $rawCat;
        } else {
            $doc['categoria'] = ($doc['tipo'] === 'servicio') ? 'Mantenimiento' : 'Herramientas';
        }

        $precio = isset($doc['precio']) ? (float)$doc['precio'] : 1.0;
        $doc['precio'] = min(100000.0, max(1.0, round($precio, 2)));

        $stock = isset($doc['stock']) ? (int)$doc['stock'] : 1;
        $doc['stock'] = max(0, $stock);
        $doc['disponible'] = isset($doc['disponible']) ? (bool)$doc['disponible'] : ($doc['stock'] > 0);

        $status = (string)($doc['status'] ?? $doc['estado'] ?? ($doc['disponible'] ? 'active' : 'out_of_stock'));
        if (!in_array($status, ['active', 'out_of_stock', 'paused', 'deleted'], true)) {
            $status = 'active';
        }
        $doc['status'] = $status;
        $doc['estado'] = $status;

        $doc['visitas'] = max(0, (int)($doc['visitas'] ?? 0));
        $doc['id_proveedor_sql'] = max(1, (int)($doc['id_proveedor_sql'] ?? 2));

        if (!empty($doc['uidProveedor']) && empty($doc['uid_proveedor_legacy'])) {
            $doc['uid_proveedor_legacy'] = (string)$doc['uidProveedor'];
        }
        if (!empty($doc['horario']) && empty($doc['horario_atencion'])) {
            $doc['horario_atencion'] = (string)$doc['horario'];
        }

        if (empty($doc['ubicacion_cobertura']) || !is_array($doc['ubicacion_cobertura'])) {
            $doc['ubicacion_cobertura'] = [
                'municipio'          => 'Tulancingo de Bravo',
                'estado'             => 'Hidalgo',
                'radio_cobertura_km' => 30,
                'modalidad'          => ($doc['tipo'] === 'servicio') ? 'domicilio' : 'hibrido',
            ];
        } else {
            $mod = $doc['ubicacion_cobertura']['modalidad'] ?? 'hibrido';
            if (!in_array($mod, ['domicilio', 'envio_nacional', 'sucursal', 'hibrido'], true)) {
                $mod = 'hibrido';
            }
            $doc['ubicacion_cobertura'] = [
                'municipio'          => (string)($doc['ubicacion_cobertura']['municipio'] ?? 'Tulancingo de Bravo'),
                'estado'             => (string)($doc['ubicacion_cobertura']['estado'] ?? 'Hidalgo'),
                'radio_cobertura_km' => max(0, (int)($doc['ubicacion_cobertura']['radio_cobertura_km'] ?? 30)),
                'modalidad'          => $mod,
            ];
        }

        if (!isset($doc['atributos_especificos']) || (!is_array($doc['atributos_especificos']) && !is_object($doc['atributos_especificos']))) {
            $doc['atributos_especificos'] = (object)[
                'modalidad_comercial' => $doc['tipo'],
                'garantia'            => 'Garantía ProxyMarket verificada',
            ];
        } else {
            $doc['atributos_especificos'] = (object)(array)$doc['atributos_especificos'];
        }

        if (!empty($doc['etiquetas']) && is_string($doc['etiquetas'])) {
            $doc['etiquetas'] = array_values(array_filter(array_map('trim', explode(',', $doc['etiquetas']))));
        } elseif (!isset($doc['etiquetas']) || !is_array($doc['etiquetas'])) {
            $doc['etiquetas'] = [$doc['tipoTrabajo'], $doc['tipo']];
        }

        $imgUrl = trim((string)($doc['imagen'] ?? 'service_placeholder.png'));
        if ($imgUrl === '') $imgUrl = 'service_placeholder.png';
        $doc['imagen'] = $imgUrl;
        if (empty($doc['galeria_multimedia']) || !is_array($doc['galeria_multimedia'])) {
            $doc['galeria_multimedia'] = [
                ['url' => $imgUrl, 'es_principal' => true]
            ];
        }

        if (empty($doc['fechaCreacion'])) {
            $doc['fechaCreacion'] = date('c');
        }
        if ($this->useExtDriver && class_exists('MongoDB\\BSON\\UTCDateTime')) {
            $utcClass = 'MongoDB\\BSON\\UTCDateTime';
            $tsMs = isset($doc['fechaCreacion']) && is_string($doc['fechaCreacion']) && strtotime($doc['fechaCreacion'])
                ? strtotime($doc['fechaCreacion']) * 1000
                : (int)round(microtime(true) * 1000);
            $doc['fecha_creacion'] = new $utcClass($tsMs);
        } elseif (empty($doc['fecha_creacion'])) {
            $doc['fecha_creacion'] = $doc['fechaCreacion'];
        }

        return $doc;
    }

    // =========================================================================
    // CAPA 2: PROTOCOLO WIRE OP_MSG PURO PHP (RESPALDO SIN EXT-MONGODB)
    // =========================================================================

    private function connectSocket(): bool {
        if (proxy_env('SIMULATE_MONGO_FAILURE', '0') === '1') {
            $this->lastError = 'Fallo simulado: El clúster no relacional MongoDB no responde.';
            $this->usingFallbackStore = !$this->strictCloud;
            return false;
        }
        if ($this->isRemoteUri) {
            $this->lastError = 'La conexión a MongoDB Atlas requiere la extensión PHP mongodb (ext-mongodb) activa.';
            $this->usingFallbackStore = false;
            return false;
        }
        if (is_resource($this->socket) && !feof($this->socket)) {
            return true;
        }
        $errno = 0;
        $errstr = '';
        $sock = @stream_socket_client(
            "tcp://{$this->host}:{$this->port}",
            $errno,
            $errstr,
            3.0,
            STREAM_CLIENT_CONNECT
        );
        if ($sock === false) {
            $this->lastError = "Socket {$errno}: {$errstr}";
            $this->usingFallbackStore = !$this->strictCloud;
            return false;
        }
        stream_set_timeout($sock, 8);
        $this->socket = $sock;
        $this->usingFallbackStore = false;
        $this->lastError = null;
        return true;
    }

    public function command(array $cmd): array {
        if ($this->ensureExtConnected()) {
            try {
                $cmdClass = 'MongoDB\\Driver\\Command';
                $cursor = $this->extManager->executeCommand($this->dbName, new $cmdClass($cmd));
                $arr = $cursor->toArray();
                if (!empty($arr)) {
                    $decoded = self::bsonToPhp($arr[0]);
                    if (!isset($decoded['ok'])) {
                        $decoded['ok'] = 1.0;
                    }
                    return $decoded;
                }
                return ['ok' => 1.0];
            } catch (Throwable $e) {
                $this->lastError = $e->getMessage();
                return ['ok' => 0.0, 'errmsg' => $e->getMessage()];
            }
        }

        $cmd['$db'] = $this->dbName;
        if (!$this->connectSocket()) {
            return ['ok' => 0.0, 'errmsg' => $this->lastError ?: 'Socket connection unavailable'];
        }

        $bsonPayload = BsonCodec::encode($cmd);
        $msgLen = 16 + 4 + 1 + strlen($bsonPayload);
        $reqId = $this->requestId++;
        $packet = pack('VVVVV', $msgLen, $reqId, 0, 2013, 0) . "\x00" . $bsonPayload;

        $written = 0;
        $total = strlen($packet);
        while ($written < $total) {
            $n = @fwrite($this->socket, substr($packet, $written));
            if ($n === false || $n === 0) {
                @fclose($this->socket);
                $this->socket = null;
                $this->usingFallbackStore = !$this->strictCloud;
                return ['ok' => 0.0, 'errmsg' => 'Failed writing to MongoDB socket'];
            }
            $written += $n;
        }

        $header = $this->readBytes(16);
        if (strlen($header) < 16) {
            @fclose($this->socket);
            $this->socket = null;
            $this->usingFallbackStore = !$this->strictCloud;
            return ['ok' => 0.0, 'errmsg' => 'Incomplete response header from MongoDB'];
        }

        $hdr = unpack('VmsgLen/VreqId/VrespTo/VopCode', $header);
        $body = $this->readBytes($hdr['msgLen'] - 16);
        if ($hdr['opCode'] === 2013) {
            $offset = 5;
            return BsonCodec::decode($body, $offset);
        }

        return ['ok' => 0.0, 'errmsg' => 'Unexpected opcode: ' . $hdr['opCode']];
    }

    private function readBytes(int $length): string {
        $buf = '';
        while (strlen($buf) < $length) {
            $chunk = @fread($this->socket, $length - strlen($buf));
            if ($chunk === false || $chunk === '') break;
            $buf .= $chunk;
        }
        return $buf;
    }

    public function ping(): array {
        if ($this->ensureExtConnected()) {
            return [
                'connected'  => true,
                'mode'       => $this->isRemoteUri ? 'mongodb_atlas_cloud_ext' : 'mongodb_native_ext',
                'host'       => EnvLoader::maskUri($this->uri),
                'database'   => $this->dbName,
                'strict'     => $this->strictCloud,
            ];
        }

        if (!$this->useExtDriver && $this->connectSocket()) {
            $res = $this->command(['hello' => 1]);
            if (!empty($res['ok'])) {
                return [
                    'connected'      => true,
                    'mode'           => 'native_mongodb_wire_protocol',
                    'host'           => "{$this->host}:{$this->port}",
                    'database'       => $this->dbName,
                    'maxWireVersion' => $res['maxWireVersion'] ?? null,
                    'strict'         => $this->strictCloud,
                ];
            }
        }

        return [
            'connected' => false,
            'mode'      => $this->strictCloud ? 'cloud_disconnected_error' : 'local_bson_fallback',
            'host'      => EnvLoader::maskUri($this->uri),
            'database'  => $this->dbName,
            'strict'    => $this->strictCloud,
            'error'     => $this->lastError,
        ];
    }

    // =========================================================================
    // ESPEJO LOCAL PARA ENTORNO DE PRUEBAS / SANDBOX SIN RED
    // =========================================================================

    private function getMirrorPath(string $collection): string {
        $dir = __DIR__ . '/mongodb_store';
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        $safe = preg_replace('/[^a-zA-Z0-9_-]/', '', $collection);
        return $dir . '/' . $safe . '.json';
    }

    private function loadMirrorCollection(string $collection): array {
        $file = $this->getMirrorPath($collection);
        if (file_exists($file)) {
            $raw = @file_get_contents($file);
            if ($raw !== false && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    if ($collection === 'publicaciones') {
                        foreach ($decoded as $k => $v) {
                            if (is_array($v)) {
                                $decoded[$k] = self::normalizePublicacionRead((string)$k, $v);
                            }
                        }
                    }
                    return $decoded;
                }
            }
        }
        return [];
    }

    private function saveMirrorCollection(string $collection, array $docsById): void {
        $file = $this->getMirrorPath($collection);
        @file_put_contents($file, json_encode($docsById, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    }

    // =========================================================================
    // INTEGRACIÓN DE USUARIOS CON MYSQL (`users`)
    // =========================================================================

    private function getMysqlPdo(): ?PDO {
        require_once __DIR__ . '/db.php';
        try {
            $pdo = Database::getConnection();
        } catch (Throwable $e) {
            if (defined('TEST_RUNNER_ACTIVE') && file_exists(__DIR__ . '/../tests/TestHelper.php')) {
                require_once __DIR__ . '/../tests/TestHelper.php';
                try {
                    $pdo = TestHelper::getPdo();
                } catch (Throwable $t) {
                    return null;
                }
            } else {
                return null;
            }
        }

        if (!self::$mysqlSchemaChecked && $pdo !== null) {
            self::$mysqlSchemaChecked = true;
            $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            $extraColumns = [
                'acerca_de'      => 'TEXT DEFAULT NULL',
                'rating_average' => 'DECIMAL(3,2) DEFAULT NULL',
                'rating_count'   => 'INT NOT NULL DEFAULT 0',
                'rating_sum'     => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00'
            ];
            if ($driver === 'sqlite') {
                try {
                    $existingCols = array_column($pdo->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_ASSOC), 'name');
                    foreach ($extraColumns as $col => $def) {
                        if (!in_array($col, $existingCols, true)) {
                            $pdo->exec("ALTER TABLE users ADD COLUMN {$col} {$def}");
                        }
                    }
                } catch (Throwable $ignore) {}
            } else {
                foreach ($extraColumns as $col => $def) {
                    try {
                        $chk = $pdo->query("SHOW COLUMNS FROM `users` LIKE '{$col}'");
                        if ($chk && $chk->rowCount() === 0) {
                            $pdo->exec("ALTER TABLE `users` ADD COLUMN `{$col}` {$def}");
                        }
                    } catch (Throwable $ignore) {}
                }
            }
        }
        return $pdo;
    }

    public function exportRawMongoCollection(string $collection): array {
        return $this->findAllAsMap($collection);
    }

    private function formatMysqlUserRow(array $row): array {
        $uid = !empty($row['firebase_uid'])
            ? $row['firebase_uid']
            : (!empty($row['mongo_user_id']) ? $row['mongo_user_id'] : ('usr_mysql_' . $row['id']));
        $rCount = (int)($row['rating_count'] ?? 0);
        $rAvg   = (float)($row['rating_average'] ?? 0.0);
        $rSum   = (float)($row['rating_sum'] ?? ($rAvg * $rCount));

        return [
            'id'           => (int)$row['id'],
            'uid'          => $uid,
            'firebase_uid' => $uid,
            'nombre'       => $row['nombre'] ?? 'Usuario',
            'apellidop'    => $row['apellidop'] ?? null,
            'apellidom'    => $row['apellidom'] ?? null,
            'email'        => $row['email'] ?? '',
            'correo'       => $row['email'] ?? '',
            'telefono'     => $row['telefono'] ?? '',
            'domicilio'    => $row['domicilio'] ?? '',
            'direccion'    => $row['domicilio'] ?? '',
            'sexo'         => $row['sexo'] ?? null,
            'servicio'     => $row['servicio'] ?? null,
            'rol'          => $row['rol'] ?? 'cliente',
            'userType'     => $row['rol'] ?? 'cliente',
            'acercaDe'     => $row['acerca_de'] ?? null,
            'ratingStats'  => ($rCount > 0) ? [
                'average' => $rAvg,
                'count'   => $rCount,
                'sum'     => $rSum
            ] : null
        ];
    }

    private function findAllMysqlUsersAsMap(): array {
        $pdo = $this->getMysqlPdo();
        if (!$pdo) {
            return $this->strictCloud ? [] : $this->loadMirrorCollection('users');
        }
        try {
            $stmt = $pdo->query("SELECT * FROM users ORDER BY id ASC");
            $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            $map = [];
            foreach ($rows as $row) {
                $formatted = $this->formatMysqlUserRow($row);
                $map[$formatted['uid']] = $formatted;
            }
            if (!$this->strictCloud) {
                $this->saveMirrorCollection('users', $map);
            }
            return $map;
        } catch (Throwable $e) {
            return $this->strictCloud ? [] : $this->loadMirrorCollection('users');
        }
    }

    private function findMysqlUserById(string $uid): ?array {
        $pdo = $this->getMysqlPdo();
        if (!$pdo) {
            if ($this->strictCloud) return null;
            $mirror = $this->loadMirrorCollection('users');
            return $mirror[$uid] ?? null;
        }
        try {
            $numericId = 0;
            if (ctype_digit($uid)) {
                $numericId = (int)$uid;
            } elseif (str_starts_with($uid, 'usr_mysql_')) {
                $numericId = (int)substr($uid, strlen('usr_mysql_'));
            }

            if ($numericId > 0) {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE firebase_uid = :uid OR id = :id LIMIT 1");
                $stmt->execute([':uid' => $uid, ':id' => $numericId]);
            } else {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE firebase_uid = :uid LIMIT 1");
                $stmt->execute([':uid' => $uid]);
            }
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return $this->formatMysqlUserRow($row);
            }
        } catch (Throwable $e) {}

        if ($this->strictCloud) {
            return null;
        }
        $mirror = $this->loadMirrorCollection('users');
        return $mirror[$uid] ?? null;
    }

    private function upsertMysqlUser(string $uid, array $fields): bool {
        $pdo = $this->getMysqlPdo();
        $mirror = $this->loadMirrorCollection('users');
        $current = isset($mirror[$uid]) && is_array($mirror[$uid]) ? $mirror[$uid] : [];
        foreach ($fields as $k => $v) {
            self::setNestedValue($current, explode('.', (string)$k), $v);
        }
        $mirror[$uid] = $current;
        if (!$this->strictCloud) {
            $this->saveMirrorCollection('users', $mirror);
        }

        if (!$pdo) {
            return !$this->strictCloud;
        }

        try {
            $stmtUid = $pdo->prepare("SELECT * FROM users WHERE firebase_uid = :uid LIMIT 1");
            $stmtUid->execute([':uid' => $uid]);
            $existingRow = $stmtUid->fetch(PDO::FETCH_ASSOC);
            $existingFormatted = $existingRow ? $this->formatMysqlUserRow($existingRow) : null;

            $merged = $existingFormatted ? array_replace_recursive($existingFormatted, $current) : $current;

            $nombre = trim((string)($merged['nombre'] ?? $merged['servicio'] ?? 'Usuario Proxy'));
            if ($nombre === '') $nombre = 'Usuario Proxy';
            $apellidop = $merged['apellidop'] ?? null;
            $apellidom = $merged['apellidom'] ?? null;
            $safeUid   = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $uid));
            $email     = trim((string)($merged['email'] ?? $merged['correo'] ?? ''));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $email = "user_{$safeUid}@proxymarket.local";
            }

            if (!$existingRow) {
                $stmtEmail = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
                $stmtEmail->execute([':email' => $email]);
                $emailRow = $stmtEmail->fetch(PDO::FETCH_ASSOC);
                if ($emailRow) {
                    if (empty($emailRow['firebase_uid']) || $emailRow['firebase_uid'] === $uid) {
                        $existingRow = $emailRow;
                    } else {
                        $email = "user_{$safeUid}@proxymarket.local";
                    }
                }
            }

            $telefono  = $merged['telefono'] ?? null;
            $domicilio = $merged['domicilio'] ?? $merged['direccion'] ?? null;
            $sexo      = isset($merged['sexo']) && in_array($merged['sexo'], ['H', 'M', 'O'], true) ? $merged['sexo'] : null;
            $servicio  = $merged['servicio'] ?? null;
            $rolRaw    = strtolower((string)($merged['rol'] ?? $merged['userType'] ?? 'cliente'));
            $rol       = in_array($rolRaw, ['cliente', 'proveedor', 'admin'], true) ? $rolRaw : 'cliente';
            $acercaDe  = $merged['acercaDe'] ?? $merged['acerca_de'] ?? null;

            $rStats = $merged['ratingStats'] ?? null;
            $rAvg   = is_array($rStats) && isset($rStats['average']) ? (float)$rStats['average'] : null;
            $rCount = is_array($rStats) && isset($rStats['count']) ? (int)$rStats['count'] : 0;
            $rSum   = is_array($rStats) && isset($rStats['sum']) ? (float)$rStats['sum'] : (($rAvg ?? 0) * $rCount);

            if ($existingRow && !empty($existingRow['id'])) {
                $sql = "UPDATE users SET
                            nombre = :nombre,
                            apellidop = :apellidop,
                            apellidom = :apellidom,
                            telefono = :telefono,
                            domicilio = :domicilio,
                            sexo = :sexo,
                            servicio = :servicio,
                            rol = :rol,
                            firebase_uid = :uid,
                            acerca_de = :acerca_de,
                            rating_average = :rating_average,
                            rating_count = :rating_count,
                            rating_sum = :rating_sum
                        WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                return $stmt->execute([
                    ':nombre'         => $nombre,
                    ':apellidop'      => $apellidop,
                    ':apellidom'      => $apellidom,
                    ':telefono'       => $telefono,
                    ':domicilio'      => $domicilio,
                    ':sexo'           => $sexo,
                    ':servicio'       => $servicio,
                    ':rol'            => $rol,
                    ':uid'            => $uid,
                    ':acerca_de'      => $acercaDe,
                    ':rating_average' => $rAvg,
                    ':rating_count'   => $rCount,
                    ':rating_sum'     => $rSum,
                    ':id'             => (int)$existingRow['id']
                ]);
            } else {
                $defaultHash = password_hash(bin2hex(random_bytes(8)), PASSWORD_BCRYPT);
                $sql = "INSERT INTO users
                            (email, password_hash, nombre, apellidop, apellidom, telefono, domicilio, sexo, servicio, rol, firebase_uid, acerca_de, rating_average, rating_count, rating_sum)
                        VALUES
                            (:email, :pwd, :nombre, :apellidop, :apellidom, :telefono, :domicilio, :sexo, :servicio, :rol, :uid, :acerca_de, :rating_average, :rating_count, :rating_sum)";
                $stmt = $pdo->prepare($sql);
                return $stmt->execute([
                    ':email'          => $email,
                    ':pwd'            => $defaultHash,
                    ':nombre'         => $nombre,
                    ':apellidop'      => $apellidop,
                    ':apellidom'      => $apellidom,
                    ':telefono'       => $telefono,
                    ':domicilio'      => $domicilio,
                    ':sexo'           => $sexo,
                    ':servicio'       => $servicio,
                    ':rol'            => $rol,
                    ':uid'            => $uid,
                    ':acerca_de'      => $acercaDe,
                    ':rating_average' => $rAvg,
                    ':rating_count'   => $rCount,
                    ':rating_sum'     => $rSum
                ]);
            }
        } catch (Throwable $e) {
            return !$this->strictCloud;
        }
    }

    // =========================================================================
    // CRUD COMPLETO SOBRE COLECCIONES MONGODB (ALTAS, CONSULTAS, CAMBIOS, BAJAS)
    // =========================================================================

    public function findAllAsMap(string $collection, array $filter = []): array {
        if ($collection === 'users') {
            return $this->findAllMysqlUsersAsMap();
        }

        $this->ensureAvailableOrThrow();

        if ($this->ensureExtConnected()) {
            try {
                $queryClass = 'MongoDB\\Driver\\Query';
                $cursor = $this->extManager->executeQuery(
                    "{$this->dbName}.{$collection}",
                    new $queryClass($filter, ['limit' => 1000])
                );
                $map = [];
                foreach ($cursor as $rawDoc) {
                    $doc = self::bsonToPhp($rawDoc);
                    if (!is_array($doc)) continue;
                    $rawId = isset($doc['_id']) ? (string)$doc['_id'] : uniqid('doc_');
                    if ($collection === 'publicaciones' && !empty($doc['codigo_publicacion'])) {
                        $id = (string)$doc['codigo_publicacion'];
                    } else {
                        $id = $rawId;
                    }
                    unset($doc['_id']);
                    if (count($doc) === 1 && array_key_exists('_value', $doc)) {
                        $map[$id] = $doc['_value'];
                    } else {
                        $map[$id] = ($collection === 'publicaciones')
                            ? self::normalizePublicacionRead($id, $doc)
                            : $doc;
                    }
                }
                if (!$this->strictCloud) {
                    $this->saveMirrorCollection($collection, $map);
                }
                return $map;
            } catch (Throwable $e) {
                $this->lastError = $e->getMessage();
                if ($this->strictCloud) {
                    throw new RuntimeException('Error al consultar MongoDB Atlas: ' . $e->getMessage(), 503, $e);
                }
            }
        }

        if (!$this->useExtDriver) {
            $res = $this->command([
                'find'      => $collection,
                'filter'    => (object)$filter,
                'batchSize' => 1000
            ]);
            if (!empty($res['ok']) && isset($res['cursor']['firstBatch']) && is_array($res['cursor']['firstBatch'])) {
                $map = [];
                foreach ($res['cursor']['firstBatch'] as $doc) {
                    if (!is_array($doc)) continue;
                    $rawId = isset($doc['_id']) ? (string)$doc['_id'] : uniqid('doc_');
                    $id = ($collection === 'publicaciones' && !empty($doc['codigo_publicacion']))
                        ? (string)$doc['codigo_publicacion']
                        : $rawId;
                    unset($doc['_id']);
                    if (count($doc) === 1 && array_key_exists('_value', $doc)) {
                        $map[$id] = $doc['_value'];
                    } else {
                        $map[$id] = ($collection === 'publicaciones')
                            ? self::normalizePublicacionRead($id, $doc)
                            : $doc;
                    }
                }
                if (!$this->strictCloud) {
                    $this->saveMirrorCollection($collection, $map);
                }
                return $map;
            }
        }

        return $this->loadMirrorCollection($collection);
    }

    public function findById(string $collection, string $id) {
        if ($collection === 'users') {
            return $this->findMysqlUserById($id);
        }

        $this->ensureAvailableOrThrow();

        if ($this->ensureExtConnected()) {
            try {
                $queryClass = 'MongoDB\\Driver\\Query';
                $filter = $this->buildIdFilter($collection, $id);
                $cursor = $this->extManager->executeQuery(
                    "{$this->dbName}.{$collection}",
                    new $queryClass($filter, ['limit' => 1])
                );
                $arr = $cursor->toArray();
                if (empty($arr)) {
                    return null;
                }
                $doc = self::bsonToPhp($arr[0]);
                unset($doc['_id']);
                if (count($doc) === 1 && array_key_exists('_value', $doc)) {
                    return $doc['_value'];
                }
                return ($collection === 'publicaciones' && is_array($doc))
                    ? self::normalizePublicacionRead($id, $doc)
                    : $doc;
            } catch (Throwable $e) {
                $this->lastError = $e->getMessage();
                if ($this->strictCloud) {
                    throw new RuntimeException('Error al leer documento en MongoDB Atlas: ' . $e->getMessage(), 503, $e);
                }
            }
        }

        if (!$this->useExtDriver) {
            $res = $this->command([
                'find'   => $collection,
                'filter' => $this->buildIdFilter($collection, $id),
                'limit'  => 1
            ]);
            if (!empty($res['ok']) && isset($res['cursor']['firstBatch'])) {
                $batch = $res['cursor']['firstBatch'];
                if (empty($batch)) return null;
                $doc = $batch[0];
                unset($doc['_id']);
                if (count($doc) === 1 && array_key_exists('_value', $doc)) {
                    return $doc['_value'];
                }
                return ($collection === 'publicaciones' && is_array($doc))
                    ? self::normalizePublicacionRead($id, $doc)
                    : $doc;
            }
        }

        $mirror = $this->loadMirrorCollection($collection);
        return $mirror[$id] ?? null;
    }

    public function replaceById(string $collection, string $id, $data): bool {
        if ($data === null) {
            return $this->deleteById($collection, $id);
        }

        if ($collection === 'users') {
            return $this->upsertMysqlUser($id, is_array($data) ? $data : ['nombre' => (string)$data]);
        }

        $this->ensureAvailableOrThrow();

        $docToStore = is_array($data) ? $data : ['_value' => $data];
        if ($collection === 'publicaciones' && is_array($data)) {
            $docToStore = $this->normalizePublicacionWrite($id, $docToStore);
        }
        unset($docToStore['_id']);

        $okRemote = false;

        if ($this->ensureExtConnected()) {
            try {
                $bulkClass  = 'MongoDB\\Driver\\BulkWrite';
                $queryClass = 'MongoDB\\Driver\\Query';
                $filter = $this->buildIdFilter($collection, $id);

                // Verificar si ya existe para preservar su _id (ej. ObjectId de Fase 2)
                $existingCursor = $this->extManager->executeQuery(
                    "{$this->dbName}.{$collection}",
                    new $queryClass($filter, ['limit' => 1, 'projection' => ['_id' => 1]])
                );
                $existingArr = $existingCursor->toArray();

                $bulk = new $bulkClass();
                if (!empty($existingArr)) {
                    $realId = $existingArr[0]->_id;
                    $bulk->update(['_id' => $realId], $docToStore, ['multi' => false, 'upsert' => false]);
                } else {
                    $bulk->insert(array_merge(['_id' => $id], $docToStore));
                }
                $this->extManager->executeBulkWrite("{$this->dbName}.{$collection}", $bulk);
                $okRemote = true;
            } catch (Throwable $e) {
                $this->lastError = $e->getMessage();
                if ($this->strictCloud) {
                    throw new RuntimeException('Error al guardar en MongoDB Atlas: ' . $e->getMessage(), 503, $e);
                }
            }
        } elseif (!$this->useExtDriver) {
            $docWithId = array_merge(['_id' => $id], self::bsonToPhp($docToStore));
            $res = $this->command([
                'update'  => $collection,
                'updates' => [[
                    'q'      => ['_id' => $id],
                    'u'      => $docWithId,
                    'upsert' => true,
                    'multi'  => false
                ]]
            ]);
            $okRemote = !empty($res['ok']);
            if (!$okRemote && $this->strictCloud) {
                throw new RuntimeException('Error al guardar en MongoDB: ' . ($res['errmsg'] ?? 'Fallo desconocido'), 503);
            }
        }

        if (!$this->strictCloud) {
            $mirror = $this->loadMirrorCollection($collection);
            $mirror[$id] = self::bsonToPhp($docToStore);
            $this->saveMirrorCollection($collection, $mirror);
        }

        return $okRemote || (!$this->strictCloud && $this->usingFallbackStore);
    }

    public function patchById(string $collection, string $id, array $fieldsToSet): bool {
        if ($collection === 'users') {
            return $this->upsertMysqlUser($id, $fieldsToSet);
        }

        $this->ensureAvailableOrThrow();

        if ($collection === 'publicaciones') {
            if (array_key_exists('status', $fieldsToSet) && !array_key_exists('estado', $fieldsToSet)) {
                $st = (string)$fieldsToSet['status'];
                if (in_array($st, ['active', 'out_of_stock', 'paused', 'deleted'], true)) {
                    $fieldsToSet['estado'] = $st;
                }
            } elseif (array_key_exists('estado', $fieldsToSet) && !array_key_exists('status', $fieldsToSet)) {
                $st = (string)$fieldsToSet['estado'];
                if (in_array($st, ['active', 'out_of_stock', 'paused', 'deleted'], true)) {
                    $fieldsToSet['status'] = $st;
                }
            }
            if (array_key_exists('stock', $fieldsToSet)) {
                $fieldsToSet['stock'] = max(0, (int)$fieldsToSet['stock']);
            }
            if (array_key_exists('visitas', $fieldsToSet)) {
                $fieldsToSet['visitas'] = max(0, (int)$fieldsToSet['visitas']);
            }
            if (array_key_exists('id_proveedor_sql', $fieldsToSet)) {
                $fieldsToSet['id_proveedor_sql'] = max(1, (int)$fieldsToSet['id_proveedor_sql']);
            }
            if (array_key_exists('precio', $fieldsToSet)) {
                $fieldsToSet['precio'] = min(100000.0, max(1.0, round((float)$fieldsToSet['precio'], 2)));
            }
            if (array_key_exists('disponible', $fieldsToSet)) {
                $fieldsToSet['disponible'] = (bool)$fieldsToSet['disponible'];
            }
            if (array_key_exists('atributos_especificos', $fieldsToSet) && is_array($fieldsToSet['atributos_especificos'])) {
                $fieldsToSet['atributos_especificos'] = (object)$fieldsToSet['atributos_especificos'];
            }
            if (array_key_exists('ubicacion_cobertura.radio_cobertura_km', $fieldsToSet)) {
                $fieldsToSet['ubicacion_cobertura.radio_cobertura_km'] = max(0, (int)$fieldsToSet['ubicacion_cobertura.radio_cobertura_km']);
            }
        }

        $okRemote = false;

        if ($this->ensureExtConnected()) {
            try {
                $bulkClass  = 'MongoDB\\Driver\\BulkWrite';
                $queryClass = 'MongoDB\\Driver\\Query';
                $filter = $this->buildIdFilter($collection, $id);

                $existingCursor = $this->extManager->executeQuery(
                    "{$this->dbName}.{$collection}",
                    new $queryClass($filter, ['limit' => 1])
                );
                $existingArr = $existingCursor->toArray();

                $bulk = new $bulkClass();
                if (!empty($existingArr)) {
                    $realId = $existingArr[0]->_id;
                    try {
                        $bulk->update(['_id' => $realId], ['$set' => (object)$fieldsToSet], ['multi' => false, 'upsert' => false]);
                        $this->extManager->executeBulkWrite("{$this->dbName}.{$collection}", $bulk);
                    } catch (Throwable $valEx) {
                        // Si un documento previo en Atlas carecía de un campo requerido por $jsonSchema strict (código 121),
                        // fusionamos, normalizamos y reemplazamos preservando su _id original.
                        if ($collection === 'publicaciones' && (str_contains($valEx->getMessage(), '121') || str_contains(strtolower($valEx->getMessage()), 'validation'))) {
                            $currentDoc = self::bsonToPhp($existingArr[0]);
                            unset($currentDoc['_id']);
                            foreach ($fieldsToSet as $k => $v) {
                                self::setNestedValue($currentDoc, explode('.', (string)$k), self::bsonToPhp($v));
                            }
                            $normalizedFull = $this->normalizePublicacionWrite($id, $currentDoc);
                            unset($normalizedFull['_id']);
                            $retryBulk = new $bulkClass();
                            $retryBulk->update(['_id' => $realId], $normalizedFull, ['multi' => false, 'upsert' => false]);
                            $this->extManager->executeBulkWrite("{$this->dbName}.{$collection}", $retryBulk);
                        } else {
                            throw $valEx;
                        }
                    }
                } elseif ($collection === 'publicaciones') {
                    // Si es un upsert de publicación nueva, normalizar documento completo para cumplir $jsonSchema
                    $fullDoc = $this->normalizePublicacionWrite($id, self::bsonToPhp($fieldsToSet));
                    $bulk->insert(array_merge(['_id' => $id], $fullDoc));
                    $this->extManager->executeBulkWrite("{$this->dbName}.{$collection}", $bulk);
                } else {
                    $bulk->update(['_id' => $id], ['$set' => (object)$fieldsToSet], ['multi' => false, 'upsert' => true]);
                    $this->extManager->executeBulkWrite("{$this->dbName}.{$collection}", $bulk);
                }
                $okRemote = true;
            } catch (Throwable $e) {
                $this->lastError = $e->getMessage();
                if ($this->strictCloud) {
                    throw new RuntimeException('Error al actualizar en MongoDB Atlas: ' . $e->getMessage(), 503, $e);
                }
            }
        } elseif (!$this->useExtDriver) {
            $res = $this->command([
                'update'  => $collection,
                'updates' => [[
                    'q'      => $this->buildIdFilter($collection, $id),
                    'u'      => ['$set' => (object)$fieldsToSet],
                    'upsert' => true,
                    'multi'  => false
                ]]
            ]);
            $okRemote = !empty($res['ok']);
            if (!$okRemote && $this->strictCloud) {
                throw new RuntimeException('Error al actualizar en MongoDB: ' . ($res['errmsg'] ?? 'Fallo desconocido'), 503);
            }
        }

        if (!$this->strictCloud) {
            $mirror = $this->loadMirrorCollection($collection);
            $current = isset($mirror[$id]) && is_array($mirror[$id]) ? $mirror[$id] : [];
            foreach ($fieldsToSet as $k => $v) {
                self::setNestedValue($current, explode('.', (string)$k), self::bsonToPhp($v));
            }
            $mirror[$id] = $current;
            $this->saveMirrorCollection($collection, $mirror);
        }

        return $okRemote || (!$this->strictCloud && $this->usingFallbackStore);
    }

    /**
     * Ajusta atómicamente el inventario de un producto en `publicaciones` usando `$inc`
     * y filtro condicional `stock >= cantidad` (evita sobreventa concurrente y asegura
     * que la compensación SAGA sume exactamente `$delta` sin sobrescribir ventas paralelas).
     *
     * @param string $pubId Identificador de la publicación en MongoDB
     * @param int    $delta Negativo para descontar stock, positivo para restaurar/incrementar
     * @return array|null   ['publicacion_id', 'previous_stock', 'new_stock', 'delta'] o null si no aplica
     */
    public function adjustProductStockAtomic(string $pubId, int $delta): ?array {
        $cleanId = trim($pubId);
        if ($cleanId === '' || $delta === 0) {
            return null;
        }

        $this->ensureAvailableOrThrow();

        $doc = $this->findById('publicaciones', $cleanId);
        if (!is_array($doc)) {
            return null;
        }
        $tipo = strtolower((string)($doc['tipo'] ?? 'producto'));
        if ($tipo !== 'producto') {
            return null;
        }

        $prevStock = isset($doc['stock']) ? (int)$doc['stock'] : 0;
        if ($delta < 0 && ($prevStock + $delta) < 0) {
            $titulo = (string)($doc['titulo'] ?? $cleanId);
            throw new RuntimeException(
                "Stock insuficiente en MongoDB para '{$titulo}': disponible {$prevStock}, requerido " . abs($delta) . ".",
                409
            );
        }

        // Si hay motor MongoDB en vivo (ext-mongodb o wire protocol), usar findAndModify con $inc atómico
        if ($this->ensureExtConnected() || (!$this->useExtDriver && $this->connectSocket())) {
            $query = $this->buildIdFilter('publicaciones', $cleanId);
            if ($delta < 0) {
                $query = ['$and' => [$query, ['stock' => ['$gte' => abs($delta)]]]];
            }

            $update = ['$inc' => ['stock' => (int)$delta]];
            if ($delta > 0) {
                $update['$set'] = [
                    'disponible' => true,
                    'status'     => 'active',
                    'estado'     => 'active',
                ];
            }

            $fmRes = $this->command([
                'findAndModify' => 'publicaciones',
                'query'         => (object)$query,
                'update'        => (object)$update,
                'new'           => true,
            ]);

            if (!empty($fmRes['ok']) && !empty($fmRes['value']) && is_array($fmRes['value'])) {
                $updatedDoc = $fmRes['value'];
                $newStock = max(0, (int)($updatedDoc['stock'] ?? ($prevStock + $delta)));
                $realPrev = $newStock - $delta;

                if ($newStock <= 0) {
                    $this->patchById('publicaciones', $cleanId, [
                        'disponible' => false,
                        'status'     => 'out_of_stock',
                        'estado'     => 'out_of_stock',
                    ]);
                } elseif (!$this->strictCloud) {
                    $mirror = $this->loadMirrorCollection('publicaciones');
                    if (isset($mirror[$cleanId]) && is_array($mirror[$cleanId])) {
                        $mirror[$cleanId]['stock']      = $newStock;
                        $mirror[$cleanId]['disponible'] = ($newStock > 0);
                        $mirror[$cleanId]['status']     = ($newStock > 0) ? 'active' : 'out_of_stock';
                        $mirror[$cleanId]['estado']     = $mirror[$cleanId]['status'];
                        $this->saveMirrorCollection('publicaciones', $mirror);
                    }
                }

                return [
                    'publicacion_id' => $cleanId,
                    'previous_stock' => $realPrev,
                    'new_stock'      => $newStock,
                    'delta'          => $delta,
                ];
            }

            if ($delta < 0) {
                $titulo = (string)($doc['titulo'] ?? $cleanId);
                throw new RuntimeException(
                    "Stock insuficiente en MongoDB para '{$titulo}' ante concurrencia.",
                    409
                );
            }
        }

        // Respaldo espejo local cuando no se exige nube estricta
        $newStock = max(0, $prevStock + $delta);
        $this->patchById('publicaciones', $cleanId, [
            'stock'      => $newStock,
            'disponible' => ($newStock > 0),
            'status'     => ($newStock > 0 ? 'active' : 'out_of_stock'),
            'estado'     => ($newStock > 0 ? 'active' : 'out_of_stock'),
        ]);

        return [
            'publicacion_id' => $cleanId,
            'previous_stock' => $prevStock,
            'new_stock'      => $newStock,
            'delta'          => $delta,
        ];
    }

    public function unsetFieldById(string $collection, string $id, string $dotPath): bool {
        $this->ensureAvailableOrThrow();
        $okRemote = false;

        if ($this->ensureExtConnected()) {
            try {
                $bulkClass = 'MongoDB\\Driver\\BulkWrite';
                $bulk = new $bulkClass();
                $bulk->update($this->buildIdFilter($collection, $id), ['$unset' => [$dotPath => '']], ['multi' => false, 'upsert' => false]);
                $this->extManager->executeBulkWrite("{$this->dbName}.{$collection}", $bulk);
                $okRemote = true;
            } catch (Throwable $e) {
                $this->lastError = $e->getMessage();
                if ($this->strictCloud) {
                    throw new RuntimeException('Error al eliminar campo en MongoDB Atlas: ' . $e->getMessage(), 503, $e);
                }
            }
        } elseif (!$this->useExtDriver) {
            $res = $this->command([
                'update'  => $collection,
                'updates' => [[
                    'q'      => $this->buildIdFilter($collection, $id),
                    'u'      => ['$unset' => [$dotPath => '']],
                    'upsert' => false,
                    'multi'  => false
                ]]
            ]);
            $okRemote = !empty($res['ok']);
        }

        if (!$this->strictCloud) {
            $mirror = $this->loadMirrorCollection($collection);
            if (isset($mirror[$id]) && is_array($mirror[$id])) {
                self::unsetNestedValue($mirror[$id], explode('.', $dotPath));
                $this->saveMirrorCollection($collection, $mirror);
            }
        }

        return $okRemote || (!$this->strictCloud && $this->usingFallbackStore);
    }

    public function deleteById(string $collection, string $id): bool {
        $this->ensureAvailableOrThrow();
        $okRemote = false;

        if ($this->ensureExtConnected()) {
            try {
                $bulkClass = 'MongoDB\\Driver\\BulkWrite';
                $bulk = new $bulkClass();
                $bulk->delete($this->buildIdFilter($collection, $id), ['limit' => 1]);
                $this->extManager->executeBulkWrite("{$this->dbName}.{$collection}", $bulk);
                $okRemote = true;
            } catch (Throwable $e) {
                $this->lastError = $e->getMessage();
                if ($this->strictCloud) {
                    throw new RuntimeException('Error al eliminar documento en MongoDB Atlas: ' . $e->getMessage(), 503, $e);
                }
            }
        } elseif (!$this->useExtDriver) {
            $res = $this->command([
                'delete'  => $collection,
                'deletes' => [[
                    'q'     => $this->buildIdFilter($collection, $id),
                    'limit' => 1
                ]]
            ]);
            $okRemote = !empty($res['ok']);
        }

        if (!$this->strictCloud) {
            $mirror = $this->loadMirrorCollection($collection);
            unset($mirror[$id]);
            $this->saveMirrorCollection($collection, $mirror);
        }

        return $okRemote || (!$this->strictCloud && $this->usingFallbackStore);
    }

    public function getPath(string $path) {
        $clean = trim($path, '/');
        $clean = preg_replace('/\.json$/', '', $clean);
        if ($clean === '') {
            $all = [];
            foreach (self::COLLECTIONS as $col) {
                $all[$col] = $this->findAllAsMap($col);
            }
            return $all;
        }

        $segments = array_values(array_filter(explode('/', $clean), fn($s) => $s !== ''));
        $collection = $segments[0];

        if (count($segments) === 1) {
            $map = $this->findAllAsMap($collection);
            return empty($map) ? null : $map;
        }

        $docId = $segments[1];
        $doc = $this->findById($collection, $docId);
        if ($doc === null) {
            return null;
        }
        if (count($segments) === 2) {
            return $doc;
        }

        $subSegments = array_slice($segments, 2);
        $cursor = $doc;
        foreach ($subSegments as $seg) {
            if (is_array($cursor) && array_key_exists($seg, $cursor)) {
                $cursor = $cursor[$seg];
            } else {
                return null;
            }
        }
        return $cursor;
    }

    public function setPath(string $path, $value): bool {
        $clean = trim($path, '/');
        $clean = preg_replace('/\.json$/', '', $clean);
        $segments = array_values(array_filter(explode('/', $clean), fn($s) => $s !== ''));
        if (empty($segments)) {
            return false;
        }

        $collection = $segments[0];

        if (count($segments) === 1) {
            if (!is_array($value)) return false;
            foreach ($value as $docId => $docData) {
                $this->replaceById($collection, (string)$docId, $docData);
            }
            return true;
        }

        $docId = (string)$segments[1];
        if (count($segments) === 2) {
            return $this->replaceById($collection, $docId, $value);
        }

        $dotPath = implode('.', array_slice($segments, 2));
        if ($value === null) {
            return $this->unsetFieldById($collection, $docId, $dotPath);
        }
        return $this->patchById($collection, $docId, [$dotPath => $value]);
    }

    public function updatePath(string $path, array $partialValues): bool {
        $clean = trim($path, '/');
        $clean = preg_replace('/\.json$/', '', $clean);
        $segments = array_values(array_filter(explode('/', $clean), fn($s) => $s !== ''));
        if (empty($segments)) {
            return false;
        }

        $collection = $segments[0];
        if (count($segments) === 1) {
            foreach ($partialValues as $docId => $docVal) {
                if (is_array($docVal)) {
                    $this->patchById($collection, (string)$docId, $docVal);
                } else {
                    $this->replaceById($collection, (string)$docId, $docVal);
                }
            }
            return true;
        }

        $docId = (string)$segments[1];
        $prefix = count($segments) > 2 ? implode('.', array_slice($segments, 2)) . '.' : '';

        $fieldsToSet = [];
        foreach ($partialValues as $k => $v) {
            $cleanKey = str_replace('/', '.', trim((string)$k, '/'));
            $fieldsToSet[$prefix . $cleanKey] = $v;
        }

        return $this->patchById($collection, $docId, $fieldsToSet);
    }

    public function pushPath(string $path, $value): string {
        $newId = '-Mgo' . substr(str_replace(['.', ' '], '', microtime()), 0, 10) . bin2hex(random_bytes(3));
        $targetPath = rtrim($path, '/') . '/' . $newId;
        $this->setPath($targetPath, $value);
        return $newId;
    }

    private static function setNestedValue(array &$arr, array $keys, $value): void {
        $key = array_shift($keys);
        if (empty($keys)) {
            $arr[$key] = $value;
            return;
        }
        if (!isset($arr[$key]) || !is_array($arr[$key])) {
            $arr[$key] = [];
        }
        self::setNestedValue($arr[$key], $keys, $value);
    }

    private static function unsetNestedValue(array &$arr, array $keys): void {
        $key = array_shift($keys);
        if (empty($keys)) {
            unset($arr[$key]);
            return;
        }
        if (isset($arr[$key]) && is_array($arr[$key])) {
            self::unsetNestedValue($arr[$key], $keys);
        }
    }
}
