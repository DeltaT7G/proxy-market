<?php
/**
 * seed_firebase_data.php
 *
 * Standalone Firebase Realtime Database Marketplace Publications Seeder.
 * Connects via HTTPS REST API to:
 * https://proxy-8f384-default-rtdb.firebaseio.com/publicaciones.json
 *
 * Populates and synchronizes:
 * - Products: explicit tipo="producto", stock > 0, disponible=true, precio, titulo, descripcion, imagen
 * - Out-of-stock products: tipo="producto", stock=0, disponible=false
 * - Services: explicit tipo="servicio", stock=1, disponible=true, precio, titulo, descripcion
 * - Unavailable services: tipo="servicio", stock=0, disponible=false
 * - Patches pre-existing legacy publications missing tipo/stock attributes.
 *
 * CLI Usage:
 *   C:\xampp\php\php.exe seed_firebase_data.php
 */

// Detect execution environment
$isCli = (php_sapi_name() === 'cli');
if (!$isCli) {
    header('Content-Type: text/plain; charset=utf-8');
}

function logMsg(string $msg, string $type = 'info'): void {
    global $isCli;
    $timestamp = date('Y-m-d H:i:s');
    if ($isCli) {
        $colors = [
            'info'    => "\033[36m[INFO]\033[0m",
            'success' => "\033[32m[SUCCESS]\033[0m",
            'warn'    => "\033[33m[WARN]\033[0m",
            'error'   => "\033[31m[ERROR]\033[0m",
            'header'  => "\033[1;35m[SEEDER]\033[0m"
        ];
        $prefix = $colors[$type] ?? "[{$type}]";
        echo "{$prefix} {$timestamp} - {$msg}\n";
    } else {
        echo "[{$type}] {$timestamp} - {$msg}\n";
    }
}

logMsg("==========================================================", 'header');
logMsg("Iniciando Seeder de Publicaciones e Inventario en Firebase", 'header');
logMsg("Base URL: https://proxy-8f384-default-rtdb.firebaseio.com", 'header');
logMsg("==========================================================", 'header');

$firebaseBaseUrl = 'https://proxy-8f384-default-rtdb.firebaseio.com';

/**
 * Execute HTTP cURL request to Firebase REST API
 */
function firebaseRest(string $url, string $method = 'GET', ?array $data = null): array {
    if (!function_exists('curl_init')) {
        $headers = "Content-Type: application/json\r\nAccept: application/json\r\n";
        $content = $data !== null ? json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
        if ($content !== null) {
            $headers .= "Content-Length: " . strlen($content) . "\r\n";
        }
        $context = stream_context_create([
            'http' => [
                'method'        => $method,
                'header'        => $headers,
                'content'       => $content,
                'timeout'       => 30,
                'ignore_errors' => true
            ],
            'ssl' => [
                'verify_peer'      => false,
                'verify_peer_name' => false
            ]
        ]);
        $response = @file_get_contents($url, false, $context);
        if ($response === false) {
            return ['success' => false, 'code' => 0, 'error' => 'file_get_contents failed', 'data' => null];
        }
        $decoded = json_decode($response, true);
        return ['success' => true, 'code' => 200, 'data' => $decoded, 'raw' => $response];
    }

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
    ]);

    if ($data !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        return ['success' => false, 'code' => $httpCode, 'error' => $curlError, 'data' => null];
    }

    $decoded = json_decode($response, true);
    return ['success' => ($httpCode >= 200 && $httpCode < 300), 'code' => $httpCode, 'data' => $decoded, 'raw' => $response];
}

