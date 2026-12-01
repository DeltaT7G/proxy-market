<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explorar Servicios | Proxy</title>

    <script src="assets/vendor/tailwindcss/tailwind.js"></script>
    <script>
        if (typeof tailwind !== 'undefined') {
            tailwind.config = {
                darkMode: 'class',
                theme: {
                    extend: {
                        colors: {
                            proxy: {
                                blue: '#2563eb',
                                dark: '#1e3a8a',
                                light: '#f8fafc'
                            }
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
        body {
            font-family: 'Montserrat', sans-serif;
            background-color: #f8fafc;
        }

        .dark body {
            background-color: #0f172a;
        }

        /* Hero Background Enhancement */
        .hero-bg {
            background: linear-gradient(180deg, rgba(37, 99, 235, 0.05) 0%, rgba(248, 250, 252, 0) 100%);
        }

        .dark .hero-bg {
            background: linear-gradient(180deg, rgba(30, 58, 138, 0.2) 0%, rgba(15, 23, 42, 0) 100%);
        }

        .sidebar-glass {
            background: rgba(30, 58, 138, 0.95);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .dark .sidebar-glass {
            background: rgba(15, 23, 42, 0.95);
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

        <div class="space-y-8 sidebar-scroll overflow-y-auto max-h-[calc(100vh-150px)] pr-2">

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
                <button onclick="logout()"
                    class="w-full flex items-center gap-4 hover:bg-red-500/10 p-4 rounded-xl transition-all group mt-10">
                    <div
                        class="w-10 h-10 rounded-lg bg-red-500/20 flex items-center justify-center group-hover:bg-red-500/40 transition-colors">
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

    <!-- MAIN CONTENT -->
    <main class="hero-bg min-h-screen">

        <!-- HERO SECTION -->
        <section class="max-w-7xl mx-auto px-6 py-12 text-center md:text-left">
            <div class="animate-fade-in">
                <span class="text-xs font-black uppercase tracking-widest text-blue-600 dark:text-blue-400 mb-2 block">Catálogo Oficial</span>
                <h1 class="text-4xl md:text-5xl font-extrabold text-slate-900 dark:text-white mb-4 tracking-tight">
                    Marketplace de <span class="text-blue-600">Productos & Servicios</span>
                </h1>
                <p class="text-lg md:text-xl font-medium text-slate-500 dark:text-slate-400 max-w-2xl">
                    Herramientas de alta calidad, suministros profesionales y contratación de servicios especializados con inventario en tiempo real.
                </p>

                <!-- FILTROS DE CATEGORIA Y TIPO -->
                <div class="mt-8 flex flex-wrap items-center justify-center md:justify-start gap-3">
                    <button onclick="filtrarMuro('todos')" id="btnFiltroTodos" class="px-6 py-3 rounded-2xl text-xs font-black uppercase tracking-wider bg-blue-600 text-white shadow-lg shadow-blue-500/25 transition">
                        Todos (<span id="countTodos">0</span>)
                    </button>
                    <button onclick="filtrarMuro('producto')" id="btnFiltroProductos" class="px-6 py-3 rounded-2xl text-xs font-black uppercase tracking-wider bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-blue-500 transition shadow-sm">
                        📦 Productos (<span id="countProductos">0</span>)
                    </button>
                    <button onclick="filtrarMuro('servicio')" id="btnFiltroServicios" class="px-6 py-3 rounded-2xl text-xs font-black uppercase tracking-wider bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-purple-500 transition shadow-sm">
                        🛠️ Servicios (<span id="countServicios">0</span>)
                    </button>
                </div>
            </div>
        </section>

        <!-- GRID SECTION -->
        <section class="max-w-7xl mx-auto px-6 pb-20">
            <h2 class="sr-only">Catálogo de Productos y Servicios Disponibles</h2>
            <div id="grid-publicaciones" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- Skeleton / Loader -->
                <div class="col-span-full py-32 text-center">
                    <div
                        class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-blue-50 dark:bg-blue-900/20 mb-4">
                        <i class="fas fa-circle-notch fa-spin text-2xl text-blue-600"></i>
                    </div>
                    <p class="text-slate-400 font-bold uppercase tracking-widest text-xs">Cargando experiencias
                        profesionales...</p>
                </div>
            </div>
        </section>

    </main>

    <script type="module">
        import { auth, onAuthStateChanged, signOut, database, ref, get, child, update, set } from './firebase-config.js';
        import { renderStars } from './utils-calificaciones.js';

        /* AUTH & INITIALIZATION */
        const toggle = document.getElementById("darkToggle");

        // DEFAULT TO LIGHT MODE
        const currentTheme = localStorage.getItem("theme");
        if (currentTheme === "dark") {
            document.documentElement.classList.add("dark");
            if (toggle) toggle.checked = true;
        } else {
            // Force light if empty or "light"
            document.documentElement.classList.remove("dark");
            localStorage.setItem("theme", "light");
            if (toggle) toggle.checked = false;
        }

        onAuthStateChanged(auth, async user => {
            if (!user) {
                window.location.href = 'login.php';
            } else {
                const snap = await get(child(ref(database), `users/${user.uid}`));
                const userData = snap.val();
                const role = userData ? (userData.rol || userData.userType) : null;
                // Currently hiding for clients based on initial code logic
                if (snap.exists() && role === 'cliente') {
                    const sideBtn = document.getElementById('sidebar-historial-btn');
                    if (sideBtn) sideBtn.style.display = 'none';
                }
                cargarFavoritos();
            }
        });

        let favoritosLocal = new Set();
        async function cargarFavoritos() {
            if (!auth.currentUser) return;
            const snap = await get(child(ref(database), `favorites/${auth.currentUser.uid}`));
            if (snap.exists()) {
                favoritosLocal = new Set(Object.keys(snap.val()));
            }
            render(publicacionesGlobal);
        }

        window.logout = async () => {
            await signOut(auth);
            window.location.href = 'inicio.php';
        };

        window.toggleSidebar = () => {
            document.getElementById("sidebar").classList.toggle("translate-x-full");
        };

        window.irHistorial = () => window.location.href = "Historial.php";

        /* THEME TOGGLE */
        if (toggle) {
            toggle.addEventListener("change", () => {
                const isDark = toggle.checked;
                document.documentElement.classList.toggle("dark", isDark);
                localStorage.setItem("theme", isDark ? "dark" : "light");
            });
        }

        /* DATA MANAGEMENT */
        let publicacionesGlobal = [];
        let currentRenderId = 0;
        const providerCache = new Map();

        async function getProviderData(uid) {
            if (providerCache.has(uid)) return providerCache.get(uid);
            try {
                const s = await get(child(ref(database), `users/${uid}`));
                if (s.exists()) {
                    const d = s.val();
                    const info = {
                        nombre: d.servicio || d.nombre || "Proveedor",
                        ratingStats: d.ratingStats || null
                    };
                    providerCache.set(uid, info);
                    return info;
                }
            } catch (e) { }
            return { nombre: "Proveedor", ratingStats: null };
        }

        let filtroActual = 'todos';
        const initialUrlParams = new URLSearchParams(window.location.search);
        const initialQuery = (initialUrlParams.get('q') || '').trim();
        let maxPriceFilter = parseFloat(initialUrlParams.get('p') || '');
        if (isNaN(maxPriceFilter) || maxPriceFilter <= 0) maxPriceFilter = null;
        if (initialQuery && document.getElementById("searchInputHeader")) {
            document.getElementById("searchInputHeader").value = initialQuery;
        }

        async function cargarPublicaciones() {
            try {
                const snap = await get(child(ref(database), 'publicaciones'));
                if (snap.exists()) {
                    const data = snap.val();
                    publicacionesGlobal = Object.keys(data).map(k => ({
                        id: k,
                        ...data[k]
                    })).reverse();
                    actualizarContadores();
                    aplicarFiltros();
                } else {
                    document.getElementById('grid-publicaciones').innerHTML = `
                        <div class="col-span-full py-20 text-center">
                            <p class="text-slate-500 font-medium">No hay publicaciones disponibles en este momento.</p>
                        </div>
                    `;
                }
            } catch (err) {
                console.error('Error de conexión con MongoDB Atlas:', err);
                document.getElementById('grid-publicaciones').innerHTML = `
                    <div role="alert" class="col-span-full p-8 rounded-3xl bg-rose-50 dark:bg-rose-950/40 border border-rose-300 dark:border-rose-800 text-center space-y-2">
                        <i class="fas fa-triangle-exclamation text-3xl text-rose-600" aria-hidden="true"></i>
                        <h2 class="text-lg font-black text-rose-800 dark:text-rose-200">Catálogo No Relacional Temporalmente No Disponible</h2>
                        <p class="text-xs text-rose-700 dark:text-rose-300">${err.message || 'El servidor MongoDB Atlas no respondió.'}</p>
                    </div>
                `;
            }
        }

        function actualizarContadores() {
            const total = publicacionesGlobal.filter(p => p.status !== "deleted").length;
            const prods = publicacionesGlobal.filter(p => p.status !== "deleted" && (p.tipo || (p.stock !== undefined ? 'producto' : 'servicio')) === 'producto').length;
            const servs = publicacionesGlobal.filter(p => p.status !== "deleted" && (p.tipo || (p.stock !== undefined ? 'producto' : 'servicio')) === 'servicio').length;

            const elTodos = document.getElementById('countTodos');
            const elProds = document.getElementById('countProductos');
            const elServs = document.getElementById('countServicios');
            if (elTodos) elTodos.innerText = total;
            if (elProds) elProds.innerText = prods;
            if (elServs) elServs.innerText = servs;
        }

        window.filtrarMuro = (tipo) => {
            filtroActual = tipo;
            const btnTodos = document.getElementById('btnFiltroTodos');
            const btnProds = document.getElementById('btnFiltroProductos');
            const btnServs = document.getElementById('btnFiltroServicios');

            const activeClass = "px-6 py-3 rounded-2xl text-xs font-black uppercase tracking-wider bg-blue-600 text-white shadow-lg shadow-blue-500/25 transition";
            const inactiveClass = "px-6 py-3 rounded-2xl text-xs font-black uppercase tracking-wider bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-blue-500 transition shadow-sm";

            if (btnTodos) btnTodos.className = (tipo === 'todos') ? activeClass : inactiveClass;
            if (btnProds) btnProds.className = (tipo === 'producto') ? activeClass : inactiveClass;
            if (btnServs) btnServs.className = (tipo === 'servicio') ? activeClass : inactiveClass;

            aplicarFiltros();
        };

        function aplicarFiltros() {
            const term = (document.getElementById("searchInputHeader")?.value || "").toLowerCase().trim();
            let filtradas = publicacionesGlobal.filter(p => p.status !== "deleted");

            if (filtroActual !== 'todos') {
                filtradas = filtradas.filter(p => {
                    const tipo = p.tipo || (p.stock !== undefined ? 'producto' : 'servicio');
                    return tipo === filtroActual;
                });
            }

            if (term) {
                filtradas = filtradas.filter(p =>
                    (p.titulo || '').toLowerCase().includes(term) ||
                    (p.descripcion || '').toLowerCase().includes(term) ||
                    (p.tipoTrabajo || p.categoria || '').toLowerCase().includes(term) ||
                    (Array.isArray(p.etiquetas) && p.etiquetas.some(t => String(t).toLowerCase().includes(term))) ||
                    (p.horario || '').toLowerCase().includes(term) ||
                    String(p.precio).includes(term)
                );
            }

            if (maxPriceFilter !== null) {
                filtradas = filtradas.filter(p => (parseFloat(p.precio) || 0) <= maxPriceFilter);
            }

            render(filtradas);
        }

        /* RENDER SYSTEM */
        async function render(lista) {
            const renderId = ++currentRenderId;
            const grid = document.getElementById('grid-publicaciones');
            if (lista.length === 0 && publicacionesGlobal.length > 0) {
                grid.innerHTML = '<div class="col-span-full py-20 text-center text-slate-400">No se encontraron artículos o servicios con estos criterios.</div>';
                return;
            }
            grid.innerHTML = '';

            for (let pub of lista) {
                if (pub.status === "deleted") continue;

                const provData = await getProviderData(pub.uidProveedor);
                if (renderId !== currentRenderId) return;

                const isFav = favoritosLocal.has(pub.id);

                const tipo = pub.tipo || (pub.stock !== undefined ? 'producto' : 'servicio');
                const isProd = (tipo === 'producto');
                let stock = (pub.stock !== undefined) ? parseInt(pub.stock, 10) : (isProd ? 0 : 1);
                if (isNaN(stock) || stock < 0) stock = 0;
                const disponible = (pub.disponible !== undefined) ? (pub.disponible === true || pub.disponible === 'true') : (stock > 0);

                const tipoBadgeHtml = isProd
                    ? `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-blue-600 text-white shadow-md"><i class="fas fa-box"></i> PRODUCTO</span>`
                    : `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-purple-600 text-white shadow-md"><i class="fas fa-handshake"></i> SERVICIO</span>`;

                let stockBadgeHtml = '';
                if (isProd) {
                    if (stock > 0 && disponible) {
                        stockBadgeHtml = `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase bg-emerald-600/95 text-white backdrop-blur-sm shadow"><i class="fas fa-boxes-stacked"></i> Stock: ${stock}</span>`;
                    } else {
                        stockBadgeHtml = `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase bg-rose-600 text-white shadow"><i class="fas fa-ban"></i> Agotado</span>`;
                    }
                } else {
                    if (disponible) {
                        stockBadgeHtml = `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase bg-emerald-600/95 text-white backdrop-blur-sm shadow"><i class="fas fa-check-circle"></i> Disponible</span>`;
                    } else {
                        stockBadgeHtml = `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase bg-rose-600 text-white shadow"><i class="fas fa-times-circle"></i> No disp.</span>`;
                    }
                }

                const displayImg = pub.imagen || 'service_placeholder.png';

                const card = document.createElement("div");
                card.className = "muro-card group";

                card.innerHTML = `
                    <div class="muro-card-image h-48 overflow-hidden relative">
                        <img src="${displayImg}" alt="${pub.titulo}" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 cursor-pointer" onclick="window.location.href='vistapublicacion.php?id=${pub.id}'">
                        <div class="absolute top-3 left-3 z-20">${tipoBadgeHtml}</div>
                        <div class="absolute bottom-3 left-3 z-20">${stockBadgeHtml}</div>
                        <button type="button" onclick="toggleFavorite('${pub.id}')" aria-label="${isFav ? 'Quitar' : 'Guardar'} ${(pub.titulo || 'publicación').replace(/"/g, '&quot;')} en favoritos" class="absolute top-3 right-3 w-10 h-10 bg-white/90 dark:bg-slate-800/90 backdrop-blur-md rounded-full shadow-lg flex items-center justify-center transition-all hover:scale-110 active:scale-95 z-20" title="Guardar favorito">
                            <i class="${isFav ? 'fas text-blue-600' : 'far text-slate-400'} fa-bookmark text-sm" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="muro-card-content">
                        <div class="flex justify-between items-start mb-1">
                            <span class="muro-price-tag">$${parseFloat(pub.precio || 0).toFixed(2)}</span>
                            <div class="text-[10px] font-black uppercase tracking-tighter" id="rating-${pub.id}-${pub.uidProveedor}"></div>
                        </div>
                        <span class="text-[9px] font-black uppercase tracking-widest text-blue-600 dark:text-blue-400 mb-1 block">${pub.tipoTrabajo || 'General'}</span>
                        <h3 class="muro-card-title dark:text-white cursor-pointer hover:text-blue-600 transition truncate" onclick="window.location.href='vistapublicacion.php?id=${pub.id}'">${pub.titulo}</h3>
                        <p class="text-sm text-slate-500 dark:text-slate-400 line-clamp-2 mb-6 h-10">${pub.descripcion || 'Sin descripción'}</p>
                        
                        <div class="space-y-3 mb-8">
                            <div class="flex items-center gap-3 text-xs font-semibold text-slate-600 dark:text-slate-300">
                                <div class="w-6 h-6 rounded bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center">
                                    <i class="fas fa-clock text-[10px] text-blue-500"></i>
                                </div>
                                <span>${pub.horario || 'Horario flexible'}</span>
                            </div>
                        </div>

                        <div class="muro-card-footer">
                            <a href="perfil_proveedor.php?id=${pub.uidProveedor}" class="muro-provider-link text-xs">
                                <div class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-700 flex items-center justify-center">
                                    <i class="fas fa-user text-[10px]"></i>
                                </div>
                                <span class="truncate max-w-[120px] dark:text-slate-300">${provData.nombre}</span>
                            </a>
                            <button onclick="window.location.href='vistapublicacion.php?id=${pub.id}'"
                                class="bg-slate-900 dark:bg-blue-600 hover:bg-blue-600 dark:hover:bg-blue-500 text-white text-[10px] font-black px-4 py-2.5 rounded-xl transition-all uppercase tracking-widest shadow-md flex items-center gap-1.5">
                                <i class="fas fa-eye text-xs"></i> Ver Detalles
                            </button>
                        </div>
                    </div>
                `;

                if (renderId !== currentRenderId) return;
                grid.appendChild(card);
                cargarRatingTarjeta(pub.id, pub.uidProveedor);
            }
        }

        window.toggleFavorite = async (pubId) => {
            if (!auth.currentUser) return;
            const uid = auth.currentUser.uid;
            const favRef = ref(database, `favorites/${uid}/${pubId}`);

            if (favoritosLocal.has(pubId)) {
                await set(favRef, null);
                favoritosLocal.delete(pubId);
            } else {
                await set(favRef, true);
                favoritosLocal.add(pubId);
            }
            aplicarFiltros();
        };

        async function cargarRatingTarjeta(pubId, provUid) {
            const el = document.getElementById(`rating-${pubId}-${provUid}`);
            if (!el) return;
            try {
                const snap = await get(child(ref(database), `users/${provUid}/ratingStats`));
                if (snap.exists()) {
                    const stats = snap.val();
                    el.innerHTML = renderStars(stats.average) + ` <span class="ml-1 text-slate-900 dark:text-white">${stats.average}</span>`;
                }
            } catch (e) { }
        }

        /* SEARCH INTEGRATION */
        const buscador = document.getElementById("searchInputHeader");
        let searchTimeout;
        if (buscador) {
            buscador.addEventListener("input", () => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    aplicarFiltros();
                }, 250);
            });
        }

        cargarPublicaciones();

    </script>

    <style>
        .animate-fade-in {
            animation: fadeIn 0.8s ease-out forwards;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>

</body>

</html>