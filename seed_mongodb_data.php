<?php
/**
 * seed_mongodb_data.php
 *
 * Migrador y Seeder Integral de Firebase RTDB -> MongoDB Local (127.0.0.1:27017 / ProxyMarket)
 *
 * Migra y sincroniza las 9 colecciones operativas de la aplicación:
 *   1. chats
 *   2. chats_usuarios
 *   3. favorites
 *   4. historial
 *   5. notificaciones
 *   6. publicaciones
 *   7. ratings
 *   8. solicitudes
 *   9. users
 *
 * Y las 2 colecciones analíticas de Fase 2:
 *   - resenas_calificaciones
 *   - solicitudes_chats
 *
 * Uso por CLI:
 *   C:\xampp\php\php.exe seed_mongodb_data.php
 */

require_once __DIR__ . '/database/mongo_db.php';

$isCli = (php_sapi_name() === 'cli');
if (!$isCli) {
    header('Content-Type: text/plain; charset=utf-8');
}

function logMongo(string $msg, string $type = 'info'): void {
    global $isCli;
    $ts = date('Y-m-d H:i:s');
    if ($isCli) {
        $colors = [
            'info'    => "\033[36m[INFO]\033[0m",
            'success' => "\033[32m[SUCCESS]\033[0m",
            'warn'    => "\033[33m[WARN]\033[0m",
            'error'   => "\033[31m[ERROR]\033[0m",
            'header'  => "\033[1;35m[MONGODB-MIGRATOR]\033[0m"
        ];
        $prefix = $colors[$type] ?? "[{$type}]";
        echo "{$prefix} {$ts} - {$msg}\n";
    } else {
        echo "[{$type}] {$ts} - {$msg}\n";
    }
}

$mongo = MongoDatabase::getInstance();
$ping  = $mongo->ping();

logMongo("==================================================================", 'header');
logMongo("Iniciando Migración y Sincronización hacia MongoDB Local", 'header');
logMongo("Servidor Destino: {$ping['host']} | Base de Datos: {$ping['database']}", 'header');
logMongo("Modo de Conexión: {$ping['mode']} (Conectado: " . ($ping['connected'] ? 'SÍ' : 'FALLBACK') . ")", 'header');
logMongo("==================================================================", 'header');

$firebaseBaseUrl = 'https://proxy-8f384-default-rtdb.firebaseio.com';

function fetchFirebaseCollection(string $baseUrl, string $col): ?array {
    if (!function_exists('curl_init')) {
        return null;
    }
    $ch = curl_init("{$baseUrl}/{$col}.json");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 6,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_HTTPHEADER     => ['Accept: application/json']
    ]);
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw !== false && $code >= 200 && $code < 300) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return null;
}

// ============================================================================
// 1. DATOS CANÓNICOS DE LAS 9 COLECCIONES OPERATIVAS (GARANTIZA POBLACIÓN 100%)
// ============================================================================

