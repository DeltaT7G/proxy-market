<?php
require_once __DIR__ . '/database/env.php';
$ablyClientKey = trim((string)proxy_env('ABLY_API_KEY', ''));
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mensajes - Proxy</title>
    <script src="assets/vendor/tailwindcss/tailwind.js"></script>
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="assets/vendor/fonts/montserrat.css">
    <!-- ABLY SDK LOCAL -->
    <script src="assets/vendor/ably/ably.min-1.js"></script>
</head>

<body class="bg-[#F0F7FF] min-h-screen dark:bg-slate-900 transition-colors duration-300">
    <!-- SIDEBAR -->
    <aside id="sidebar"
        class="fixed top-0 right-0 w-64 h-full bg-[#1e40af] dark:bg-[#1e293b] transform translate-x-full transition duration-300 z-[10000] p-6 text-white shadow-2xl">
        <h2 class="text-xl mb-6 border-b pb-2 text-center font-bold">CONFIGURACIÓN</h2>
        <div class="space-y-6">
            <div class="flex justify-between items-center bg-white/10 p-3 rounded-lg">
                <label for="darkToggle" class="cursor-pointer">Modo oscuro</label>
                <input type="checkbox" id="darkToggle" aria-label="Modo oscuro">
            </div>
            <button onclick="window.history.back()"
                class="w-full text-left hover:bg-white/10 p-3 rounded-lg transition flex items-center gap-3">
                <i class="fas fa-arrow-left"></i> Volver
            </button>
            <button onclick="logout()"
                class="w-full text-left bg-red-500/20 hover:bg-red-500/40 p-3 rounded-lg text-red-100 transition flex items-center gap-3">
                <i class="fas fa-sign-out-alt"></i> Cerrar sesión
            </button>
        </div>
    </aside>

    <!-- HEADER ESTANDARIZADO -->
    <?php include 'header.html'; ?>

    <!-- CONTENT -->
    <main class="max-w-4xl mx-auto px-4 py-10">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-800 dark:text-white mb-2">Mis Mensajes</h1>
            <p class="text-gray-600 dark:text-gray-400 text-lg">Conversaciones activas sobre tus servicios.</p>
        </div>

        <div id="lista-conversaciones" class="space-y-4">
            <!-- Cargando... -->
            <div class="py-10 text-center">
                <i class="fas fa-spinner fa-spin text-3xl text-blue-500 mb-2"></i>
                <p class="text-gray-500">Cargando tus conversaciones...</p>
            </div>
        </div>
    </main>

    <!-- MODAL DE CHAT REUTILIZADO -->
    <div id="modal-chat" role="dialog" aria-modal="true" aria-labelledby="chat-nombre-target" class="fixed inset-0 bg-black/60 hidden items-center justify-center z-[110] p-4">
        <div class="bg-white dark:bg-slate-800 rounded-2xl w-full max-w-md h-[550px] flex flex-col shadow-2xl relative">
            <div
                class="p-4 border-b dark:border-slate-700 flex justify-between items-center bg-blue-600 text-white rounded-t-2xl">
                <div>
                    <h2 id="chat-nombre-target" class="font-bold leading-tight truncate">Cargando...</h2>
                    <p id="chat-pub-titulo" class="text-xs opacity-80 truncate"></p>
                </div>
                <button type="button" onclick="cerrarChat()" aria-label="Cerrar ventana de chat" class="hover:bg-white/20 w-10 h-10 flex items-center justify-center rounded-full transition">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>
            <div id="chat-messages" class="flex-1 overflow-y-auto p-4 space-y-3 bg-gray-50 dark:bg-slate-900/50">
            </div>
            <div class="p-4 border-t dark:border-slate-700 bg-white dark:bg-slate-800 rounded-b-2xl">
                <div class="flex gap-2">
                    <label for="chat-input" class="sr-only">Escribe un mensaje</label>
                    <input id="chat-input" type="text" placeholder="Escribe un mensaje..." aria-label="Escribe un mensaje"
                        class="flex-1 border dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-xl px-4 py-2 focus:ring-2 focus:ring-blue-500 outline-none transition">
                    <button type="button" onclick="enviarMensaje()" aria-label="Enviar mensaje"
                        class="bg-blue-600 text-white p-3 rounded-xl hover:bg-blue-700 transition shadow-lg">
                        <i class="fas fa-paper-plane" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script type="module">
        import { auth, onAuthStateChanged, signOut, database, ref, get, child, push, onValue } from './firebase-config.js';
        import { enviarNotificacion } from './utils-notificaciones.js';

        const ABLY_KEY = <?php echo json_encode($ablyClientKey); ?>;
        let ably = null, channel = null, unsubscribeChat = null, currentUser, userData;
        let conversacionesGlobal = [];
        let isProveedorView = false;
        let currentRenderId = 0;

        onAuthStateChanged(auth, (user) => {
            if (!user) {
                window.location.href = 'login.php';
            } else {
                currentUser = user;
                cargarConversaciones(user);
            }
        });

        // UI Functions
        window.toggleSidebar = () => {
            document.getElementById("sidebar").classList.toggle("translate-x-full");
        };

        window.logout = async () => {
            await signOut(auth);
            window.location.href = 'inicio.php';
        };

        async function cargarConversaciones(user) {
            const renderId = ++currentRenderId;
            console.log("DEBUG: Iniciando cargarConversaciones para UID:", user.uid);
            const listContainer = document.getElementById('lista-conversaciones');
            const dbRef = ref(database);

            try {
                // 1. Obtener rol del usuario
                console.log("DEBUG: Obteniendo rol de usuario...");
                const userSnap = await get(child(dbRef, `users/${user.uid}`));
                if (!userSnap.exists()) {
                    console.error("DEBUG: Usuario no encontrado en /users/");
                    listContainer.innerHTML = '<p class="text-center py-10 text-red-500">Error: No se encontró tu perfil de usuario.</p>';
                    return;
                }
                userData = userSnap.val();
                const role = userData.rol || userData.userType;
                const isProveedor = role === 'proveedor';
                console.log("DEBUG: Rol detectado:", role);

                const conversations = [];

                // 2. Cargar Publicaciones y Solicitudes en paralelo para velocidad
                console.log("DEBUG: Cargando publicaciones y solicitudes...");
                const [pubsSnap, solsSnap] = await Promise.all([
                    get(child(dbRef, 'publicaciones')),
                    get(child(dbRef, 'solicitudes'))
                ]);

                const allPubs = pubsSnap.exists() ? pubsSnap.val() : {};
                const allSols = solsSnap.exists() ? solsSnap.val() : {};
                console.log("DEBUG: Publicaciones encontradas:", Object.keys(allPubs).length);
                console.log("DEBUG: Solicitudes encontradas:", Object.keys(allSols).length);

                if (isProveedor) {
                    const mysqlProvId = Number(user.mysqlId || user.id || 0);
                    const myPubIds = Object.keys(allPubs).filter(id =>
                        allPubs[id].uidProveedor === user.uid ||
                        allPubs[id].uid_proveedor_legacy === user.uid ||
                        (mysqlProvId > 0 && Number(allPubs[id].id_proveedor_sql) === mysqlProvId)
                    );
                    console.log("DEBUG: Mis publicaciones IDs:", myPubIds);

                    for (const pid of myPubIds) {
                        if (allSols[pid]) {
                            for (const sid in allSols[pid]) {
                                const s = allSols[pid][sid];
                                conversations.push({
                                    pubId: pid,
                                    pubTitulo: allPubs[pid].titulo,
                                    targetUid: s.uidCliente,
                                    targetRole: 'Cliente'
                                });
                            }
                        }
                    }
                } else {
                    console.log("DEBUG: Procesando como cliente...");
                    for (const pid in allSols) {
                        for (const sid in allSols[pid]) {
                            const s = allSols[pid][sid];
                            if (s.uidCliente === user.uid && allPubs[pid]) {
                                conversations.push({
                                    pubId: pid,
                                    pubTitulo: allPubs[pid].titulo,
                                    targetUid: allPubs[pid].uidProveedor,
                                    targetRole: 'Proveedor'
                                });
                            }
                        }
                    }
                }

                console.log("DEBUG: Total conversaciones filtradas:", conversations.length);

                // 3. Renderizar
                if (conversations.length === 0) {
                    console.log("DEBUG: No se encontraron conversaciones.");
                    listContainer.innerHTML = '<div class="text-center py-20 bg-white dark:bg-slate-800 rounded-2xl shadow-sm p-8"><i class="fas fa-comments text-4xl text-gray-300 mb-4 block"></i><p class="text-gray-500">No tienes conversaciones activas todavía.</p></div>';
                    return;
                }

                listContainer.innerHTML = '';
                isProveedorView = isProveedor;

                // Agrupar únicos
                const uniqueConvs = [];
                const seen = new Set();
                conversations.forEach(c => {
                    const key = `${c.pubId}_${c.targetUid}`;
                    if (!seen.has(key)) {
                        seen.add(key);
                        uniqueConvs.push(c);
                    }
                });

                // Cargar nombres antes de guardar en global para que la búsqueda por nombre funcione
                for (const conv of uniqueConvs) {
                    conv.nombreTarget = "Usuario";
                    try {
                        const tSnap = await get(child(dbRef, `users/${conv.targetUid}/nombre`));
                        if (tSnap.exists()) conv.nombreTarget = tSnap.val();
                    } catch (e) { console.warn("DEBUG: No se pudo obtener nombre para UID:", conv.targetUid); }
                }

                if (renderId !== currentRenderId) return;
                conversacionesGlobal = uniqueConvs;
                renderConversaciones(conversacionesGlobal, renderId);

            } catch (error) {
                console.error("DEBUG CRITYCAL ERROR:", error);
                const listContainer = document.getElementById('lista-conversaciones');
                listContainer.innerHTML = '<div class="text-center py-20 text-red-500"><i class="fas fa-exclamation-triangle text-3xl mb-2"></i><p>Error al cargar mensajes: ' + error.message + '</p></div>';
            }
        }

        function renderConversaciones(lista, renderId) {
            const listContainer = document.getElementById('lista-conversaciones');
            if (renderId && renderId !== currentRenderId) return;
            listContainer.innerHTML = '';

            if (lista.length === 0) {
                listContainer.innerHTML = '<div class="text-center py-20 bg-white dark:bg-slate-800 rounded-2xl shadow-sm p-8"><i class="fas fa-comments text-4xl text-gray-300 mb-4 block"></i><p class="text-gray-500">No se encontraron conversaciones.</p></div>';
                return;
            }

            lista.forEach(conv => {
                const div = document.createElement('div');
                div.className = "bg-white dark:bg-slate-800 p-5 rounded-2xl shadow-md border border-gray-100 dark:border-slate-700 hover:border-blue-300 dark:hover:border-blue-700 transition cursor-pointer flex items-center gap-4 group";
                div.onclick = () => window.abrirChat(conv.pubId, conv.pubTitulo, conv.targetUid, conv.nombreTarget, isProveedorView);

                div.innerHTML = `
                    <div class="w-14 h-14 bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded-full flex items-center justify-center text-2xl group-hover:scale-110 transition">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="flex-1">
                        <div class="flex justify-between items-center mb-1">
                            <h3 class="font-bold text-gray-800 dark:text-white text-lg">${conv.nombreTarget}</h3>
                            <span class="text-xs bg-gray-100 dark:bg-slate-700 px-2 py-1 rounded text-gray-500 dark:text-gray-400 font-bold uppercase tracking-wider">${conv.targetRole}</span>
                        </div>
                        <p class="text-sm text-gray-500 dark:text-gray-400 flex items-center gap-2 italic">
                            <i class="fas fa-briefcase opacity-50"></i>
                            <span>Servicio: ${conv.pubTitulo}</span>
                        </p>
                    </div>
                    <div class="text-blue-500 opacity-0 group-hover:opacity-100 transition translate-x-2 group-hover:translate-x-0">
                        <i class="fas fa-chevron-right text-xl"></i>
                    </div>
                `;
                listContainer.appendChild(div);
            });
        }

        // --- BUSCADOR REAL-TIME ---
        const globalSearch = document.getElementById("searchInputHeader");
        let searchTimeout;

        if (globalSearch) {
            globalSearch.addEventListener("input", () => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    const term = globalSearch.value.toLowerCase();
                    const filtered = conversacionesGlobal.filter(c =>
                        (c.nombreTarget || '').toLowerCase().includes(term) ||
                        (c.pubTitulo || '').toLowerCase().includes(term)
                    );
                    renderConversaciones(filtered, currentRenderId);
                }, 300);
            });
        }

        // --- MONGODB ATLAS CHAT SYNC (CON ABLY OPCIONAL) ---
        let currentChannelName = null;
        window.abrirChat = (pubId, pubTitulo, targetUid, targetNombre, isProveedor) => {
            const chatModal = document.getElementById('modal-chat');
            const chatMessages = document.getElementById('chat-messages');

            const nameEl = document.getElementById('chat-nombre-target');
            nameEl.innerText = targetNombre;
            nameEl.dataset.targetUid = targetUid;
            nameEl.dataset.isProveedor = isProveedor;

            document.getElementById('chat-pub-titulo').innerText = pubTitulo;
            chatModal.style.display = 'flex';
            chatMessages.innerHTML = '';

            const clientId = isProveedor ? targetUid : currentUser.uid;
            currentChannelName = `chat_${pubId}_${clientId}`;

            if (unsubscribeChat) unsubscribeChat();
            unsubscribeChat = onValue(ref(database, `chats/${currentChannelName}`), (snap) => {
                chatMessages.innerHTML = '';
                if (snap.exists()) {
                    Object.values(snap.val())
                        .sort((a, b) => new Date(a.fecha) - new Date(b.fecha))
                        .forEach(m => mostrarMensaje(m));
                }
            });

            if (ABLY_KEY && typeof Ably !== 'undefined') {
                try {
                    if (!ably) ably = new Ably.Realtime(ABLY_KEY);
                    if (channel) channel.unsubscribe();
                    channel = ably.channels.get(currentChannelName);
                    channel.subscribe('mensaje', (msg) => {
                        if (msg.data.remitente !== currentUser.uid) {
                            mostrarMensaje(msg.data);
                        }
                    });
                } catch (e) {}
            }
        };

        window.cerrarChat = () => {
            if (channel) { try { channel.unsubscribe(); } catch (e) {} }
            if (unsubscribeChat) { unsubscribeChat(); unsubscribeChat = null; }
            document.getElementById('modal-chat').style.display = 'none';
        };

        window.enviarMensaje = async () => {
            const input = document.getElementById('chat-input');
            const texto = input.value.trim();
            if (texto && currentChannelName && currentUser) {
                const msgData = {
                    texto: texto,
                    remitente: currentUser.uid,
                    nombre: userData?.nombre || "Tú",
                    fecha: new Date().toISOString()
                };
                input.value = '';
                await push(ref(database, `chats/${currentChannelName}`), msgData);
                if (channel) {
                    try { channel.publish('mensaje', msgData); } catch (e) {}
                }
                const targetUid = document.getElementById('chat-nombre-target').dataset.targetUid;
                const miNombre = userData?.nombre || "Usuario";
                enviarNotificacion(targetUid, 'mensaje', `Nuevo mensaje de ${miNombre}: "${texto.substring(0, 30)}${texto.length > 30 ? '...' : ''}"`, 'mensajes.php');
            }
        };

        function mostrarMensaje(data) {
            const container = document.getElementById('chat-messages');
            const msgDiv = document.createElement('div');
            const esMio = data.remitente === currentUser.uid;

            msgDiv.className = `flex ${esMio ? 'justify-end' : 'justify-start'} mb-2`;
            msgDiv.innerHTML = `
                <div class="${esMio ? 'bg-blue-600 text-white rounded-l-lg rounded-tr-lg' : 'bg-gray-200 text-gray-800 rounded-r-lg rounded-tl-lg'} p-3 max-w-[80%] shadow-sm">
                    <p class="text-sm">${data.texto}</p>
                    <span class="text-[10px] opacity-70 block text-right mt-1">${new Date(data.fecha).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</span>
                </div>
            `;
            container.appendChild(msgDiv);
            container.scrollTop = container.scrollHeight;
        }

        // Modo oscuro sincronizado con localStorage
        const darkToggle = document.getElementById('darkToggle');
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
            if (darkToggle) darkToggle.checked = true;
        }
        if (darkToggle) {
            darkToggle.addEventListener('change', () => {
                const isDark = darkToggle.checked;
                document.documentElement.classList.toggle('dark', isDark);
                localStorage.setItem('theme', isDark ? 'dark' : 'light');
            });
        }

        // Enter key
        document.addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && document.activeElement.id === 'chat-input') enviarMensaje();
        });

    </script>
</body>

</html>