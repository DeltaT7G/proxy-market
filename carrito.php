<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrito de Compras | Proxy Marketplace</title>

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
            background: rgba(30, 41, 59, 0.7);
            border-color: rgba(255, 255, 255, 0.1);
        }
    </style>
</head>

<body class="min-h-screen bg-[#F0F7FF] text-[#1E3A8A] dark:bg-[#0f172a] dark:text-white transition-colors duration-300 flex flex-col">

    <!-- SIDEBAR DE CONFIGURACIÓN -->
    <aside id="sidebar"
        class="fixed top-0 right-0 w-72 h-full bg-[#1e40af] dark:bg-[#1e293b] transform translate-x-full transition duration-300 z-[10000] p-6 text-white shadow-2xl overflow-y-auto">
        <div class="flex justify-between items-center mb-6 border-b border-white/20 pb-3">
            <h2 class="text-lg font-bold uppercase tracking-wider">Menú & Ajustes</h2>
            <button type="button" onclick="toggleSidebar()" aria-label="Cerrar menú lateral" class="w-10 h-10 flex items-center justify-center rounded-full hover:bg-white/10 text-white">
                <i class="fas fa-times text-xl" aria-hidden="true"></i>
            </button>
        </div>

        <nav class="space-y-4">
            <a href="muro_cliente.php" class="w-full flex items-center gap-3 hover:bg-white/10 p-3 rounded-xl transition text-white no-underline">
                <i class="fas fa-store text-blue-300"></i>
                <span class="text-sm font-semibold">Explorar Catálogo</span>
            </a>
            <a href="carrito.php" class="w-full flex items-center gap-3 bg-white/20 p-3 rounded-xl transition text-white no-underline">
                <i class="fas fa-shopping-cart text-amber-400"></i>
                <span class="text-sm font-semibold">Mi Carrito</span>
            </a>
            <a href="perfil_cliente.php?tab=comprobantes" class="w-full flex items-center gap-3 hover:bg-white/10 p-3 rounded-xl transition text-white no-underline">
                <i class="fas fa-file-invoice-dollar text-emerald-400"></i>
                <span class="text-sm font-semibold">Mis Comprobantes y Tickets</span>
            </a>
            <a href="perfil_cliente.php" class="w-full flex items-center gap-3 hover:bg-white/10 p-3 rounded-xl transition text-white no-underline">
                <i class="fas fa-user text-blue-300"></i>
                <span class="text-sm font-semibold">Mi Perfil</span>
            </a>

            <div class="border-t border-white/10 pt-4 space-y-3">
                <div class="flex justify-between items-center bg-white/10 p-3 rounded-xl">
                    <label for="darkToggle" class="text-xs font-semibold cursor-pointer">Modo Oscuro</label>
                    <input type="checkbox" id="darkToggle" aria-label="Modo Oscuro" class="w-4 h-4 cursor-pointer" onchange="toggleDarkMode()">
                </div>
                <button onclick="logout()" class="w-full text-left bg-red-500/20 hover:bg-red-500/40 p-3 rounded-xl text-red-100 flex items-center gap-3 transition">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="text-xs font-bold">Cerrar Sesión</span>
                </button>
            </div>
        </nav>
    </aside>

    <!-- HEADER GLOBAL -->
    <?php include 'header.html'; ?>

    <!-- MAIN CONTAINER -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <!-- BREADCRUMB & TITULO -->
        <div class="mb-8">
            <nav class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-2">
                <a href="muro_cliente.php" class="hover:text-blue-600 transition">Marketplace</a>
                <i class="fas fa-chevron-right text-[10px]"></i>
                <span class="text-blue-600 dark:text-blue-400 font-bold">Carrito de Compras</span>
            </nav>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-3xl sm:text-4xl font-black tracking-tight text-slate-900 dark:text-white flex items-center gap-3">
                        <i class="fas fa-shopping-cart text-blue-600"></i>
                        Tu Carrito de Compras
                    </h1>
                    <p class="text-sm text-slate-600 dark:text-slate-300 mt-1">
                        Revisa los productos y servicios seleccionados antes de proceder a la pasarela de pagos.
                    </p>
                </div>
                <div id="cartItemCountBadge" class="hidden sm:inline-flex items-center gap-2 px-4 py-2 rounded-2xl bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200 text-sm font-extrabold shadow-sm">
                    <i class="fas fa-boxes-stacked"></i>
                    <span id="headerItemCount">0 artículos</span>
                </div>
            </div>
        </div>

        <!-- BANNERS DE VERIFICACIÓN DE STOCK (FIREBASE RTDB SYNC) -->
        <div id="stockWarningContainer" class="hidden mb-6 space-y-3"></div>

        <!-- SECCIÓN PRINCIPAL DEL CARRITO (CON ARTÍCULOS) -->
        <div id="cartContentSection" class="hidden grid grid-cols-1 lg:grid-cols-3 gap-8">

            <!-- COLUMNA IZQUIERDA: LISTA DE ARTÍCULOS (2 COLS) -->
            <div class="lg:col-span-2 space-y-4">
                <div class="glass-card rounded-3xl p-6 shadow-xl border">
                    <div class="flex justify-between items-center pb-4 mb-4 border-b border-slate-200 dark:border-slate-700">
                        <h2 class="text-lg font-black tracking-wide uppercase text-slate-700 dark:text-slate-200">
                            Artículos Seleccionados
                        </h2>
                        <button onclick="confirmarVaciarCarrito()"
                            class="text-xs font-bold text-rose-600 dark:text-rose-400 hover:text-rose-700 dark:hover:text-rose-300 flex items-center gap-1.5 transition">
                            <i class="fas fa-trash-can"></i>
                            Vaciar Carrito
                        </button>
                    </div>

                    <!-- LISTA DINÁMICA DE ITEMS -->
                    <div id="cartItemsList" class="divide-y divide-slate-100 dark:divide-slate-800 space-y-4">
                        <!-- Rendered by renderCart() -->
                    </div>
                </div>

                <!-- ACCIONES DE NAVEGACIÓN -->
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-2">
                    <a href="muro_cliente.php"
                        class="w-full sm:w-auto px-6 py-3.5 rounded-2xl bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 border-2 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold text-sm flex items-center justify-center gap-2 transition shadow-sm hover:scale-[1.01]">
                        <i class="fas fa-arrow-left"></i>
                        Continuar Comprando
                    </a>
                    <button onclick="verificarStockEnFirebase()"
                        class="w-full sm:w-auto px-6 py-3.5 rounded-2xl bg-blue-50 dark:bg-blue-900/20 hover:bg-blue-100 dark:hover:bg-blue-900/40 text-blue-600 dark:text-blue-300 font-bold text-sm flex items-center justify-center gap-2 transition">
                        <i class="fas fa-rotate"></i>
                        Actualizar Disponibilidad
                    </button>
                </div>
            </div>

            <!-- COLUMNA DERECHA: RESUMEN DE LA ORDEN (1 COL) -->
            <div class="lg:col-span-1">
                <div class="glass-card rounded-3xl p-6 shadow-2xl border sticky top-28 space-y-6">
                    <h2 class="text-lg font-black tracking-wide uppercase text-slate-800 dark:text-white border-b border-slate-200 dark:border-slate-700 pb-3">
                        Resumen de la Orden
                    </h2>

                    <!-- DESGLOSE DE COSTOS -->
                    <div class="space-y-3 text-sm font-semibold text-slate-600 dark:text-slate-300">
                        <div class="flex justify-between items-center">
                            <span>Subtotal de Artículos:</span>
                            <span id="summarySubtotal" class="font-bold text-slate-800 dark:text-white">$0.00 MXN</span>
                        </div>
                        <div class="flex justify-between items-center text-xs">
                            <span class="flex items-center gap-1.5">
                                Impuestos & Tasas (IVA):
                                <i class="fas fa-circle-info text-slate-400" title="IVA incluido según simulación"></i>
                            </span>
                            <span class="text-emerald-600 font-bold">$0.00 MXN (0%)</span>
                        </div>
                        <div class="flex justify-between items-center text-xs">
                            <span>Cargos por Servicio / Envío:</span>
                            <span class="text-emerald-600 font-bold">¡Gratis!</span>
                        </div>
                    </div>

                    <!-- TOTAL DESTACADO -->
                    <div class="pt-4 border-t border-slate-200 dark:border-slate-700">
                        <div class="flex justify-between items-baseline mb-1">
                            <span class="text-base font-black uppercase text-slate-900 dark:text-white">Total a Pagar:</span>
                            <span id="summaryTotal" class="text-3xl font-black text-blue-600 dark:text-blue-400">$0.00 MXN</span>
                        </div>
                        <p class="text-[11px] text-slate-400 text-right">Precios en Pesos Mexicanos (MXN)</p>
                    </div>

                    <!-- BOTÓN PROCEDER AL PAGO -->
                    <div class="pt-2">
                        <a href="checkout.php" id="btnProceedCheckout"
                            class="w-full py-4 px-6 rounded-2xl bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-700 hover:from-blue-500 hover:to-indigo-600 text-white font-black text-base flex items-center justify-center gap-3 shadow-xl shadow-blue-500/25 transition-all transform hover:-translate-y-0.5 active:scale-95 text-center">
                            <span>Proceder al Pago</span>
                            <i class="fas fa-arrow-right"></i>
                        </a>
                        <p id="checkoutBlockMsg" class="hidden text-xs text-rose-500 font-bold text-center mt-2">
                            Hay artículos agotados o sin stock en tu carrito. Ajusta o remueve los ítems para continuar.
                        </p>
                    </div>

                    <!-- GARANTÍAS Y MODALIDAD SIMULADA -->
                    <div class="bg-blue-50/50 dark:bg-slate-800/60 rounded-2xl p-4 border border-blue-100 dark:border-slate-700 text-xs space-y-2.5 text-slate-600 dark:text-slate-300">
                        <div class="flex items-center gap-2.5 font-bold text-blue-700 dark:text-blue-300">
                            <i class="fas fa-shield-halved text-base"></i>
                            <span>Pasarela de Pago Segura y Simulada</span>
                        </div>
                        <p class="text-[11px] leading-relaxed">
                            No se realizarán cobros monetarios reales. Tu pedido generará un comprobante oficial de compra con folio único en MySQL.
                        </p>
                        <div class="flex items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400">
                            <i class="fas fa-check-circle text-emerald-500" aria-hidden="true"></i>
                            <span>Inventario verificado en tiempo real con MongoDB Atlas</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- SECCIÓN ESTADO VACÍO (EMPTY STATE) -->
        <div id="emptyCartSection" class="hidden py-16 px-4 text-center">
            <div class="max-w-md mx-auto glass-card rounded-3xl p-10 shadow-2xl border text-center">
                <div class="w-24 h-24 mx-auto mb-6 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center text-blue-600 dark:text-blue-400 text-4xl shadow-inner">
                    <i class="fas fa-shopping-basket"></i>
                </div>
                <h2 class="text-2xl font-black text-slate-900 dark:text-white mb-2">Tu carrito está vacío</h2>
                <p class="text-sm text-slate-600 dark:text-slate-300 mb-8 leading-relaxed">
                    Aún no has agregado ningún producto o servicio. Explora nuestro catálogo y descubre las mejores ofertas y servicios profesionales.
                </p>
                <a href="muro_cliente.php"
                    class="inline-flex items-center justify-center gap-3 w-full py-4 px-6 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-extrabold text-sm shadow-xl shadow-blue-500/25 transition-all transform hover:-translate-y-0.5">
                    <i class="fas fa-store"></i>
                    Explorar el Catálogo
                </a>
            </div>
        </div>

    </main>

    <!-- FOOTER SIMPLE -->
    <footer class="mt-auto py-6 border-t border-slate-200 dark:border-slate-800 text-center text-xs text-slate-500 dark:text-slate-400">
        <p>&copy; <?php echo date('Y'); ?> Proxy Marketplace — Plataforma de Comercio y Servicios Integrados.</p>
    </footer>

    <!-- LOGICA DEL CARRITO -->
    <script>
        // Toggle tema oscuro
        function toggleDarkMode() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        }
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
            const toggle = document.getElementById('darkToggle');
            if (toggle) toggle.checked = true;
        }

        // Renderizado del Carrito
        let hasStockIssue = false;

        function renderCart() {
            const cart = ProxyCart.getCart();
            const cartContent = document.getElementById('cartContentSection');
            const emptySection = document.getElementById('emptyCartSection');
            const itemsList = document.getElementById('cartItemsList');
            const headerCount = document.getElementById('headerItemCount');
            const badgeWrapper = document.getElementById('cartItemCountBadge');

            if (!cart || cart.length === 0) {
                cartContent.classList.add('hidden');
                emptySection.classList.remove('hidden');
                if (badgeWrapper) badgeWrapper.classList.add('hidden');
                ProxyCart.updateCartBadge();
                return;
            }

            cartContent.classList.remove('hidden');
            emptySection.classList.add('hidden');
            if (badgeWrapper) badgeWrapper.classList.remove('hidden');

            const totals = ProxyCart.getCartTotals();
            if (headerCount) {
                headerCount.innerText = `${totals.itemCount} ${totals.itemCount === 1 ? 'artículo' : 'artículos'}`;
            }

            // Renderizar items
            itemsList.innerHTML = '';
            hasStockIssue = false;

            cart.forEach((item) => {
                const isProducto = (item.tipo || 'producto').toLowerCase() === 'producto';
                const price = parseFloat(item.precio) || 0;
                const qty = parseInt(item.cantidad, 10) || 1;
                const lineTotal = price * qty;
                const stock = (item.stock !== undefined && item.stock !== null) ? parseInt(item.stock, 10) : (isProducto ? 0 : 1);
                const isOutOfStock = isProducto && (stock <= 0 || qty > stock);

                if (isOutOfStock) hasStockIssue = true;

                const itemRow = document.createElement('div');
                itemRow.className = 'py-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 transition hover:bg-slate-50/50 dark:hover:bg-slate-800/30 rounded-2xl p-3';

                const imgUrl = item.imagen && item.imagen.startsWith('http') ? item.imagen : (item.imagen || 'service_placeholder.png');

                itemRow.innerHTML = `
                    <div class="flex items-center gap-4 flex-1">
                        <img src="${imgUrl}" alt="${item.titulo || 'Artículo'}"
                            onerror="this.src='service_placeholder.png'"
                            class="w-20 h-20 sm:w-24 sm:h-24 object-cover rounded-2xl border border-slate-200 dark:border-slate-700 shrink-0 shadow-sm">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider ${isProducto ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300' : 'bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300'}">
                                    <i class="fas ${isProducto ? 'fa-box' : 'fa-handshake'} text-[9px]"></i> ${isProducto ? 'Producto' : 'Servicio'}
                                </span>
                                ${isProducto ? `
                                    <span class="text-[11px] font-semibold ${stock > 0 ? 'text-slate-400' : 'text-rose-500 font-bold'}">
                                        (Stock: ${stock})
                                    </span>
                                ` : ''}
                            </div>
                            <h3 class="font-extrabold text-base text-slate-800 dark:text-white line-clamp-1">
                                <a href="vistapublicacion.php?id=${encodeURIComponent(item.id)}" class="hover:text-blue-600 transition">
                                    ${item.titulo || 'Sin título'}
                                </a>
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Precio unitario: <span class="font-bold text-slate-700 dark:text-slate-200">$${price.toFixed(2)} MXN</span>
                            </p>
                            ${isOutOfStock ? `
                                <p class="text-xs font-bold text-rose-500 flex items-center gap-1">
                                    <i class="fas fa-exclamation-triangle"></i> Cantidad supera el stock (${stock} disp.)
                                </p>
                            ` : ''}
                        </div>
                    </div>

                    <!-- CONTROLES DE CANTIDAD Y SUB-TOTAL -->
                    <div class="flex sm:flex-col items-end justify-between w-full sm:w-auto gap-4 sm:gap-2">
                        <!-- STEPPER -->
                        <div class="flex items-center">
                            ${isProducto ? `
                                <div class="flex items-center border-2 border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden bg-white dark:bg-slate-800">
                                    <button type="button" onclick="cambiarCantidad('${item.id}', ${qty - 1})"
                                        aria-label="Disminuir cantidad de ${(item.titulo || 'artículo').replace(/"/g, '&quot;')}"
                                        class="w-10 h-10 flex items-center justify-center hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 transition text-xs font-bold ${qty <= 1 ? 'opacity-40 cursor-not-allowed' : ''}"
                                        ${qty <= 1 ? 'disabled' : ''}>
                                        <i class="fas fa-minus" aria-hidden="true"></i>
                                    </button>
                                    <input type="number" id="cartQty_${item.id}" min="1" max="${stock}" value="${qty}"
                                        aria-label="Cantidad de ${(item.titulo || 'artículo').replace(/"/g, '&quot;')}"
                                        onchange="cambiarCantidadInput('${item.id}', this.value, ${stock})"
                                        class="w-12 text-center text-xs font-black text-slate-800 dark:text-white bg-transparent outline-none py-1">
                                    <button type="button" onclick="cambiarCantidad('${item.id}', ${qty + 1})"
                                        aria-label="Aumentar cantidad de ${(item.titulo || 'artículo').replace(/"/g, '&quot;')}"
                                        class="w-10 h-10 flex items-center justify-center hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 transition text-xs font-bold ${qty >= stock ? 'opacity-40 cursor-not-allowed' : ''}"
                                        ${qty >= stock ? 'disabled' : ''}>
                                        <i class="fas fa-plus" aria-hidden="true"></i>
                                    </button>
                                </div>
                            ` : `
                                <span class="text-xs font-bold text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700">
                                    1 Servicio
                                </span>
                            `}
                        </div>

                        <!-- TOTAL DE LINEA & BOTON ELIMINAR -->
                        <div class="flex items-center gap-4">
                            <span class="text-base font-black text-slate-900 dark:text-white">
                                $${lineTotal.toFixed(2)} MXN
                            </span>
                            <button type="button" onclick="removerItem('${item.id}')" title="Eliminar artículo"
                                aria-label="Eliminar ${(item.titulo || 'artículo').replace(/"/g, '&quot;')} del carrito"
                                class="w-10 h-10 rounded-xl flex items-center justify-center text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-900/30 transition">
                                <i class="fas fa-trash-can text-sm" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                `;

                itemsList.appendChild(itemRow);
            });

            // Actualizar Resumen
            document.getElementById('summarySubtotal').innerText = `$${totals.subtotal.toFixed(2)} MXN`;
            document.getElementById('summaryTotal').innerText = `$${totals.total.toFixed(2)} MXN`;

            const proceedBtn = document.getElementById('btnProceedCheckout');
            const blockMsg = document.getElementById('checkoutBlockMsg');
            if (hasStockIssue) {
                proceedBtn.classList.add('opacity-50', 'pointer-events-none');
                blockMsg.classList.remove('hidden');
            } else {
                proceedBtn.classList.remove('opacity-50', 'pointer-events-none');
                blockMsg.classList.add('hidden');
            }

            ProxyCart.updateCartBadge();
        }

        function cambiarCantidad(itemId, newQty) {
            ProxyCart.updateQuantity(itemId, newQty);
            renderCart();
        }

        function cambiarCantidadInput(itemId, val, maxStock) {
            let num = parseInt(val, 10);
            if (isNaN(num) || num < 1) num = 1;
            if (maxStock && num > maxStock) num = maxStock;
            ProxyCart.updateQuantity(itemId, num);
            renderCart();
        }

        function removerItem(itemId) {
            ProxyCart.removeFromCart(itemId);
            renderCart();
        }

        function confirmarVaciarCarrito() {
            if (confirm("¿Estás seguro de que deseas vaciar todos los artículos de tu carrito?")) {
                ProxyCart.clearCart();
                renderCart();
            }
        }

        // Verificación activa de stock contra MongoDB Local (BD: ProxyMarket)
        async function verificarStockEnFirebase() {
            const cart = ProxyCart.getCart();
            if (!cart || cart.length === 0) return;

            const warningContainer = document.getElementById('stockWarningContainer');
            warningContainer.innerHTML = '';
            warningContainer.classList.add('hidden');
            let warnings = [];

            for (let i = 0; i < cart.length; i++) {
                const it = cart[i];
                try {
                    const response = await fetch(`api/mongo_rtdb.php?path=publicaciones/${encodeURIComponent(it.id)}&_t=${Date.now()}`);
                    if (!response.ok) continue;
                    const pub = await response.json();

                    if (!pub || pub.status === 'deleted') {
                        warnings.push(`El artículo "${it.titulo}" ya no existe en el catálogo.`);
                        continue;
                    }

                    const isProducto = (pub.tipo || (pub.stock !== undefined ? 'producto' : 'servicio')) === 'producto';

                    if (isProducto) {
                        const currentStock = parseInt(pub.stock, 10) || 0;
                        it.stock = currentStock;

                        if (currentStock <= 0) {
                            warnings.push(`El producto "<strong>${it.titulo}</strong>" se encuentra agotado.`);
                        } else if (it.cantidad > currentStock) {
                            warnings.push(`El stock de "<strong>${it.titulo}</strong>" cambió a ${currentStock}. Se ajustó la cantidad en tu carrito.`);
                            it.cantidad = currentStock;
                        }
                    } else {
                        // Servicio
                        const disponible = (pub.disponible !== undefined) ? (pub.disponible === true || pub.disponible === 'true') : true;
                        if (!disponible) {
                            warnings.push(`El servicio "<strong>${it.titulo}</strong>" no está disponible temporalmente.`);
                        }
                    }
                } catch (e) {
                    console.warn("No se pudo verificar el stock para el item:", it.id, e);
                }
            }

            // Guardar cambios actualizados
            localStorage.setItem('proxy_cart', JSON.stringify(cart));

            if (warnings.length > 0) {
                warningContainer.classList.remove('hidden');
                warnings.forEach(w => {
                    const alertDiv = document.createElement('div');
                    alertDiv.className = 'p-4 rounded-2xl bg-amber-50 dark:bg-amber-900/30 border border-amber-300 dark:border-amber-700 text-amber-900 dark:text-amber-200 text-xs flex items-center gap-3 shadow-sm';
                    alertDiv.innerHTML = `<i class="fas fa-exclamation-triangle text-amber-600 text-base shrink-0"></i> <span>${w}</span>`;
                    warningContainer.appendChild(alertDiv);
                });
            }

            renderCart();
        }

        // Listener para sincronización reactiva
        window.addEventListener('proxy_cart_updated', renderCart);

        // Inicialización al cargar la página
        document.addEventListener('DOMContentLoaded', () => {
            renderCart();
            verificarStockEnFirebase();
        });
    </script>
</body>
</html>