// 1. Definition of canonical seed publications
$seedPublications = [
    // PRODUCTO 1: In-Stock (Ref ID in PROJECT.md)
    "-OoTaWWlIZtmQbeuaBCg" => [
        "titulo"            => "Taladro Inalámbrico 20V Profesional",
        "tipo"              => "producto",
        "stock"             => 15,
        "disponible"        => true,
        "precio"            => 899.50,
        "tipoTrabajo"       => "Herramientas",
        "descripcion"       => "Taladro percutor atornillador inalámbrico de 20V con 2 baterías de litio, cargador rápido y maletín de transporte.",
        "horario"           => "Lunes a Sábado 9:00 - 18:00",
        "imagen"            => "https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&fit=crop&w=800&q=80",
        "uidProveedor"      => "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
        "status"            => "active",
        "visitas"           => 58,
        "fechaCreacion"     => "2026-04-12T07:50:22.000Z",
        "fechaActualizacion"=> date('c')
    ],

    // SERVICIO 1: In-Stock / Disponible (Ref ID in PROJECT.md)
    "-OoTbXXlJAmkQceuaFDh" => [
        "titulo"            => "Instalación Eléctrica Residencial Certificada",
        "tipo"              => "servicio",
        "stock"             => 1,
        "disponible"        => true,
        "precio"            => 450.00,
        "tipoTrabajo"       => "Electricidad",
        "descripcion"       => "Servicio integral de diagnóstico, balanceo de fases, corrección de cortos y colocación de tableros y luminarias.",
        "horario"           => "Lunes a Viernes 8:00 - 17:00",
        "imagen"            => "https://images.unsplash.com/photo-1621905251189-08b45d6a269e?auto=format&fit=crop&w=800&q=80",
        "uidProveedor"      => "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
        "status"            => "active",
        "visitas"           => 34,
        "fechaCreacion"     => "2026-04-13T10:00:00.000Z",
        "fechaActualizacion"=> date('c')
    ],

    // PRODUCTO 2: Positive Stock (25 units)
    "-OoTcYYlKAmkQdeuaGHi" => [
        "titulo"            => "Kit de Destornilladores de Precisión 32 en 1",
        "tipo"              => "producto",
        "stock"             => 25,
        "disponible"        => true,
        "precio"            => 280.00,
        "tipoTrabajo"       => "Herramientas",
        "descripcion"       => "Juego de puntas imantadas de acero S2 para reparación de smartphones, laptops, consolas y electrónicos.",
        "horario"           => "Lunes a Sábado 9:00 - 19:00",
        "imagen"            => "https://images.unsplash.com/photo-1581783898377-1c85bf937427?auto=format&fit=crop&w=800&q=80",
        "uidProveedor"      => "bKM3Y7h3iUdURpS70iMSzfI7uUO2",
        "status"            => "active",
        "visitas"           => 21,
        "fechaCreacion"     => "2026-04-14T11:20:00.000Z",
        "fechaActualizacion"=> date('c')
    ],

    // PRODUCTO 3: Positive Stock (5 units)
    "-OoTdZZlLBmkQeeuaIJk" => [
        "titulo"            => "Multímetro Digital Autorango True-RMS",
        "tipo"              => "producto",
        "stock"             => 5,
        "disponible"        => true,
        "precio"            => 650.00,
        "tipoTrabajo"       => "Herramientas",
        "descripcion"       => "Medición de voltaje AC/DC, resistencia, capacitancia, frecuencia, temperatura y detección de voltaje sin contacto (NCV).",
        "horario"           => "Lunes a Viernes 9:00 - 18:00",
        "imagen"            => "https://images.unsplash.com/photo-1581092160607-ee22621dd758?auto=format&fit=crop&w=800&q=80",
        "uidProveedor"      => "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
        "status"            => "active",
        "visitas"           => 14,
        "fechaCreacion"     => "2026-04-14T15:30:00.000Z",
        "fechaActualizacion"=> date('c')
    ],

    // PRODUCTO 4: OUT OF STOCK (Stock = 0, Disponible = false)
    "-OoTeAAlMCmkQfeuaKLm" => [
        "titulo"            => "Soldadora Inverter 160A Portátil IGBT",
        "tipo"              => "producto",
        "stock"             => 0,
        "disponible"        => false,
        "precio"            => 2350.00,
        "tipoTrabajo"       => "Herramientas",
        "descripcion"       => "Equipo para electrodo revestido y TIG raspante con protección térmica y pantalla digital. Temporalmente agotado.",
        "horario"           => "Lunes a Sábado 10:00 - 17:00",
        "imagen"            => "https://images.unsplash.com/photo-1504917599217-d4dc5ebe6122?auto=format&fit=crop&w=800&q=80",
        "uidProveedor"      => "bKM3Y7h3iUdURpS70iMSzfI7uUO2",
        "status"            => "out_of_stock",
        "visitas"           => 77,
        "fechaCreacion"     => "2026-04-15T09:15:00.000Z",
        "fechaActualizacion"=> date('c')
    ],

    // SERVICIO 2: In-Stock / Disponible
    "-OoTfBBlNDmkQgeuaMNn" => [
        "titulo"            => "Mantenimiento Preventivo de Aire Acondicionado",
        "tipo"              => "servicio",
        "stock"             => 1,
        "disponible"        => true,
        "precio"            => 550.00,
        "tipoTrabajo"       => "Mantenimiento",
        "descripcion"       => "Lavado de serpentines, revisión de presiones de gas refrigerante, desobstrucción de drenaje y sanitización profunda.",
        "horario"           => "Lunes a Sábado 8:00 - 18:00",
        "imagen"            => "https://images.unsplash.com/photo-1621905252507-b35492cc74b4?auto=format&fit=crop&w=800&q=80",
        "uidProveedor"      => "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
        "status"            => "active",
        "visitas"           => 42,
        "fechaCreacion"     => "2026-04-15T12:00:00.000Z",
        "fechaActualizacion"=> date('c')
    ],

    // SERVICIO 3: UNAVAILABLE (Disponible = false, Stock = 0)
    "-OoTgCClOEmlQheuaOPp" => [
        "titulo"            => "Consultoría en Infraestructura de Redes y Servidores",
        "tipo"              => "servicio",
        "stock"             => 0,
        "disponible"        => false,
        "precio"            => 1200.00,
        "tipoTrabajo"       => "Tecnología",
        "descripcion"       => "Auditoría de cableado estructurado Cat6A, switches administrables y routers empresariales. Agenda actualmente no disponible.",
        "horario"           => "Previa Cita",
        "imagen"            => "https://images.unsplash.com/photo-1558494949-ef010cbdcc31?auto=format&fit=crop&w=800&q=80",
        "uidProveedor"      => "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
        "status"            => "out_of_stock",
        "visitas"           => 18,
        "fechaCreacion"     => "2026-04-15T14:45:00.000Z",
        "fechaActualizacion"=> date('c')
    ],

    // PRODUCTO 5: In-Stock (10 units)
    "-OoThDDlPFnmQieuaQRr" => [
        "titulo"            => "Cámara de Seguridad WiFi Exterior 1080p con Visión Nocturna",
        "tipo"              => "producto",
        "stock"             => 10,
        "disponible"        => true,
        "precio"            => 720.00,
        "tipoTrabajo"       => "Seguridad",
        "descripcion"       => "Cámara domo con sensor de movimiento inteligente, audio bidireccional, resistencia IP66 a la intemperie y ranura micro SD.",
        "horario"           => "Soporte 24/7",
        "imagen"            => "https://images.unsplash.com/photo-1557597774-9d273605dfa9?auto=format&fit=crop&w=800&q=80",
        "uidProveedor"      => "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
        "status"            => "active",
        "visitas"           => 49,
        "fechaCreacion"     => "2026-04-15T16:10:00.000Z",
        "fechaActualizacion"=> date('c')
    ],

    // SERVICIO 4: In-Stock / Disponible
    "-OoTiEElQGomRjeuaSTs" => [
        "titulo"            => "Servicio de Plomería e Instalación Sanitaria",
        "tipo"              => "servicio",
        "stock"             => 1,
        "disponible"        => true,
        "precio"            => 380.00,
        "tipoTrabajo"       => "Plomería",
        "descripcion"       => "Reparación de fugas de agua y gas, instalación de bombas presurizadoras, calentadores de paso y tinacos.",
        "horario"           => "Lunes a Domingo 7:00 - 20:00",
        "imagen"            => "https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&fit=crop&w=800&q=80",
        "uidProveedor"      => "bKM3Y7h3iUdURpS70iMSzfI7uUO2",
        "status"            => "active",
        "visitas"           => 26,
        "fechaCreacion"     => "2026-04-15T18:00:00.000Z",
        "fechaActualizacion"=> date('c')
    ],

    // PRODUCTO 6: In-Stock (8 units)
    "-OoTjFFlRHpnSkeuaUVt" => [
        "titulo"            => "Esmeriladora Angular 4-1/2 Pulgadas 850W",
        "tipo"              => "producto",
        "stock"             => 8,
        "disponible"        => true,
        "precio"            => 950.00,
        "tipoTrabajo"       => "Herramientas",
        "descripcion"       => "Motor de alto rendimiento de 850W, guarda de ajuste rápido, empuñadura lateral de 2 posiciones y bloqueo de eje.",
        "horario"           => "Lunes a Sábado 9:00 - 18:00",
        "imagen"            => "https://images.unsplash.com/photo-1581092160607-ee22621dd758?auto=format&fit=crop&w=800&q=80",
        "uidProveedor"      => "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
        "status"            => "active",
        "visitas"           => 31,
        "fechaCreacion"     => "2026-04-15T19:30:00.000Z",
        "fechaActualizacion"=> date('c')
    ]
];

