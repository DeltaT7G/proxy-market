<?php
if (session_status() === PHP_SESSION_NONE) {
    if (!empty(sys_get_temp_dir()) && is_writable(sys_get_temp_dir())) {
        @ini_set('session.save_path', sys_get_temp_dir());
    }
    @session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/database/mongo_db.php';

$folio = trim($_GET['folio'] ?? '');
$ticketId = (int)($_GET['ticket_id'] ?? 0);

$ticket = null;
$items = [];
$mongoStockMap = [];
$catalogList = [];
$errorMsg = null;

try {
    $pdo = Database::getConnection();

    if (!empty($folio)) {
        $stmt = $pdo->prepare("SELECT * FROM tickets WHERE folio = :folio LIMIT 1");
        $stmt->execute([':folio' => $folio]);
        $ticket = $stmt->fetch();
    } elseif ($ticketId > 0) {
        $stmt = $pdo->prepare("SELECT * FROM tickets WHERE ticket_id = :ticket_id LIMIT 1");
        $stmt->execute([':ticket_id' => $ticketId]);
        $ticket = $stmt->fetch();
    } else {
        $errorMsg = "No se especificó ningún folio o ID de ticket.";
    }

    if ($ticket) {
        $stmtItems = $pdo->prepare("SELECT * FROM ticket_items WHERE ticket_id = :ticket_id ORDER BY id ASC");
        $stmtItems->execute([':ticket_id' => $ticket['ticket_id']]);
        $items = $stmtItems->fetchAll();

        // Lectura cruzada en MongoDB Atlas (Evidencia 6 y 8: datos combinados de ambas bases)
        try {
            $mongo = MongoDatabase::getInstance();
            foreach ($items as $it) {
                $pubKey = (string)($it['item_id_firebase'] ?? '');
                if ($pubKey !== '' && !isset($mongoStockMap[$pubKey])) {
                    $pubDoc = $mongo->findById('publicaciones', $pubKey);
                    if (is_array($pubDoc)) {
                        $mongoStockMap[$pubKey] = [
                            'stock'     => isset($pubDoc['stock']) ? (int)$pubDoc['stock'] : null,
                            'categoria' => (string)($pubDoc['categoria'] ?? $pubDoc['tipoTrabajo'] ?? 'Catálogo'),
                            'disponible'=> !empty($pubDoc['disponible'])
                        ];
                    }
                }
            }
            $allPubs = $mongo->findAllAsMap('publicaciones');
            if (is_array($allPubs)) {
                foreach ($allPubs as $pId => $pDoc) {
                    if (!is_array($pDoc) || ($pDoc['status'] ?? 'active') === 'deleted') continue;
                    $catalogList[] = [
                        'id'     => (string)$pId,
                        'titulo' => (string)($pDoc['titulo'] ?? $pId),
                        'tipo'   => (string)($pDoc['tipo'] ?? 'producto'),
                        'precio' => (float)($pDoc['precio'] ?? 0),
                        'stock'  => (int)($pDoc['stock'] ?? 0)
                    ];
                }
            }
        } catch (Throwable $ignoreMongo) {
            // Si MongoDB no responde, el comprobante relacional sigue mostrándose con resiliencia
        }
    } elseif (!$errorMsg) {
        $errorMsg = "El ticket solicitado no fue encontrado en los registros del sistema.";
    }
} catch (Exception $e) {
    $errorMsg = "Error al consultar la base de datos relacional (MySQL): " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $ticket ? 'Comprobante ' . htmlspecialchars($ticket['folio']) : 'Ticket de Compra'; ?> | Proxy</title>

    <script src="assets/vendor/tailwindcss/tailwind.js"></script>
    <script>
        if (typeof tailwind !== 'undefined') {
            tailwind.config = {
                darkMode: 'class',
                theme: {
                    extend: {
                        colors: {
                            proxy: { blue: '#2563eb', dark: '#1e3a8a', light: '#f8fafc' }
                        }
                    }
                }
            }
        }
    </script>

    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="assets/vendor/fonts/montserrat.css">
    <link rel="stylesheet" href="styles.css">

    <style>
        body { font-family: 'Montserrat', sans-serif; }
        .font-mono { font-family: 'Space Mono', monospace; }
        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(226, 232, 240, 0.9);
        }
        .dark .glass-card {
            background: rgba(30, 41, 59, 0.9);
            border-color: rgba(255, 255, 255, 0.15);
        }
        dialog::backdrop {
            background: rgba(15, 23, 42, 0.7);
            backdrop-filter: blur(4px);
        }

        @media print {
            header, #sidebar, .no-print, footer, dialog { display: none !important; }
            body { background: white !important; color: black !important; padding: 0 !important; }
            .glass-card { box-shadow: none !important; border: 1px solid #ccc !important; }
            main { max-width: 100% !important; margin: 0 !important; padding: 0 !important; }
            .print-full { width: 100% !important; margin: 0 !important; }
        }
    </style>
</head>

<body class="min-h-screen bg-[#F0F7FF] text-[#1E3A8A] dark:bg-[#0f172a] dark:text-white transition-colors duration-300 flex flex-col">

    <!-- HEADER GLOBAL -->
    <div class="no-print">
        <?php include 'header.html'; ?>
    </div>

    <main class="flex-1 max-w-5xl w-full mx-auto px-4 py-8 sm:py-12">

        <?php if ($errorMsg): ?>
            <div class="glass-card rounded-3xl p-8 text-center max-w-md mx-auto shadow-2xl border space-y-4">
                <div class="w-16 h-16 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center text-3xl mx-auto">
                    <i class="fas fa-file-circle-xmark" aria-hidden="true"></i>
                </div>
                <h1 class="text-xl font-black text-slate-800 dark:text-white">Ticket No Disponible</h1>
                <p class="text-xs text-slate-600 dark:text-slate-300"><?php echo htmlspecialchars($errorMsg); ?></p>
                <div class="pt-4 flex flex-col gap-2">
                    <a href="muro_cliente.php" class="px-6 py-3 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition">
                        Volver al Catálogo
                    </a>
                    <a href="perfil_cliente.php?tab=comprobantes" class="px-6 py-3 rounded-2xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-200 font-bold text-xs transition">
                        Ver Mis Comprobantes
                    </a>
                </div>
            </div>
        <?php else: ?>

            <!-- BOTONES DE ACCIÓN Y GESTIÓN CRUD RELACIONAL (NO IMPRIMIBLES) -->
            <div class="no-print mb-6 flex flex-wrap items-center justify-between gap-4">
                <a href="muro_cliente.php" class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-300 hover:text-blue-600 transition">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i>
                    <span>Volver a la Tienda</span>
                </a>

                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="perfil_cliente.php?tab=comprobantes"
                        class="px-4 py-2.5 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition flex items-center gap-2 shadow-sm">
                        <i class="fas fa-list-check" aria-hidden="true"></i>
                        <span>Mis Comprobantes</span>
                    </a>

                    <button type="button" onclick="abrirModalEditarTicket()"
                        class="px-4 py-2.5 rounded-2xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-black tracking-wide transition flex items-center gap-2 shadow-md">
                        <i class="fas fa-pen-to-square" aria-hidden="true"></i>
                        <span>Editar Ticket</span>
                    </button>

                    <button type="button" onclick="abrirModalEliminarTicket()"
                        class="px-4 py-2.5 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black tracking-wide transition flex items-center gap-2 shadow-md">
                        <i class="fas fa-trash-can" aria-hidden="true"></i>
                        <span>Eliminar Ticket</span>
                    </button>

                    <button type="button" onclick="window.print()"
                        class="px-4 py-2.5 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black tracking-wide transition flex items-center gap-2 shadow-lg shadow-blue-500/25">
                        <i class="fas fa-print" aria-hidden="true"></i>
                        <span>Imprimir</span>
                    </button>
                </div>
            </div>

            <!-- ALERTA DE FEEDBACK CRUD -->
            <div id="crudFeedback" role="status" aria-live="polite" class="no-print hidden mb-6 p-4 rounded-2xl text-xs font-bold flex items-center gap-3 shadow-md"></div>

            <!-- COMPROBANTE OFICIAL / TICKET (IMPRIMIBLE) -->
            <div class="glass-card rounded-3xl p-6 sm:p-10 shadow-2xl border print-full space-y-8 bg-white dark:bg-slate-900">

                <!-- ENCABEZADO DEL TICKET -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6 border-b border-slate-200 dark:border-slate-700 pb-6">
                    <div class="space-y-2">
                        <img src="logo_proxy_comp.svg" alt="Proxy Marketplace" class="h-10 w-auto object-contain">
                        <h1 class="text-lg sm:text-xl font-black uppercase tracking-wider text-slate-900 dark:text-white">
                            Comprobante Digital de Compra
                        </h1>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Proxy Marketplace &bull; Integración Híbrida MySQL 8 + MongoDB Atlas
                        </p>
                    </div>

                    <div class="sm:text-right space-y-1.5">
                        <?php
                        $est = strtolower((string)($ticket['estado_pago'] ?? 'completado'));
                        $badgeStyle = in_array($est, ['completado', 'aprobado'], true)
                            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 border-emerald-300 dark:border-emerald-700'
                            : ($est === 'pendiente'
                                ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300 border-amber-300 dark:border-amber-700'
                                : 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300 border-rose-300 dark:border-rose-700');
                        ?>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-black uppercase tracking-wider border shadow-sm <?php echo $badgeStyle; ?>">
                            <i class="fas fa-circle-check" aria-hidden="true"></i>
                            Estado: <?php echo htmlspecialchars(ucfirst($est)); ?>
                        </span>
                        <div class="font-mono text-sm sm:text-base font-black text-slate-900 dark:text-white">
                            <?php echo htmlspecialchars($ticket['folio']); ?>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                            Fecha: <?php echo date('d/m/Y H:i:s', strtotime($ticket['fecha'])); ?>
                        </p>
                    </div>
                </div>

                <!-- METADATOS DE CLIENTE Y PAGO -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 bg-slate-50 dark:bg-slate-800/50 rounded-2xl p-6 border border-slate-100 dark:border-slate-800 text-xs">
                    <div class="space-y-1.5">
                        <h2 class="font-black text-slate-500 dark:text-slate-400 uppercase tracking-widest text-[10px]">Datos del Comprador (Tabla `users` / `tickets`)</h2>
                        <p class="font-extrabold text-slate-900 dark:text-white text-sm">
                            <?php echo htmlspecialchars($ticket['comprador_nombre']); ?>
                        </p>
                        <p class="text-slate-600 dark:text-slate-300 font-semibold">
                            <i class="fas fa-envelope text-slate-400 mr-1" aria-hidden="true"></i> <?php echo htmlspecialchars($ticket['comprador_email']); ?>
                        </p>
                        <p class="text-slate-500 dark:text-slate-400 text-[11px]">
                            FK `user_id` en MySQL: #<?php echo (int)$ticket['user_id']; ?> &bull; Ticket ID: #<?php echo (int)$ticket['ticket_id']; ?>
                        </p>
                    </div>

                    <div class="space-y-1.5 sm:border-l sm:border-slate-200 sm:dark:border-slate-700 sm:pl-6">
                        <h2 class="font-black text-slate-500 dark:text-slate-400 uppercase tracking-widest text-[10px]">Detalles de la Transacción</h2>
                        <p class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                            <i class="fas fa-credit-card text-blue-500" aria-hidden="true"></i>
                            Método: <?php echo htmlspecialchars($ticket['metodo_pago'] ?? 'tarjeta_simulada'); ?> (•••• <?php echo htmlspecialchars($ticket['tarjeta_ultimos4'] ?? '0000'); ?>)
                        </p>
                        <p class="font-mono text-slate-700 dark:text-slate-300 font-bold">
                            Cód. Autorización: <span class="text-emerald-700 dark:text-emerald-400"><?php echo htmlspecialchars($ticket['auth_code'] ?? 'AUTH-000000'); ?></span>
                        </p>
                        <p class="font-mono text-[11px] text-slate-500 dark:text-slate-400">
                            TxID: <?php echo htmlspecialchars($ticket['transaccion_id'] ?? '-'); ?>
                        </p>
                    </div>
                </div>

                <!-- DESGLOSE DE CONCEPTOS (TABLA ticket_items + ESTADO EN MONGODB ATLAS) -->
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                        <h2 class="text-xs font-black uppercase tracking-wider text-slate-700 dark:text-slate-300">
                            Desglose de Conceptos (`ticket_items` en MySQL + Inventario en MongoDB Atlas)
                        </h2>
                        <button type="button" onclick="abrirModalAgregarConcepto()"
                            class="no-print px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-black tracking-wide transition flex items-center gap-1.5 shadow-sm">
                            <i class="fas fa-plus" aria-hidden="true"></i>
                            <span>Agregar Concepto</span>
                        </button>
                    </div>

                    <div class="overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-700">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 uppercase font-black text-[10px] tracking-wider border-b border-slate-200 dark:border-slate-700">
                                <tr>
                                    <th class="py-3 px-4">Concepto / Vínculo MongoDB</th>
                                    <th class="py-3 px-4 text-center">Tipo</th>
                                    <th class="py-3 px-4 text-center">Cant.</th>
                                    <th class="py-3 px-4 text-right">Precio Unit.</th>
                                    <th class="py-3 px-4 text-right">Subtotal</th>
                                    <th class="no-print py-3 px-4 text-center">Acciones SQL</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <?php if (!empty($items)): ?>
                                    <?php foreach ($items as $item): ?>
                                        <?php
                                        $pubKey = (string)($item['item_id_firebase'] ?? '');
                                        $mInfo = $mongoStockMap[$pubKey] ?? null;
                                        ?>
                                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                            <td class="py-3.5 px-4 font-bold text-slate-800 dark:text-white">
                                                <?php echo htmlspecialchars($item['item_title']); ?>
                                                <span class="block text-[10px] text-slate-500 dark:text-slate-400 font-mono">
                                                    Doc MongoDB: <?php echo htmlspecialchars($pubKey); ?>
                                                    <?php if ($mInfo !== null && $item['item_type'] === 'producto'): ?>
                                                        &bull; Stock actual Atlas: <strong><?php echo (int)$mInfo['stock']; ?></strong>
                                                    <?php elseif ($mInfo !== null): ?>
                                                        &bull; Categoría Atlas: <strong><?php echo htmlspecialchars($mInfo['categoria']); ?></strong>
                                                    <?php endif; ?>
                                                </span>
                                            </td>
                                            <td class="py-3.5 px-4 text-center">
                                                <span class="px-2 py-0.5 rounded-lg text-[9px] font-black uppercase tracking-wider <?php echo $item['item_type'] === 'producto' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300' : 'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300'; ?>">
                                                    <?php echo htmlspecialchars($item['item_type']); ?>
                                                </span>
                                            </td>
                                            <td class="py-3.5 px-4 text-center font-bold">
                                                <?php echo (int)$item['quantity']; ?>
                                            </td>
                                            <td class="py-3.5 px-4 text-right font-mono">
                                                $<?php echo number_format($item['unit_price'], 2); ?>
                                            </td>
                                            <td class="py-3.5 px-4 text-right font-black font-mono text-slate-900 dark:text-white">
                                                $<?php echo number_format($item['subtotal'], 2); ?>
                                            </td>
                                            <td class="no-print py-3.5 px-4 text-center">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button"
                                                        onclick='abrirModalEditarConcepto(<?php echo json_encode([
                                                            "id" => (int)$item["id"],
                                                            "item_title" => $item["item_title"],
                                                            "item_type" => $item["item_type"],
                                                            "quantity" => (int)$item["quantity"],
                                                            "unit_price" => (float)$item["unit_price"]
                                                        ], JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'
                                                        aria-label="Editar concepto <?php echo htmlspecialchars($item['item_title']); ?>"
                                                        title="Editar cantidad o título del concepto"
                                                        class="w-9 h-9 rounded-xl bg-amber-100 hover:bg-amber-500 text-amber-800 hover:text-white dark:bg-amber-900/40 dark:text-amber-300 transition flex items-center justify-center">
                                                        <i class="fas fa-pen text-xs" aria-hidden="true"></i>
                                                    </button>
                                                    <button type="button"
                                                        onclick="eliminarConcepto(<?php echo (int)$item['id']; ?>, <?php echo count($items); ?>)"
                                                        aria-label="Eliminar concepto <?php echo htmlspecialchars($item['item_title']); ?>"
                                                        title="Eliminar concepto de ticket_items"
                                                        class="w-9 h-9 rounded-xl bg-rose-100 hover:bg-rose-600 text-rose-700 hover:text-white dark:bg-rose-900/40 dark:text-rose-300 transition flex items-center justify-center">
                                                        <i class="fas fa-trash text-xs" aria-hidden="true"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="py-4 text-center text-slate-500 italic">No se detallaron artículos en este ticket.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- RESUMEN FINANCIERO -->
                <div class="flex justify-end pt-2">
                    <div class="w-full sm:w-72 space-y-2 text-xs font-semibold">
                        <div class="flex justify-between text-slate-600 dark:text-slate-300">
                            <span>Subtotal:</span>
                            <span class="font-mono font-bold">$<?php echo number_format($ticket['subtotal'], 2); ?> <?php echo htmlspecialchars($ticket['moneda']); ?></span>
                        </div>
                        <div class="flex justify-between text-slate-600 dark:text-slate-300">
                            <span>Impuestos (IVA 0%):</span>
                            <span class="font-mono font-bold text-emerald-600">$<?php echo number_format($ticket['impuestos'], 2); ?></span>
                        </div>
                        <div class="flex justify-between text-base font-black border-t-2 border-slate-900 dark:border-white pt-2 text-slate-900 dark:text-white">
                            <span>TOTAL PAGADO:</span>
                            <span class="text-xl text-blue-600 dark:text-blue-400 font-mono">$<?php echo number_format($ticket['total'], 2); ?> <?php echo htmlspecialchars($ticket['moneda']); ?></span>
                        </div>
                    </div>
                </div>

                <!-- NOTA TÉCNICA DE INTEGRACIÓN DUAL -->
                <div class="pt-6 border-t border-slate-200 dark:border-slate-700 text-center text-[11px] text-slate-500 dark:text-slate-400 space-y-1">
                    <p class="font-bold">
                        <i class="fas fa-database text-blue-500 mr-1" aria-hidden="true"></i> Trazabilidad Híbrida (MySQL 8 + MongoDB Atlas) — Proxy Marketplace
                    </p>
                    <p class="leading-relaxed">
                        El encabezado y las líneas de este comprobante residen en las tablas relacionales <code>tickets</code> y <code>ticket_items</code> de MySQL vinculadas a <code>users</code>, mientras que el inventario y atributos variables de cada publicación se sincronizan en tiempo real con la colección <code>publicaciones</code> de MongoDB Atlas.
                    </p>
                </div>

            </div>

            <!-- ========================================================================= -->
            <!-- DIÁLOGOS NATIVOS ACCESIBLES PARA CRUD DE `tickets` Y `ticket_items`      -->
            <!-- ========================================================================= -->

            <!-- 1. EDITAR ENCABEZADO DEL TICKET (UPDATE tickets) -->
            <dialog id="editTicketDialog" aria-labelledby="editTicketTitle" class="rounded-3xl p-0 w-full max-w-lg bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-2xl border border-slate-200 dark:border-slate-700">
                <form id="editTicketForm" class="p-6 sm:p-8 space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-3">
                        <h2 id="editTicketTitle" class="text-lg font-black">Editar Encabezado del Ticket (`tickets`)</h2>
                        <button type="button" onclick="document.getElementById('editTicketDialog').close()" aria-label="Cerrar ventana de edición de ticket" class="w-10 h-10 rounded-full hover:bg-slate-100 dark:hover:bg-slate-700 flex items-center justify-center">
                            <i class="fas fa-times" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="space-y-4 text-xs">
                        <div>
                            <label for="editTicketBuyerName" class="block font-bold mb-1">Nombre del Comprador</label>
                            <input type="text" id="editTicketBuyerName" required value="<?php echo htmlspecialchars($ticket['comprador_nombre']); ?>"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                        </div>
                        <div>
                            <label for="editTicketBuyerEmail" class="block font-bold mb-1">Correo del Comprador</label>
                            <input type="email" id="editTicketBuyerEmail" required value="<?php echo htmlspecialchars($ticket['comprador_email']); ?>"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="editTicketMethod" class="block font-bold mb-1">Método de Pago</label>
                                <select id="editTicketMethod" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                                    <?php foreach (['tarjeta_simulada' => 'Tarjeta Simulada', 'tarjeta_credito' => 'Tarjeta de Crédito', 'tarjeta_debito' => 'Tarjeta de Débito', 'transferencia_spei' => 'Transferencia SPEI'] as $val => $lbl): ?>
                                        <option value="<?php echo $val; ?>" <?php echo ($ticket['metodo_pago'] === $val) ? 'selected' : ''; ?>><?php echo $lbl; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label for="editTicketStatus" class="block font-bold mb-1">Estado del Pago</label>
                                <select id="editTicketStatus" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                                    <?php foreach (['completado' => 'Completado', 'aprobado' => 'Aprobado', 'pendiente' => 'Pendiente', 'rechazado' => 'Rechazado'] as $val => $lbl): ?>
                                        <option value="<?php echo $val; ?>" <?php echo ($ticket['estado_pago'] === $val) ? 'selected' : ''; ?>><?php echo $lbl; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-200 dark:border-slate-700">
                        <button type="button" onclick="document.getElementById('editTicketDialog').close()" class="px-5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-700 font-bold text-xs">Cancelar</button>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-black text-xs">Guardar en MySQL</button>
                    </div>
                </form>
            </dialog>

            <!-- 2. CONFIRMAR ELIMINACIÓN DEL TICKET (DELETE tickets + CASCADE ticket_items) -->
            <dialog id="deleteTicketDialog" aria-labelledby="deleteTicketTitle" class="rounded-3xl p-0 w-full max-w-md bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-2xl border border-slate-200 dark:border-slate-700">
                <div class="p-6 sm:p-8 space-y-5">
                    <div class="flex items-center gap-3 text-rose-600">
                        <i class="fas fa-triangle-exclamation text-2xl" aria-hidden="true"></i>
                        <h2 id="deleteTicketTitle" class="text-lg font-black">¿Eliminar este Ticket?</h2>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        Esta acción eliminará el registro <strong><?php echo htmlspecialchars($ticket['folio']); ?></strong> de la tabla <code>tickets</code> en MySQL, borrará sus conceptos en <code>ticket_items</code> por integridad referencial (<code>ON DELETE CASCADE</code>) y restaurará el stock en <code>publicaciones</code> de MongoDB Atlas.
                    </p>
                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" onclick="document.getElementById('deleteTicketDialog').close()" class="px-5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-700 font-bold text-xs">Conservar Ticket</button>
                        <button type="button" onclick="confirmarEliminarTicket()" class="px-6 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-black text-xs">Sí, Eliminar Ticket</button>
                    </div>
                </div>
            </dialog>

            <!-- 3. AGREGAR CONCEPTO AL TICKET (INSERT ticket_items) -->
            <dialog id="addItemDialog" aria-labelledby="addItemTitle" class="rounded-3xl p-0 w-full max-w-lg bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-2xl border border-slate-200 dark:border-slate-700">
                <form id="addItemForm" class="p-6 sm:p-8 space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-3">
                        <h2 id="addItemTitle" class="text-lg font-black">Agregar Concepto (`ticket_items`)</h2>
                        <button type="button" onclick="document.getElementById('addItemDialog').close()" aria-label="Cerrar ventana de nuevo concepto" class="w-10 h-10 rounded-full hover:bg-slate-100 dark:hover:bg-slate-700 flex items-center justify-center">
                            <i class="fas fa-times" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="space-y-4 text-xs">
                        <div>
                            <label for="addItemCatalogSelect" class="block font-bold mb-1">Publicación de MongoDB Atlas</label>
                            <select id="addItemCatalogSelect" onchange="autocompletarConceptoCatalogo()" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                                <?php foreach ($catalogList as $cItem): ?>
                                    <option value="<?php echo htmlspecialchars($cItem['id']); ?>"
                                        data-titulo="<?php echo htmlspecialchars($cItem['titulo']); ?>"
                                        data-tipo="<?php echo htmlspecialchars($cItem['tipo']); ?>"
                                        data-precio="<?php echo htmlspecialchars((string)$cItem['precio']); ?>">
                                        <?php echo htmlspecialchars($cItem['titulo'] . ' ($' . number_format($cItem['precio'], 2) . ' - ' . $cItem['tipo'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                                <option value="">-- Otro concepto personalizado --</option>
                            </select>
                        </div>
                        <div>
                            <label for="addItemTitleInput" class="block font-bold mb-1">Descripción del Concepto</label>
                            <input type="text" id="addItemTitleInput" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label for="addItemTypeInput" class="block font-bold mb-1">Tipo</label>
                                <select id="addItemTypeInput" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                                    <option value="producto">Producto</option>
                                    <option value="servicio">Servicio</option>
                                </select>
                            </div>
                            <div>
                                <label for="addItemPriceInput" class="block font-bold mb-1">Precio Unit. ($)</label>
                                <input type="number" id="addItemPriceInput" step="0.01" min="0" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                            </div>
                            <div>
                                <label for="addItemQtyInput" class="block font-bold mb-1">Cantidad</label>
                                <input type="number" id="addItemQtyInput" step="1" min="1" value="1" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-200 dark:border-slate-700">
                        <button type="button" onclick="document.getElementById('addItemDialog').close()" class="px-5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-700 font-bold text-xs">Cancelar</button>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs">Insertar Concepto</button>
                    </div>
                </form>
            </dialog>

            <!-- 4. EDITAR CONCEPTO DEL TICKET (UPDATE ticket_items) -->
            <dialog id="editItemDialog" aria-labelledby="editItemDialogTitle" class="rounded-3xl p-0 w-full max-w-md bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-2xl border border-slate-200 dark:border-slate-700">
                <form id="editItemForm" class="p-6 sm:p-8 space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-3">
                        <h2 id="editItemDialogTitle" class="text-lg font-black">Modificar Concepto (`ticket_items`)</h2>
                        <button type="button" onclick="document.getElementById('editItemDialog').close()" aria-label="Cerrar edición de concepto" class="w-10 h-10 rounded-full hover:bg-slate-100 dark:hover:bg-slate-700 flex items-center justify-center">
                            <i class="fas fa-times" aria-hidden="true"></i>
                        </button>
                    </div>

                    <input type="hidden" id="editItemIdHidden">
                    <div class="space-y-4 text-xs">
                        <div>
                            <label for="editItemTitleInput" class="block font-bold mb-1">Nombre del Concepto</label>
                            <input type="text" id="editItemTitleInput" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="editItemPriceInput" class="block font-bold mb-1">Precio Unitario ($)</label>
                                <input type="number" id="editItemPriceInput" step="0.01" min="0" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                            </div>
                            <div>
                                <label for="editItemQtyInput" class="block font-bold mb-1">Cantidad</label>
                                <input type="number" id="editItemQtyInput" step="1" min="1" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-200 dark:border-slate-700">
                        <button type="button" onclick="document.getElementById('editItemDialog').close()" class="px-5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-700 font-bold text-xs">Cancelar</button>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-black text-xs">Actualizar Concepto</button>
                    </div>
                </form>
            </dialog>

            <script>
                const CURRENT_TICKET_ID = <?php echo (int)$ticket['ticket_id']; ?>;
                const CURRENT_FOLIO = <?php echo json_encode($ticket['folio']); ?>;

                function mostrarAlertaCrud(mensaje, exito = true) {
                    const box = document.getElementById('crudFeedback');
                    if (!box) return;
                    box.className = exito
                        ? 'no-print mb-6 p-4 rounded-2xl text-xs font-bold flex items-center gap-3 shadow-md bg-emerald-100 text-emerald-900 border border-emerald-300'
                        : 'no-print mb-6 p-4 rounded-2xl text-xs font-bold flex items-center gap-3 shadow-md bg-rose-100 text-rose-900 border border-rose-300';
                    box.innerHTML = `<i class="fas ${exito ? 'fa-circle-check' : 'fa-circle-exclamation'} text-base" aria-hidden="true"></i><span>${mensaje}</span>`;
                    box.classList.remove('hidden');
                }

                function abrirModalEditarTicket() {
                    document.getElementById('editTicketDialog').showModal();
                }

                function abrirModalEliminarTicket() {
                    document.getElementById('deleteTicketDialog').showModal();
                }

                function autocompletarConceptoCatalogo() {
                    const sel = document.getElementById('addItemCatalogSelect');
                    const opt = sel.options[sel.selectedIndex];
                    if (opt && opt.value) {
                        document.getElementById('addItemTitleInput').value = opt.dataset.titulo || '';
                        document.getElementById('addItemTypeInput').value = opt.dataset.tipo || 'producto';
                        document.getElementById('addItemPriceInput').value = opt.dataset.precio || '0.00';
                    }
                }

                function abrirModalAgregarConcepto() {
                    autocompletarConceptoCatalogo();
                    document.getElementById('addItemDialog').showModal();
                }

                function abrirModalEditarConcepto(item) {
                    document.getElementById('editItemIdHidden').value = item.id;
                    document.getElementById('editItemTitleInput').value = item.item_title;
                    document.getElementById('editItemPriceInput').value = item.unit_price;
                    document.getElementById('editItemQtyInput').value = item.quantity;
                    document.getElementById('editItemQtyInput').disabled = (item.item_type === 'servicio');
                    document.getElementById('editItemDialog').showModal();
                }

                document.getElementById('editTicketForm')?.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    try {
                        const resp = await fetch('api/relational_crud.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                action: 'update_ticket',
                                ticket_id: CURRENT_TICKET_ID,
                                comprador_nombre: document.getElementById('editTicketBuyerName').value.trim(),
                                comprador_email: document.getElementById('editTicketBuyerEmail').value.trim(),
                                metodo_pago: document.getElementById('editTicketMethod').value,
                                estado_pago: document.getElementById('editTicketStatus').value
                            })
                        });
                        const data = await resp.json();
                        if (!resp.ok || !data.success) throw new Error(data.message || 'No se pudo actualizar el ticket.');
                        document.getElementById('editTicketDialog').close();
                        mostrarAlertaCrud(data.message, true);
                        setTimeout(() => window.location.reload(), 700);
                    } catch (err) {
                        mostrarAlertaCrud(err.message, false);
                    }
                });

                async function confirmarEliminarTicket() {
                    try {
                        const resp = await fetch('api/relational_crud.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                action: 'delete_ticket',
                                ticket_id: CURRENT_TICKET_ID,
                                restore_stock: true
                            })
                        });
                        const data = await resp.json();
                        if (!resp.ok || !data.success) throw new Error(data.message || 'Error al eliminar ticket.');
                        document.getElementById('deleteTicketDialog').close();
                        mostrarAlertaCrud(`${data.message} (${data.deleted_items_cascade} líneas eliminadas en cascada). Redirigiendo...`, true);
                        setTimeout(() => { window.location.href = 'perfil_cliente.php?tab=comprobantes'; }, 1100);
                    } catch (err) {
                        document.getElementById('deleteTicketDialog').close();
                        mostrarAlertaCrud(err.message, false);
                    }
                }

                document.getElementById('addItemForm')?.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    try {
                        const resp = await fetch('api/relational_crud.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                action: 'add_ticket_item',
                                ticket_id: CURRENT_TICKET_ID,
                                item_id_firebase: document.getElementById('addItemCatalogSelect').value,
                                item_title: document.getElementById('addItemTitleInput').value.trim(),
                                item_type: document.getElementById('addItemTypeInput').value,
                                unit_price: parseFloat(document.getElementById('addItemPriceInput').value),
                                quantity: parseInt(document.getElementById('addItemQtyInput').value, 10)
                            })
                        });
                        const data = await resp.json();
                        if (!resp.ok || !data.success) throw new Error(data.message || 'No se pudo agregar el concepto.');
                        document.getElementById('addItemDialog').close();
                        mostrarAlertaCrud(data.message, true);
                        setTimeout(() => window.location.reload(), 700);
                    } catch (err) {
                        mostrarAlertaCrud(err.message, false);
                    }
                });

                document.getElementById('editItemForm')?.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    try {
                        const resp = await fetch('api/relational_crud.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                action: 'update_ticket_item',
                                ticket_id: CURRENT_TICKET_ID,
                                item_id: parseInt(document.getElementById('editItemIdHidden').value, 10),
                                item_title: document.getElementById('editItemTitleInput').value.trim(),
                                unit_price: parseFloat(document.getElementById('editItemPriceInput').value),
                                quantity: parseInt(document.getElementById('editItemQtyInput').value, 10)
                            })
                        });
                        const data = await resp.json();
                        if (!resp.ok || !data.success) throw new Error(data.message || 'No se pudo modificar el concepto.');
                        document.getElementById('editItemDialog').close();
                        mostrarAlertaCrud(data.message, true);
                        setTimeout(() => window.location.reload(), 700);
                    } catch (err) {
                        mostrarAlertaCrud(err.message, false);
                    }
                });

                async function eliminarConcepto(itemId, totalItems) {
                    if (totalItems <= 1) {
                        mostrarAlertaCrud('Este es el único concepto del ticket. Usa "Eliminar Ticket" arriba para cancelar la orden completa.', false);
                        return;
                    }
                    if (!confirm('¿Eliminar este concepto de ticket_items en MySQL y devolver su stock a MongoDB?')) return;
                    try {
                        const resp = await fetch('api/relational_crud.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                action: 'delete_ticket_item',
                                ticket_id: CURRENT_TICKET_ID,
                                item_id: itemId
                            })
                        });
                        const data = await resp.json();
                        if (!resp.ok || !data.success) throw new Error(data.message || 'Error al eliminar concepto.');
                        mostrarAlertaCrud(data.message, true);
                        setTimeout(() => window.location.reload(), 700);
                    } catch (err) {
                        mostrarAlertaCrud(err.message, false);
                    }
                }
            </script>

        <?php endif; ?>

    </main>

    <!-- FOOTER -->
    <footer class="no-print mt-auto py-6 border-t border-slate-200 dark:border-slate-800 text-center text-xs text-slate-500 dark:text-slate-400">
        <p>&copy; <?php echo date('Y'); ?> Proxy Marketplace — Todos los derechos reservados.</p>
    </footer>

</body>
</html>
