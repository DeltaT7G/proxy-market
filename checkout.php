<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$userNombre = $_SESSION['user_nombre'] ?? 'Carlos Gómez Martínez';
$userEmail = $_SESSION['user_email'] ?? 'cliente.demo@proxy.test';
$userId = $_SESSION['user_id'] ?? 1;
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout & Pago Simulado | Proxy Marketplace</title>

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
        .glass-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(226, 232, 240, 0.8);
        }
        .dark .glass-card {
            background: rgba(30, 41, 59, 0.75);
            border-color: rgba(255, 255, 255, 0.1);
        }
        .card-visual {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 50%, #1e40af 100%);
            box-shadow: 0 20px 35px -10px rgba(37, 99, 235, 0.4);
        }
    </style>
</head>

<body class="min-h-screen bg-[#F0F7FF] text-[#1E3A8A] dark:bg-[#0f172a] dark:text-white transition-colors duration-300 flex flex-col">

    <!-- HEADER GLOBAL -->
    <?php include 'header.html'; ?>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <!-- BREADCRUMB -->
        <nav aria-label="Ruta de navegación" class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-4">
            <a href="muro_cliente.php" class="hover:text-blue-600 transition">Marketplace</a>
            <i class="fas fa-chevron-right text-[10px]" aria-hidden="true"></i>
            <a href="carrito.php" class="hover:text-blue-600 transition">Carrito</a>
            <i class="fas fa-chevron-right text-[10px]" aria-hidden="true"></i>
            <span class="text-blue-600 dark:text-blue-400 font-bold">Pasarela de Pago Simulada</span>
        </nav>

        <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-slate-900 dark:text-white mb-6">
            Checkout e Integración Híbrida (MySQL + MongoDB Atlas)
        </h1>

        <!-- BANNER DE SIMULACIÓN ACADÉMICA DESTACADO -->
        <div class="mb-8 p-5 rounded-3xl bg-gradient-to-r from-amber-500/15 via-blue-500/10 to-indigo-500/15 border-2 border-amber-400/50 dark:border-amber-500/40 shadow-lg flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-amber-500 text-white flex items-center justify-center text-2xl shadow-md shrink-0">
                    <i class="fas fa-flask-vial"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-500 text-white">
                            Modo Simulación Académica
                        </span>
                        <span class="text-xs font-extrabold text-amber-700 dark:text-amber-300">Entorno de Pruebas</span>
                    </div>
                    <p class="text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 mt-1">
                        <strong>Modo Simulación:</strong> Esta es una pasarela de pruebas académicas. No se efectúan cobros monetarios reales ni llamadas a pasarelas con cobro real.
                    </p>
                </div>
            </div>
            <div class="shrink-0 text-xs font-bold text-slate-500 dark:text-slate-400 bg-white/70 dark:bg-slate-800/80 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700">
                <i class="fas fa-shield-alt text-emerald-500"></i> Simulación Segura
            </div>
        </div>

        <!-- LAYOUT SPLIT: 2 COLUMNAS -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

            <!-- COLUMNA IZQUIERDA: RESUMEN DE LA ORDEN & COMPRADOR (5 COLS) -->
            <div class="lg:col-span-5 space-y-6">

                <!-- DATOS DEL COMPRADOR -->
                <div class="glass-card rounded-3xl p-6 shadow-xl border">
                    <h2 class="text-base font-black tracking-wide uppercase text-slate-800 dark:text-white flex items-center gap-2 mb-4 border-b border-slate-200 dark:border-slate-700 pb-3">
                        <i class="fas fa-user-circle text-blue-600"></i>
                        Datos del Comprador
                    </h2>
                    <div class="space-y-4 text-xs">
                        <div>
                            <label for="custNameInput" class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Nombre Completo:</label>
                            <input type="text" id="custNameInput" value="<?php echo htmlspecialchars($userNombre); ?>"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-800 dark:text-white text-xs font-bold focus:ring-2 focus:ring-blue-500 outline-none">
                        </div>
                        <div>
                            <label for="custEmailInput" class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Correo Electrónico:</label>
                            <input type="email" id="custEmailInput" value="<?php echo htmlspecialchars($userEmail); ?>"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-800 dark:text-white text-xs font-bold focus:ring-2 focus:ring-blue-500 outline-none">
                        </div>
                        <input type="hidden" id="custUserId" value="<?php echo (int)$userId; ?>">
                    </div>
                </div>

                <!-- ARTÍCULOS DE LA ORDEN -->
                <div class="glass-card rounded-3xl p-6 shadow-xl border">
                    <div class="flex justify-between items-center mb-4 border-b border-slate-200 dark:border-slate-700 pb-3">
                        <h2 class="text-base font-black tracking-wide uppercase text-slate-800 dark:text-white flex items-center gap-2">
                            <i class="fas fa-receipt text-blue-600"></i>
                            Artículos en la Orden
                        </h2>
                        <a href="carrito.php" class="text-xs font-bold text-blue-600 hover:underline">Editar</a>
                    </div>

                    <div id="checkoutItemsList" class="divide-y divide-slate-100 dark:divide-slate-800 max-h-72 overflow-y-auto pr-1 space-y-3">
                        <!-- Loaded dynamically from cart.js -->
                    </div>

                    <!-- TOTALES -->
                    <div class="pt-4 mt-4 border-t border-slate-200 dark:border-slate-700 space-y-2 text-xs font-semibold">
                        <div class="flex justify-between">
                            <span class="text-slate-500 dark:text-slate-400">Subtotal:</span>
                            <span id="checkoutSubtotal" class="font-bold text-slate-800 dark:text-white">$0.00 MXN</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500 dark:text-slate-400">Impuestos (IVA 0%):</span>
                            <span class="font-bold text-emerald-600">$0.00 MXN</span>
                        </div>
                        <div class="flex justify-between text-base font-black pt-2 border-t border-slate-200 dark:border-slate-700">
                            <span class="text-slate-900 dark:text-white">TOTAL:</span>
                            <span id="checkoutTotal" class="text-2xl text-blue-600 dark:text-blue-400">$0.00 MXN</span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- COLUMNA DERECHA: FORMULARIO DE PAGO & PRESETS (7 COLS) -->
            <div class="lg:col-span-7 space-y-6">

                <!-- CHIPS DE PRUEBA PRECONFIGURADOS -->
                <div class="glass-card rounded-3xl p-6 shadow-xl border">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-300 flex items-center gap-2">
                            <i class="fas fa-microchip text-blue-600" aria-hidden="true"></i>
                            Chips de Prueba Rápidos (Haz Clic para Auto-Completar)
                        </h2>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <button type="button" onclick="cargarPreset('aprobada')"
                            class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 border border-emerald-300 dark:border-emerald-700 text-left transition flex items-center gap-3 group">
                            <span class="w-3 h-3 rounded-full bg-emerald-500 shrink-0 group-hover:scale-125 transition"></span>
                            <div>
                                <p class="text-xs font-black text-emerald-800 dark:text-emerald-300">Tarjeta Aprobada</p>
                                <p class="text-[11px] text-emerald-600 dark:text-emerald-400 font-mono">•••• 9010 | 12/28 | 123</p>
                            </div>
                        </button>

                        <button type="button" onclick="cargarPreset('sin_fondos')"
                            class="p-3 rounded-2xl bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 dark:hover:bg-rose-900/60 border border-rose-300 dark:border-rose-700 text-left transition flex items-center gap-3 group">
                            <span class="w-3 h-3 rounded-full bg-rose-500 shrink-0 group-hover:scale-125 transition"></span>
                            <div>
                                <p class="text-xs font-black text-rose-800 dark:text-rose-300">Fondos Insuficientes</p>
                                <p class="text-[11px] text-rose-600 dark:text-rose-400 font-mono">•••• 9999 | 12/28 | 123</p>
                            </div>
                        </button>

                        <button type="button" onclick="cargarPreset('cvv_invalido')"
                            class="p-3 rounded-2xl bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 dark:hover:bg-amber-900/60 border border-amber-300 dark:border-amber-700 text-left transition flex items-center gap-3 group">
                            <span class="w-3 h-3 rounded-full bg-amber-500 shrink-0 group-hover:scale-125 transition"></span>
                            <div>
                                <p class="text-xs font-black text-amber-800 dark:text-amber-300">CVV Incorrecto</p>
                                <p class="text-[11px] text-amber-600 dark:text-amber-400 font-mono">•••• 9010 | 12/28 | 000</p>
                            </div>
                        </button>

                        <button type="button" onclick="cargarPreset('vencida')"
                            class="p-3 rounded-2xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 border border-slate-300 dark:border-slate-600 text-left transition flex items-center gap-3 group">
                            <span class="w-3 h-3 rounded-full bg-slate-400 shrink-0 group-hover:scale-125 transition"></span>
                            <div>
                                <p class="text-xs font-black text-slate-800 dark:text-slate-300">Tarjeta Vencida</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">•••• 9010 | 01/22 | 123</p>
                            </div>
                        </button>
                    </div>
                </div>

                <!-- FORMULARIO DE TARJETA SIMULADA -->
                <div class="glass-card rounded-3xl p-6 sm:p-8 shadow-2xl border space-y-6">
                    <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-3">
                        <h2 class="text-lg font-black tracking-wide uppercase text-slate-800 dark:text-white flex items-center gap-2">
                            <i class="fas fa-credit-card text-blue-600"></i>
                            Detalles de la Tarjeta Simulada
                        </h2>
                        <div id="cardBrandIcon" class="text-2xl text-blue-600">
                            <i class="fab fa-cc-visa"></i>
                        </div>
                    </div>

                    <!-- TARJETA VISUAL INTERACTIVA -->
                    <div class="card-visual rounded-2xl p-6 text-white text-shadow space-y-4 max-w-sm mx-auto select-none">
                        <div class="flex justify-between items-center">
                            <span class="text-xs font-black uppercase tracking-widest opacity-80">Tarjeta Simulada</span>
                            <span id="previewBrand" class="text-2xl font-black italic"><i class="fab fa-cc-visa"></i></span>
                        </div>
                        <div class="py-2">
                            <p id="previewNumber" class="text-xl sm:text-2xl font-mono tracking-wider font-extrabold">
                                4000 1234 5678 9010
                            </p>
                        </div>
                        <div class="flex justify-between items-end text-xs font-mono">
                            <div>
                                <span class="text-[9px] uppercase tracking-wider block opacity-70">Titular</span>
                                <span id="previewHolder" class="font-bold text-sm tracking-wide">CARLOS GOMEZ</span>
                            </div>
                            <div>
                                <span class="text-[9px] uppercase tracking-wider block opacity-70">Expira</span>
                                <span id="previewExpiry" class="font-bold text-sm">12/28</span>
                            </div>
                        </div>
                    </div>

                    <!-- CAMPOS DEL FORMULARIO -->
                    <form id="paymentForm" onsubmit="event.preventDefault(); procesarPagoSimulado();" class="space-y-4">
                        <div>
                            <label for="cardHolderInput" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                Nombre del Titular en la Tarjeta
                            </label>
                            <input type="text" id="cardHolderInput" required placeholder="Como aparece en la tarjeta"
                                value="Carlos Gómez"
                                oninput="actualizarPreviewTarjeta()"
                                class="w-full px-4 py-3 rounded-2xl border-2 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-bold text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition">
                        </div>

                        <div>
                            <label for="cardNumberInput" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                Número de Tarjeta (16 Dígitos)
                            </label>
                            <div class="relative">
                                <input type="text" id="cardNumberInput" required maxlength="19"
                                    placeholder="4000 1234 5678 9010" value="4000 1234 5678 9010"
                                    oninput="formatearNumeroTarjeta(this); actualizarPreviewTarjeta();"
                                    class="w-full px-4 py-3 pr-12 rounded-2xl border-2 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-mono font-bold text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition">
                                <span class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 text-lg" id="inputBrandBadge" aria-hidden="true">
                                    <i class="fab fa-cc-visa"></i>
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="cardExpiryInput" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                    Expiración (MM/AA)
                                </label>
                                <input type="text" id="cardExpiryInput" required maxlength="5"
                                    placeholder="MM/AA" value="12/28"
                                    oninput="formatearExpiracion(this); actualizarPreviewTarjeta();"
                                    class="w-full px-4 py-3 text-center rounded-2xl border-2 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-mono font-bold text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition">
                            </div>

                            <div>
                                <label for="cardCvvInput" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5 flex items-center justify-between">
                                    <span>CVV / CVC</span>
                                    <i class="fas fa-question-circle text-slate-400 text-[10px]" title="3 dígitos al reverso" aria-hidden="true"></i>
                                </label>
                                <input type="password" id="cardCvvInput" required maxlength="4"
                                    placeholder="123" value="123"
                                    class="w-full px-4 py-3 text-center rounded-2xl border-2 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-mono font-bold text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition">
                            </div>
                        </div>

                        <!-- ALERTA DE ERROR / FEEDBACK EN PANTALLA -->
                        <div id="paymentAlert" role="alert" aria-live="assertive" class="hidden p-4 rounded-2xl text-xs font-bold flex items-center gap-3"></div>

                        <!-- BOTON CONFIRMAR Y PAGAR -->
                        <div class="pt-4">
                            <button type="submit" id="btnSubmitPayment"
                                class="w-full py-4 px-8 rounded-2xl bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-700 hover:from-blue-500 hover:to-indigo-600 text-white font-black text-base flex items-center justify-center gap-3 shadow-xl shadow-blue-500/30 transition-all transform hover:-translate-y-0.5 active:scale-95 disabled:opacity-50 disabled:pointer-events-none">
                                <span id="btnText">Confirmar y Pagar Orden</span>
                                <i id="btnIcon" class="fas fa-lock"></i>
                            </button>
                        </div>
                    </form>
                </div>

            </div>

        </div>

    </main>

    <!-- FOOTER -->
    <footer class="mt-auto py-6 border-t border-slate-200 dark:border-slate-800 text-center text-xs text-slate-500 dark:text-slate-400">
        <p>&copy; <?php echo date('Y'); ?> Proxy Marketplace — Pasarela de Pago Simulada Segura.</p>
    </footer>

    <!-- SCRIPT DE CHECKOUT -->
    <script>
        // Preset selector
        function cargarPreset(tipo) {
            const num = document.getElementById('cardNumberInput');
            const exp = document.getElementById('cardExpiryInput');
            const cvv = document.getElementById('cardCvvInput');
            const holder = document.getElementById('cardHolderInput');

            if (tipo === 'aprobada') {
                num.value = '4000 1234 5678 9010';
                exp.value = '12/28';
                cvv.value = '123';
                holder.value = 'Carlos Gómez';
            } else if (tipo === 'sin_fondos') {
                num.value = '4000 0000 0000 9999';
                exp.value = '12/28';
                cvv.value = '123';
                holder.value = 'Sin Fondos';
            } else if (tipo === 'cvv_invalido') {
                num.value = '4000 1234 5678 9010';
                exp.value = '12/28';
                cvv.value = '000';
                holder.value = 'CVV Erróneo';
            } else if (tipo === 'vencida') {
                num.value = '4000 1234 5678 9010';
                exp.value = '01/22';
                cvv.value = '123';
                holder.value = 'Tarjeta Expirada';
            }

            actualizarPreviewTarjeta();
        }

        // Formateador de tarjeta
        function formatearNumeroTarjeta(input) {
            let val = input.value.replace(/\D/g, '').substring(0, 16);
            let formatted = val.match(/.{1,4}/g)?.join(' ') || val;
            input.value = formatted;
        }

        // Formateador de fecha
        function formatearExpiracion(input) {
            let val = input.value.replace(/\D/g, '').substring(0, 4);
            if (val.length >= 3) {
                input.value = val.substring(0, 2) + '/' + val.substring(2);
            } else {
                input.value = val;
            }
        }

        // Detección de marca y actualización de previsualización
        function actualizarPreviewTarjeta() {
            const rawNum = document.getElementById('cardNumberInput').value.replace(/\s+/g, '');
            const holder = document.getElementById('cardHolderInput').value || 'TITULAR DE LA TARJETA';
            const exp = document.getElementById('cardExpiryInput').value || 'MM/AA';

            document.getElementById('previewHolder').innerText = holder.toUpperCase();
            document.getElementById('previewExpiry').innerText = exp;

            // Mascarado de visualización
            if (rawNum.length > 0) {
                let formatted = rawNum.match(/.{1,4}/g)?.join(' ') || rawNum;
                document.getElementById('previewNumber').innerText = formatted;
            } else {
                document.getElementById('previewNumber').innerText = '•••• •••• •••• ••••';
            }

            // Detección de marca
            const brandIcon = document.getElementById('cardBrandIcon');
            const previewBrand = document.getElementById('previewBrand');
            const inputBrand = document.getElementById('inputBrandBadge');

            let iconHtml = '<i class="far fa-credit-card"></i>';
            if (rawNum.startsWith('4')) {
                iconHtml = '<i class="fab fa-cc-visa text-blue-500"></i>';
            } else if (/^5[1-5]/.test(rawNum) || /^2[2-7]/.test(rawNum)) {
                iconHtml = '<i class="fab fa-cc-mastercard text-orange-500"></i>';
            } else if (/^3[47]/.test(rawNum)) {
                iconHtml = '<i class="fab fa-cc-amex text-cyan-500"></i>';
            }

            brandIcon.innerHTML = iconHtml;
            previewBrand.innerHTML = iconHtml;
            inputBrand.innerHTML = iconHtml;
        }

        // Cargar ítems del carrito en el resumen
        function cargarResumenCheckout() {
            const cart = ProxyCart.getCart();
            const listEl = document.getElementById('checkoutItemsList');
            const subtotalEl = document.getElementById('checkoutSubtotal');
            const totalEl = document.getElementById('checkoutTotal');

            if (!cart || cart.length === 0) {
                listEl.innerHTML = `
                    <div class="p-6 text-center text-slate-400 text-xs">
                        Tu carrito está vacío. <a href="muro_cliente.php" class="text-blue-500 font-bold underline">Volver a la tienda</a>
                    </div>
                `;
                document.getElementById('btnSubmitPayment').disabled = true;
                return;
            }

            listEl.innerHTML = '';
            cart.forEach(it => {
                const isProd = (it.tipo || 'producto').toLowerCase() === 'producto';
                const price = parseFloat(it.precio) || 0;
                const qty = parseInt(it.cantidad, 10) || 1;
                const lineTot = price * qty;
                const img = it.imagen && it.imagen.startsWith('http') ? it.imagen : (it.imagen || 'service_placeholder.png');

                const row = document.createElement('div');
                row.className = 'py-2 flex items-center justify-between gap-3 text-xs';
                row.innerHTML = `
                    <div class="flex items-center gap-2.5 truncate">
                        <img src="${img}" alt="${(it.titulo || 'Artículo de la orden').replace(/"/g, '&quot;')}" class="w-10 h-10 object-cover rounded-xl border border-slate-200 dark:border-slate-700 shrink-0" onerror="this.src='service_placeholder.png'">
                        <div class="truncate">
                            <p class="font-extrabold text-slate-800 dark:text-white truncate">${it.titulo || 'Artículo'}</p>
                            <p class="text-[10px] text-slate-400">
                                ${qty} x $${price.toFixed(2)} (${isProd ? 'Producto' : 'Servicio'})
                            </p>
                        </div>
                    </div>
                    <span class="font-extrabold text-slate-900 dark:text-white shrink-0">$${lineTot.toFixed(2)}</span>
                `;
                listEl.appendChild(row);
            });

            const totals = ProxyCart.getCartTotals();
            subtotalEl.innerText = `$${totals.subtotal.toFixed(2)} MXN`;
            totalEl.innerText = `$${totals.total.toFixed(2)} MXN`;
        }

        // Envío y orquestación del pago simulado
        async function procesarPagoSimulado() {
            const cart = ProxyCart.getCart();
            if (!cart || cart.length === 0) {
                alert("Tu carrito está vacío. Agrega artículos antes de pagar.");
                window.location.href = 'muro_cliente.php';
                return;
            }

            const alertBox = document.getElementById('paymentAlert');
            alertBox.classList.add('hidden');
            alertBox.className = 'hidden p-4 rounded-2xl text-xs font-bold flex items-center gap-3';

            const btn = document.getElementById('btnSubmitPayment');
            const btnText = document.getElementById('btnText');
            const btnIcon = document.getElementById('btnIcon');

            // Deshabilitar botón y activar spinner
            btn.disabled = true;
            btnText.innerText = 'Procesando pago y verificando stock...';
            btnIcon.className = 'fas fa-circle-notch fa-spin';

            const cardHolder = document.getElementById('cardHolderInput').value.trim();
            const cardNumber = document.getElementById('cardNumberInput').value.replace(/\s+/g, '');
            const cardExpiry = document.getElementById('cardExpiryInput').value.trim();
            const cardCvv = document.getElementById('cardCvvInput').value.trim();
            const custName = document.getElementById('custNameInput').value.trim();
            const custEmail = document.getElementById('custEmailInput').value.trim();
            const custUserId = parseInt(document.getElementById('custUserId').value, 10) || 1;

            const payload = {
                user_id: custUserId,
                comprador_nombre: custName,
                comprador_email: custEmail,
                items: cart,
                payment: {
                    card_holder: cardHolder,
                    card_number: cardNumber,
                    exp_date: cardExpiry,
                    cvv: cardCvv
                }
            };

            try {
                const response = await fetch('api/procesar_pago.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });

                let result;
                const rawText = await response.text();
                try {
                    result = JSON.parse(rawText);
                } catch (jsonErr) {
                    console.error("Respuesta no JSON del servidor:", rawText);
                    result = {
                        success: false,
                        message: "Error en el servidor al generar la respuesta. Por favor intenta de nuevo."
                    };
                }

                if (response.ok && result.success) {
                    // ÉXITO: Vaciar carrito reactivo y redirigir al ticket
                    ProxyCart.clearCart();
                    window.location.href = `ticket.php?folio=${encodeURIComponent(result.ticket.folio)}`;
                } else {
                    // ERROR O RECHAZO: NO vaciar carrito, mostrar mensaje amigable
                    btn.disabled = false;
                    btnText.innerText = 'Confirmar y Pagar Orden';
                    btnIcon.className = 'fas fa-lock';

                    alertBox.classList.remove('hidden');
                    alertBox.classList.add('bg-rose-50', 'dark:bg-rose-950/40', 'border', 'border-rose-300', 'dark:border-rose-800', 'text-rose-800', 'dark:text-rose-200');
                    alertBox.innerHTML = `
                        <i class="fas fa-circle-exclamation text-rose-600 text-lg shrink-0"></i>
                        <div>
                            <p class="font-extrabold">Transacción No Completada</p>
                            <p class="font-normal mt-0.5">${result.message || 'Ocurrió un error al procesar el pago simulado.'}</p>
                        </div>
                    `;
                    alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            } catch (err) {
                console.error("Error en checkout:", err);
                btn.disabled = false;
                btnText.innerText = 'Confirmar y Pagar Orden';
                btnIcon.className = 'fas fa-lock';

                alertBox.classList.remove('hidden');
                alertBox.classList.add('bg-rose-50', 'dark:bg-rose-950/40', 'border', 'border-rose-300', 'dark:border-rose-800', 'text-rose-800', 'dark:text-rose-200');
                alertBox.innerHTML = `
                    <i class="fas fa-triangle-exclamation text-rose-600 text-lg shrink-0"></i>
                    <div>
                        <p class="font-extrabold">Error de Comunicación</p>
                        <p class="font-normal mt-0.5">No se pudo conectar con el servidor para procesar la transacción.</p>
                    </div>
                `;
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            cargarResumenCheckout();
            actualizarPreviewTarjeta();
        });
    </script>
</body>
</html>
