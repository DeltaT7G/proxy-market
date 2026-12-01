<?php
require_once __DIR__ . '/database/env.php';
$ablyClientKey = trim((string)proxy_env('ABLY_API_KEY', ''));
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard de Publicaciones | Proxy</title>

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
    <script src="assets/vendor/ably/ably.min-1.js"></script>

    <style>
        body { font-family: 'Montserrat', sans-serif; }
        .sidebar-glass { background: rgba(30, 58, 138, 0.95); backdrop-filter: blur(10px); }
        .dark .sidebar-glass { background: rgba(15, 23, 42, 0.95); }
        .dashboard-card {
            background: white;
            border-radius: 24px;
            border: 2px solid #f1f5f9;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .dashboard-card:hover {
            transform: translateY(-6px);
            border-color: #2563eb;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }
        .dark .dashboard-card {
            background: rgba(30, 41, 59, 0.45);
            border-color: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(8px);
        }
        .metric-badge {
            background: #eff6ff;
            color: #1d4ed8;
            font-size: 0.7rem;
            font-weight: 800;
            padding: 4px 10px;
            border-radius: 8px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .dark .metric-badge { background: rgba(37, 99, 235, 0.15); color: #93c5fd; }
        dialog::backdrop { background: rgba(15, 23, 42, 0.7); backdrop-filter: blur(4px); }
        .animate-fade-in { animation: fadeIn 0.5s ease-out forwards; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>

<body class="bg-[#f8fafc] dark:bg-[#0f172a] min-h-screen transition-colors duration-300">

    <!-- SIDEBAR -->
    <aside id="sidebar"
        class="fixed top-0 right-0 w-80 h-full sidebar-glass transform translate-x-full transition-transform duration-500 z-[10000] p-8 text-white shadow-2xl">
        <div class="flex justify-between items-center mb-10">
            <h2 class="text-xs font-black tracking-widest uppercase opacity-80">Configuración</h2>
            <button type="button" onclick="toggleSidebar()" aria-label="Cerrar menú lateral" class="w-10 h-10 flex items-center justify-center rounded-full hover:bg-white/10 transition">
                <i class="fas fa-times text-xl" aria-hidden="true"></i>
            </button>
        </div>

        <div class="space-y-8">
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
                <button type="button" onclick="window.location.href='Historial.php'"
                    class="w-full flex items-center gap-4 hover:bg-white/10 p-4 rounded-xl transition-all group">
                    <div class="w-10 h-10 rounded-lg bg-blue-500/20 flex items-center justify-center group-hover:bg-blue-500/40 transition-colors">
                        <i class="fas fa-history text-sm text-blue-300" aria-hidden="true"></i>
                    </div>
                    <span class="font-bold text-sm">Historial</span>
                </button>
                <button type="button" onclick="logout()"
                    class="w-full flex items-center gap-4 hover:bg-red-500/10 p-4 rounded-xl transition-all group mt-10">
                    <div class="w-10 h-10 rounded-lg bg-red-500/20 flex items-center justify-center group-hover:bg-red-500/40 transition-colors">
                        <i class="fas fa-sign-out-alt text-sm text-red-300" aria-hidden="true"></i>
                    </div>
                    <span class="font-bold text-sm text-red-100">Cerrar Sesión</span>
                </button>
            </nav>
        </div>
    </aside>

    <!-- HEADER -->
    <?php include 'header.html'; ?>
    <script>document.getElementById('profileLink').href = 'perfil_proveedor.php';</script>

    <!-- CONTENT -->
    <main class="max-w-7xl mx-auto px-6 py-12 animate-fade-in">

        <div class="flex flex-col md:flex-row md:items-end justify-between mb-12 gap-6">
            <div>
                <span class="text-[10px] font-black tracking-widest uppercase text-blue-600 dark:text-blue-400 mb-2 block">Panel No Relacional (MongoDB Atlas)</span>
                <h1 class="text-4xl font-extrabold text-slate-900 dark:text-white tracking-tight">Mis Publicaciones</h1>
                <p class="text-slate-600 dark:text-slate-400 mt-2 text-lg">Administra altas, consultas, modificaciones y bajas sobre la colección <code>publicaciones</code>.</p>
            </div>
            <a href="llenarpublicacion.php"
                class="inline-flex items-center justify-center bg-gradient-to-r from-blue-700 to-blue-500 text-white px-8 py-4 rounded-2xl font-bold shadow-xl shadow-blue-500/20 hover:-translate-y-1 transition active:scale-95">
                <i class="fas fa-plus mr-3 text-sm" aria-hidden="true"></i> Nueva Publicación
            </a>
        </div>

        <!-- ALERTA DE RESILIENCIA MONGODB -->
        <div id="mongoErrorBanner" role="alert" class="hidden mb-8 p-5 rounded-2xl bg-rose-100 border border-rose-300 text-rose-900 text-sm font-bold flex items-center gap-3"></div>

        <!-- FILTROS DE TIPO -->
        <div class="flex items-center gap-3 mb-8 overflow-x-auto pb-2">
            <button type="button" onclick="filtrarMuro('todos')" id="btnFiltroTodos" class="px-5 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider bg-blue-600 text-white shadow-md transition">
                Todos (<span id="countTodos">0</span>)
            </button>
            <button type="button" onclick="filtrarMuro('producto')" id="btnFiltroProductos" class="px-5 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-blue-500 transition shadow-sm">
                Productos (<span id="countProductos">0</span>)
            </button>
            <button type="button" onclick="filtrarMuro('servicio')" id="btnFiltroServicios" class="px-5 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-purple-500 transition shadow-sm">
                Servicios (<span id="countServicios">0</span>)
            </button>
        </div>

        <!-- GRID DE PUBLICACIONES -->
        <div id="grid-publicaciones" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <div class="col-span-full py-32 text-center opacity-60">
                <i class="fas fa-circle-notch fa-spin text-5xl text-blue-600 mb-6" aria-hidden="true"></i>
                <p class="text-xs font-black uppercase tracking-widest text-slate-600 dark:text-slate-300">Sincronizando colección MongoDB...</p>
            </div>
        </div>
    </main>

    <!-- DIÁLOGO CONFIRMACIÓN BAJA FÍSICA EN MONGODB (RETO 2.2 / EVIDENCIA 7) -->
    <dialog id="deletePubDialog" aria-labelledby="deletePubTitle" class="rounded-3xl p-0 w-full max-w-md bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-2xl border border-slate-200 dark:border-slate-700">
        <div class="p-6 sm:p-8 space-y-5">
            <div class="flex items-center gap-3 text-rose-600">
                <i class="fas fa-trash-can text-2xl" aria-hidden="true"></i>
                <h2 id="deletePubTitle" class="text-lg font-black">¿Eliminar Documento en MongoDB?</h2>
            </div>
            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                Se ejecutará una operación real <code>deleteOne</code> eliminando permanentemente <strong id="deletePubNameLabel">esta publicación</strong> de la colección <code>publicaciones</code> en MongoDB Atlas.
            </p>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="document.getElementById('deletePubDialog').close()" class="px-5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-700 font-bold text-xs">Cancelar</button>
                <button type="button" id="confirmDeletePubBtn" class="px-6 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-black text-xs">Eliminar de MongoDB</button>
            </div>
        </div>
    </dialog>

    <!-- MODAL SOLICITUDES -->
    <div id="modal-solicitudes" role="dialog" aria-modal="true" aria-labelledby="modalSolicitudesHeading" class="fixed inset-0 bg-slate-900/80 hidden items-center justify-center z-[100] p-4">
        <div class="bg-white dark:bg-slate-800 rounded-3xl w-full max-w-2xl max-h-[85vh] overflow-hidden flex flex-col shadow-2xl border border-slate-100 dark:border-slate-700">
            <div class="p-8 border-b dark:border-slate-700 bg-slate-50 dark:bg-slate-900/50 flex justify-between items-center">
                <div>
                    <span class="text-[10px] font-black tracking-widest uppercase text-blue-600 dark:text-blue-400 mb-1 block">Inbox de Clientes</span>
                    <h2 id="modalSolicitudesHeading" class="text-2xl font-extrabold text-slate-900 dark:text-white">Solicitudes Recibidas</h2>
                    <p id="modal-pub-titulo" class="text-sm font-medium text-slate-500 mt-1"></p>
                </div>
                <button type="button" onclick="cerrarModal()" aria-label="Cerrar panel de solicitudes"
                    class="w-10 h-10 rounded-full hover:bg-slate-200 dark:hover:bg-slate-700 transition flex items-center justify-center">
                    <i class="fas fa-times text-slate-500" aria-hidden="true"></i>
                </button>
            </div>

            <div id="lista-solicitudes" class="flex-1 overflow-y-auto p-8 space-y-4">
                <p class="text-center text-slate-500 py-10 italic">Cargando Inbox...</p>
            </div>

            <div class="p-6 bg-slate-50 dark:bg-slate-900/50 text-center">
                <button type="button" onclick="cerrarModal()"
                    class="text-xs font-black uppercase tracking-widest text-slate-600 dark:text-slate-300 hover:text-blue-600 transition">Cerrar Panel</button>
            </div>
        </div>
    </div>

    <!-- MODAL DE CHAT -->
    <div id="modal-chat" role="dialog" aria-modal="true" aria-labelledby="chat-nombre-cliente" class="fixed inset-0 bg-slate-900/80 hidden items-center justify-center z-[110] p-4 text-left">
        <div class="bg-white dark:bg-slate-800 rounded-3xl w-full max-w-md h-[550px] flex flex-col shadow-2xl relative overflow-hidden">
            <div class="p-6 border-b dark:border-slate-700 flex justify-between items-center bg-blue-600 text-white">
                <div class="flex items-center gap-4">
                    <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center">
                        <i class="fas fa-user" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h3 id="chat-nombre-cliente" class="font-bold text-sm truncate max-w-[150px]">Nombre</h3>
                        <p id="chat-pub-titulo" class="text-[10px] uppercase font-black opacity-80 truncate max-w-[150px]">Servicio</p>
                    </div>
                </div>
                <button type="button" onclick="cerrarChat()" aria-label="Cerrar ventana de chat"
                    class="w-10 h-10 hover:bg-white/20 rounded-full transition flex items-center justify-center">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>
            <div id="chat-messages" class="flex-1 overflow-y-auto p-6 space-y-4 bg-slate-50 dark:bg-slate-900/50"></div>
            <div class="p-5 bg-white dark:bg-slate-800 border-t dark:border-slate-700">
                <div class="flex gap-2">
                    <label for="chat-input" class="sr-only">Escribe tu mensaje para el cliente</label>
                    <input id="chat-input" type="text" placeholder="Escribe tu mensaje..." aria-label="Escribe tu mensaje"
                        class="flex-1 bg-slate-100 dark:bg-slate-700 dark:text-white rounded-2xl px-5 py-3 focus:ring-2 focus:ring-blue-500 outline-none transition text-sm">
                    <button type="button" onclick="enviarMensaje()" aria-label="Enviar mensaje"
                        class="bg-blue-600 text-white w-12 h-12 rounded-2xl hover:bg-blue-700 transition shadow-lg flex items-center justify-center">
                        <i class="fas fa-paper-plane" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- SCRIPTS -->
    <script type="module">
        import { auth, onAuthStateChanged, signOut, database, ref, get, child, set, remove, update, push, onValue } from './firebase-config.js';
        import { enviarNotificacion } from './utils-notificaciones.js';

        const ABLY_KEY = <?php echo json_encode($ablyClientKey); ?>;
        const darkToggle = document.getElementById('darkToggle');
        const currentTheme = localStorage.getItem('theme');
        if (currentTheme === 'dark') {
            document.documentElement.classList.add('dark');
            if (darkToggle) darkToggle.checked = true;
        } else {
            document.documentElement.classList.remove('dark');
            localStorage.setItem('theme', 'light');
        }

        let currentUserObj = null;
        let publicacionesGlobal = [], currentRenderId = 0, filtroActual = 'todos';
        let pendingDeletePubId = null;

        onAuthStateChanged(auth, (user) => {
            if (!user) window.location.href = 'login.php';
            else {
                currentUserObj = user;
                cargarPublicaciones(user.uid, Number(user.mysqlId || user.id || 0));
            }
        });

        window.logout = async () => { await signOut(auth); window.location.href = 'inicio.php'; };

        async function cargarPublicaciones(uid, mysqlId = 0) {
            const grid = document.getElementById('grid-publicaciones');
            const banner = document.getElementById('mongoErrorBanner');
            try {
                if (banner) banner.classList.add('hidden');
                const snap = await get(child(ref(database), 'publicaciones'));
                if (snap.exists()) {
                    const data = snap.val();
                    publicacionesGlobal = Object.keys(data)
                        .map(key => ({ id: key, ...data[key] }))
                        .filter(pub => {
                            if (pub.status === 'deleted' || pub.estado === 'deleted') return false;
                            if (pub.uidProveedor === uid || pub.uid_proveedor_legacy === uid) return true;
                            if (mysqlId > 0 && Number(pub.id_proveedor_sql) === mysqlId) return true;
                            return false;
                        })
                        .sort((a, b) => new Date(b.fechaCreacion || 0) - new Date(a.fechaCreacion || 0));

                    actualizarContadoresFiltros();
                    aplicarFiltros();
                } else {
                    grid.innerHTML = '<div class="col-span-full py-20 text-center text-slate-500"><p>No tienes publicaciones registradas aún en MongoDB Atlas.</p></div>';
                }
            } catch (error) {
                console.error(error);
                if (banner) {
                    banner.innerHTML = `<i class="fas fa-triangle-exclamation text-lg" aria-hidden="true"></i><span>Error de conexión con MongoDB Atlas: ${error.message}</span>`;
                    banner.classList.remove('hidden');
                }
                grid.innerHTML = '<div class="col-span-full py-20 text-center text-rose-600 font-bold"><p>No fue posible consultar la base no relacional en este momento.</p></div>';
            }
        }

        function actualizarContadoresFiltros() {
            const total = publicacionesGlobal.length;
            const prods = publicacionesGlobal.filter(p => (p.tipo || (p.stock !== undefined ? 'producto' : 'servicio')) === 'producto').length;
            const servs = publicacionesGlobal.filter(p => (p.tipo || (p.stock !== undefined ? 'producto' : 'servicio')) === 'servicio').length;

            document.getElementById('countTodos').innerText = total;
            document.getElementById('countProductos').innerText = prods;
            document.getElementById('countServicios').innerText = servs;
        }

        window.filtrarMuro = (tipo) => {
            filtroActual = tipo;
            const activeClass = "px-5 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider bg-blue-600 text-white shadow-md transition";
            const inactiveClass = "px-5 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-blue-500 transition shadow-sm";

            document.getElementById('btnFiltroTodos').className = (tipo === 'todos') ? activeClass : inactiveClass;
            document.getElementById('btnFiltroProductos').className = (tipo === 'producto') ? activeClass : inactiveClass;
            document.getElementById('btnFiltroServicios').className = (tipo === 'servicio') ? activeClass : inactiveClass;
            aplicarFiltros();
        };

        function aplicarFiltros() {
            const term = (document.getElementById("searchInputHeader")?.value || "").toLowerCase().trim();
            let filtradas = publicacionesGlobal;

            if (filtroActual !== 'todos') {
                filtradas = filtradas.filter(p => (p.tipo || (p.stock !== undefined ? 'producto' : 'servicio')) === filtroActual);
            }
            if (term) {
                filtradas = filtradas.filter(p =>
                    (p.titulo || '').toLowerCase().includes(term) ||
                    (p.descripcion || '').toLowerCase().includes(term) ||
                    (p.tipoTrabajo || p.categoria || '').toLowerCase().includes(term)
                );
            }
            renderPublicaciones(filtradas);
        }

        async function renderPublicaciones(lista) {
            const renderId = ++currentRenderId;
            const grid = document.getElementById('grid-publicaciones');
            grid.innerHTML = '';

            if (lista.length === 0) {
                grid.innerHTML = '<div class="col-span-full py-20 text-center text-slate-500"><p>No hay publicaciones con estos filtros.</p></div>';
                return;
            }

            for (const pub of lista) {
                let totalSolicitudes = 0;
                try {
                    const solSnap = await get(child(ref(database), `solicitudes/${pub.id}`));
                    if (solSnap.exists()) totalSolicitudes = Object.keys(solSnap.val()).length;
                } catch (e) {}

                if (renderId !== currentRenderId) return;

                const tipo = pub.tipo || (pub.stock !== undefined ? 'producto' : 'servicio');
                const isProd = (tipo === 'producto');
                const stock = (pub.stock !== undefined) ? parseInt(pub.stock, 10) : (isProd ? 0 : 1);
                const disponible = (pub.disponible !== undefined) ? (pub.disponible === true || pub.disponible === 'true') : (stock > 0);

                const tipoBadgeHtml = isProd
                    ? `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[9px] font-black uppercase tracking-wider bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 border border-blue-200 dark:border-blue-700"><i class="fas fa-box" aria-hidden="true"></i> PRODUCTO</span>`
                    : `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[9px] font-black uppercase tracking-wider bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 border border-purple-200 dark:border-purple-700"><i class="fas fa-handshake" aria-hidden="true"></i> SERVICIO</span>`;

                const stockBadgeHtml = isProd
                    ? ((stock > 0 && disponible)
                        ? `<div class="metric-badge bg-emerald-50 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300 border border-emerald-200"><i class="fas fa-boxes-stacked mr-1" aria-hidden="true"></i> Stock: ${stock}</div>`
                        : `<div class="metric-badge bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300 border border-rose-200"><i class="fas fa-ban mr-1" aria-hidden="true"></i> Agotado</div>`)
                    : (disponible
                        ? `<div class="metric-badge bg-emerald-50 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300 border border-emerald-200"><i class="fas fa-check mr-1" aria-hidden="true"></i> Disponible</div>`
                        : `<div class="metric-badge bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300 border border-rose-200"><i class="fas fa-times mr-1" aria-hidden="true"></i> No disp.</div>`);

                const safeTitle = String(pub.titulo || '').replace(/'/g, "\\'");

                const card = document.createElement('div');
                card.className = "dashboard-card flex flex-col group overflow-hidden animate-fade-in";
                card.innerHTML = `
                    ${pub.imagen ? `
                    <div class="h-44 w-full overflow-hidden relative bg-slate-100 dark:bg-slate-800">
                        <img src="${pub.imagen}" alt="${pub.titulo}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        <div class="absolute top-3 left-3 shadow-md">${tipoBadgeHtml}</div>
                        <div class="absolute top-3 right-3 shadow-md">${stockBadgeHtml}</div>
                    </div>` : ''}

                    <div class="p-8 pb-4">
                        <div class="flex justify-between items-start mb-4 gap-4">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-1">
                                    ${!pub.imagen ? tipoBadgeHtml : ''}
                                    <span class="text-[9px] font-black tracking-widest uppercase text-blue-600 dark:text-blue-400 block truncate">${pub.tipoTrabajo || pub.categoria || 'General'}</span>
                                </div>
                                <h2 class="text-xl font-extrabold text-slate-800 dark:text-white leading-tight truncate">${pub.titulo}</h2>
                            </div>
                            <div class="flex flex-col items-end shrink-0 min-w-[110px]">
                                <p class="text-lg font-black text-blue-600">$${parseFloat(pub.precio || 0).toFixed(2)}</p>
                                <div class="flex flex-wrap gap-2 mt-2 justify-end">
                                    ${!pub.imagen ? stockBadgeHtml : ''}
                                    <div class="metric-badge"><i class="fas fa-eye mr-1" aria-hidden="true"></i> ${pub.visitas || 0}</div>
                                    <div class="metric-badge"><i class="fas fa-envelope mr-1" aria-hidden="true"></i> ${totalSolicitudes}</div>
                                </div>
                            </div>
                        </div>
                        <p class="text-sm font-medium text-slate-600 dark:text-slate-300 mb-4 line-clamp-2 h-10">${pub.descripcion || 'Sin descripción'}</p>
                        <div class="flex items-center gap-4 text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide">
                            <span class="flex items-center gap-2"><i class="fas fa-clock text-blue-600/70" aria-hidden="true"></i> ${pub.horario || 'Horario flexible'}</span>
                        </div>
                    </div>

                    <div class="mt-auto p-6 bg-slate-50 dark:bg-slate-900/30 border-t dark:border-slate-800 space-y-3">
                        <div class="grid grid-cols-2 gap-3">
                            <button type="button" onclick="window.location.href='vistapublicacion.php?id=${encodeURIComponent(pub.id)}'" class="bg-indigo-600 hover:bg-indigo-700 text-white py-3 rounded-xl text-xs font-black uppercase tracking-widest transition shadow-lg shadow-indigo-500/20 flex items-center justify-center gap-2">
                                <i class="fas fa-eye text-xs" aria-hidden="true"></i> Visualizar
                            </button>
                            <button type="button" onclick="window.location.href='llenarpublicacion.php?id=${encodeURIComponent(pub.id)}'" class="bg-amber-500 hover:bg-amber-600 text-white py-3 rounded-xl text-xs font-black uppercase tracking-widest transition shadow-lg shadow-amber-500/20 flex items-center justify-center gap-2">
                                <i class="fas fa-pencil text-xs" aria-hidden="true"></i> Editar
                            </button>
                        </div>
                        <div class="flex gap-3">
                            <button type="button" onclick="verSolicitudes('${pub.id}', '${safeTitle}')" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white py-3.5 rounded-xl text-xs font-black uppercase tracking-widest shadow-lg shadow-blue-500/20 transition flex items-center justify-center gap-2">
                                <i class="fas fa-inbox text-sm" aria-hidden="true"></i> Solicitudes
                            </button>
                            <button type="button" onclick="eliminarPublicacion('${pub.id}', '${safeTitle}')" aria-label="Eliminar publicación ${pub.titulo}" title="Eliminar publicación en MongoDB"
                                class="w-12 h-12 bg-rose-600 hover:bg-rose-700 text-white rounded-xl flex items-center justify-center transition shadow-lg shadow-rose-500/20">
                                <i class="fas fa-trash-alt" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                `;
                grid.appendChild(card);
            }
        }

        const globalSearch = document.getElementById("searchInputHeader");
        if (globalSearch) {
            globalSearch.addEventListener("input", () => aplicarFiltros());
        }

        window.eliminarPublicacion = (id, titulo = '') => {
            pendingDeletePubId = id;
            const lbl = document.getElementById('deletePubNameLabel');
            if (lbl) lbl.textContent = titulo ? `"${titulo}" (${id})` : id;
            document.getElementById('deletePubDialog').showModal();
        };

        document.getElementById('confirmDeletePubBtn')?.addEventListener('click', async () => {
            if (!pendingDeletePubId) return;
            try {
                await remove(ref(database, `publicaciones/${pendingDeletePubId}`));
                document.getElementById('deletePubDialog').close();
                pendingDeletePubId = null;
                if (currentUserObj) {
                    await cargarPublicaciones(currentUserObj.uid, Number(currentUserObj.mysqlId || currentUserObj.id || 0));
                }
            } catch (err) {
                document.getElementById('deletePubDialog').close();
                alert('Error al eliminar documento en MongoDB: ' + err.message);
            }
        });

        window.verSolicitudes = async (pubId, titulo) => {
            const modal = document.getElementById('modal-solicitudes'), lista = document.getElementById('lista-solicitudes');
            document.getElementById('modal-pub-titulo').innerText = titulo;
            modal.style.display = 'flex';
            lista.innerHTML = '<div class="py-10 text-center"><i class="fas fa-circle-notch fa-spin text-blue-600" aria-hidden="true"></i></div>';

            try {
                const snap = await get(child(ref(database), `solicitudes/${pubId}`));
                if (snap.exists()) {
                    const data = snap.val();
                    lista.innerHTML = '';
                    const keys = Object.keys(data).reverse();
                    for (const key of keys) {
                        const sol = data[key];
                        let uInfo = { nombre: sol.nombre || "Cliente", correo: "" };
                        const uSnap = await get(child(ref(database), `users/${sol.uidCliente}`));
                        if (uSnap.exists()) uInfo = uSnap.val();

                        const safeCliName = String(uInfo.nombre || 'Cliente').replace(/'/g, "\\'");
                        const safePubTitle = String(titulo || '').replace(/'/g, "\\'");

                        const div = document.createElement('div');
                        div.className = "p-6 bg-slate-50 dark:bg-slate-900/50 rounded-2xl border border-slate-100 dark:border-slate-800 flex flex-col md:flex-row justify-between items-center gap-4 transition-all hover:border-blue-300";
                        div.innerHTML = `
                            <div class="flex-1 text-center md:text-left">
                                <h4 class="font-extrabold text-slate-800 dark:text-white">${uInfo.nombre || 'Cliente'}</h4>
                                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mt-1">${uInfo.correo || ''}</p>
                            </div>
                            <div class="flex gap-3">
                                <button type="button" onclick="iniciarChat('${sol.uidCliente}', '${safeCliName}', '${pubId}', '${safePubTitle}')" class="bg-blue-600 text-white px-5 py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-blue-700 transition">Contactar</button>
                                ${sol.estado === 'pendiente'
                                ? `
                                    <button type="button" onclick="aceptarSolicitud('${pubId}', '${sol.uidCliente}', '${safePubTitle}')" class="bg-green-600 text-white px-5 py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-green-700 transition">Aceptar</button>
                                    <button type="button" onclick="rechazarSolicitud('${pubId}', '${sol.uidCliente}', '${safePubTitle}')" class="bg-red-500 text-white px-5 py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-red-600 transition">Rechazar</button>
                                  `
                                : `<span class="px-4 py-2.5 rounded-xl text-[9px] font-black uppercase tracking-widest ${sol.estado === 'aceptada' ? 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-200' : 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-200'}">${sol.estado === 'aceptada' ? 'Aceptada' : 'Rechazada'}</span>`}
                            </div>
                        `;
                        lista.appendChild(div);
                    }
                } else {
                    lista.innerHTML = '<p class="text-center text-slate-500 py-10 italic">No tienes solicitudes pendientes.</p>';
                }
            } catch (e) {
                lista.innerHTML = '<p class="text-red-500 text-center">Error al sincronizar solicitudes desde MongoDB.</p>';
            }
        };

        window.aceptarSolicitud = async (pubId, clientUid, pubTitulo) => {
            try {
                await update(ref(database, `solicitudes/${pubId}/${clientUid}`), { estado: 'aceptada' });
                await enviarNotificacion(clientUid, 'aceptacion', `¡Tu solicitud para "${pubTitulo}" ha sido aceptada!`, 'perfil_cliente.php');
                verSolicitudes(pubId, pubTitulo);
            } catch (e) { alert("Error: " + e.message); }
        };

        window.rechazarSolicitud = async (pubId, clientUid, pubTitulo) => {
            if (!confirm("¿Rechazar esta solicitud?")) return;
            try {
                await update(ref(database, `solicitudes/${pubId}/${clientUid}`), { estado: 'rechazada' });
                await enviarNotificacion(clientUid, 'rechazo', `Tu solicitud para "${pubTitulo}" no ha sido aceptada en este momento.`, 'perfil_cliente.php');
                verSolicitudes(pubId, pubTitulo);
            } catch (e) { alert("Error: " + e.message); }
        };

        /* CHAT SINCRONIZADO EN MONGODB ATLAS (Y OPCIONALMENTE ABLY SI ESTÁ CONFIGURADO EN .ENV) */
        let ably = null, channel = null, currentChatData = null, unsubscribeChat = null;

        window.iniciarChat = (uidCliente, nombreCliente, pubId, pubTitulo) => {
            const chName = `chat_${pubId}_${uidCliente}`;
            currentChatData = { uidCliente, nombreCliente, pubId, pubTitulo, chName };
            document.getElementById('chat-nombre-cliente').innerText = nombreCliente;
            document.getElementById('chat-pub-titulo').innerText = pubTitulo;
            document.getElementById('modal-chat').style.display = 'flex';
            document.getElementById('chat-messages').innerHTML = '';

            if (unsubscribeChat) unsubscribeChat();
            unsubscribeChat = onValue(ref(database, `chats/${chName}`), (snap) => {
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
                    channel = ably.channels.get(chName);
                    channel.subscribe('mensaje', (msg) => {
                        if (msg.data.remitente !== auth.currentUser.uid) mostrarMensaje(msg.data);
                    });
                } catch (e) {}
            }
        };

        window.enviarMensaje = async () => {
            const input = document.getElementById('chat-input'), text = input.value.trim();
            if (text && currentChatData && auth.currentUser) {
                const msg = { texto: text, remitente: auth.currentUser.uid, nombre: auth.currentUser.nombre || "Proveedor", fecha: new Date().toISOString() };
                input.value = '';
                await push(ref(database, `chats/${currentChatData.chName}`), msg);
                if (channel) {
                    try { channel.publish('mensaje', msg); } catch (e) {}
                }
                enviarNotificacion(currentChatData.uidCliente, 'mensaje', `Mensaje del proveedor: ${text.substring(0, 25)}...`, 'mensajes.php');
            }
        };

        function mostrarMensaje(data) {
            const container = document.getElementById('chat-messages'), esMio = data.remitente === auth.currentUser?.uid;
            const div = document.createElement('div');
            div.className = `flex ${esMio ? 'justify-end' : 'justify-start'}`;
            div.innerHTML = `<div class="${esMio ? 'bg-blue-600 text-white rounded-2xl rounded-tr-none' : 'bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-2xl rounded-tl-none border border-slate-100 dark:border-slate-600'} p-4 max-w-[85%] shadow-sm animate-fade-in"><p class="text-sm leading-relaxed">${data.texto}</p><span class="text-[9px] opacity-70 block text-right mt-1">${new Date(data.fecha).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</span></div>`;
            container.appendChild(div);
            container.scrollTop = container.scrollHeight;
        }

        window.cerrarChat = () => {
            if (channel) { try { channel.unsubscribe(); } catch (e) {} }
            if (unsubscribeChat) { unsubscribeChat(); unsubscribeChat = null; }
            document.getElementById('modal-chat').style.display = 'none';
        };
        window.cerrarModal = () => document.getElementById('modal-solicitudes').style.display = 'none';
        window.toggleSidebar = () => document.getElementById("sidebar").classList.toggle("translate-x-full");

        darkToggle?.addEventListener('change', () => {
            const isDark = darkToggle.checked;
            document.documentElement.classList.toggle('dark', isDark);
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        });
    </script>

    <script>
        document.addEventListener('click', (e) => {
            const sidebar = document.getElementById("sidebar"), bars = e.target.closest('.fa-bars');
            if (sidebar && !sidebar.contains(e.target) && !bars && !sidebar.classList.contains("translate-x-full")) sidebar.classList.add("translate-x-full");
            if (e.target.id === 'modal-solicitudes') window.cerrarModal();
            if (e.target.id === 'modal-chat') window.cerrarChat();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                window.cerrarModal?.();
                window.cerrarChat?.();
            }
            if (e.key === 'Enter' && document.activeElement?.id === 'chat-input') window.enviarMensaje();
        });
    </script>
</body>

</html>
