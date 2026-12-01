<?php
/**
 * database/subir_mongodb_atlas.php - Cargador Directo a MongoDB Atlas vía ext-mongodb (PHP)
 *
 * Alternativa oficial por terminal cuando MongoDB Compass (>_MONGOSH) trunca pegados largos.
 * Lee `MONGO_URI` y `MONGO_DB` exclusivamente desde `.env` o variables de entorno (sin contraseñas en código).
 *
 * Uso desde PowerShell / CMD:
 *   C:\xampp\php\php.exe database\subir_mongodb_atlas.php
 */

require_once __DIR__ . '/mongo_db.php';

EnvLoader::load();

$uri = trim((string)(proxy_env('MONGO_URI', '') ?: proxy_env('MONGODB_URI', '')));
if ($uri === '' || str_contains($uri, 'REEMPLAZAR_CON_PASSWORD_SEGURO')) {
    fwrite(STDERR, "[ERROR] Define primero MONGO_URI real en tu archivo .env (o variable de entorno).\n");
    fwrite(STDERR, "Ejemplo en .env:\n");
    fwrite(STDERR, "  MONGO_URI=mongodb+srv://TU_USUARIO:TU_PASSWORD@cluster0.xxxxx.mongodb.net/ProxyMarket?retryWrites=true&w=majority\n");
    fwrite(STDERR, "  MONGO_DB=ProxyMarket\n");
    exit(1);
}

$mongo = MongoDatabase::getInstance();
$ping = $mongo->ping();

echo "Conectando a MongoDB Atlas (" . EnvLoader::maskUri($uri) . ")...\n";
if (empty($ping['connected'])) {
    fwrite(STDERR, "[ERROR] No se pudo conectar a MongoDB Atlas: " . ($mongo->getLastError() ?: 'verifica usuario, contraseña e IP permitida en Network Access (0.0.0.0/0)') . "\n");
    exit(1);
}

echo "[OK] Conexión exitosa a base '" . $mongo->getDatabaseName() . "' (modo: " . ($ping['mode'] ?? 'ext-mongodb') . ").\n";