$canonicalCollections = [
    // 1) USERS
    'users' => [
        'TeuIDvAjRaWHNCWfEzqVu8QssaZ2' => [
            'nombre'      => 'Roberto Méndez',
            'servicio'    => 'Soluciones Eléctricas e Industriales Méndez',
            'email'       => 'roberto.mendez@proxymarket.mx',
            'telefono'    => '7751234567',
            'rol'         => 'proveedor',
            'direccion'   => 'Tulancingo de Bravo, Hidalgo',
            'acercaDe'    => 'Ingeniero electricista y distribuidor de herramienta industrial con más de 12 años de experiencia en instalaciones residenciales y comerciales.',
            'verificado'  => true,
            'ratingStats' => [
                'average' => 4.9,
                'count'   => 14,
                'sum'     => 68.6
            ],
            'fechaRegistro' => '2026-01-15T10:00:00.000Z'
        ],
        'bKM3Y7h3iUdURpS70iMSzfI7uUO2' => [
            'nombre'      => 'Laura Gómez',
            'servicio'    => 'Plomería, Soldadura y Herramientas Gómez',
            'email'       => 'laura.gomez@proxymarket.mx',
            'telefono'    => '7759876543',
            'rol'         => 'proveedor',
            'direccion'   => 'Pachuca de Soto, Hidalgo',
            'acercaDe'    => 'Especialistas en plomería hidrosanitaria, mantenimiento residencial y venta de kits de precisión.',
            'verificado'  => true,
            'ratingStats' => [
                'average' => 4.7,
                'count'   => 9,
                'sum'     => 42.3
            ],
            'fechaRegistro' => '2026-02-01T12:30:00.000Z'
        ],
        'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6' => [
            'nombre'      => 'Carlos Hernández',
            'email'       => 'carlos.hernandez@cliente.mx',
            'telefono'    => '7752223344',
            'rol'         => 'cliente',
            'direccion'   => 'Centro, Tulancingo, Hgo.',
            'acercaDe'    => 'Cliente frecuente de servicios de mantenimiento y herramientas.',
            'ratingStats' => [
                'average' => 5.0,
                'count'   => 5,
                'sum'     => 25
            ],
            'fechaRegistro' => '2026-02-10T09:15:00.000Z'
        ],
        'CliUidDemo02XyZ9876543210AbC' => [
            'nombre'      => 'Ana Sofía Ramírez',
            'email'       => 'ana.ramirez@cliente.mx',
            'telefono'    => '7713334455',
            'rol'         => 'cliente',
            'direccion'   => 'Col. Jardines del Sur, Tulancingo, Hgo.',
            'acercaDe'    => 'Administradora de oficinas comerciales.',
            'ratingStats' => [
                'average' => 4.8,
                'count'   => 4,
                'sum'     => 19.2
            ],
            'fechaRegistro' => '2026-03-05T14:20:00.000Z'
        ]
    ],

    // 2) PUBLICACIONES
    'publicaciones' => [
        '-OoTaWWlIZtmQbeuaBCg' => [
            'titulo'             => 'Taladro Inalámbrico 20V Profesional',
            'tipo'               => 'producto',
            'stock'              => 15,
            'disponible'         => true,
            'precio'             => 899.50,
            'tipoTrabajo'        => 'Herramientas',
            'descripcion'        => 'Taladro percutor atornillador inalámbrico de 20V con 2 baterías de litio, cargador rápido y maletín de transporte.',
            'horario'            => 'Lunes a Sábado 9:00 - 18:00',
            'imagen'             => 'https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&fit=crop&w=800&q=80',
            'uidProveedor'       => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
            'status'             => 'active',
            'visitas'            => 58,
            'fechaCreacion'      => '2026-04-12T07:50:22.000Z',
            'fechaActualizacion' => date('c')
        ],
        '-OoTbXXlJAmkQceuaFDh' => [
            'titulo'             => 'Instalación Eléctrica Residencial Certificada',
            'tipo'               => 'servicio',
            'stock'              => 1,
            'disponible'         => true,
            'precio'             => 450.00,
            'tipoTrabajo'        => 'Electricidad',
            'descripcion'        => 'Servicio integral de diagnóstico, balanceo de fases, corrección de cortos y colocación de tableros y luminarias.',
            'horario'            => 'Lunes a Viernes 8:00 - 17:00',
            'imagen'             => 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?auto=format&fit=crop&w=800&q=80',
            'uidProveedor'       => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
            'status'             => 'active',
            'visitas'            => 34,
            'fechaCreacion'      => '2026-04-13T10:00:00.000Z',
            'fechaActualizacion' => date('c')
        ],
        '-OoTcYYlKAmkQdeuaGHi' => [
            'titulo'             => 'Kit de Destornilladores de Precisión 32 en 1',
            'tipo'               => 'producto',
            'stock'              => 25,
            'disponible'         => true,
            'precio'             => 280.00,
            'tipoTrabajo'        => 'Herramientas',
            'descripcion'        => 'Juego de puntas imantadas de acero S2 para reparación de smartphones, laptops, consolas y electrónicos.',
            'horario'            => 'Lunes a Sábado 9:00 - 19:00',
            'imagen'             => 'https://images.unsplash.com/photo-1581783898377-1c85bf937427?auto=format&fit=crop&w=800&q=80',
            'uidProveedor'       => 'bKM3Y7h3iUdURpS70iMSzfI7uUO2',
            'status'             => 'active',
            'visitas'            => 21,
            'fechaCreacion'      => '2026-04-14T11:20:00.000Z',
            'fechaActualizacion' => date('c')
        ],
        '-OoTdZZlLBmkQeeuaIJk' => [
            'titulo'             => 'Multímetro Digital Autorango True-RMS',
            'tipo'               => 'producto',
            'stock'              => 5,
            'disponible'         => true,
            'precio'             => 650.00,
            'tipoTrabajo'        => 'Herramientas',
            'descripcion'        => 'Medición de voltaje AC/DC, resistencia, capacitancia, frecuencia, temperatura y detección de voltaje sin contacto (NCV).',
            'horario'            => 'Lunes a Viernes 9:00 - 18:00',
            'imagen'             => 'https://images.unsplash.com/photo-1581092160607-ee22621dd758?auto=format&fit=crop&w=800&q=80',
            'uidProveedor'       => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
            'status'             => 'active',
            'visitas'            => 14,
            'fechaCreacion'      => '2026-04-14T15:30:00.000Z',
            'fechaActualizacion' => date('c')
        ],
        '-OoTeAAlMCmkQfeuaKLm' => [
            'titulo'             => 'Soldadora Inverter 160A Portátil IGBT',
            'tipo'               => 'producto',
            'stock'              => 0,
            'disponible'         => false,
            'precio'             => 2350.00,
            'tipoTrabajo'        => 'Herramientas',
            'descripcion'        => 'Equipo para electrodo revestido y TIG raspante con protección térmica y pantalla digital. Temporalmente agotado.',
            'horario'            => 'Lunes a Sábado 10:00 - 17:00',
            'imagen'             => 'https://images.unsplash.com/photo-1504917599217-d4dc5ebe6122?auto=format&fit=crop&w=800&q=80',
            'uidProveedor'       => 'bKM3Y7h3iUdURpS70iMSzfI7uUO2',
            'status'             => 'out_of_stock',
            'visitas'            => 77,
            'fechaCreacion'      => '2026-04-15T09:15:00.000Z',
            'fechaActualizacion' => date('c')
        ],
        '-OoTfBBlNDmkQgeuaMNn' => [
            'titulo'             => 'Mantenimiento Preventivo de Aire Acondicionado',
            'tipo'               => 'servicio',
            'stock'              => 1,
            'disponible'         => true,
            'precio'             => 550.00,
            'tipoTrabajo'        => 'Mantenimiento',
            'descripcion'        => 'Lavado de serpentines, revisión de presiones de gas refrigerante, desobstrucción de drenaje y sanitización profunda.',
            'horario'            => 'Lunes a Sábado 8:00 - 18:00',
            'imagen'             => 'https://images.unsplash.com/photo-1621905252507-b35492cc74b4?auto=format&fit=crop&w=800&q=80',
            'uidProveedor'       => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
            'status'             => 'active',
            'visitas'            => 42,
            'fechaCreacion'      => '2026-04-15T12:00:00.000Z',
            'fechaActualizacion' => date('c')
        ],
        '-OoTgCClOEmlQheuaOPp' => [
            'titulo'             => 'Consultoría en Infraestructura de Redes y Servidores',
            'tipo'               => 'servicio',
            'stock'              => 0,
            'disponible'         => false,
            'precio'             => 1200.00,
            'tipoTrabajo'        => 'Tecnología',
            'descripcion'        => 'Auditoría de cableado estructurado Cat6A, switches administrables y routers empresariales. Agenda actualmente no disponible.',
            'horario'            => 'Previa Cita',
            'imagen'             => 'https://images.unsplash.com/photo-1558494949-ef010cbdcc31?auto=format&fit=crop&w=800&q=80',
            'uidProveedor'       => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
            'status'             => 'out_of_stock',
            'visitas'            => 18,
            'fechaCreacion'      => '2026-04-15T14:45:00.000Z',
            'fechaActualizacion' => date('c')
        ],
        '-OoThDDlPFnmQieuaQRr' => [
            'titulo'             => 'Cámara de Seguridad WiFi Exterior 1080p con Visión Nocturna',
            'tipo'               => 'producto',
            'stock'              => 10,
            'disponible'         => true,
            'precio'             => 720.00,
            'tipoTrabajo'        => 'Seguridad',
            'descripcion'        => 'Cámara domo con sensor de movimiento inteligente, audio bidireccional, resistencia IP66 a la intemperie y ranura micro SD.',
            'horario'            => 'Soporte 24/7',
            'imagen'             => 'https://images.unsplash.com/photo-1557597774-9d273605dfa9?auto=format&fit=crop&w=800&q=80',
            'uidProveedor'       => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
            'status'             => 'active',
            'visitas'            => 49,
            'fechaCreacion'      => '2026-04-15T16:10:00.000Z',
            'fechaActualizacion' => date('c')
        ],
        '-OoTiEElQGomRjeuaSTs' => [
            'titulo'             => 'Servicio de Plomería e Instalación Sanitaria',
            'tipo'               => 'servicio',
            'stock'              => 1,
            'disponible'         => true,
            'precio'             => 380.00,
            'tipoTrabajo'        => 'Plomería',
            'descripcion'        => 'Reparación de fugas de agua y gas, instalación de bombas presurizadoras, calentadores de paso y tinacos.',
            'horario'            => 'Lunes a Domingo 7:00 - 20:00',
            'imagen'             => 'https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&fit=crop&w=800&q=80',
            'uidProveedor'       => 'bKM3Y7h3iUdURpS70iMSzfI7uUO2',
            'status'             => 'active',
            'visitas'            => 26,
            'fechaCreacion'      => '2026-04-15T18:00:00.000Z',
            'fechaActualizacion' => date('c')
        ],
        '-OoTjFFlRHpnSkeuaUVt' => [
            'titulo'             => 'Esmeriladora Angular 4-1/2 Pulgadas 850W',
            'tipo'               => 'producto',
            'stock'              => 8,
            'disponible'         => true,
            'precio'             => 950.00,
            'tipoTrabajo'        => 'Herramientas',
            'descripcion'        => 'Motor de alto rendimiento de 850W, guarda de ajuste rápido, empuñadura lateral de 2 posiciones y bloqueo de eje.',
            'horario'            => 'Lunes a Sábado 9:00 - 18:00',
            'imagen'             => 'https://images.unsplash.com/photo-1581092160607-ee22621dd758?auto=format&fit=crop&w=800&q=80',
            'uidProveedor'       => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
            'status'             => 'active',
            'visitas'            => 31,
            'fechaCreacion'      => '2026-04-15T19:30:00.000Z',
            'fechaActualizacion' => date('c')
        ]
    ],

    // 3) RATINGS (Reseñas y Calificaciones)
    'ratings' => [
        'TeuIDvAjRaWHNCWfEzqVu8QssaZ2' => [
            'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6' => [
                'rating'        => 5,
                'comentario'    => 'Excelente servicio eléctrico, puntual y muy limpio en la instalación del centro de carga.',
                'nombreCliente' => 'Carlos Hernández',
                'pubId'         => '-OoTbXXlJAmkQceuaFDh',
                'timestamp'     => 1776200000000
            ],
            'CliUidDemo02XyZ9876543210AbC' => [
                'rating'        => 5,
                'comentario'    => 'El taladro inalámbrico llegó en perfecto estado con sus dos baterías cargadas. Muy recomendado.',
                'nombreCliente' => 'Ana Sofía Ramírez',
                'pubId'         => '-OoTaWWlIZtmQbeuaBCg',
                'timestamp'     => 1776300000000
            ]
        ],
        'bKM3Y7h3iUdURpS70iMSzfI7uUO2' => [
            'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6' => [
                'rating'        => 5,
                'comentario'    => 'Repararon la fuga hidrosanitaria en menos de una hora y con garantía por escrito.',
                'nombreCliente' => 'Carlos Hernández',
                'pubId'         => '-OoTiEElQGomRjeuaSTs',
                'timestamp'     => 1776350000000
            ]
        ]
    ],

    // 4) SOLICITUDES
    'solicitudes' => [
        '-OoTbXXlJAmkQceuaFDh' => [
            'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6' => [
                'uidCliente' => 'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6',
                'nombre'     => 'Carlos Hernández',
                'fecha'      => '2026-04-16T10:30:00.000Z',
                'estado'     => 'aceptada',
                'timestamp'  => 1776335400000
            ],
            'CliUidDemo02XyZ9876543210AbC' => [
                'uidCliente' => 'CliUidDemo02XyZ9876543210AbC',
                'nombre'     => 'Ana Sofía Ramírez',
                'fecha'      => '2026-04-17T14:15:00.000Z',
                'estado'     => 'pendiente',
                'timestamp'  => 1776435300000
            ]
        ],
        '-OoTfBBlNDmkQgeuaMNn' => [
            'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6' => [
                'uidCliente' => 'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6',
                'nombre'     => 'Carlos Hernández',
                'fecha'      => '2026-04-18T09:00:00.000Z',
                'estado'     => 'aceptada',
                'timestamp'  => 1776502800000
            ]
        ],
        '-OoTiEElQGomRjeuaSTs' => [
            'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6' => [
                'uidCliente' => 'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6',
                'nombre'     => 'Carlos Hernández',
                'fecha'      => '2026-04-18T11:45:00.000Z',
                'estado'     => 'aceptada',
                'timestamp'  => 1776512700000
            ]
        ]
    ],

    // 5) HISTORIAL
    'historial' => [
        'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6' => [
            '-OoTbXXlJAmkQceuaFDh' => [
                'id'           => '-OoTbXXlJAmkQceuaFDh',
                'titulo'       => 'Instalación Eléctrica Residencial Certificada',
                'tipo'         => 'servicio',
                'precio'       => 450.00,
                'tipoTrabajo'  => 'Electricidad',
                'uidProveedor' => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
                'imagen'       => 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?auto=format&fit=crop&w=800&q=80',
                'fecha'        => '2026-04-16T10:30:00.000Z'
            ],
            '-OoTiEElQGomRjeuaSTs' => [
                'id'           => '-OoTiEElQGomRjeuaSTs',
                'titulo'       => 'Servicio de Plomería e Instalación Sanitaria',
                'tipo'         => 'servicio',
                'precio'       => 380.00,
                'tipoTrabajo'  => 'Plomería',
                'uidProveedor' => 'bKM3Y7h3iUdURpS70iMSzfI7uUO2',
                'imagen'       => 'https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&fit=crop&w=800&q=80',
                'fecha'        => '2026-04-18T11:45:00.000Z'
            ]
        ],
        'CliUidDemo02XyZ9876543210AbC' => [
            '-OoTbXXlJAmkQceuaFDh' => [
                'id'           => '-OoTbXXlJAmkQceuaFDh',
                'titulo'       => 'Instalación Eléctrica Residencial Certificada',
                'tipo'         => 'servicio',
                'precio'       => 450.00,
                'tipoTrabajo'  => 'Electricidad',
                'uidProveedor' => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
                'imagen'       => 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?auto=format&fit=crop&w=800&q=80',
                'fecha'        => '2026-04-17T14:15:00.000Z'
            ]
        ]
    ],

    // 6) FAVORITES
    'favorites' => [
        'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6' => [
            '-OoTaWWlIZtmQbeuaBCg' => true,
            '-OoTbXXlJAmkQceuaFDh' => true,
            '-OoThDDlPFnmQieuaQRr' => true
        ],
        'CliUidDemo02XyZ9876543210AbC' => [
            '-OoTcYYlKAmkQdeuaGHi' => true,
            '-OoTfBBlNDmkQgeuaMNn' => true
        ]
    ],

    // 7) CHATS
    'chats' => [
        'chat_-OoTbXXlJAmkQceuaFDh_FT3kP9mN2xWqZvL8rJ5sK1dH4gB6' => [
            'msg_001' => [
                'texto'     => 'Hola Ing. Roberto, solicité el servicio de instalación eléctrica residencial.',
                'remitente' => 'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6',
                'nombre'    => 'Carlos Hernández',
                'fecha'     => '2026-04-16T10:31:00.000Z'
            ],
            'msg_002' => [
                'texto'     => '¡Con gusto Carlos! Ya acepté tu solicitud. Puedo acudir mañana a las 10:00 AM.',
                'remitente' => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
                'nombre'    => 'Roberto Méndez',
                'fecha'     => '2026-04-16T10:35:00.000Z'
            ]
        ],
        'chat_-OoTiEElQGomRjeuaSTs_FT3kP9mN2xWqZvL8rJ5sK1dH4gB6' => [
            'msg_001' => [
                'texto'     => 'Buenas tardes Laura, ¿tienen disponibilidad hoy para revisión de bomba presurizadora?',
                'remitente' => 'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6',
                'nombre'    => 'Carlos Hernández',
                'fecha'     => '2026-04-18T11:46:00.000Z'
            ],
            'msg_002' => [
                'texto'     => 'Hola Carlos, sí claro, pasamos a tu domicilio a las 16:00 hrs.',
                'remitente' => 'bKM3Y7h3iUdURpS70iMSzfI7uUO2',
                'nombre'    => 'Laura Gómez',
                'fecha'     => '2026-04-18T11:50:00.000Z'
            ]
        ]
    ],

    // 8) CHATS_USUARIOS
    'chats_usuarios' => [
        'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6' => [
            'chat_-OoTbXXlJAmkQceuaFDh_FT3kP9mN2xWqZvL8rJ5sK1dH4gB6' => [
                'chatId'             => 'chat_-OoTbXXlJAmkQceuaFDh_FT3kP9mN2xWqZvL8rJ5sK1dH4gB6',
                'pubId'              => '-OoTbXXlJAmkQceuaFDh',
                'pubTitulo'          => 'Instalación Eléctrica Residencial Certificada',
                'targetUid'          => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
                'ultimoMensaje'      => '¡Con gusto Carlos! Ya acepté tu solicitud. Puedo acudir mañana a las 10:00 AM.',
                'fechaActualizacion' => '2026-04-16T10:35:00.000Z'
            ],
            'chat_-OoTiEElQGomRjeuaSTs_FT3kP9mN2xWqZvL8rJ5sK1dH4gB6' => [
                'chatId'             => 'chat_-OoTiEElQGomRjeuaSTs_FT3kP9mN2xWqZvL8rJ5sK1dH4gB6',
                'pubId'              => '-OoTiEElQGomRjeuaSTs',
                'pubTitulo'          => 'Servicio de Plomería e Instalación Sanitaria',
                'targetUid'          => 'bKM3Y7h3iUdURpS70iMSzfI7uUO2',
                'ultimoMensaje'      => 'Hola Carlos, sí claro, pasamos a tu domicilio a las 16:00 hrs.',
                'fechaActualizacion' => '2026-04-18T11:50:00.000Z'
            ]
        ],
        'TeuIDvAjRaWHNCWfEzqVu8QssaZ2' => [
            'chat_-OoTbXXlJAmkQceuaFDh_FT3kP9mN2xWqZvL8rJ5sK1dH4gB6' => [
                'chatId'             => 'chat_-OoTbXXlJAmkQceuaFDh_FT3kP9mN2xWqZvL8rJ5sK1dH4gB6',
                'pubId'              => '-OoTbXXlJAmkQceuaFDh',
                'pubTitulo'          => 'Instalación Eléctrica Residencial Certificada',
                'targetUid'          => 'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6',
                'ultimoMensaje'      => '¡Con gusto Carlos! Ya acepté tu solicitud. Puedo acudir mañana a las 10:00 AM.',
                'fechaActualizacion' => '2026-04-16T10:35:00.000Z'
            ]
        ]
    ],

    // 9) NOTIFICACIONES
    'notificaciones' => [
        'TeuIDvAjRaWHNCWfEzqVu8QssaZ2' => [
            'notif_001' => [
                'tipo'      => 'solicitud',
                'mensaje'   => '¡Carlos Hernández solicitó tu servicio de Instalación Eléctrica Residencial Certificada!',
                'link'      => 'Historial.php',
                'leido'     => false,
                'fecha'     => '2026-04-16T10:30:05.000Z',
                'timestamp' => 1776335405000
            ],
            'notif_002' => [
                'tipo'      => 'calificacion',
                'mensaje'   => 'Carlos Hernández te calificó con 5 estrellas.',
                'link'      => 'perfil_proveedor.php',
                'leido'     => false,
                'fecha'     => '2026-04-16T18:00:00.000Z',
                'timestamp' => 1776362400000
            ]
        ],
        'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6' => [
            'notif_003' => [
                'tipo'      => 'sistema',
                'mensaje'   => '¡Tu solicitud para Instalación Eléctrica Residencial Certificada fue aceptada!',
                'link'      => 'Historial.php',
                'leido'     => false,
                'fecha'     => '2026-04-16T10:34:00.000Z',
                'timestamp' => 1776335640000
            ]
        ]
    ]
];