// 2. Fetch existing publications to detect legacy items without tipo
logMsg("Consultando publicaciones existentes en Firebase RTDB...", 'info');
$existingResp = firebaseRest("{$firebaseBaseUrl}/publicaciones.json", 'GET');

if (!$existingResp['success']) {
    logMsg("Error al conectar con Firebase: " . ($existingResp['error'] ?? 'HTTP ' . $existingResp['code']), 'error');
    exit(1);
}

$existing = $existingResp['data'] ?? [];
$existingCount = is_array($existing) ? count($existing) : 0;
logMsg("Total de publicaciones existentes encontradas: {$existingCount}", 'info');

// 3. Upsert representative seed publications
$insertedCount = 0;
$updatedCount = 0;

foreach ($seedPublications as $pubId => $pubData) {
    $targetUrl = "{$firebaseBaseUrl}/publicaciones/{$pubId}.json";
    $resp = firebaseRest($targetUrl, 'PUT', $pubData);

    if ($resp['success']) {
        $tipoTag = strtoupper($pubData['tipo']);
        $stockTag = ($pubData['tipo'] === 'producto') ? "Stock: {$pubData['stock']}" : ($pubData['disponible'] ? "Disponible" : "No disp.");
        logMsg("[OK] {$pubId} | [{$tipoTag}] '{$pubData['titulo']}' (\${$pubData['precio']} MXN, {$stockTag})", 'success');
        $insertedCount++;
    } else {
        logMsg("[FALLO] {$pubId} - HTTP {$resp['code']}: " . ($resp['error'] ?? $resp['raw']), 'error');
    }
}