$seedPublicaciones = [
    '-OoTaWWlIZtmQbeuaBCg' => [
        'codigo_publicacion'   => '-OoTaWWlIZtmQbeuaBCg',
        'titulo'               => 'Taladro Inalámbrico 20V Profesional',
        'tipo'                 => 'producto',
        'categoria'            => 'Herramientas',
        'tipoTrabajo'          => 'Herramientas',
        'precio'               => 899.50,
        'stock'                => 15,
        'disponible'           => true,
        'id_proveedor_sql'     => 2,
        'uidProveedor'         => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
        'uid_proveedor_legacy' => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
        'descripcion'          => 'Taladro percutor atornillador inalámbrico de 20V con 2 baterías de litio, cargador rápido y maletín de uso rudo.',
        'horario'              => 'Lunes a Sábado 9:00 - 18:00',
        'horario_atencion'     => 'Lunes a Sábado 9:00 - 18:00',
        'imagen'               => 'https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&fit=crop&w=800&q=80',
        'status'               => 'active',
        'estado'               => 'active',
        'visitas'              => 58,
        'etiquetas'            => ['taladro', 'inalámbrico', '20V', 'percutor', 'batería litio'],
        'ubicacion_cobertura'  => ['municipio' => 'Tulancingo de Bravo', 'estado' => 'Hidalgo', 'radio_cobertura_km' => 40, 'modalidad' => 'hibrido'],
        'atributos_especificos'=> ['marca' => 'DeWalt Industrial', 'modelo' => 'DCD778-20V', 'voltaje' => '20V MAX', 'rpm_max' => 1750, 'incluye_baterias' => 2, 'garantia_meses' => 24],
        'galeria_multimedia'   => [['url' => 'https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&fit=crop&w=800&q=80', 'es_principal' => true]],
        'fechaCreacion'        => '2026-10-12T07:50:22.000Z',
    ],
    '-OoTbXXlJAmkQceuaFDh' => [
        'codigo_publicacion'   => '-OoTbXXlJAmkQceuaFDh',
        'titulo'               => 'Instalación Eléctrica Residencial Certificada',
        'tipo'                 => 'servicio',
        'categoria'            => 'Electricidad',
        'tipoTrabajo'          => 'Electricidad',
        'precio'               => 450.00,
        'stock'                => 1,
        'disponible'           => true,
        'id_proveedor_sql'     => 2,
        'uidProveedor'         => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
        'uid_proveedor_legacy' => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
        'descripcion'          => 'Diagnóstico de carga, cableado estructurado, centros de carga y balanceo de fases bajo norma NOM-001-SEDE.',
        'horario'              => 'Lunes a Viernes 8:00 - 19:00',
        'horario_atencion'     => 'Lunes a Viernes 8:00 - 19:00',
        'imagen'               => 'https://images.unsplash.com/photo-1621905251918-48416bd8575a?auto=format&fit=crop&w=800&q=80',
        'status'               => 'active',
        'estado'               => 'active',
        'visitas'              => 94,
        'etiquetas'            => ['electricista', 'NOM-001', 'centros de carga', 'residencial'],
        'ubicacion_cobertura'  => ['municipio' => 'Tulancingo de Bravo', 'estado' => 'Hidalgo', 'radio_cobertura_km' => 35, 'modalidad' => 'domicilio'],
        'atributos_especificos'=> ['norma_cumplimiento' => 'NOM-001-SEDE-2012', 'tiempo_respuesta_horas' => 2, 'incluye_diagnostico_termografico' => true, 'garantia_mano_obra_dias' => 90],
        'galeria_multimedia'   => [['url' => 'https://images.unsplash.com/photo-1621905251918-48416bd8575a?auto=format&fit=crop&w=800&q=80', 'es_principal' => true]],
        'fechaCreacion'        => '2026-10-14T09:15:00.000Z',
    ],
    '-OoThDDlPFnmQieuaQRr' => [
        'codigo_publicacion'   => '-OoThDDlPFnmQieuaQRr',
        'titulo'               => 'Cámara de Seguridad WiFi Exterior 1080p con Visión Nocturna',
        'tipo'                 => 'producto',
        'categoria'            => 'Seguridad',
        'tipoTrabajo'          => 'Seguridad',
        'precio'               => 720.00,
        'stock'                => 8,
        'disponible'           => true,
        'id_proveedor_sql'     => 2,
        'uidProveedor'         => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
        'uid_proveedor_legacy' => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
        'descripcion'          => 'Cámara IP motorizada PTZ con protección IP66 contra lluvia, detección humana por IA y audio bidireccional.',
        'horario'              => 'Envíos Lunes a Sábado',
        'horario_atencion'     => 'Envíos Lunes a Sábado',
        'imagen'               => 'https://images.unsplash.com/photo-1557597774-9d273605dfa9?auto=format&fit=crop&w=800&q=80',
        'status'               => 'active',
        'estado'               => 'active',
        'visitas'              => 41,
        'etiquetas'            => ['CCTV', 'WiFi', 'IP66', 'seguridad', 'visión nocturna'],
        'ubicacion_cobertura'  => ['municipio' => 'Pachuca de Soto', 'estado' => 'Hidalgo', 'radio_cobertura_km' => 100, 'modalidad' => 'envio_nacional'],
        'atributos_especificos'=> ['resolucion' => '1920x1080 Full HD', 'proteccion_intemperie' => 'IP66', 'almacenamiento_microsd_gb' => 128, 'conectividad' => 'WiFi 2.4GHz + Ethernet RJ45'],
        'galeria_multimedia'   => [['url' => 'https://images.unsplash.com/photo-1557597774-9d273605dfa9?auto=format&fit=crop&w=800&q=80', 'es_principal' => true]],
        'fechaCreacion'        => '2026-10-16T12:30:00.000Z',
    ],
    '-OoTfBBlNDmkQgeuaMNn' => [
        'codigo_publicacion'   => '-OoTfBBlNDmkQgeuaMNn',
        'titulo'               => 'Mantenimiento Preventivo de Aire Acondicionado',
        'tipo'                 => 'servicio',
        'categoria'            => 'Mantenimiento',
        'tipoTrabajo'          => 'Mantenimiento',
        'precio'               => 550.00,
        'stock'                => 1,
        'disponible'           => true,
        'id_proveedor_sql'     => 3,
        'uidProveedor'         => 'bKM3Y7h3iUdURpS70iMSzfI7uUO2',
        'uid_proveedor_legacy' => 'bKM3Y7h3iUdURpS70iMSzfI7uUO2',
        'descripcion'          => 'Lavado a presión de serpentines, revisión de gas refrigerante R410A, limpieza de drenaje y sanitización.',
        'horario'              => 'Lunes a Sábado 9:00 - 17:00',
        'horario_atencion'     => 'Lunes a Sábado 9:00 - 17:00',
        'imagen'               => 'https://images.unsplash.com/photo-1581578731548-c64695cc6952?auto=format&fit=crop&w=800&q=80',
        'status'               => 'active',
        'estado'               => 'active',
        'visitas'              => 37,
        'etiquetas'            => ['minisplit', 'HVAC', 'refrigeración', 'mantenimiento'],
        'ubicacion_cobertura'  => ['municipio' => 'Pachuca de Soto', 'estado' => 'Hidalgo', 'radio_cobertura_km' => 50, 'modalidad' => 'domicilio'],
        'atributos_especificos'=> ['capacidad_soportada' => '1 a 3 Toneladas', 'gas_revision' => 'R410A / R32', 'duracion_estimada_min' => 75],
        'galeria_multimedia'   => [['url' => 'https://images.unsplash.com/photo-1581578731548-c64695cc6952?auto=format&fit=crop&w=800&q=80', 'es_principal' => true]],
        'fechaCreacion'        => '2026-10-18T14:00:00.000Z',
    ],
];

