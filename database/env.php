<?php
/**
 * database/env.php - Cargador ligero de variables de entorno (.env)
 *
 * Lee variables de entorno del sistema operativo / contenedor en la nube
 * (Render, Railway, Azure, AWS, Google Cloud) y, si existe un archivo `.env`
 * en la raíz del proyecto (no versionado en Git), carga sus pares CLAVE=VALOR
 * sin sobrescribir las variables ya definidas en el servidor.
 */

if (!class_exists('EnvLoader')) {
    class EnvLoader {
        private static bool $loaded = false;

        public static function load(?string $envFilePath = null): void {
            if (self::$loaded) {
                return;
            }
            self::$loaded = true;

            $path = $envFilePath ?? dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
            if (!is_file($path) || !is_readable($path)) {
                return;
            }

            $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (!is_array($lines)) {
                return;
            }

            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || str_starts_with($trimmed, '#') || str_starts_with($trimmed, ';')) {
                    continue;
                }
                if (str_starts_with($trimmed, 'export ')) {
                    $trimmed = trim(substr($trimmed, 7));
                }
                $eqPos = strpos($trimmed, '=');
                if ($eqPos === false) {
                    continue;
                }

                $key = trim(substr($trimmed, 0, $eqPos));
                $val = trim(substr($trimmed, $eqPos + 1));
                if ($key === '') {
                    continue;
                }

                // Quitar comillas envolventes si existen
                if (
                    (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                    (str_starts_with($val, "'") && str_ends_with($val, "'"))
                ) {
                    $val = substr($val, 1, -1);
                } else {
                    // Permitir comentarios inline después de espacio y #
                    $hashPos = strpos($val, ' #');
                    if ($hashPos !== false) {
                        $val = rtrim(substr($val, 0, $hashPos));
                    }
                }

                // No sobrescribir variables reales del entorno del servidor en la nube
                if (getenv($key) === false && !array_key_exists($key, $_ENV)) {
                    putenv("{$key}={$val}");
                    $_ENV[$key] = $val;
                    $_SERVER[$key] = $val;
                }
            }
        }

        public static function get(string $key, $default = null) {
            self::load();
            $val = getenv($key);
            if ($val !== false) {
                return $val;
            }
            if (array_key_exists($key, $_ENV)) {
                return $_ENV[$key];
            }
            if (array_key_exists($key, $_SERVER)) {
                return $_SERVER[$key];
            }
            return $default;
        }

        /**
         * Oculta contraseñas dentro de cadenas de conexión URI para diagnósticos seguros (Evidencia 4).
         */
        public static function maskUri(string $uri): string {
            if ($uri === '') {
                return '';
            }
            return (string)preg_replace('#(://[^:/@]+):([^@]+)@#', '$1:***@', $uri);
        }
    }
}

if (!function_exists('proxy_env')) {
    function proxy_env(string $key, $default = null) {
        return EnvLoader::get($key, $default);
    }
}