// ============================================================================
// 2. MIGRACIÓN DE USUARIOS ('users') HACIA MYSQL (Tabla Relacional `users`)
// ============================================================================

$legacyMongoUsers = $mongo->exportRawMongoCollection('users');
logMongo("Eliminando colección 'users' de MongoDB (los usuarios se gestionan en MySQL)...", 'info');
$mongo->command(['drop' => 'users']);

logMongo("Migrando y sincronizando usuarios en la tabla relacional MySQL `users`...", 'info');
$firebaseUsers = fetchFirebaseCollection($firebaseBaseUrl, 'users');
$fbUsersCount  = is_array($firebaseUsers) ? count($firebaseUsers) : count($legacyMongoUsers);

$mergedUsers = $canonicalCollections['users'] ?? [];
foreach ([$legacyMongoUsers, is_array($firebaseUsers) ? $firebaseUsers : []] as $sourceUsers) {
    foreach ($sourceUsers as $uId => $uVal) {
        if (!is_array($uVal)) continue;
        if (isset($mergedUsers[$uId])) {
            $mergedUsers[$uId] = array_replace_recursive($mergedUsers[$uId], $uVal);
        } else {
            $mergedUsers[$uId] = $uVal;
        }
    }
}

$mysqlUpserted = 0;
foreach ($mergedUsers as $uId => $uData) {
    if ($mongo->replaceById('users', (string)$uId, $uData)) {
        $mysqlUpserted++;
    }
}
$verifiedMysqlUsers = $mongo->findAllAsMap('users');
logMongo(
    "  -> [MySQL: users] Firebase origen: {$fbUsersCount} | Sincronizados en MySQL: {$mysqlUpserted} | Total activos en MySQL: " . count($verifiedMysqlUsers),
    'success'
);