foreach ($seedPublicaciones as $pubId => $doc) {
    $mongo->replaceById('publicaciones', $pubId, $doc);
}

$mongo->replaceById('ratings', 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2', [
    'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6' => [
        'rating' => 5,
        'comentario' => 'Excelente herramienta e instalación impecable cumpliendo la norma eléctrica.',
        'nombreCliente' => 'Carlos Gómez',
        'pubId' => '-OoTaWWlIZtmQbeuaBCg',
        'folioTicketSql' => 'PRX-TKT-20261015-0001',
        'timestamp' => 1760540000000,
    ],
]);

$mongo->replaceById('solicitudes', '-OoTbXXlJAmkQceuaFDh', [
    'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6' => [
        'uidCliente' => 'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6',
        'nombre' => 'Carlos Gómez',
        'fecha' => '2026-10-15T11:00:00.000Z',
        'estado' => 'aceptada',
        'timestamp' => 1760526000000,
    ],
]);

$mongo->replaceById('favorites', 'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6', [
    '-OoTaWWlIZtmQbeuaBCg' => true,
    '-OoTbXXlJAmkQceuaFDh' => true,
]);

$mongo->replaceById('historial', 'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6', [
    '-OoTbXXlJAmkQceuaFDh' => [
        'titulo' => 'Instalación Eléctrica Residencial Certificada',
        'tipoTrabajo' => 'Electricidad',
        'precio' => 450.00,
        'uidProveedor' => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
        'fecha' => '2026-10-15T11:30:00.000Z',
        'folioTicketSql' => 'PRX-TKT-20261015-0001',
    ],
]);

$mongo->replaceById('notificaciones', 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2', [
    'notif_seed_001' => [
        'tipo' => 'compra',
        'mensaje' => 'Nueva orden registrada en ProxyMarket (Folio PRX-TKT-20261015-0001).',
        'link' => 'Historial.php',
        'leido' => false,
        'fecha' => '2026-10-15T11:30:05.000Z',
        'timestamp' => 1760527805000,
    ],
]);

$mongo->replaceById('chats', 'chat_-OoTbXXlJAmkQceuaFDh_FT3kP9mN2xWqZvL8rJ5sK1dH4gB6', [
    'msg_seed_001' => [
        'texto' => 'Hola, ¿tienen disponibilidad para revisión eléctrica mañana?',
        'remitente' => 'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6',
        'nombre' => 'Carlos Gómez',
        'fecha' => '2026-10-15T10:55:00.000Z',
    ],
]);

$mongo->replaceById('chats_usuarios', 'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6', [
    'chat_-OoTbXXlJAmkQceuaFDh_FT3kP9mN2xWqZvL8rJ5sK1dH4gB6' => [
        'pubId' => '-OoTbXXlJAmkQceuaFDh',
        'pubTitulo' => 'Instalación Eléctrica Residencial Certificada',
        'otroUid' => 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2',
        'otroNombre' => 'Roberto Méndez',
        'ultimoMensaje' => 'Hola, ¿tienen disponibilidad para revisión eléctrica mañana?',
        'timestamp' => 1760525700000,
    ],
]);

echo "\n[OK] Colecciones cargadas en MongoDB Atlas (" . $mongo->getDatabaseName() . "):\n";
foreach (MongoDatabase::COLLECTIONS as $col) {
    $docs = $mongo->findAllAsMap($col);
    echo sprintf("  * %-16s : %d documento(s)\n", $col, is_array($docs) ? count($docs) : 0);
}
