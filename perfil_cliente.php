<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mi Perfil | Proxy</title>

    <script src="assets/vendor/tailwindcss/tailwind.js"></script>
    <script>
        if (typeof tailwind !== 'undefined') {
            tailwind.config = { darkMode: 'class' };
        }
    </script>

    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="assets/vendor/fonts/montserrat.css">
    <style>
        .glass {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .dark .glass {
            background: rgba(15, 23, 42, 0.6);
        }
    </style>
</head>

<body class="min-h-screen bg-[#F0F7FF] text-[#1E3A8A] dark:bg-[#0f172a] dark:text-white transition-colors duration-300">

    <!-- SIDEBAR -->
    <aside id="sidebar"
        class="fixed top-0 right-0 w-64 h-full bg-[#1e40af] dark:bg-[#1e293b] transform translate-x-full transition duration-300 z-[10000] p-6 text-white shadow-2xl">
        <h2 class="text-xl mb-6 border-b pb-2 text-center font-bold uppercase tracking-wider">Configuración</h2>
        <div class="space-y-4">
            <a href="carrito.php" class="w-full flex items-center gap-3 hover:bg-white/10 p-3 rounded-xl transition text-white no-underline">
                <i class="fas fa-shopping-cart text-amber-400"></i>
                <span class="text-sm font-semibold">Mi Carrito de Compras</span>
            </a>
            <button onclick="mostrarTab('comprobantes'); toggleSidebar();" class="w-full text-left flex items-center gap-3 hover:bg-white/10 p-3 rounded-xl transition text-white">
                <i class="fas fa-file-invoice-dollar text-emerald-400"></i>
                <span class="text-sm font-semibold">Mis Comprobantes y Tickets</span>
            </button>
            <div class="flex justify-between items-center bg-white/10 p-4 rounded-xl">
                <label for="darkToggle" class="text-sm font-medium cursor-pointer">Modo oscuro</label>
                <input type="checkbox" id="darkToggle" aria-label="Modo oscuro" class="w-5 h-5 cursor-pointer">
            </div>
            <button onclick="aumentarTexto()"
                class="w-full text-left hover:bg-white/10 p-4 rounded-xl flex items-center gap-3 transition">
                <i class="fas fa-text-height"></i>
                <span class="text-sm font-medium">Accesibilidad (A+)</span>
            </button>
            <button onclick="logout()"
                class="w-full text-left bg-red-500/20 hover:bg-red-500/40 p-4 rounded-xl text-red-100 flex items-center gap-3 transition">
                <i class="fas fa-sign-out-alt"></i>
                <span class="text-sm font-medium">Cerrar sesión</span>
            </button>
        </div>
    </aside>

    <!-- HEADER -->
    <?php include 'header.html'; ?>
    <script>document.getElementById('profileLink').href = 'perfil_cliente.php';</script>

    <!-- PERFIL -->
    <section class="text-center mt-12 mb-8">
        <div class="flex flex-col items-center">
            <div
                class="w-36 h-36 rounded-full bg-gradient-to-tr from-blue-600 to-blue-400 flex items-center justify-center text-6xl mb-6 text-white shadow-xl border-4 border-white dark:border-slate-800">
                <i class="fas fa-user"></i>
            </div>
            <h1 class="text-3xl font-black mb-2 tracking-tight">
                <span id="userName">CARGANDO...</span>
            </h1>
            <p id="userLocation" class="flex items-center gap-2 text-lg font-medium mb-2">
                <span>Ubicación...</span>
            </p>
            <p id="userInfo"
                class="text-base font-bold px-4 py-1 bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200 rounded-full inline-block mb-4">
            </p>

            <!-- ACCIONES CRUD SOBRE TABLA RELACIONAL `users` EN MYSQL -->
            <div class="flex flex-wrap justify-center gap-3 mt-2">
                <button type="button" onclick="abrirModalEditarUsuario()"
                    class="px-5 py-2.5 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black tracking-wide transition flex items-center gap-2 shadow-md">
                    <i class="fas fa-user-pen" aria-hidden="true"></i>
                    <span>Editar Perfil (MySQL)</span>
                </button>
                <button type="button" onclick="abrirModalEliminarUsuario()"
                    class="px-5 py-2.5 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black tracking-wide transition flex items-center gap-2 shadow-md">
                    <i class="fas fa-user-xmark" aria-hidden="true"></i>
                    <span>Eliminar Cuenta</span>
                </button>
            </div>
        </div>

        <!-- TABS -->
        <div role="tablist" aria-label="Secciones de mi perfil" class="flex justify-center gap-6 sm:gap-12 mt-10 border-b border-gray-200 dark:border-slate-700 max-w-3xl mx-auto overflow-x-auto">
            <button type="button" role="tab" aria-selected="true" onclick="mostrarTab('historial')" id="btnHistorial"
                class="flex items-center gap-2 pb-4 border-b-4 border-blue-600 text-blue-600 font-bold transition whitespace-nowrap text-sm sm:text-base">
                <i class="fas fa-history text-base sm:text-lg" aria-hidden="true"></i>
                Historial de Servicios
            </button>
            <button type="button" role="tab" aria-selected="false" onclick="mostrarTab('comprobantes')" id="btnComprobantes"
                class="flex items-center gap-2 pb-4 border-b-4 border-transparent hover:text-blue-600 transition text-slate-600 dark:text-slate-300 font-bold whitespace-nowrap text-sm sm:text-base">
                <i class="fas fa-file-invoice-dollar text-base sm:text-lg" aria-hidden="true"></i>
                Mis Comprobantes
            </button>
            <button type="button" role="tab" aria-selected="false" onclick="mostrarTab('favoritos')" id="btnFavoritos"
                class="flex items-center gap-2 pb-4 border-b-4 border-transparent hover:text-blue-600 transition text-slate-600 dark:text-slate-300 font-bold whitespace-nowrap text-sm sm:text-base">
                <i class="fas fa-bookmark text-base sm:text-lg" aria-hidden="true"></i>
                Favoritos
            </button>
        </div>
    </section>

    <!-- CONTENIDO -->
    <main class="max-w-4xl mx-auto px-4 pb-24">
        <div id="historialTab" class="space-y-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-bold">Mis Solicitudes (MongoDB Atlas)</h2>
                <div class="relative">
                    <label for="buscadorHistorial" class="sr-only">Buscar en historial de servicios</label>
                    <input id="buscadorHistorial" type="search" placeholder="Buscar en historial..." aria-label="Buscar en historial de servicios"
                        class="rounded-xl py-2 pl-4 pr-10 bg-white/80 dark:bg-slate-800 border border-gray-300 dark:border-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition text-sm">
                </div>
            </div>
            <div id="lista" class="space-y-4">
                <p class="text-center opacity-70 py-20">Cargando historial...</p>
            </div>
        </div>

        <!-- TAB COMPROBANTES Y TICKETS DE COMPRA (MYSQL) -->
        <div id="comprobantesTab" class="hidden space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
                <div>
                    <h2 class="text-xl font-bold">Mis Comprobantes de Compra (MySQL)</h2>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">Órdenes registradas en las tablas <code>tickets</code> y <code>ticket_items</code>.</p>
                </div>
                <div class="relative w-full sm:w-auto">
                    <label for="buscadorComprobantes" class="sr-only">Buscar comprobantes por folio o artículo</label>
                    <input id="buscadorComprobantes" type="search" placeholder="Buscar por folio o artículo..." aria-label="Buscar comprobantes por folio o artículo"
                        class="w-full sm:w-64 rounded-xl py-2 pl-4 pr-10 bg-white/80 dark:bg-slate-800 border border-gray-300 dark:border-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition text-sm">
                </div>
            </div>
            <div id="lista-comprobantes" class="space-y-4">
                <p class="text-center opacity-70 py-20 italic">Cargando comprobantes...</p>
            </div>
        </div>

        <div id="favoritosTab" class="hidden">
            <div id="lista-favoritos" class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-8">
                <p class="col-span-full text-center opacity-70 py-20 italic">Cargando favoritos...</p>
            </div>
        </div>

    </main>

    <!-- DIÁLOGO EDITAR PERFIL EN MYSQL (`UPDATE users`) -->
    <dialog id="editUserDialog" aria-labelledby="editUserDialogTitle" class="rounded-3xl p-0 w-full max-w-lg bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-2xl border border-slate-200 dark:border-slate-700">
        <form id="editUserForm" class="p-6 sm:p-8 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-3">
                <h2 id="editUserDialogTitle" class="text-lg font-black">Modificar Perfil en MySQL (`users`)</h2>
                <button type="button" onclick="document.getElementById('editUserDialog').close()" aria-label="Cerrar edición de perfil" class="w-10 h-10 rounded-full hover:bg-slate-100 dark:hover:bg-slate-700 flex items-center justify-center">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <label for="editUsrNombre" class="block font-bold mb-1">Nombre(s)</label>
                    <input type="text" id="editUsrNombre" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                </div>
                <div>
                    <label for="editUsrApellidoP" class="block font-bold mb-1">Apellido Paterno</label>
                    <input type="text" id="editUsrApellidoP" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                </div>
                <div>
                    <label for="editUsrApellidoM" class="block font-bold mb-1">Apellido Materno</label>
                    <input type="text" id="editUsrApellidoM" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                </div>
                <div>
                    <label for="editUsrTelefono" class="block font-bold mb-1">Teléfono</label>
                    <input type="tel" id="editUsrTelefono" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                </div>
                <div class="sm:col-span-2">
                    <label for="editUsrEmail" class="block font-bold mb-1">Correo Electrónico</label>
                    <input type="email" id="editUsrEmail" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                </div>
                <div class="sm:col-span-2">
                    <label for="editUsrDomicilio" class="block font-bold mb-1">Domicilio Completo</label>
                    <input type="text" id="editUsrDomicilio" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                </div>
                <div>
                    <label for="editUsrSexo" class="block font-bold mb-1">Sexo</label>
                    <select id="editUsrSexo" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                        <option value="H">Hombre</option>
                        <option value="M">Mujer</option>
                        <option value="O">Otro</option>
                    </select>
                </div>
                <div>
                    <label for="editUsrPass" class="block font-bold mb-1">Nueva Contraseña (Opcional)</label>
                    <input type="password" id="editUsrPass" placeholder="Dejar vacío para conservar" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                </div>
            </div>
            <div class="flex justify-end gap-3 pt-4 border-t border-slate-200 dark:border-slate-700">
                <button type="button" onclick="document.getElementById('editUserDialog').close()" class="px-5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-700 font-bold text-xs">Cancelar</button>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-black text-xs">Guardar en MySQL</button>
            </div>
        </form>
    </dialog>

    <!-- DIÁLOGO ELIMINAR CUENTA EN MYSQL (`DELETE users`) -->
    <dialog id="deleteUserDialog" aria-labelledby="deleteUserDialogTitle" class="rounded-3xl p-0 w-full max-w-md bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-2xl border border-slate-200 dark:border-slate-700">
        <div class="p-6 sm:p-8 space-y-5">
            <div class="flex items-center gap-3 text-rose-600">
                <i class="fas fa-user-xmark text-2xl" aria-hidden="true"></i>
                <h2 id="deleteUserDialogTitle" class="text-lg font-black">¿Dar de Baja tu Cuenta?</h2>
            </div>
            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                Se ejecutará una sentencia parametrizada <code>DELETE FROM users WHERE id = :id</code> en MySQL, eliminando tu perfil y cerrando tu sesión activa.
            </p>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="document.getElementById('deleteUserDialog').close()" class="px-5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-700 font-bold text-xs">Conservar Cuenta</button>
                <button type="button" onclick="confirmarBajaUsuario()" class="px-6 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-black text-xs">Sí, Eliminar de MySQL</button>
            </div>
        </div>
    </dialog>

    <!-- FIREBASE & LOGIC -->
    <script type="module">
        import { auth, onAuthStateChanged, signOut, database, ref, get, set, child, update } from './firebase-config.js';
        import { renderStars, filtrarPalabras } from './utils-calificaciones.js';
        import { enviarNotificacion } from './utils-notificaciones.js';

        let historialData = [];
        let currentRenderId = 0;

        onAuthStateChanged(auth, (user) => {
            console.log("DEBUG: perfil_cliente onAuthStateChanged", user ? "User logueado" : "Sin usuario");
            if (user) {
                const profileLink = document.getElementById('profileLink');
                if (profileLink) profileLink.href = 'perfil_cliente.php';
                fetchUserData(user.uid);
                cargarHistorial(user.uid);
            } else {
                window.location.href = 'login.php';
            }
        });

        let cachedSqlProfile = null;

        async function fetchUserData(uid) {
            try {
                const respSql = await fetch(`api/relational_crud.php?action=get_user&uid=${encodeURIComponent(uid)}`);
                if (respSql.ok) {
                    const sqlData = await respSql.json();
                    if (sqlData.success && sqlData.user) {
                        cachedSqlProfile = sqlData.user;
                    }
                }
                const snap = await get(child(ref(database), `users/${uid}`));
                const d = cachedSqlProfile || (snap.exists() ? snap.val() : null);
                if (d) {
                    const fullName = [d.nombre, d.apellidop, d.apellidom].filter(Boolean).join(' ') || "Usuario";
                    if (document.getElementById('userName')) document.getElementById('userName').innerText = fullName;
                    const locContainer = document.getElementById('userLocation');
                    if (locContainer) {
                        const locSpan = locContainer.querySelector('span');
                        if (locSpan) locSpan.innerText = d.domicilio || "Sin ubicación registrada";
                    }
                    if (document.getElementById('userInfo')) {
                        document.getElementById('userInfo').innerText = [d.email, d.telefono, d.sexo].filter(Boolean).join(' • ');
                    }
                }
            } catch (e) { console.error("Error al obtener datos de usuario:", e); }
        }

        window.abrirModalEditarUsuario = () => {
            const u = cachedSqlProfile || auth.currentUser || {};
            document.getElementById('editUsrNombre').value = u.nombre || '';
            document.getElementById('editUsrApellidoP').value = u.apellidop || '';
            document.getElementById('editUsrApellidoM').value = u.apellidom || '';
            document.getElementById('editUsrTelefono').value = u.telefono || '';
            document.getElementById('editUsrEmail').value = u.email || '';
            document.getElementById('editUsrDomicilio').value = u.domicilio || '';
            document.getElementById('editUsrSexo').value = u.sexo || 'H';
            document.getElementById('editUsrPass').value = '';
            document.getElementById('editUserDialog').showModal();
        };

        document.getElementById('editUserForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                const payload = {
                    action: 'update_user',
                    user_id: cachedSqlProfile?.id || auth.currentUser?.mysqlId || 0,
                    uid: auth.currentUser?.uid || '',
                    nombre: document.getElementById('editUsrNombre').value.trim(),
                    apellidop: document.getElementById('editUsrApellidoP').value.trim(),
                    apellidom: document.getElementById('editUsrApellidoM').value.trim(),
                    telefono: document.getElementById('editUsrTelefono').value.trim(),
                    email: document.getElementById('editUsrEmail').value.trim(),
                    domicilio: document.getElementById('editUsrDomicilio').value.trim(),
                    sexo: document.getElementById('editUsrSexo').value,
                    new_password: document.getElementById('editUsrPass').value
                };
                const resp = await fetch('api/relational_crud.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const res = await resp.json();
                if (!resp.ok || !res.success) throw new Error(res.message || 'No se pudo actualizar el perfil.');
                if (res.user) auth.setCurrentUser(res.user);
                document.getElementById('editUserDialog').close();
                await fetchUserData(auth.currentUser.uid);
            } catch (err) {
                alert('Error al actualizar en MySQL: ' + err.message);
            }
        });

        window.abrirModalEliminarUsuario = () => {
            document.getElementById('deleteUserDialog').showModal();
        };

        window.confirmarBajaUsuario = async () => {
            try {
                const resp = await fetch('api/relational_crud.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'delete_user',
                        user_id: cachedSqlProfile?.id || auth.currentUser?.mysqlId || 0,
                        uid: auth.currentUser?.uid || '',
                        confirm_cascade: true
                    })
                });
                const res = await resp.json();
                if (!resp.ok || !res.success) throw new Error(res.message || 'No se pudo eliminar la cuenta.');
                await signOut(auth);
                window.location.href = 'inicio.php';
            } catch (err) {
                document.getElementById('deleteUserDialog').close();
                alert('Error al eliminar cuenta: ' + err.message);
            }
        };

        async function cargarHistorial(uid) {
            console.log("DEBUG: cargarHistorial para", uid);
            const listaEl = document.getElementById('lista');
            if (!listaEl) return;
            const dbRef = ref(database);

            try {
                const snap = await get(ref(database, `historial/${uid}`));
                if (snap.exists()) {
                    const dataRaw = snap.val();
                    historialData = Object.keys(dataRaw).map(id => ({ id, ...dataRaw[id] }));
                    historialData.sort((a, b) => new Date(b.fecha) - new Date(a.fecha));

                    renderHistorialGrid(historialData);
                } else {
                    listaEl.innerHTML = '<div class="text-center py-20 opacity-40 italic">No tienes servicios contratados todavía.</div>';
                }
            } catch (e) {
                console.error(e);
                listaEl.innerHTML = '<p class="text-center text-red-500">Error al cargar el historial.</p>';
            }
        }

        async function renderHistorialGrid(lista) {
            const renderId = ++currentRenderId;
            const listContainer = document.getElementById('lista');
            listContainer.innerHTML = '';
            const dbRef = ref(database);
            const uid = auth.currentUser.uid;

            if (lista.length === 0) {
                listContainer.innerHTML = '<div class="text-center py-20 opacity-40 italic">No se encontraron resultados.</div>';
                return;
            }

            for (let i = 0; i < lista.length; i++) {
                if (renderId !== currentRenderId) return; // Guard
                const item = lista[i];

                // Obtener estado de la solicitud
                let estado = "pendiente";
                try {
                    const solSnap = await get(child(dbRef, `solicitudes/${item.id}/${uid}`));
                    if (solSnap.exists()) estado = solSnap.val().estado || "pendiente";
                } catch (e) { }

                // Obtener calificación previa
                let prevRating = null;
                if (item.uidProveedor) {
                    const ratingSnap = await get(child(dbRef, `ratings/${item.uidProveedor}/${uid}`));
                    if (ratingSnap.exists()) prevRating = ratingSnap.val();
                }

                const card = document.createElement("div");
                const isAccepted = estado === 'aceptada';

                card.className = "bg-white dark:bg-slate-800/50 p-6 rounded-2xl flex flex-col gap-6 shadow-xl border border-gray-100 dark:border-slate-700 transition hover:shadow-2xl";
                card.innerHTML = `
                <div class="flex justify-between items-center">
                    <div class="flex gap-6 items-center flex-1">
                        <div class="w-20 h-20 rounded-xl bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center text-3xl text-blue-600">
                            <i class="fas fa-briefcase"></i>
                        </div>
                        <div class="flex-1">
                             <h3 class="text-xl font-bold mb-1">${item.titulo}</h3>
                            <p class="text-base opacity-80 mb-2">${new Date(item.fecha).toLocaleString()}</p>
                            <div class="flex items-center gap-3">
                                <span class="px-3 py-1 text-sm font-bold rounded-full ${estado === 'aceptada' ? 'bg-green-500/20 text-green-700 dark:text-green-400' : (estado === 'rechazada' ? 'bg-red-500/20 text-red-700 dark:text-red-400' : 'bg-yellow-500/20 text-yellow-800 dark:text-yellow-400')} border border-current capitalize">
                                    ${estado}
                                </span>
                                ${prevRating ? renderStars(prevRating.rating) : ''}
                            </div>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-2xl font-black text-blue-700 dark:text-blue-400">$${item.precio}</p>
                        <button onclick="toggleCardDetail(${i})" class="mt-2 text-base font-bold text-gray-600 hover:text-blue-600 flex items-center gap-1 ml-auto">
                            Detalles <i class="fas fa-chevron-down" id="arrow-${i}"></i>
                        </button>
                    </div>
                </div>

                <div id="detail-${i}" class="hidden border-t border-gray-100 dark:border-slate-700 pt-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div>
                            <p class="text-base leading-relaxed mb-4">${item.descripcion || 'Sin descripción adicional.'}</p>
                            <div class="space-y-2 text-base italic opacity-80">
                                <p><b>Categoría:</b> ${item.tipoTrabajo || 'General'}</p>
                                <p><b>Horario pactado:</b> ${item.horario}</p>
                            </div>
                        </div>
                        
                        <div class="bg-gray-50 dark:bg-slate-900/50 p-6 rounded-2xl">
                            ${isAccepted ? `
                                <h4 class="font-bold mb-4 flex items-center gap-2">
                                    <i class="fas fa-star text-yellow-500"></i>
                                    ${prevRating ? 'Tu Opinión' : 'Califica el Servicio'}
                                </h4>
                                <div class="flex gap-1 mb-4" id="star-selector-${i}" data-value="${prevRating ? prevRating.rating : 0}">
                                    ${[1, 2, 3, 4, 5].map(n => `
                                        <div class="relative cursor-pointer transition-transform duration-200 hover:scale-110"
                                             onmousemove="handleStarHover(event, ${i}, ${n})"
                                             onclick="handleStarClick(event, ${i}, ${n})"
                                             onmouseleave="handleStarLeave(${i})">
                                            <i class="star-icon-${n} ${prevRating && prevRating.rating >= n ? 'fas fa-star' : (prevRating && prevRating.rating >= n - 0.5 ? 'fas fa-star-half-alt' : 'far fa-star opacity-40')} text-yellow-400 text-2xl transition-all duration-200"></i>
                                        </div>
                                    `).join('')}
                                </div>
                                <label for="comment-${i}" class="sr-only">Describe tu experiencia para ${(item.titulo || 'este servicio').replace(/"/g, '&quot;')}</label>
                                <textarea id="comment-${i}"
                                          aria-label="Describe tu experiencia para ${(item.titulo || 'este servicio').replace(/"/g, '&quot;')}"
                                          placeholder="Describe tu experiencia (opcional)..." 
                                          class="w-full bg-white dark:bg-slate-800 border dark:border-slate-600 rounded-xl p-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none h-24 mb-4"
                                >${prevRating ? prevRating.comentario : ''}</textarea>
                                <button onclick="guardarCalificacion(${i})" 
                                        class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-xl font-bold transition-all shadow-lg active:scale-95 flex items-center justify-center gap-2">
                                    <i class="fas fa-check"></i>
                                    ${prevRating ? 'Actualizar Comentario' : 'Enviar Calificación'}
                                </button>
                            ` : `
                                <div class="text-center py-4">
                                    <i class="fas ${estado === 'rechazada' ? 'fa-times-circle text-red-600' : 'fa-hourglass-half text-yellow-600'} text-4xl mb-3 opacity-60"></i>
                                    <p class="text-base font-bold">${estado === 'rechazada' ? 'Servicio Rechazado' : 'Aprobación pendiente'}</p>
                                    <p class="text-sm opacity-70 mt-1">${estado === 'rechazada' ? 'Este servicio no pudo realizarse.' : 'Podrás calificar una vez que el proveedor acepte tu solicitud.'}</p>
                                </div>
                            `}
                        </div>
                    </div>
                </div>
            `;
                if (renderId !== currentRenderId) return;
                listContainer.appendChild(card);
            }
        }

        // --- BUSCADOR REAL-TIME ---
        const globalSearch = document.getElementById("searchInputHeader");
        const localSearch = document.getElementById("buscadorHistorial");
        let searchTimeout;

        const performSearch = () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const term = (globalSearch?.value || localSearch?.value || "").toLowerCase();
                const filtered = historialData.filter(item =>
                    (item.titulo || '').toLowerCase().includes(term) ||
                    (item.tipoTrabajo || '').toLowerCase().includes(term)
                );
                renderHistorialGrid(filtered);
            }, 300);
        };

        if (globalSearch) globalSearch.addEventListener("input", performSearch);
        if (localSearch) localSearch.addEventListener("input", performSearch);


        window.toggleCardDetail = (i) => {
            const det = document.getElementById(`detail-${i}`);
            const arrow = document.getElementById(`arrow-${i}`);
            det.classList.toggle('hidden');
            arrow.classList.toggle('rotate-180');
        };

        window.handleStarHover = (e, i, n) => {
            const rect = e.currentTarget.getBoundingClientRect();
            const isHalf = (e.clientX - rect.left) < (rect.width / 2);
            const val = isHalf ? n - 0.5 : n;
            updateStarDisplay(i, val, true);
        };

        window.handleStarClick = (e, i, n) => {
            const rect = e.currentTarget.getBoundingClientRect();
            const isHalf = (e.clientX - rect.left) < (rect.width / 2);
            const val = isHalf ? n - 0.5 : n;
            const container = document.getElementById(`star-selector-${i}`);
            container.dataset.value = val;
            updateStarDisplay(i, val, false);
        };

        window.handleStarLeave = (i) => {
            const container = document.getElementById(`star-selector-${i}`);
            const val = parseFloat(container.dataset.value) || 0;
            updateStarDisplay(i, val, false);
        };

        const updateStarDisplay = (i, val, isHover) => {
            const container = document.getElementById(`star-selector-${i}`);
            if (!container) return;
            for (let n = 1; n <= 5; n++) {
                const star = container.querySelector(`.star-icon-${n}`);
                if (!star) continue;

                // Reset classes
                star.className = `star-icon-${n} text-yellow-400 text-2xl transition-all duration-200 `;

                if (val >= n) {
                    star.classList.add('fas', 'fa-star');
                } else if (val >= n - 0.5) {
                    star.classList.add('fas', 'fa-star-half-alt');
                } else {
                    star.classList.add('far', 'fa-star', 'opacity-40');
                }

                if (isHover && n <= Math.ceil(val)) {
                    star.classList.add('brightness-110', 'scale-110');
                }
            }
        };

        window.guardarCalificacion = async (i) => {
            const item = historialData[i];
            const val = parseFloat(document.getElementById(`star-selector-${i}`).dataset.value);
            const comment = filtrarPalabras(document.getElementById(`comment-${i}`).value.trim());

            if (val === 0) {
                alert("Selecciona al menos 0.5 estrellas.");
                return;
            }

            try {
                const user = auth.currentUser;
                const dbRef = ref(database);

                // Info cliente
                const uSnap = await get(child(dbRef, `users/${user.uid}/nombre`));
                const nombreCli = uSnap.exists() ? uSnap.val() : "Cliente";

                const ratingData = {
                    rating: val,
                    comentario: comment,
                    timestamp: new Date().toISOString(),
                    nombreCliente: nombreCli,
                    uidCliente: user.uid
                };

                await set(ref(database, `ratings/${item.uidProveedor}/${user.uid}`), ratingData);

                // Stats
                const rSnap = await get(child(dbRef, `ratings/${item.uidProveedor}`));
                if (rSnap.exists()) {
                    const ratings = Object.values(rSnap.val());
                    const count = ratings.length;
                    const sum = ratings.reduce((acc, curr) => acc + curr.rating, 0);
                    const average = Math.round((sum / count) * 2) / 2;
                    await update(ref(database, `users/${item.uidProveedor}/ratingStats`), { average, count });
                }

                // Notificar
                await enviarNotificacion(item.uidProveedor, 'calificacion', `${nombreCli} ha calificado tu servicio "${item.titulo}" con ${val} estrellas.`, `perfil_proveedor.php`);

                alert("¡Calificación guardada!");
                location.reload();
            } catch (e) {
                alert("Error: " + e.message);
            }
        };

        window.logout = async () => {
            await signOut(auth);
            window.location.href = 'inicio.php';
        };

        // --- FAVORITOS ---
        let favoritosData = [];

        async function cargarFavoritos() {
            if (!auth.currentUser) return;
            const uid = auth.currentUser.uid;
            const listaFavs = document.getElementById('lista-favoritos');
            if (!listaFavs) return;

            try {
                const snap = await get(child(ref(database), `favorites/${uid}`));
                if (!snap.exists()) {
                    listaFavs.innerHTML = `
                    <div class="col-span-full text-center py-24 opacity-50 italic">
                        <i class="fas fa-bookmark text-6xl mb-4 block"></i>
                        Aún no tienes servicios marcados como favoritos.
                    </div>`;
                    return;
                }

                const favIds = Object.keys(snap.val());
                favoritosData = [];
                listaFavs.innerHTML = ''; // Limpiar

                for (const id of favIds) {
                    const pubSnap = await get(child(ref(database), `publicaciones/${id}`));
                    if (pubSnap.exists()) {
                        const pub = { id, ...pubSnap.val() };
                        favoritosData.push(pub);
                        renderFavoritoCard(pub);
                    }
                }

                if (favoritosData.length === 0) {
                    listaFavs.innerHTML = '<div class="col-span-full text-center py-24 opacity-50 italic">Los servicios guardados ya no están disponibles.</div>';
                }
            } catch (e) {
                console.error(e);
                listaFavs.innerHTML = '<p class="text-center text-red-500 col-span-full">Error al cargar favoritos.</p>';
            }
        }

        async function renderFavoritoCard(pub) {
            const grid = document.getElementById('lista-favoritos');
            const card = document.createElement('div');
            card.className = "bg-white dark:bg-slate-800/50 p-5 rounded-2xl shadow-lg border border-gray-100 dark:border-slate-700 relative group transition hover:shadow-xl";

            // Obtener nombre del proveedor
            let nombreProv = "Proveedor";
            try {
                const s = await get(child(ref(database), `users/${pub.uidProveedor}/nombre`));
                if (s.exists()) nombreProv = s.val();
            } catch (e) { }

            card.innerHTML = `
            <button type="button" onclick="toggleFavorite('${pub.id}')" aria-label="Quitar ${pub.titulo} de favoritos" class="absolute top-4 right-4 text-xl text-blue-600 hover:scale-125 transition z-10 w-10 h-10 flex items-center justify-center">
                <i class="fas fa-bookmark" aria-hidden="true"></i>
            </button>
            <div class="pr-8">
                <h4 class="font-bold text-lg mb-2">${pub.titulo}</h4>
                <p class="text-base mb-4 line-clamp-2">${pub.descripcion}</p>
                <div class="space-y-1 text-sm opacity-80 mb-4">
                    <p><i class="fas fa-clock w-4"></i> ${pub.horario}</p>
                    <p><i class="fas fa-user w-4"></i> ${nombreProv}</p>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-blue-700 font-black">$${pub.precio}</span>
                    <button onclick="window.location.href='vistapublicacion.php?id=${pub.id}'" class="bg-blue-600/10 hover:bg-blue-600 hover:text-white text-blue-700 px-3 py-1.5 rounded-lg text-sm font-bold transition">
                        Ver Detalles
                    </button>
                </div>
            </div>
        `;
            grid.appendChild(card);
        }

        window.toggleFavorite = async (pubId) => {
            if (!auth.currentUser) return;
            const uid = auth.currentUser.uid;
            await set(ref(database, `favorites/${uid}/${pubId}`), null);
            cargarFavoritos(); // Recargar la lista
        };


        // --- COMPROBANTES Y TICKETS DE COMPRA (MYSQL) ---
        let comprobantesData = [];

        async function cargarComprobantes() {
            const listEl = document.getElementById('lista-comprobantes');
            if (!listEl) return;

            try {
                const uidNum = cachedSqlProfile?.id || auth.currentUser?.mysqlId || auth.currentUser?.id || 0;
                const endpointUrl = uidNum > 0
                    ? `api/get_tickets.php?user_id=${encodeURIComponent(uidNum)}`
                    : 'api/get_tickets.php?action=user_tickets';
                const response = await fetch(endpointUrl);
                const result = await response.json();

                if (result.success && Array.isArray(result.tickets) && result.tickets.length > 0) {
                    comprobantesData = result.tickets;
                    renderComprobantes(comprobantesData);
                } else {
                    listEl.innerHTML = `
                        <div class="glass p-12 rounded-3xl text-center space-y-3">
                            <i class="fas fa-file-invoice text-4xl text-slate-400"></i>
                            <h4 class="font-bold text-base text-slate-700 dark:text-slate-200">No tienes comprobantes de compra registrados aún.</h4>
                            <p class="text-xs text-slate-500">Realiza compras desde el carrito para generar tus tickets oficiales.</p>
                            <a href="muro_cliente.php" class="inline-block mt-3 px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition">
                                Explorar Productos y Servicios
                            </a>
                        </div>
                    `;
                }
            } catch (err) {
                console.error("Error al cargar comprobantes:", err);
                listEl.innerHTML = '<p class="text-center text-rose-500 py-12">Error al cargar comprobantes desde el servidor.</p>';
            }
        }

        function renderComprobantes(tickets) {
            const listEl = document.getElementById('lista-comprobantes');
            if (!listEl) return;

            if (tickets.length === 0) {
                listEl.innerHTML = '<p class="text-center text-slate-400 py-12 italic">No se encontraron comprobantes con ese criterio.</p>';
                return;
            }

            listEl.innerHTML = '';
            tickets.forEach(t => {
                const card = document.createElement('div');
                card.className = 'glass p-6 rounded-3xl border border-slate-200 dark:border-slate-700 space-y-4 hover:shadow-xl transition';

                const itemsCount = t.items ? t.items.length : 0;
                let itemsSummary = '';
                if (t.items && t.items.length > 0) {
                    itemsSummary = t.items.map(it => `${it.quantity}x ${it.item_title}`).join(', ');
                }

                card.innerHTML = `
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-700 pb-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 dark:bg-blue-900/40 dark:text-blue-300 flex items-center justify-center text-lg">
                                <i class="fas fa-receipt"></i>
                            </div>
                            <div>
                                <span class="font-mono font-bold text-sm text-slate-900 dark:text-white">${t.folio}</span>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Fecha: ${new Date(t.fecha).toLocaleString()}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                <i class="fas fa-check"></i> ${t.estado_pago || 'Completado'}
                            </span>
                            <span class="font-black text-base text-slate-900 dark:text-white font-mono">
                                $${parseFloat(t.total).toFixed(2)} MXN
                            </span>
                        </div>
                    </div>

                    <div class="text-xs text-slate-600 dark:text-slate-300">
                        <p class="font-semibold text-slate-700 dark:text-slate-200">
                            <strong>Conceptos (${itemsCount}):</strong> ${itemsSummary || 'Detalle no disponible'}
                        </p>
                        <p class="text-[11px] text-slate-400 mt-1">
                            Método: ${t.metodo_pago || 'tarjeta_simulada'} &bull; Terminación: •••• ${t.tarjeta_ultimos4 || '0000'} &bull; Auth: ${t.auth_code || '-'}
                        </p>
                    </div>

                    <div class="flex justify-end pt-1">
                        <a href="ticket.php?folio=${encodeURIComponent(t.folio)}"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs flex items-center gap-2 transition shadow shadow-blue-500/20">
                            <i class="fas fa-file-invoice"></i>
                            <span>Ver Comprobante Oficial</span>
                            <i class="fas fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                `;
                listEl.appendChild(card);
            });
        }

        const buscadorComp = document.getElementById("buscadorComprobantes");
        if (buscadorComp) {
            buscadorComp.addEventListener("input", (e) => {
                const term = e.target.value.toLowerCase().trim();
                const filtered = comprobantesData.filter(t =>
                    t.folio.toLowerCase().includes(term) ||
                    (t.comprador_nombre && t.comprador_nombre.toLowerCase().includes(term)) ||
                    (t.items && t.items.some(it => it.item_title.toLowerCase().includes(term)))
                );
                renderComprobantes(filtered);
            });
        }

        // UI Utilities
        window.mostrarTab = (tab) => {
            document.getElementById('historialTab').classList.toggle('hidden', tab !== 'historial');
            document.getElementById('favoritosTab').classList.toggle('hidden', tab !== 'favoritos');
            document.getElementById('comprobantesTab').classList.toggle('hidden', tab !== 'comprobantes');

            const activeCls = 'flex items-center gap-2 pb-4 border-b-4 border-blue-600 text-blue-600 font-bold transition whitespace-nowrap text-sm sm:text-base';
            const inactiveCls = 'flex items-center gap-2 pb-4 border-b-4 border-transparent hover:text-blue-600 transition text-slate-600 dark:text-slate-300 font-bold whitespace-nowrap text-sm sm:text-base';

            const bHist = document.getElementById('btnHistorial');
            const bFav = document.getElementById('btnFavoritos');
            const bComp = document.getElementById('btnComprobantes');

            bHist.className = tab === 'historial' ? activeCls : inactiveCls;
            bFav.className = tab === 'favoritos' ? activeCls : inactiveCls;
            bComp.className = tab === 'comprobantes' ? activeCls : inactiveCls;

            bHist.setAttribute('aria-selected', tab === 'historial' ? 'true' : 'false');
            bFav.setAttribute('aria-selected', tab === 'favoritos' ? 'true' : 'false');
            bComp.setAttribute('aria-selected', tab === 'comprobantes' ? 'true' : 'false');

            if (tab === 'favoritos') cargarFavoritos();
            if (tab === 'comprobantes') cargarComprobantes();
        };

        // Comprobar parámetro ?tab=comprobantes en URL
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('tab') === 'comprobantes') {
            window.mostrarTab('comprobantes');
        }

        window.aumentarTexto = () => document.body.classList.toggle("text-lg");
        window.toggleSidebar = () => document.getElementById("sidebar").classList.toggle("translate-x-full");

        const darkToggle = document.getElementById('darkToggle');
        darkToggle.addEventListener('change', () => {
            document.documentElement.classList.toggle('dark', darkToggle.checked);
            localStorage.setItem('theme', darkToggle.checked ? 'dark' : 'light');
        });

        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
            darkToggle.checked = true;
        }

    </script>

</body>

</html>