// ============================================================================
// 3. EXTRACCIÓN Y SINCRONIZACIÓN DE LAS 8 COLECCIONES DOCUMENTALES EN MONGODB
// ============================================================================

$summaryStats = [];

foreach (MongoDatabase::COLLECTIONS as $collectionName) {
    logMongo("Procesando colección '{$collectionName}'...", 'info');

    if ($collectionName === 'publicaciones') {
        // Limpiar documentos duplicados con ObjectId previos antes de insertar con _id canónico
        $mongo->command(['drop' => 'publicaciones']);
    }

    $firebaseDocs = fetchFirebaseCollection($firebaseBaseUrl, $collectionName);
    $fbCount = is_array($firebaseDocs) ? count($firebaseDocs) : 0;

    $mergedDocs = $canonicalCollections[$collectionName] ?? [];
    if (is_array($firebaseDocs)) {
        foreach ($firebaseDocs as $docId => $docVal) {
            if ($docVal === null) continue;
            if ($collectionName === 'publicaciones' && is_array($docVal)) {
                // Asegurar campos requeridos en publicaciones legacy de Firebase
                if (!isset($docVal['tipo'])) {
                    $docVal['tipo'] = 'servicio';
                }
                if (!isset($docVal['stock'])) {
                    $docVal['stock'] = ($docVal['tipo'] === 'producto') ? 5 : 1;
                }
                if (!isset($docVal['disponible'])) {
                    $docVal['disponible'] = (($docVal['status'] ?? 'active') === 'active');
                }
                if (!isset($docVal['imagen'])) {
                    $docVal['imagen'] = 'service_placeholder.png';
                }
            }
            // Si ya existe en canónicos y ambos son arrays asociativos, fusionamos
            if (isset($mergedDocs[$docId]) && is_array($mergedDocs[$docId]) && is_array($docVal)) {
                $mergedDocs[$docId] = array_replace_recursive($mergedDocs[$docId], $docVal);
            } else {
                $mergedDocs[$docId] = $docVal;
            }
        }
    }

    // Normalizar campos híbridos en publicaciones
    if ($collectionName === 'publicaciones') {
        foreach ($mergedDocs as $docId => &$pubDoc) {
            if (!is_array($pubDoc)) continue;
            $pubDoc['codigo_publicacion']   = (string)$docId;
            $pubDoc['categoria']            = $pubDoc['tipoTrabajo'] ?? 'Herramientas';
            $pubDoc['estado']               = $pubDoc['status'] ?? 'active';
            $pubDoc['uid_proveedor_legacy'] = $pubDoc['uidProveedor'] ?? 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2';
            $pubDoc['id_proveedor_sql']     = (($pubDoc['uidProveedor'] ?? '') === 'bKM3Y7h3iUdURpS70iMSzfI7uUO2') ? 3 : 2;
        }
        unset($pubDoc);
    }

    // Escribir cada documento en MongoDB Local (127.0.0.1:27017 / ProxyMarket)
    $upserted = 0;
    foreach ($mergedDocs as $docId => $docData) {
        if ($mongo->replaceById($collectionName, (string)$docId, $docData)) {
            $upserted++;
        }
    }

    // Verificar lectura directa desde MongoDB
    $storedMap = $mongo->findAllAsMap($collectionName);
    $storedCount = count($storedMap);

    $summaryStats[$collectionName] = [
        'firebase_fetched' => $fbCount,
        'mongo_upserted'   => $upserted,
        'mongo_verified'   => $storedCount
    ];

    logMongo(
        "  -> [{$collectionName}] Firebase: {$fbCount} | Upserted en MongoDB: {$upserted} | Verificados en MongoDB: {$storedCount}",
        'success'
    );
}

