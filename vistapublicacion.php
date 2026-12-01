<?php
require_once __DIR__ . '/database/env.php';
$ablyClientKey = trim((string)proxy_env('ABLY_API_KEY', ''));
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle de Servicio | Proxy</title>

    <script src="assets/vendor/tailwindcss/tailwind.js"></script>
    <script>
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
    </script>

    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="assets/vendor/fonts/montserrat.css">
    <link rel="stylesheet" href="styles.css">
    
    <!-- ABLY SDK LOCAL -->
    <script src="assets/vendor/ably/ably.min-1.js"></script>

    <style>
        body { font-family: 'Montserrat', sans-serif; background-color: #f8fafc; }
        .dark body { background-color: #0f172a; }

        .premium-card {
            background: white;
            border-radius: 32px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
            border: 2px solid #e2e8f0;
        }
        .dark .premium-card {
            background: rgba(30, 41, 59, 0.4);
            border-color: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
        }

        .gallery-btn {
            background: rgba(255, 255, 255, 0.9);
            width: 44px;
            height: 44px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: all 0.3s;
            color: #1e3a8a;
        }
        .gallery-btn:hover { transform: scale(1.1); background: #2563eb; color: white; }
        .dark .gallery-btn { background: #1e293b; color: white; border: 1px solid rgba(255,255,255,0.1); }

        .sidebar-glass {
            background: rgba(30, 58, 138, 0.95);
            backdrop-filter: blur(10px);
        }
        .dark .sidebar-glass { background: rgba(15, 23, 42, 0.95); }

        .dot-indicator {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #cbd5e1;
            transition: all 0.3s;
        }
        .dot-indicator.active { width: 24px; border-radius: 4px; background: #2563eb; }

        .animate-slide-up {
            animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>

<body class="min-h-screen transition-colors duration-300">

    <!-- SIDEBAR -->
    <aside id="sidebar"
        class="fixed top-0 right-0 w-80 h-full sidebar-glass transform translate-x-full transition-transform duration-500 z-[10000] p-8 text-white shadow-2xl">
        <div class="flex justify-between items-center mb-10">
            <h2 class="text-xs font-black tracking-widest uppercase opacity-80">Configuración</h2>
            <button type="button" onclick="toggleSidebar()" aria-label="Cerrar menú lateral" class="w-10 h-10 flex items-center justify-center rounded-full hover:bg-white/10 transition">
                <i class="fas fa-times text-xl" aria-hidden="true"></i>
            </button>
        </div>

        <div class="space-y-8 overflow-y-auto max-h-[calc(100vh-150px)] pr-2">
            <div class="bg-white/5 border border-white/10 p-5 rounded-2xl">
                <div class="flex justify-between items-center mb-2">
                    <span class="text-sm font-bold">Apariencia</span>
                    <i class="fas fa-circle-half-stroke opacity-50" aria-hidden="true"></i>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs opacity-80">Modo oscuro</span>
                    <label class="theme-switch">
                        <input type="checkbox" id="darkToggle" aria-label="Activar o desactivar modo oscuro">
                        <span class="slider"></span>
                    </label>
                </div>
            </div>

            <nav class="space-y-2">
                <button id="sidebar-historial-btn" onclick="irHistorial()" class="w-full flex items-center gap-4 hover:bg-white/10 p-4 rounded-xl transition-all group">
                    <div class="w-10 h-10 rounded-lg bg-blue-500/20 flex items-center justify-center group-hover:bg-blue-500/40 transition-colors">
                        <i class="fas fa-history text-sm text-blue-300"></i>
                    </div>
                    <span class="font-bold text-sm">Historial</span>
                </button>
                <button onclick="aumentarTexto()" class="w-full flex items-center gap-4 hover:bg-white/10 p-4 rounded-xl transition-all group">
                    <div class="w-10 h-10 rounded-lg bg-blue-500/20 flex items-center justify-center group-hover:bg-blue-500/40 transition-colors">
                        <i class="fas fa-text-height text-sm text-blue-300"></i>
                    </div>
                    <span class="font-bold text-sm">Accesibilidad</span>
                </button>
                <button onclick="logout()" class="w-full flex items-center gap-4 hover:bg-red-500/10 p-4 rounded-xl transition-all group mt-10">
                    <div class="w-10 h-10 rounded-lg bg-red-500/20 flex items-center justify-center group-hover:bg-red-500/40 transition-colors">
                        <i class="fas fa-sign-out-alt text-sm text-red-300"></i>
                    </div>
                    <span class="font-bold text-sm text-red-100">Cerrar Sesión</span>
                </button>
            </nav>
        </div>
    </aside>

    <!-- HEADER -->
    <?php include 'header.html'; ?>
    <script>document.getElementById('profileLink').href = 'perfil_cliente.php';</script>

    <main class="max-w-6xl mx-auto px-6 py-12 animate-slide-up">
        
        <div class="premium-card overflow-hidden flex flex-col lg:flex-row">
            
            <!-- LATERAL IZQUIERDO: GALERÍA -->
            <div class="w-full lg:w-[480px] p-6 lg:p-8 bg-slate-50 dark:bg-slate-900/50 flex flex-col border-r-2 border-slate-200 dark:border-slate-800">
                <div class="relative group aspect-[4/5] rounded-24 overflow-hidden border-2 border-slate-200 dark:border-slate-700 shadow-xl">
                    <img id="imagenPrincipal" src="https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea" alt="Imagen principal de la publicación" class="w-full h-full object-cover transition-opacity duration-500">
                    
                    <button type="button" onclick="cambiarImagen(-1)" aria-label="Imagen anterior de la galería" class="gallery-btn absolute left-4 top-1/2 -translate-y-1/2 opacity-0 group-hover:opacity-100 transform -translate-x-4 group-hover:translate-x-0 transition-all">
                        <i class="fas fa-chevron-left" aria-hidden="true"></i>
                    </button>
                    <button type="button" onclick="cambiarImagen(1)" aria-label="Imagen siguiente de la galería" class="gallery-btn absolute right-4 top-1/2 -translate-y-1/2 opacity-0 group-hover:opacity-100 transform translate-x-4 group-hover:translate-x-0 transition-all">
                        <i class="fas fa-chevron-right" aria-hidden="true"></i>
                    </button>
                </div>

                <div id="galleryDots" class="flex gap-2 mt-6 justify-center">
                    <div class="dot-indicator active"></div>
                    <div class="dot-indicator"></div>
                    <div class="dot-indicator"></div>
                </div>

                <div class="mt-8 p-6 bg-white dark:bg-slate-800 rounded-2xl shadow-sm border-2 border-slate-200 dark:border-slate-700">
                    <p class="text-[10px] font-black tracking-widest uppercase text-slate-400 mb-3">Publicado por</p>
                    <a id="linkPerfilNombre" href="#" class="flex items-center gap-4 group">
                        <div class="w-12 h-12 rounded-full bg-blue-600 flex items-center justify-center text-white text-xl">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div>
                            <span id="pubProveedor" class="text-xl font-extrabold text-slate-800 dark:text-white group-hover:text-blue-600 transition truncate block max-w-[150px]">Proveedor</span>
                            <div id="starsContainer" class="flex items-center mt-0.5"></div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- DERECHA: INFORMACIÓN -->
            <div class="flex-1 p-8 lg:p-14">
                <div class="flex flex-wrap items-center gap-3 mb-4">
                    <span id="tipoBadge" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-black tracking-wider uppercase bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300 border border-blue-200 dark:border-blue-700 shadow-sm">
                        <i class="fas fa-box"></i> PRODUCTO
                    </span>
                    <span id="stockBadge" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-black tracking-wider uppercase bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700 shadow-sm">
                        <i class="fas fa-check-circle"></i> Stock: -
                    </span>
                    <span id="pubTipo" class="text-[11px] font-extrabold tracking-widest uppercase text-slate-400 ml-auto block">Categoría</span>
                </div>

                <h1 id="pubTitulo" class="text-3xl lg:text-5xl font-extrabold text-slate-900 dark:text-white tracking-tight leading-tight mb-8">Cargando...</h1>

                <div class="flex flex-wrap gap-4 mb-8">
                    <div class="flex items-center gap-3 px-6 py-3 bg-blue-50 dark:bg-blue-900/20 rounded-2xl border border-blue-100 dark:border-blue-800/50">
                        <i class="fas fa-tag text-blue-600" aria-hidden="true"></i>
                        <span id="pubPrecio" class="text-2xl font-black text-blue-700 dark:text-blue-400">-</span>
                    </div>
                    <div class="flex items-center gap-3 px-6 py-3 bg-slate-50 dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700">
                        <i class="fas fa-clock text-slate-400" aria-hidden="true"></i>
                        <span id="pubHorario" class="text-sm font-bold text-slate-600 dark:text-slate-300 uppercase tracking-wide">-</span>
                    </div>
                </div>

                <div class="space-y-3 mb-6">
                    <h2 class="text-xs font-black tracking-widest uppercase text-slate-500 dark:text-slate-400 flex items-center gap-3">
                        <span class="w-8 h-[2px] bg-slate-200"></span> Descripción Detallada
                    </h2>
                    <p id="pubDescripcion" class="text-base leading-relaxed text-slate-600 dark:text-slate-300 font-medium">
                        -
                    </p>
                </div>

                <!-- ESPECIFICACIONES VARIABLES MONGODB ATLAS (atributos_especificos + ubicacion_cobertura + etiquetas) -->
                <div id="mongoDynamicSpecsCard" class="hidden mb-8 p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-[11px] font-black uppercase tracking-widest text-blue-700 dark:text-blue-400">
                            <i class="fas fa-layer-group mr-1.5" aria-hidden="true"></i> Ficha Semiestructurada (MongoDB Atlas)
                        </h2>
                        <span id="mongoCoberturaBadge" class="text-[11px] font-bold text-slate-600 dark:text-slate-300"></span>
                    </div>
                    <div id="mongoSpecsGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs"></div>
                    <div id="mongoTagsContainer" class="flex flex-wrap gap-1.5 pt-1"></div>
                </div>

                <!-- ALERTA DE STOCK AGOTADO -->
                <div id="stockAlert" class="hidden mb-6 p-4 rounded-2xl bg-rose-50 dark:bg-rose-900/20 border-2 border-rose-200 dark:border-rose-800/50 text-rose-700 dark:text-rose-300 font-bold text-sm flex items-center gap-3">
                    <i class="fas fa-exclamation-circle text-xl text-rose-600 shrink-0" aria-hidden="true"></i>
                    <span id="stockAlertMsg">Este artículo se encuentra actualmente agotado o no disponible.</span>
                </div>

                <!-- SELECTOR DE CANTIDAD (SOLO PRODUCTOS) -->
                <div id="selectorCantidadContainer" class="flex items-center gap-4 mb-6">
                    <label for="qtyInput" class="text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">Cantidad:</label>
                    <div class="flex items-center border-2 border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden bg-white dark:bg-slate-800">
                        <button type="button" onclick="ajustarQty(-1)" aria-label="Disminuir cantidad" class="w-11 h-11 flex items-center justify-center hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition font-bold">
                            <i class="fas fa-minus text-xs" aria-hidden="true"></i>
                        </button>
                        <input type="number" id="qtyInput" min="1" max="1" value="1" class="w-16 text-center py-2 font-black text-slate-800 dark:text-white bg-transparent outline-none">
                        <button type="button" onclick="ajustarQty(1)" aria-label="Aumentar cantidad" class="w-11 h-11 flex items-center justify-center hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition font-bold">
                            <i class="fas fa-plus text-xs" aria-hidden="true"></i>
                        </button>
                    </div>
                    <span id="stockMaxHint" class="text-xs text-slate-500 dark:text-slate-400 font-semibold">(Máx disponible: -)</span>
                </div>

                <!-- ACCIONES DE COMPRA Y SERVICIO -->
                <div class="flex flex-col sm:flex-row gap-4 pt-6 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" id="btnAddToCart" onclick="agregarAlCarrito()" class="flex-1 bg-gradient-to-r from-blue-700 to-blue-500 hover:from-blue-600 hover:to-blue-400 text-white px-8 py-4 rounded-2xl text-lg font-bold flex items-center justify-center gap-3 shadow-xl shadow-blue-500/20 transition-all hover:-translate-y-1 active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:translate-y-0 disabled:from-slate-400 disabled:to-slate-500">
                        <i class="fas fa-cart-plus" aria-hidden="true"></i>
                        <span id="btnAddToCartText">Agregar al Carrito</span>
                    </button>
                    <button type="button" id="btnSolicitarServicio" onclick="solicitarServicio()" class="hidden flex-1 bg-gradient-to-r from-purple-700 to-indigo-600 hover:from-purple-600 hover:to-indigo-500 text-white px-8 py-4 rounded-2xl text-lg font-bold flex items-center justify-center gap-3 shadow-xl shadow-purple-500/20 transition-all hover:-translate-y-1 active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:translate-y-0">
                        <i class="fas fa-paper-plane" aria-hidden="true"></i>
                        <span>Contactar Proveedor</span>
                    </button>
                    <button type="button" id="favoriteBtn" onclick="toggleFavorite()" aria-label="Guardar publicación en favoritos" class="w-16 h-16 bg-white dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-2xl text-2xl flex items-center justify-center shadow-lg transition-all hover:scale-110 active:rotate-12 group shrink-0">
                        <i class="far fa-bookmark text-slate-400 group-hover:text-blue-600 transition-colors" id="favoriteIcon" aria-hidden="true"></i>
                    </button>
                </div>

                <!-- TOAST FEEDBACK CARRITO -->
                <div id="cartToast" class="hidden mt-4 p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-700 text-emerald-800 dark:text-emerald-200 flex items-center justify-between shadow-lg animate-slide-up">
                    <div class="flex items-center gap-3">
                        <i class="fas fa-check-circle text-emerald-600 text-xl"></i>
                        <div>
                            <p class="font-extrabold text-sm">¡Añadido al carrito con éxito!</p>
                            <p class="text-xs opacity-80" id="cartToastSubtext"></p>
                        </div>
                    </div>
                    <a href="carrito.php" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black uppercase tracking-wider rounded-xl transition shadow">
                        Ver Carrito
                    </a>
                </div>
            </div>

        </div>
    </main>

    <!-- MODAL DE CHAT -->
    <div id="modal-chat" role="dialog" aria-modal="true" aria-labelledby="chat-nombre-prov" class="fixed inset-0 bg-slate-900/80 hidden items-center justify-center z-[110] p-4 text-left">
        <div class="bg-white dark:bg-slate-800 rounded-3xl w-full max-w-md h-[550px] flex flex-col shadow-2xl relative overflow-hidden animate-slide-up">
            <div class="p-6 border-b dark:border-slate-700 flex justify-between items-center bg-blue-600 text-white">
                <div class="flex items-center gap-4">
                    <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center">
                        <i class="fas fa-user-tie" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h3 id="chat-nombre-prov" class="font-bold text-sm tracking-tight truncate max-w-[150px]">Cargando...</h3>
                        <p class="text-[10px] uppercase font-black opacity-80 tracking-widest">Chat Seguro (MongoDB)</p>
                    </div>
                </div>
                <button type="button" onclick="cerrarChat()" aria-label="Cerrar ventana de chat" class="w-10 h-10 hover:bg-white/20 rounded-full transition flex items-center justify-center">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>
            <div id="chat-messages" class="flex-1 overflow-y-auto p-6 space-y-4 bg-slate-50 dark:bg-slate-900/50">
            </div>
            <div class="p-5 bg-white dark:bg-slate-800">
                <div class="flex gap-2">
                    <label for="chat-input" class="sr-only">Escribe tu mensaje aquí</label>
                    <input id="chat-input" type="text" placeholder="Escribe tu mensaje aquí..." aria-label="Escribe tu mensaje aquí" class="flex-1 bg-slate-100 dark:bg-slate-700 dark:text-white rounded-2xl px-5 py-3 focus:ring-2 focus:ring-blue-500 outline-none transition text-sm">
                    <button type="button" onclick="enviarMensaje()" aria-label="Enviar mensaje" class="bg-blue-600 text-white w-12 h-12 rounded-2xl hover:bg-blue-700 transition shadow-lg flex items-center justify-center">
                        <i class="fas fa-paper-plane" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- JS MODULE -->
    <script type="module">
        import { database, ref, get, child, set, push, onValue, auth, onAuthStateChanged, signOut } from './firebase-config.js';
        import { renderStars } from './utils-calificaciones.js';
        import { enviarNotificacion } from './utils-notificaciones.js';

        let currentPubId = null, currentPubData = null;
        let index = 0;
        const imagenes = [
            "https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea",
            "https://images.unsplash.com/photo-1581578731548-c64695cc6952",
            "https://images.unsplash.com/photo-1503387762-592deb58ef4e"
        ];

        /* INIT THEME */
        const darkToggle = document.getElementById('darkToggle');
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
            if (darkToggle) darkToggle.checked = true;
        }

        onAuthStateChanged(auth, async (user) => {
            if (user) {
                const dbRef = ref(database);
                const userSnap = await get(child(dbRef, `users/${user.uid}`));
                if (userSnap.exists()) {
                    const userData = userSnap.val();
                    const role = userData.rol || userData.userType;
                    const profileLink = document.getElementById('profileLink');
                    if (profileLink) profileLink.href = role === 'proveedor' ? 'perfil_proveedor.php' : 'perfil_cliente.php';
                    if (role === 'cliente') {
                        const sideHist = document.getElementById('sidebar-historial-btn');
                        if (sideHist) sideHist.style.display = 'none';
                    }
                }
            }
        });

        async function cargarPublicacion() {
            const urlParams = new URLSearchParams(window.location.search);
            currentPubId = urlParams.get('id');
            if (!currentPubId) return;

            try {
                const dbRef = ref(database);
                const snapshot = await get(child(dbRef, `publicaciones/${currentPubId}`));

                if (snapshot.exists()) {
                    currentPubData = snapshot.val();
                    document.getElementById('pubTitulo').innerText = currentPubData.titulo || "Sin título";
                    document.getElementById('pubTipo').innerText = currentPubData.tipoTrabajo || currentPubData.categoria || "General";
                    document.getElementById('pubHorario').innerText = currentPubData.horario || currentPubData.horario_atencion || "Horario no especificado";
                    document.getElementById('pubPrecio').innerText = `$${parseFloat(currentPubData.precio || 0).toFixed(2)}`;
                    document.getElementById('pubDescripcion').innerText = currentPubData.descripcion || "Sin descripción disponible.";

                    // Renderizar ficha semiestructurada de MongoDB Atlas (atributos_especificos + ubicacion_cobertura + etiquetas)
                    const specsCard = document.getElementById('mongoDynamicSpecsCard');
                    const specsGrid = document.getElementById('mongoSpecsGrid');
                    const cobBadge = document.getElementById('mongoCoberturaBadge');
                    const tagsContainer = document.getElementById('mongoTagsContainer');
                    if (specsCard && specsGrid) {
                        specsGrid.innerHTML = '';
                        tagsContainer.innerHTML = '';
                        let hasDynamic = false;

                        if (currentPubData.ubicacion_cobertura && typeof currentPubData.ubicacion_cobertura === 'object') {
                            const u = currentPubData.ubicacion_cobertura;
                            cobBadge.innerText = `${u.municipio || ''}${u.estado ? ', ' + u.estado : ''} (${u.modalidad || 'hibrido'})`;
                            hasDynamic = true;
                        }
                        if (currentPubData.atributos_especificos && typeof currentPubData.atributos_especificos === 'object') {
                            Object.entries(currentPubData.atributos_especificos).forEach(([k, v]) => {
                                hasDynamic = true;
                                const labelKey = k.replace(/_/g, ' ');
                                const itemDiv = document.createElement('div');
                                itemDiv.className = 'px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex justify-between items-center gap-2';
                                itemDiv.innerHTML = `<span class="font-bold uppercase text-[10px] text-slate-500 dark:text-slate-400">${labelKey}</span><span class="font-extrabold text-slate-800 dark:text-white">${String(v)}</span>`;
                                specsGrid.appendChild(itemDiv);
                            });
                        }
                        if (Array.isArray(currentPubData.etiquetas) && currentPubData.etiquetas.length > 0) {
                            hasDynamic = true;
                            currentPubData.etiquetas.forEach(tag => {
                                const span = document.createElement('span');
                                span.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200';
                                span.textContent = `#${tag}`;
                                tagsContainer.appendChild(span);
                            });
                        }
                        if (hasDynamic) specsCard.classList.remove('hidden');
                    }

                    // Primary image binding
                    if (currentPubData.imagen) {
                        const imgEl = document.getElementById('imagenPrincipal');
                        if (imgEl) imgEl.src = currentPubData.imagen;
                        if (!imagenes.includes(currentPubData.imagen)) {
                            imagenes.unshift(currentPubData.imagen);
                        }
                    }

                    // Tipo & Stock / Disponibilidad calculation
                    const tipo = currentPubData.tipo || (currentPubData.stock !== undefined ? 'producto' : 'servicio');
                    const isProducto = (tipo === 'producto');
                    let stock = (currentPubData.stock !== undefined) ? parseInt(currentPubData.stock, 10) : (isProducto ? 0 : 1);
                    if (isNaN(stock) || stock < 0) stock = 0;
                    const disponible = (currentPubData.disponible !== undefined) ? (currentPubData.disponible === true || currentPubData.disponible === 'true') : (stock > 0);

                    // Badge Tipo
                    const tipoBadge = document.getElementById('tipoBadge');
                    if (tipoBadge) {
                        if (isProducto) {
                            tipoBadge.className = 'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-black tracking-wider uppercase bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300 border border-blue-200 dark:border-blue-700 shadow-sm';
                            tipoBadge.innerHTML = '<i class="fas fa-box"></i> PRODUCTO';
                        } else {
                            tipoBadge.className = 'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-black tracking-wider uppercase bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300 border border-purple-200 dark:border-purple-700 shadow-sm';
                            tipoBadge.innerHTML = '<i class="fas fa-handshake"></i> SERVICIO';
                        }
                    }

                    // Badge Stock & Controles
                    const stockBadge = document.getElementById('stockBadge');
                    const stockAlert = document.getElementById('stockAlert');
                    const stockAlertMsg = document.getElementById('stockAlertMsg');
                    const btnAddToCart = document.getElementById('btnAddToCart');
                    const btnAddToCartText = document.getElementById('btnAddToCartText');
                    const btnSolicitarServicio = document.getElementById('btnSolicitarServicio');
                    const selectorCantidad = document.getElementById('selectorCantidadContainer');
                    const qtyInput = document.getElementById('qtyInput');
                    const stockMaxHint = document.getElementById('stockMaxHint');

                    if (isProducto) {
                        const inStock = (stock > 0 && disponible);
                        if (selectorCantidad) selectorCantidad.classList.remove('hidden');
                        if (btnSolicitarServicio) btnSolicitarServicio.classList.add('hidden');

                        if (inStock) {
                            if (stockBadge) {
                                stockBadge.className = 'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-black tracking-wider uppercase bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700 shadow-sm';
                                stockBadge.innerHTML = `<i class="fas fa-boxes-stacked"></i> Stock: ${stock} unidades`;
                            }
                            if (qtyInput) {
                                qtyInput.max = stock;
                                qtyInput.min = 1;
                                qtyInput.value = 1;
                                qtyInput.disabled = false;
                            }
                            if (stockMaxHint) stockMaxHint.innerText = `(Máx disponible: ${stock})`;
                            if (btnAddToCart) {
                                btnAddToCart.disabled = false;
                                if (btnAddToCartText) btnAddToCartText.innerText = 'Agregar al Carrito';
                            }
                            if (stockAlert) stockAlert.classList.add('hidden');
                        } else {
                            if (stockBadge) {
                                stockBadge.className = 'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-black tracking-wider uppercase bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300 border border-rose-200 dark:border-rose-700 shadow-sm';
                                stockBadge.innerHTML = '<i class="fas fa-ban"></i> Agotado';
                            }
                            if (qtyInput) {
                                qtyInput.disabled = true;
                                qtyInput.value = 0;
                            }
                            if (stockMaxHint) stockMaxHint.innerText = '(Agotado)';
                            if (btnAddToCart) {
                                btnAddToCart.disabled = true;
                                if (btnAddToCartText) btnAddToCartText.innerText = 'Producto Agotado';
                            }
                            if (stockAlert) {
                                stockAlert.classList.remove('hidden');
                                if (stockAlertMsg) stockAlertMsg.innerText = 'Este producto se encuentra actualmente agotado y no puede ser añadido al carrito.';
                            }
                        }
                    } else {
                        // Servicio
                        if (selectorCantidad) selectorCantidad.classList.add('hidden');
                        if (btnSolicitarServicio) btnSolicitarServicio.classList.remove('hidden');

                        if (disponible) {
                            if (stockBadge) {
                                stockBadge.className = 'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-black tracking-wider uppercase bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700 shadow-sm';
                                stockBadge.innerHTML = '<i class="fas fa-check-circle"></i> Servicio Disponible';
                            }
                            if (btnAddToCart) {
                                btnAddToCart.disabled = false;
                                if (btnAddToCartText) btnAddToCartText.innerText = 'Contratar (Agregar al Carrito)';
                            }
                            if (btnSolicitarServicio) btnSolicitarServicio.disabled = false;
                            if (stockAlert) stockAlert.classList.add('hidden');
                        } else {
                            if (stockBadge) {
                                stockBadge.className = 'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-black tracking-wider uppercase bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300 border border-rose-200 dark:border-rose-700 shadow-sm';
                                stockBadge.innerHTML = '<i class="fas fa-times-circle"></i> No disponible';
                            }
                            if (btnAddToCart) {
                                btnAddToCart.disabled = true;
                                if (btnAddToCartText) btnAddToCartText.innerText = 'Servicio No Disponible';
                            }
                            if (btnSolicitarServicio) btnSolicitarServicio.disabled = true;
                            if (stockAlert) {
                                stockAlert.classList.remove('hidden');
                                if (stockAlertMsg) stockAlertMsg.innerText = 'Este servicio no se encuentra disponible para contrataciones en este momento.';
                            }
                        }
                    }

                    set(ref(database, `publicaciones/${currentPubId}/visitas`), (parseInt(currentPubData.visitas, 10) || 0) + 1);

                    if (auth.currentUser) {
                        const favSnap = await get(child(ref(database), `favorites/${auth.currentUser.uid}/${currentPubId}`));
                        actualizarIconoFavorito(favSnap.exists());
                    }

                    const provSnap = await get(child(dbRef, `users/${currentPubData.uidProveedor}`));
                    if (provSnap.exists()) {
                        const provData = provSnap.val();
                        document.getElementById('pubProveedor').innerText = provData.servicio || provData.nombre || "Proveedor";
                        const profileUrl = `perfil_proveedor.php?id=${currentPubData.uidProveedor}`;
                        document.getElementById('linkPerfilNombre').href = profileUrl;

                        const starsEl = document.getElementById('starsContainer');
                        if (provData.ratingStats) {
                            starsEl.innerHTML = renderStars(provData.ratingStats.average) + `<span class="text-[10px] font-black text-blue-600 ml-2">(${provData.ratingStats.average})</span>`;
                        } else {
                            starsEl.innerHTML = '<span class="text-[10px] font-black opacity-30 tracking-widest uppercase">Sin reseñas</span>';
                        }
                    }
                }
            } catch (error) { console.error("Error al cargar la publicación:", error); }
        }

        window.ajustarQty = (delta) => {
            const input = document.getElementById('qtyInput');
            if (!input || input.disabled) return;
            let val = parseInt(input.value, 10) || 1;
            const max = parseInt(input.max, 10) || 999;
            val += delta;
            if (val < 1) val = 1;
            if (val > max) val = max;
            input.value = val;
        };

        window.agregarAlCarrito = () => {
            if (!currentPubData || !currentPubId) {
                alert("No se ha cargado la información del artículo.");
                return;
            }

            const tipo = currentPubData.tipo || (currentPubData.stock !== undefined ? 'producto' : 'servicio');
            const isProducto = (tipo === 'producto');
            let stock = (currentPubData.stock !== undefined) ? parseInt(currentPubData.stock, 10) : (isProducto ? 0 : 1);
            if (isNaN(stock) || stock < 0) stock = 0;
            const disponible = (currentPubData.disponible !== undefined) ? (currentPubData.disponible === true || currentPubData.disponible === 'true') : (stock > 0);

            if (isProducto && (stock <= 0 || !disponible)) {
                alert("Lo sentimos, este producto se encuentra agotado y no puede añadirse al carrito.");
                return;
            }
            if (!isProducto && !disponible) {
                alert("Lo sentimos, este servicio no se encuentra disponible actualmente.");
                return;
            }

            let cantidad = 1;
            if (isProducto) {
                cantidad = parseInt(document.getElementById('qtyInput')?.value || 1, 10);
                if (isNaN(cantidad) || cantidad < 1) {
                    alert("Por favor ingresa una cantidad válida (mínimo 1).");
                    return;
                }
                if (cantidad > stock) {
                    alert(`La cantidad solicitada (${cantidad}) supera el stock disponible (${stock} unidades).`);
                    return;
                }
            }

            // Sync with localStorage 'proxy_cart'
            let cart = [];
            try {
                const raw = localStorage.getItem('proxy_cart');
                if (raw) cart = JSON.parse(raw);
                if (!Array.isArray(cart)) cart = [];
            } catch (e) {
                cart = [];
            }

            const existingIndex = cart.findIndex(item => item.id === currentPubId);
            if (existingIndex > -1) {
                const currentQty = parseInt(cart[existingIndex].cantidad, 10) || 1;
                const newTotalQty = currentQty + cantidad;
                if (isProducto && newTotalQty > stock) {
                    alert(`Ya tienes ${currentQty} unidades en el carrito. No puedes agregar ${cantidad} más porque el stock máximo es de ${stock}.`);
                    return;
                }
                cart[existingIndex].cantidad = newTotalQty;
                cart[existingIndex].stock = stock;
            } else {
                const newItem = {
                    id: currentPubId,
                    titulo: currentPubData.titulo || "Artículo",
                    tipo: tipo,
                    precio: parseFloat(currentPubData.precio) || 0,
                    cantidad: cantidad,
                    stock: stock,
                    imagen: currentPubData.imagen || "service_placeholder.png",
                    uidProveedor: currentPubData.uidProveedor || ""
                };
                cart.push(newItem);
            }

            localStorage.setItem('proxy_cart', JSON.stringify(cart));

            // Notify reactive listeners
            window.dispatchEvent(new CustomEvent('proxy_cart_updated', { detail: { cart } }));

            // Update feedback UI
            const toast = document.getElementById('cartToast');
            const toastSubtext = document.getElementById('cartToastSubtext');
            if (toast && toastSubtext) {
                toastSubtext.innerText = `${cantidad} x "${currentPubData.titulo}" agregado(s). Total en carrito: ${cart.reduce((acc, it) => acc + (it.cantidad || 1), 0)}`;
                toast.classList.remove('hidden');
                setTimeout(() => toast.scrollIntoView({ behavior: 'smooth', block: 'nearest' }), 50);
            } else {
                alert("¡Artículo agregado al carrito con éxito!");
            }
        };

        window.cambiarImagen = (direccion) => {
            index = (index + direccion + imagenes.length) % imagenes.length;
            const img = document.getElementById("imagenPrincipal");
            img.style.opacity = '0';
            setTimeout(() => {
                img.src = imagenes[index];
                img.style.opacity = '1';
                actualizarDots();
            }, 300);
        };

        function actualizarDots() {
            const dots = document.querySelectorAll('.dot-indicator');
            dots.forEach((dot, i) => dot.classList.toggle('active', i === index));
        }

        window.solicitarServicio = async () => {
            if (!auth.currentUser) {
                window.location.href = 'login.php';
                return;
            }
            if (auth.currentUser.uid === currentPubData.uidProveedor) {
                alert("Es tu propia publicación.");
                return;
            }
            try {
                iniciarChat(currentPubId, currentPubData.titulo, currentPubData.uidProveedor, document.getElementById('pubProveedor').innerText);
                await set(ref(database, `historial/${auth.currentUser.uid}/${currentPubId}`), {
                    ...currentPubData, id: currentPubId, fecha: new Date().toISOString()
                });
                const uSnap = await get(child(ref(database), `users/${auth.currentUser.uid}/nombre`));
                const cliName = uSnap.exists() ? uSnap.val() : "Cliente";
                await set(ref(database, `solicitudes/${currentPubId}/${auth.currentUser.uid}`), {
                    uidCliente: auth.currentUser.uid, nombre: cliName, fecha: new Date().toISOString(), estado: "pendiente", timestamp: Date.now()
                });
                await enviarNotificacion(currentPubData.uidProveedor, 'solicitud', `¡${cliName} solicitó tu servicio!`, `Historial.php`);
            } catch (e) { alert(e.message); }
        };

        window.toggleFavorite = async () => {
            if (!auth.currentUser) return;
            const favRef = ref(database, `favorites/${auth.currentUser.uid}/${currentPubId}`);
            const snap = await get(favRef);
            if (snap.exists()) {
                await set(favRef, null);
                actualizarIconoFavorito(false);
            } else {
                await set(favRef, true);
                actualizarIconoFavorito(true);
            }
        };

        function actualizarIconoFavorito(isFav) {
            const icon = document.getElementById('favoriteIcon');
            if (isFav) {
                icon.className = 'fas fa-bookmark text-blue-600';
            } else {
                icon.className = 'far fa-bookmark text-slate-300 group-hover:text-blue-600 transition-colors';
            }
        }

        /* CHAT SINCRONIZADO EN MONGODB ATLAS */
        const ABLY_KEY = <?php echo json_encode($ablyClientKey); ?>;
        let ably = null, channel = null, activeChatName = null, unsubscribeChat = null;

        window.iniciarChat = (pubId, pubTitulo, uidProveedor, nombreProveedor) => {
            document.getElementById('chat-nombre-prov').innerText = nombreProveedor;
            document.getElementById('modal-chat').style.display = 'flex';
            document.getElementById('chat-messages').innerHTML = '';
            activeChatName = `chat_${pubId}_${auth.currentUser.uid}`;

            if (unsubscribeChat) unsubscribeChat();
            unsubscribeChat = onValue(ref(database, `chats/${activeChatName}`), (snap) => {
                const container = document.getElementById('chat-messages');
                container.innerHTML = '';
                if (snap.exists()) {
                    Object.values(snap.val())
                        .sort((a, b) => new Date(a.fecha) - new Date(b.fecha))
                        .forEach(m => mostrarMensaje(m));
                }
            });

            if (ABLY_KEY && typeof Ably !== 'undefined') {
                try {
                    if (!ably) ably = new Ably.Realtime(ABLY_KEY);
                    channel = ably.channels.get(activeChatName);
                    channel.subscribe('mensaje', (msg) => {
                        if (msg.data.remitente !== auth.currentUser.uid) mostrarMensaje(msg.data);
                    });
                } catch (e) {}
            }
        };

        window.enviarMensaje = async () => {
            const input = document.getElementById('chat-input');
            const texto = input.value.trim();
            if (texto && activeChatName && auth.currentUser) {
                const msg = { texto, remitente: auth.currentUser.uid, nombre: auth.currentUser.nombre || "Cliente", fecha: new Date().toISOString() };
                input.value = '';
                await push(ref(database, `chats/${activeChatName}`), msg);
                if (channel) {
                    try { channel.publish('mensaje', msg); } catch (e) {}
                }
                enviarNotificacion(currentPubData.uidProveedor, 'mensaje', `Nuevo mensaje: ${texto.substring(0,25)}...`, 'mensajes.php');
            }
        };

        function mostrarMensaje(data) {
            const container = document.getElementById('chat-messages');
            const esMio = data.remitente === auth.currentUser?.uid;
            const div = document.createElement('div');
            div.className = `flex ${esMio ? 'justify-end' : 'justify-start'}`;
            div.innerHTML = `
                <div class="${esMio ? 'bg-blue-600 text-white rounded-2xl rounded-tr-none' : 'bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-2xl rounded-tl-none border border-slate-100 dark:border-slate-600'} p-4 max-w-[85%] shadow-sm">
                    <p class="text-sm leading-relaxed">${data.texto}</p>
                    <span class="text-[9px] opacity-70 block text-right mt-1">${new Date(data.fecha).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'})}</span>
                </div>`;
            container.appendChild(div);
            container.scrollTop = container.scrollHeight;
        }

        window.cerrarChat = () => {
            if (channel) { try { channel.unsubscribe(); } catch (e) {} }
            if (unsubscribeChat) { unsubscribeChat(); unsubscribeChat = null; }
            document.getElementById('modal-chat').style.display = 'none';
        };
        window.toggleSidebar = () => document.getElementById("sidebar").classList.toggle("translate-x-full");
        window.logout = async () => { await signOut(auth); window.location.href = 'inicio.php'; };

        cargarPublicacion();
    </script>

    <!-- UI SCRIPT -->
    <script>
        document.getElementById("darkToggle")?.addEventListener("change", (e) => {
            const isDark = e.target.checked;
            document.documentElement.classList.toggle("dark", isDark);
            localStorage.setItem("theme", isDark ? "dark" : "light");
        });
        function irHistorial() { window.location.href = "Historial.php"; }
        function aumentarTexto() { document.body.classList.toggle("text-lg"); }
        document.addEventListener('click', (e) => {
            const sidebar = document.getElementById("sidebar");
            const bars = e.target.closest('.fa-bars');
            if (sidebar && !sidebar.contains(e.target) && !bars && !sidebar.classList.contains("translate-x-full")) {
                sidebar.classList.add("translate-x-full");
            }
        });
        document.addEventListener('keypress', (e) => { if (e.key === 'Enter' && document.activeElement.id === 'chat-input') window.enviarMensaje(); });
    </script>
</body>
</html>