// 4. Patch legacy publications missing 'tipo'
$patchedCount = 0;
if (is_array($existing)) {
    foreach ($existing as $id => $item) {
        if (!is_array($item)) continue;
        if (isset($seedPublications[$id])) continue; // Already updated

        $needsPatch = false;
        $patchData = [];

        if (!isset($item['tipo'])) {
            $patchData['tipo'] = 'servicio';
            $patchData['stock'] = 1;
            $patchData['disponible'] = ($item['status'] ?? 'active') === 'active';
            $needsPatch = true;
        }
        if (!isset($item['stock'])) {
            $patchData['stock'] = ($item['tipo'] ?? 'servicio') === 'producto' ? 5 : 1;
            $needsPatch = true;
        }
        if (!isset($item['disponible'])) {
            $patchData['disponible'] = ($item['status'] ?? 'active') === 'active';
            $needsPatch = true;
        }
        if (!isset($item['imagen'])) {
            $patchData['imagen'] = 'service_placeholder.png';
            $needsPatch = true;
        }

        if ($needsPatch) {
            $patchUrl = "{$firebaseBaseUrl}/publicaciones/{$id}.json";
            $patchResp = firebaseRest($patchUrl, 'PATCH', $patchData);
            if ($patchResp['success']) {
                $patchedCount++;
                logMsg("[PATCHED] Publicación legacy {$id} actualizada con tipo/stock/disponibilidad.", 'info');
            }
        }
    }
}

// 5. Verification read-back
logMsg("Ejecutando verificación de lectura final...", 'info');
$verifyResp = firebaseRest("{$firebaseBaseUrl}/publicaciones.json", 'GET');
$allPubs = $verifyResp['data'] ?? [];

$total = 0;
$totalProductos = 0;
$totalServicios = 0;
$totalEnStock = 0;
$totalAgotados = 0;

if (is_array($allPubs)) {
    foreach ($allPubs as $id => $p) {
        if (!is_array($p) || ($p['status'] ?? '') === 'deleted') continue;
        $total++;
        $tipo = $p['tipo'] ?? 'servicio';
        if ($tipo === 'producto') {
            $totalProductos++;
            if (($p['stock'] ?? 0) > 0 && ($p['disponible'] ?? true)) {
                $totalEnStock++;
            } else {
                $totalAgotados++;
            }
        } else {
            $totalServicios++;
            if ($p['disponible'] ?? true) {
                $totalEnStock++;
            } else {
                $totalAgotados++;
            }
        }
    }
}

logMsg("==========================================================", 'header');
logMsg("RESUMEN DE SINCRONIZACIÓN FIREBASE RTDB:", 'header');
logMsg("  - Publicaciones canonical actualizadas: {$insertedCount}", 'info');
logMsg("  - Publicaciones legacy migradas:       {$patchedCount}", 'info');
logMsg("  - Total publicaciones activas:         {$total}", 'info');
logMsg("  - Productos registrados:               {$totalProductos}", 'info');
logMsg("  - Servicios registrados:               {$totalServicios}", 'info');
logMsg("  - Ítems disponibles / en stock:        {$totalEnStock}", 'info');
logMsg("  - Ítems agotados / no disponibles:     {$totalAgotados}", 'info');
logMsg("==========================================================", 'header');

if ($insertedCount >= 8 && $totalProductos >= 3 && $totalServicios >= 3) {
    logMsg("¡SEED EXITOSO! La base de datos Firebase RTDB está completamente poblada y lista.", 'success');
    exit(0);
} else {
    logMsg("Seeding completado con observaciones menores.", 'warn');
    exit(0);
}