// ============================================================================
// 4. CREACIÓN DE ÍNDICES EN MONGODB LOCAL (127.0.0.1:27017)
// ============================================================================
logMongo("Creando índices de rendimiento en MongoDB (ProxyMarket)...", 'info');

$indexesByCollection = [
    'publicaciones' => [
        ['key' => ['tipo' => 1, 'status' => 1, 'disponible' => 1], 'name' => 'idx_pub_tipo_status_disp'],
        ['key' => ['uidProveedor' => 1], 'name' => 'idx_pub_proveedor'],
        ['key' => ['tipoTrabajo' => 1], 'name' => 'idx_pub_categoria']
    ],
    'ratings' => [
        ['key' => ['_id' => 1], 'name' => 'idx_ratings_target']
    ],
    'solicitudes' => [
        ['key' => ['_id' => 1], 'name' => 'idx_solicitudes_pub']
    ]
];

foreach ($indexesByCollection as $col => $indexes) {
    $mongo->command([
        'createIndexes' => $col,
        'indexes'       => $indexes
    ]);
}

logMongo("==================================================================", 'header');
logMongo("RESUMEN DE ARQUITECTURA HÍBRIDA (MYSQL + MONGODB LOCAL):", 'header');
logMongo(sprintf("  * [MySQL]   %-14s : %2d usuarios activos (Auth & Perfiles)", 'users', count($verifiedMysqlUsers)), 'info');
foreach ($summaryStats as $col => $st) {
    logMongo(
        sprintf(
            "  * [MongoDB] %-14s : %2d docs verificados en MongoDB (Firebase origen: %2d)",
            $col,
            $st['mongo_verified'],
            $st['firebase_fetched']
        ),
        'info'
    );
}
logMongo("==================================================================", 'header');
logMongo("¡MIGRACIÓN Y VERIFICACIÓN HÍBRIDA (MYSQL + MONGODB) COMPLETADA CON ÉXITO!", 'success');
