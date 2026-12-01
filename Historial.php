<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Servicios - Proxy</title>
    <script src="assets/vendor/tailwindcss/tailwind.js"></script>
    <script>
        if (typeof tailwind !== 'undefined') {
            tailwind.config = { darkMode: 'class' };
        }
    </script>
    <script src="assets/vendor/chartjs/chart.umd.js"></script>
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="assets/vendor/fonts/montserrat.css">
    <style>
        .glass {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .dark .glass {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
    </style>
</head>

<body class="min-h-screen bg-[#F0F7FF] dark:bg-[#0f172a] text-[#1E3A8A] transition-colors duration-300">

    <!-- SIDEBAR -->
    <aside id="sidebar"
        class="fixed top-0 right-0 w-64 h-full bg-[#1e40af] dark:bg-[#1e293b] transform translate-x-full transition duration-300 z-[10000] p-6 text-white shadow-2xl">
        <h2 class="text-xl mb-6 border-b pb-2 text-center font-bold">CONFIGURACIÓN</h2>
        <div class="space-y-4">
            <a href="carrito.php" class="w-full flex items-center gap-3 hover:bg-white/10 p-3 rounded-lg transition text-white no-underline">
                <i class="fas fa-shopping-cart text-amber-400"></i>
                <span class="text-sm font-semibold">Mi Carrito de Compras</span>
            </a>
            <a href="perfil_cliente.php?tab=comprobantes" class="w-full flex items-center gap-3 hover:bg-white/10 p-3 rounded-lg transition text-white no-underline">
                <i class="fas fa-file-invoice-dollar text-emerald-400"></i>
                <span class="text-sm font-semibold">Mis Comprobantes y Tickets</span>
            </a>
            <div class="flex justify-between items-center bg-white/10 p-3 rounded-lg">
                <label for="darkToggle" class="text-sm cursor-pointer">Modo oscuro</label>
                <input type="checkbox" id="darkToggle" aria-label="Modo oscuro">
            </div>
            <button onclick="logout()"
                class="w-full text-left bg-red-500/20 hover:bg-red-500/40 p-3 rounded-lg text-red-100 transition flex items-center gap-3">
                <i class="fas fa-sign-out-alt"></i> Cerrar sesión
            </button>
        </div>
    </aside>

    <!-- HEADER ESTANDARIZADO -->
    <?php include 'header.html'; ?>

    <main class="max-w-6xl mx-auto px-4 py-8">
        <div class="mb-10 text-center">
            <h1 class="text-4xl font-black mb-4 text-blue-900 dark:text-white">Tu Historial de Servicios</h1>
            <p class="text-blue-900/80 dark:text-gray-300 text-xl font-medium">Consulta el rendimiento de todas tus publicaciones actuales y
                pasadas.</p>
        </div>

        <!-- STATS OVERVIEW -->
        <h2 class="sr-only">Resumen de Estadísticas</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
            <div class="glass p-6 rounded-2xl text-center shadow-xl border-blue-200">
                <p class="text-base uppercase tracking-wider font-bold text-blue-900 dark:text-blue-200 mb-2">Total de Servicios</p>
                <p id="stat-total" class="text-5xl font-black text-blue-800 dark:text-white">0</p>
            </div>
            <div class="glass p-6 rounded-2xl text-center shadow-xl border-blue-200">
                <p class="text-base uppercase tracking-wider font-bold text-blue-900 dark:text-blue-200 mb-2">Visitas Totales</p>
                <p id="stat-visitas" class="text-5xl font-black text-blue-700 dark:text-blue-300">0</p>
            </div>
            <div class="glass p-6 rounded-2xl text-center shadow-xl border-blue-200">
                <p class="text-base uppercase tracking-wider font-bold text-blue-900 dark:text-blue-200 mb-2">Solicitudes Recibidas</p>
                <p id="stat-solicitudes" class="text-5xl font-black text-green-700 dark:text-green-300">0</p>
            </div>
        </div>

        <!-- LISTA DE HISTORIAL -->
        <div id="historial-container" class="space-y-6">
            <!-- Cargando... -->
            <div class="text-center py-20">
                <i class="fas fa-circle-notch fa-spin text-4xl"></i>
                <p class="mt-4">Cargando tu historial...</p>
            </div>
        </div>


        <!-- CHART SECTION -->
        <div class="glass p-8 rounded-2xl mb-12">
            <div class="flex flex-col lg:flex-row justify-between items-center mb-8 gap-4">
                <h2 class="text-2xl font-bold">Estadísticas por Tiempo</h2>
                <div class="flex gap-3">
                    <button id="chart-day-btn"
                        class="px-6 py-2 bg-blue-500/20 hover:bg-blue-500/40 rounded-xl font-semibold transition">Por
                        Día (7 días)</button>
                    <button id="chart-week-btn"
                        class="px-6 py-2 bg-blue-500/20 hover:bg-blue-500/40 rounded-xl font-semibold transition">Por
                        Semana (30 días)</button>
                </div>
            </div>
            <div class="h-96 relative rounded-xl overflow-hidden">
                <canvas id="visitsChart"></canvas>
            </div>
        </div>

        <!-- SECCIÓN DE COMPROBANTES Y TICKETS DE COMPRA (MYSQL) -->
        <div class="glass p-8 rounded-2xl mb-12 shadow-xl border-blue-200">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4 border-b border-blue-100 dark:border-slate-700 pb-4">
                <div>
                    <h2 class="text-2xl font-black text-blue-900 dark:text-white flex items-center gap-3">
                        <i class="fas fa-file-invoice-dollar text-emerald-500"></i>
                        Mis Comprobantes y Compras (Tickets MySQL)
                    </h2>
                    <p class="text-xs text-blue-900/70 dark:text-slate-300 mt-1">
                        Historial de comprobantes oficiales generados tras cada compra simulada en la plataforma.
                    </p>
                </div>
                <a href="carrito.php" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs flex items-center gap-2 shadow">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Ir a Mi Carrito</span>
                </a>
            </div>

            <div id="tickets-mysql-container" class="space-y-4">
                <p class="text-center opacity-50 py-8 italic">Cargando comprobantes...</p>
            </div>
        </div>

    </main>

    <script type="module">
        import { auth, onAuthStateChanged, signOut, database, ref, get, child, set, update, push } from './firebase-config.js';
        import { filtrarPalabras, renderStars } from './utils-calificaciones.js';
        import { enviarNotificacion } from './utils-notificaciones.js';

        let historialDataGlobal = [];
        let isClienteView = false;
        let currentRenderId = 0;

        onAuthStateChanged(auth, async (user) => {
            if (user) {
                // Obtener el rol del usuario
                const dbRef = ref(database);
                const userSnap = await get(child(dbRef, `users/${user.uid}`));
                const userData = userSnap.val();
                const role = userData ? (userData.rol || userData.userType) : null;

                if (userData && role === 'cliente') {
                    isClienteView = true;
                    // Configuración para cliente
                    document.querySelector('h1').innerText = "Tu Historial de Contrataciones";
                    const pText = document.querySelector('p.text-blue-900/80') || document.querySelector('p.text-blue-100');
                    if (pText) pText.innerText = "Revisa y califica los servicios que has solicitado.";
                    // Ocultar stats y chart si es cliente (o adaptarlos)
                    document.querySelector('.grid-cols-1.md\\:grid-cols-3').style.display = 'none';
                    document.querySelector('.h-96').parentElement.style.display = 'none';
                    
                    // Set Profile Link for Client
                    const profileLink = document.getElementById('profileLink');
                    if (profileLink) profileLink.href = 'perfil_cliente.php';

                    cargarHistorialCliente(user.uid);
                } else {
                    isClienteView = false;
                    
                    // Set Profile Link for Provider
                    const profileLink = document.getElementById('profileLink');
                    if (profileLink) profileLink.href = 'perfil_proveedor.php';

                    cargarHistorial(user.uid);
                }
            } else {
                window.location.href = 'login.php';
            }
        });

        // --- BUSCADOR REAL-TIME ---
        const globalSearch = document.getElementById("searchInputHeader");
        let searchTimeout;

        if (globalSearch) {
            globalSearch.addEventListener("input", () => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    const term = globalSearch.value.toLowerCase();
                    const filtered = historialDataGlobal.filter(item =>
                        (item.titulo || '').toLowerCase().includes(term) ||
                        (item.tipoTrabajo || '').toLowerCase().includes(term)
                    );
                    renderHistorialGrid(filtered);
                }, 300);
            });
        }

        async function renderHistorialGrid(lista) {
            const renderId = ++currentRenderId;
            const container = document.getElementById('historial-container');
            container.innerHTML = '';

            if (lista.length === 0) {
                container.innerHTML = '<div class="glass p-12 rounded-2xl text-center"><p class="text-xl opacity-60">No se encontraron resultados.</p></div>';
                return;
            }
            for (const item of lista) {
                if (renderId !== currentRenderId) return; // Guard
                if (isClienteView) {
                    await renderCardCliente(item, renderId);
                } else {
                    await renderCardProveedor(item, renderId);
                }
            }
        }

        let chartData = []; // {date: 'YYYY-MM-DD', visitas: num, solicitudes: num }

        async function renderChart(period = 'day') {
            const ctx = document.getElementById('visitsChart').getContext('2d');
            const chart = Chart.getChart(ctx);
            if (chart) chart.destroy();

            const now = new Date();
            let labels = [];
            let visitasData = [];
            let solicitudesData = [];

            if (period === 'day') {
                const daysBack = 7;
                const cutoff = new Date(now.getTime() - daysBack * 24 * 60 * 60 * 1000);
                const filtered = chartData
                    .filter(item => new Date(item.date) >= cutoff)
                    .sort((a, b) => new Date(a.date) - new Date(b.date));

                labels = filtered.map(item => {
                    const date = new Date(item.date);
                    return date.toLocaleDateString('es-ES', { weekday: 'short', day: 'numeric' });
                });
                visitasData = filtered.map(item => item.visitas);
                solicitudesData = filtered.map(item => item.solicitudes);
            } else {
                // Periodo Semana (Agrupar por bloques de 7 días)
                for (let i = 3; i >= 0; i--) {
                    const end = new Date(now.getTime() - (i * 7 * 24 * 60 * 60 * 1000));
                    const start = new Date(now.getTime() - ((i + 1) * 7 * 24 * 60 * 60 * 1000));
                    
                    const weekData = chartData.filter(item => {
                        const d = new Date(item.date);
                        return d > start && d <= end;
                    });

                    const totalV = weekData.reduce((acc, curr) => acc + curr.visitas, 0);
                    const totalS = weekData.reduce((acc, curr) => acc + curr.solicitudes, 0);

                    labels.push(`Semana ${4 - i}`);
                    visitasData.push(totalV);
                    solicitudesData.push(totalS);
                }
            }

            const isDark = document.documentElement.classList.contains('dark');

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Visitas',
                        data: visitasData,
                        backgroundColor: isDark ? 'rgba(56, 189, 248, 0.8)' : 'rgba(37, 99, 235, 0.8)',
                        borderColor: isDark ? '#38bdf8' : '#2563eb',
                        borderWidth: 2,
                        borderRadius: 6
                    }, {
                        label: 'Solicitudes',
                        data: solicitudesData,
                        backgroundColor: isDark ? 'rgba(34, 197, 94, 0.8)' : 'rgba(22, 163, 74, 0.8)',
                        borderColor: isDark ? '#22c55e' : '#16a34a',
                        borderWidth: 2,
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: {
                                color: isDark ? '#94a3b8' : '#64748b',
                                font: { weight: 'bold' }
                            }
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.05)' },
                            ticks: { color: isDark ? '#94a3b8' : '#64748b' }
                        }
                    },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top',
                            labels: {
                                color: isDark ? '#e2e8f0' : '#1e293b',
                                font: { size: 14, weight: 'bold' },
                                padding: 20
                            }
                        },
                        tooltip: {
                            padding: 12,
                            borderRadius: 10,
                            backgroundColor: isDark ? '#1e293b' : '#ffffff',
                            titleColor: isDark ? '#ffffff' : '#1e3a8a',
                            bodyColor: isDark ? '#cbd5e1' : '#475569',
                            borderColor: isDark ? '#334155' : '#e2e8f0',
                            borderWidth: 1
                        }
                    }
                }
            });
        }

        // Chart buttons
        document.getElementById('chart-day-btn').addEventListener('click', () => {
            document.getElementById('chart-day-btn').classList.add('bg-blue-500/40');
            document.getElementById('chart-week-btn').classList.remove('bg-blue-500/40');
            renderChart('day');
        });
        document.getElementById('chart-week-btn').addEventListener('click', () => {
            document.getElementById('chart-week-btn').classList.add('bg-blue-500/40');
            document.getElementById('chart-day-btn').classList.remove('bg-blue-500/40');
            renderChart('week');
        });

        async function cargarHistorialCliente(uid) {
            const container = document.getElementById('historial-container');
            try {
                const dbRef = ref(database);
                const snapshot = await get(child(dbRef, `historial/${uid}`));

                if (snapshot.exists()) {
                    const data = snapshot.val();
                    historialDataGlobal = Object.keys(data)
                        .map(key => ({ id: key, ...data[key] }))
                        .reverse();

                    renderHistorialGrid(historialDataGlobal);
                } else {
                    container.innerHTML = '<div class="glass p-12 rounded-2xl text-center"><p class="text-xl opacity-60">Aún no has solicitado ningún servicio.</p></div>';
                }
            } catch (error) {
                console.error(error);
                container.innerHTML = '<div class="glass p-12 rounded-2xl text-center text-red-300"><p>Error al cargar el historial.</p></div>';
            }
        }

        async function renderCardCliente(item, renderId) {
            const container = document.getElementById('historial-container');
            if (!container || renderId !== currentRenderId) return;
            const dbRef = ref(database);
            const uid = auth.currentUser.uid;

            // Obtener info del proveedor
            let provUid = item.uidProveedor;

            if (!provUid) {
                try {
                    const pubSnap = await get(child(dbRef, `publicaciones/${item.id}`));
                    const pubData = pubSnap.val();
                    provUid = pubData ? pubData.uidProveedor : null;
                    if (provUid) {
                        update(ref(database, `historial/${uid}/${item.id}`), { uidProveedor: provUid });
                    }
                } catch (e) { }
            }

            // Verificar estado de la solicitud
            let estado = "pendiente";
            try {
                const solSnap = await get(child(dbRef, `solicitudes/${item.id}/${uid}`));
                if (solSnap.exists()) {
                    estado = solSnap.val().estado || "pendiente";
                }
            } catch (e) { }

            if (renderId !== currentRenderId) return;
            // Obtener calificación previa si existe
            let prevRating = null;
            if (provUid) {
                const ratingSnap = await get(child(dbRef, `ratings/${provUid}/${uid}`));
                if (ratingSnap.exists()) prevRating = ratingSnap.val();
            }

            const card = document.createElement('div');
            card.className = "glass p-6 rounded-2xl transition hover:bg-white/20";
            const isAccepted = estado === 'aceptada';

            card.innerHTML = `
                <div class="flex justify-between items-center cursor-pointer" onclick="togglePubDetail('${item.id}')">
                    <div class="flex items-center gap-6 flex-1">
                        <div class="w-16 h-16 rounded-xl bg-blue-100 dark:bg-blue-900/50 flex items-center justify-center overflow-hidden border-2 border-blue-200 dark:border-blue-800">
                            <i class="fas fa-briefcase text-2xl text-blue-700 dark:text-blue-300"></i>
                        </div>
                        <div>
                            <h3 class="text-2xl font-black text-blue-900 dark:text-white">${item.titulo}</h3>
                            <p class="text-base font-bold text-gray-700 dark:text-gray-400">Solicitado el: ${new Date(item.fecha).toLocaleDateString()}</p>
                            <div class="flex items-center gap-3 mt-1">
                                <span class="px-3 py-1 text-sm font-black rounded-full ${isAccepted ? 'bg-green-100 text-green-800 border-green-300' : 'bg-yellow-100 text-yellow-800 border-yellow-300'} border capitalize">
                                    ${estado}
                                </span>
                                ${prevRating ? renderStars(prevRating.rating) : ''}
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-6">
                        <div class="text-right">
                            <p class="text-2xl font-black text-blue-800 dark:text-blue-300">$${item.precio || 'N/D'}</p>
                            <span class="text-sm font-bold opacity-80">${item.tipoTrabajo || 'Servicio'}</span>
                        </div>
                        <i class="fas fa-chevron-down text-2xl transition-transform duration-300" id="arrow-${item.id}"></i>
                    </div>
                </div>
                <div id="detail-${item.id}" class="mt-6 hidden transition-all duration-300 border-t border-white/10 pt-4">
                    ${isAccepted ? `
                        <div class="max-w-xl">
                            <h4 class="font-bold mb-4 flex items-center gap-2">
                                <i class="fas fa-star text-yellow-500"></i>
                                ${prevRating ? 'Tu Calificación' : 'Califica este servicio'}
                            </h4>
                            <div class="flex gap-2 mb-4 text-2xl" id="star-selector-${item.id}" data-value="${prevRating ? prevRating.rating : 0}">
                                ${[0.5, 1, 1.5, 2, 2.5, 3, 3.5, 4, 4.5, 5].map(v => `
                                    <i class="fa${prevRating && prevRating.rating >= v ? 's' : 'r'} fa-star${v % 1 !== 0 ? '-half-alt' : ''} cursor-pointer text-yellow-400 hover:scale-110 transition" 
                                       onclick="setRating('${provUid}', '${item.id}', ${v})"></i>
                                `).join('')}
                            </div>
                            <label for="comment-${item.id}" class="sr-only">Escribe tu reseña para ${(item.titulo || 'este servicio').replace(/"/g, '&quot;')}</label>
                            <textarea id="comment-${item.id}"
                                      aria-label="Escribe tu experiencia para ${(item.titulo || 'este servicio').replace(/"/g, '&quot;')}"
                                      placeholder="Escribe tu experiencia (opcional)..." 
                                      class="w-full bg-white/5 border border-white/20 rounded-xl p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none h-24 mb-3"
                            >${prevRating ? prevRating.comentario : ''}</textarea>
                            <button onclick="enviarCalificacion('${provUid}', '${item.id}')" 
                                    class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-bold transition flex items-center gap-2">
                                <i class="fas fa-paper-plane"></i>
                                ${prevRating ? 'Actualizar Calificación' : 'Enviar Calificación'}
                            </button>
                        </div>
                    ` : `
                        <div class="p-8 text-center bg-white/5 rounded-2xl border border-dashed border-white/20">
                            <i class="fas fa-clock text-4xl mb-4 text-yellow-500 opacity-50"></i>
                            <p class="text-lg font-semibold">Calificación pendiente</p>
                            <p class="text-sm opacity-60">Podrás calificar este servicio una vez que el proveedor acepte tu solicitud.</p>
                        </div>
                    `}
                </div>
            `;
            if (renderId !== currentRenderId) return;
            container.appendChild(card);
        }

        window.setRating = (provUid, pubId, value) => {
            const container = document.getElementById(`star-selector-${pubId}`);
            const stars = container.querySelectorAll('i');
            stars.forEach((s, i) => {
                const starVal = (i + 1) * 0.5;
                if (starVal <= value) {
                    s.classList.remove('far');
                    s.classList.add('fas');
                } else {
                    s.classList.remove('fas');
                    s.classList.add('far');
                }
            });
            container.dataset.value = value;
        };

        window.enviarCalificacion = async (provUid, pubId) => {
            if (!provUid) {
                alert("Error: No se pudo identificar al proveedor.");
                return;
            }
            const ratingSelector = document.getElementById(`star-selector-${pubId}`);
            const ratingValue = parseFloat(ratingSelector.dataset.value || 0);
            const commentInput = document.getElementById(`comment-${pubId}`);
            const comment = filtrarPalabras(commentInput.value.trim());

            if (ratingValue === 0) {
                alert("Por favor selecciona una calificación de al menos 0.5 estrellas.");
                return;
            }

            try {
                const user = auth.currentUser;
                const dbRef = ref(database);

                // Obtener nombre del cliente
                const userSnap = await get(child(dbRef, `users/${user.uid}/nombre`));
                const nombreCliente = userSnap.exists() ? userSnap.val() : "Cliente";

                const ratingData = {
                    rating: ratingValue,
                    comentario: comment,
                    timestamp: new Date().toISOString(),
                    nombreCliente: nombreCliente,
                    uidCliente: user.uid
                };

                // Guardar calificación única
                await set(ref(database, `ratings/${provUid}/${user.uid}`), ratingData);

                // Actualizar estadísticas del proveedor
                await actualizarStatsProveedor(provUid);

                // Disparar notificación al proveedor
                const pubSnap = await get(child(dbRef, `publicaciones/${pubId}`));
                const pubData = pubSnap.val();
                if (pubData) {
                    await enviarNotificacion(provUid, 'calificacion', `${nombreCliente} ha calificado tu servicio "${pubData.titulo}" con ${ratingValue} estrellas.`, `perfil_proveedor.php`);
                }

                alert("¡Gracias por tu calificación!");
                location.reload(); // Recargar para mostrar los cambios
            } catch (error) {
                alert("Error al enviar calificación: " + error.message);
            }
        };

        async function actualizarStatsProveedor(provUid) {
            const dbRef = ref(database);
            const ratingsSnap = await get(child(dbRef, `ratings/${provUid}`));

            if (ratingsSnap.exists()) {
                const ratings = Object.values(ratingsSnap.val());
                const count = ratings.length;
                const sum = ratings.reduce((acc, curr) => acc + curr.rating, 0);
                const average = Math.round((sum / count) * 2) / 2; // Redondear a paso de 0.5

                await update(ref(database, `users/${provUid}/ratingStats`), {
                    average: average,
                    count: count
                });
            }
        }

        async function cargarHistorial(uid) {
            const container = document.getElementById('historial-container');
            const totalEl = document.getElementById('stat-total');
            const visitasEl = document.getElementById('stat-visitas');
            const solicitudesEl = document.getElementById('stat-solicitudes');

            try {
                const dbRef = ref(database);
                const snapshot = await get(child(dbRef, 'publicaciones'));

                if (snapshot.exists()) {
                    const data = snapshot.val();

                    let totalPubs = 0;
                    let totalVisits = 0;
                    let totalSols = 0;

                    const mysqlProvId = Number(auth.currentUser?.mysqlId || auth.currentUser?.id || 0);
                    const userPubs = Object.keys(data)
                        .map(key => ({ id: key, ...data[key] }))
                        .filter(pub => pub.uidProveedor === uid || pub.uid_proveedor_legacy === uid || (mysqlProvId > 0 && Number(pub.id_proveedor_sql) === mysqlProvId))
                        .reverse();

                    if (userPubs.length === 0) {
                        container.innerHTML = '<div class="glass p-12 rounded-2xl text-center"><p class="text-xl opacity-60">Aún no tienes registros en tu historial.</p></div>';
                        return;
                    }

                    historialDataGlobal = userPubs;

                    for (const pub of userPubs) {
                        totalPubs++;
                        totalVisits += (pub.visitas || 0);

                        // Fetch applications count
                        let solCount = 0;
                        try {
                            const solSnap = await get(child(dbRef, `solicitudes/${pub.id}`));
                            if (solSnap.exists()) {
                                const solicitudesData = solSnap.val();
                                if (pub.status !== 'deleted') {
                                    solCount = Object.values(solicitudesData).filter(sol => !sol.estado || sol.estado === 'pendiente').length;
                                } else {
                                    solCount = Object.keys(solicitudesData).length;
                                }
                                totalSols += solCount;
                            }
                        } catch (e) { }

                        const fechaCreacion = pub.fechaCreacion ? new Date(pub.fechaCreacion) : new Date();
                        const dateStr = fechaCreacion.toISOString().split('T')[0];
                        const existing = chartData.find(d => d.date === dateStr);
                        if (existing) {
                            existing.visitas += (pub.visitas || 0);
                            existing.solicitudes += solCount;
                        } else {
                            chartData.push({ date: dateStr, visitas: (pub.visitas || 0), solicitudes: solCount });
                        }
                    }

                    totalEl.innerText = totalPubs;
                    visitasEl.innerText = totalVisits;
                    solicitudesEl.innerText = totalSols;

                    renderHistorialGrid(historialDataGlobal);

                    // Render initial chart
                    document.getElementById('chart-day-btn').classList.add('bg-blue-500/40');
                    renderChart('day');

                } else {
                    container.innerHTML = '<div class="glass p-12 rounded-2xl text-center"><p class="text-xl opacity-60">No hay publicaciones registradas.</p></div>';
                }
            } catch (error) {
                console.error(error);
                container.innerHTML = '<div class="glass p-12 rounded-2xl text-center text-red-300"><p>Error al cargar el historial.</p></div>';
            }
        }

        async function renderCardProveedor(pub, renderId) {
            const container = document.getElementById('historial-container');
            if (!container || renderId !== currentRenderId) return;
            const dbRef = ref(database);

            // Fetch applications count for this pub
            let solCount = 0;
            try {
                const solSnap = await get(child(dbRef, `solicitudes/${pub.id}`));
                if (solSnap.exists()) {
                    const solicitudesData = solSnap.val();
                    if (pub.status !== 'deleted') {
                        solCount = Object.values(solicitudesData).filter(sol => !sol.rechazada && !sol.aceptada).length;
                    } else {
                        solCount = Object.keys(solicitudesData).length;
                    }
                }
            } catch (e) { }

            const statusClass = pub.status === 'deleted' ? 'bg-red-500/20 text-red-300 border-red-500/30' : 'bg-green-500/20 text-green-300 border-green-500/30';
            const statusLabel = pub.status === 'deleted' ? 'Eliminado' : 'Activo';
            const rawDateVal = pub.status === 'deleted' ? (pub.fechaEliminacion || pub.fechaCreacion || Date.now()) : (pub.fechaCreacion || Date.now());
            const dateLabel = pub.status === 'deleted' ? `Eliminado el: ${new Date(rawDateVal).toLocaleDateString()}` : `Creado el: ${new Date(rawDateVal).toLocaleDateString()}`;

            const item = document.createElement('div');
            item.className = "glass p-6 rounded-2xl transition hover:bg-white/20";
            item.id = `pub-${pub.id}`;
            item.innerHTML = `
                <div class="flex justify-between items-center cursor-pointer" onclick="togglePubDetail('${pub.id}')">
                    <div class="flex items-center gap-6 flex-1">
                        <div class="w-20 h-20 rounded-xl bg-blue-900/50 flex items-center justify-center overflow-hidden">
                            <img src="${pub.imagen || 'service_placeholder.png'}" alt="${(pub.titulo || 'Publicación').replace(/"/g, '&quot;')}" class="w-full h-full object-cover" onerror="this.src='service_placeholder.png'">
                        </div>
                        <div>
                            <div class="flex items-center gap-3 mb-1">
                             <h3 class="text-2xl font-black text-blue-900 dark:text-white">${pub.titulo}</h3>
                                <span class="px-3 py-1 rounded-full text-sm font-black border-2 ${statusClass}">${statusLabel}</span>
                            </div>
                            <p class="text-base font-bold text-gray-700 dark:text-gray-400">${dateLabel}</p>
                            <p class="text-lg font-black text-blue-700 dark:text-blue-300 mt-2">${pub.tipoTrabajo || 'Sin categoría'}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-8">
                        <div class="text-center">
                            <p class="text-3xl font-black text-blue-900 dark:text-white">${pub.visitas || 0}</p>
                            <span class="text-base font-bold opacity-80 uppercase tracking-tighter">visitas</span>
                        </div>
                        <div class="text-center">
                            <p class="text-3xl font-black text-blue-700 dark:text-blue-400">${solCount}</p>
                            <span class="text-base font-bold opacity-80 uppercase tracking-tighter">solic.</span>
                        </div>
                        <i class="fas fa-chevron-down text-2xl transition-transform duration-300" id="arrow-${pub.id}"></i>
                    </div>
                </div>
                <div id="detail-${pub.id}" class="mt-8 hidden transition-all duration-300 border-t border-blue-100 dark:border-blue-900 pt-6">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                        <div>
                            <div class="flex items-center gap-3 mb-6">
                                <i class="fas fa-chart-line text-3xl text-blue-700 dark:text-blue-400"></i>
                                <h4 class="text-2xl font-black text-blue-900 dark:text-white">Estadísticas de esta publicación</h4>
                            </div>
                            <div class="h-64 relative rounded-xl overflow-hidden bg-white/10">
                                <canvas id="chart-${pub.id}"></canvas>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <div class="bg-white/10 p-4 rounded-xl">
                                <p><strong>Fecha:</strong> ${new Date(pub.fechaCreacion || Date.now()).toLocaleDateString('es-ES')}</p>
                                <p><strong>Precio:</strong> $${pub.precio || 'N/D'}</p>
                                <p><strong>Categoría:</strong> ${pub.tipoTrabajo || 'General'}</p>
                            </div>
                            <div id="solicitudes-list-${pub.id}" class="bg-white/10 p-4 rounded-xl max-h-64 overflow-y-auto">
                                <h5 class="font-bold mb-3 flex items-center gap-2">
                                    <i class="fas fa-list text-blue-400"></i>
                                    Solicitudes actuales (${solCount})
                                </h5>
                                <div id="solicitudes-content-${pub.id}">
                                    <p class="text-sm opacity-60 text-center py-8 text-loading">Cargando...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            if (renderId !== currentRenderId) return;
            container.appendChild(item);

            // Chart per pub - Daily Solicitudes History
            const pubCtx = document.getElementById(`chart-${pub.id}`).getContext('2d');
            const isDarkPub = document.documentElement.classList.contains('dark');
            
            // Preparar datos temporales (últimos 7 días)
            const now = new Date();
            const days = [];
            const solicitudesCount = [];
            
            // Obtener datos detallados de solicitudes para esta pub
            const solDataMap = {};
            try {
                const solSnapFull = await get(child(dbRef, `solicitudes/${pub.id}`));
                if (solSnapFull.exists()) {
                    Object.values(solSnapFull.val()).forEach(s => {
                        const d = new Date(s.timestamp || s.fecha || Date.now()).toISOString().split('T')[0];
                        solDataMap[d] = (solDataMap[d] || 0) + 1;
                    });
                }
            } catch (e) {}

            for (let i = 6; i >= 0; i--) {
                const d = new Date(now.getTime() - (i * 24 * 60 * 60 * 1000));
                const dateKey = d.toISOString().split('T')[0];
                days.push(d.toLocaleDateString('es-ES', { weekday: 'short' }));
                solicitudesCount.push(solDataMap[dateKey] || 0);
            }

            new Chart(pubCtx, {
                type: 'line',
                data: {
                    labels: days,
                    datasets: [{
                        label: 'Solicitudes',
                        data: solicitudesCount,
                        borderColor: isDarkPub ? '#4ade80' : '#16a34a',
                        backgroundColor: isDarkPub ? 'rgba(74, 222, 128, 0.1)' : 'rgba(22, 163, 74, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: isDarkPub ? '#4ade80' : '#16a34a',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { 
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: isDarkPub ? '#1e293b' : '#ffffff',
                            titleColor: isDarkPub ? '#ffffff' : '#1e3a8a',
                            bodyColor: isDarkPub ? '#cbd5e1' : '#475569',
                            borderColor: isDarkPub ? '#334155' : '#e2e8f0',
                            borderWidth: 1
                        }
                    },
                    scales: {
                        y: { 
                            beginAtZero: true, 
                            display: true,
                            grid: { color: isDarkPub ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.05)' },
                            ticks: { 
                                stepSize: 1,
                                color: isDarkPub ? '#94a3b8' : '#64748b'
                            }
                        },
                        x: { 
                            grid: { display: false }, 
                            ticks: { 
                                color: isDarkPub ? '#94a3b8' : '#64748b',
                                font: { weight: 'bold' }
                            }
                        }
                    }
                }
            });

            // Load requests list details
            if (solCount > 0) {
                try {
                    const solSnap2 = await get(child(dbRef, `solicitudes/${pub.id}`));
                    const contentEl = document.getElementById(`solicitudes-content-${pub.id}`);
                    if (solSnap2.exists()) {
                        const solicitudes = solSnap2.val();
                        let html = '';
                        const solEntries = Object.entries(solicitudes).reverse();
                        for (const [solId, solData] of solEntries) {
                            // Fetch latest client name
                            let clientName = solData.nombre || "Cliente";
                            try {
                                const uSnap = await get(child(dbRef, `users/${solData.uidCliente}`));
                                if (uSnap.exists()) clientName = uSnap.val().nombre || clientName;
                            } catch (e) { }

                            html += `
                                <div class="flex items-center gap-3 p-3 bg-white/20 rounded-lg mb-2">
                                    <div class="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center text-white font-bold text-sm">
                                        <i class="fas fa-user-circle"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-extrabold text-sm text-blue-900 dark:text-white">${clientName}</p>
                                        <p class="text-[10px] font-bold opacity-60 uppercase tracking-widest">${new Date(solData.timestamp || solData.fecha || 0).toLocaleString()}</p>
                                    </div>
                                    <div class="flex gap-2">
                                        <span class="px-2 py-0.5 text-[9px] rounded-full ${solData.estado === 'aceptada' ? 'bg-green-600/20 text-green-400' : (solData.estado === 'rechazada' ? 'bg-red-600/20 text-red-400' : 'bg-yellow-600/20 text-yellow-300')} font-black border border-current capitalize">
                                            ${solData.estado || 'pendiente'}
                                        </span>
                                    </div>
                                </div>
                            `;
                        }
                        contentEl.innerHTML = html || '<p class="text-sm opacity-60 text-center py-4">No hay solicitudes activas.</p>';
                    }
                } catch (e) { }
            }
        }

        window.togglePubDetail = (pubId) => {
            const detail = document.getElementById(`detail-${pubId}`);
            const arrow = document.getElementById(`arrow-${pubId}`);
            detail.classList.toggle('hidden');
            arrow.classList.toggle('rotate-180');
        };

        window.toggleSidebar = () => {
            document.getElementById("sidebar").classList.toggle("translate-x-full");
        };

        window.logout = async () => {
            await signOut(auth);
            window.location.href = 'inicio.php';
        };

        // Carga de tickets de compra de MySQL (filtra por cliente en sesión o muestra órdenes para proveedor)
        async function cargarTicketsMySQL() {
            const container = document.getElementById('tickets-mysql-container');
            if (!container) return;

            try {
                const userRole = auth.currentUser?.rol || '';
                const userIdNum = Number(auth.currentUser?.mysqlId || auth.currentUser?.id || 0);
                const endpoint = (userRole === 'cliente' && userIdNum > 0)
                    ? `api/get_tickets.php?user_id=${encodeURIComponent(userIdNum)}`
                    : 'api/get_tickets.php?action=all';
                const response = await fetch(endpoint);
                const result = await response.json();

                if (result.success && Array.isArray(result.tickets) && result.tickets.length > 0) {
                    container.innerHTML = '';
                    result.tickets.forEach(t => {
                        const card = document.createElement('div');
                        card.className = 'glass p-5 rounded-2xl border border-blue-100 dark:border-slate-700 space-y-3 hover:shadow-lg transition';
                        
                        const itemsCount = t.items ? t.items.length : 0;
                        const itemsSummary = t.items && t.items.length > 0
                            ? t.items.map(it => `${it.quantity}x ${it.item_title}`).join(', ')
                            : 'Detalle no disponible';

                        card.innerHTML = `
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-blue-100 dark:border-slate-700 pb-3">
                                <div>
                                    <span class="font-mono font-bold text-sm text-blue-900 dark:text-white">${t.folio}</span>
                                    <p class="text-xs text-blue-900/60 dark:text-slate-400">Fecha: ${new Date(t.fecha).toLocaleString()}</p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                        ${t.estado_pago || 'Completado'}
                                    </span>
                                    <span class="font-black text-base text-blue-900 dark:text-white font-mono">
                                        $${parseFloat(t.total).toFixed(2)} MXN
                                    </span>
                                </div>
                            </div>
                            <div class="text-xs text-slate-600 dark:text-slate-300">
                                <p><strong>Artículos (${itemsCount}):</strong> ${itemsSummary}</p>
                            </div>
                            <div class="flex justify-end pt-1">
                                <a href="ticket.php?folio=${encodeURIComponent(t.folio)}"
                                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs flex items-center gap-2 transition shadow">
                                    <i class="fas fa-file-invoice"></i>
                                    <span>Ver Comprobante</span>
                                    <i class="fas fa-arrow-right text-[10px]"></i>
                                </a>
                            </div>
                        `;
                        container.appendChild(card);
                    });
                } else {
                    container.innerHTML = `
                        <div class="text-center py-8 opacity-50 italic">
                            No se encontraron comprobantes de compra registrados.
                        </div>
                    `;
                }
            } catch (err) {
                console.error("Error al cargar tickets en Historial.php:", err);
                container.innerHTML = '<p class="text-center text-rose-500 py-6">Error al cargar tickets de compra.</p>';
            }
        }

        document.addEventListener('DOMContentLoaded', cargarTicketsMySQL);
        cargarTicketsMySQL();

        // Dark Mode Logic
        const darkToggle = document.getElementById('darkToggle');
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
            darkToggle.checked = true;
        }

        darkToggle.addEventListener('change', () => {
            if (darkToggle.checked) {
                document.documentElement.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            } else {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            }
        });
    </script>
</body>

</html>