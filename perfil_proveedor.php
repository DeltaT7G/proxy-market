<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil de Proveedor | Proxy</title>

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
    
    <style>
        body {
            font-family: 'Montserrat', sans-serif;
            background-color: #f8fafc;
        }

        .dark body { background-color: #0f172a; }

        .sidebar-glass {
            background: rgba(30, 58, 138, 0.95);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }
        .dark .sidebar-glass { background: rgba(15, 23, 42, 0.95); }

        .profile-card {
            background: white;
            border-radius: 24px;
            box-shadow: 0 10px 30px -5px rgba(0, 0, 0, 0.05);
            border: 1px solid #f1f5f9;
        }
        .dark .profile-card {
            background: rgba(30, 41, 59, 0.4);
            border-color: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(5px);
        }

        .carousel-btn {
            background: white;
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        .carousel-btn:hover {
            transform: scale(1.1);
            background: #2563eb;
            color: white;
        }
        .dark .carousel-btn { background: #1e293b; color: white; }

        .animate-fade-in {
            animation: fadeIn 0.8s ease-out forwards;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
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
                <button onclick="window.location.href='Historial.php'" class="w-full flex items-center gap-4 hover:bg-white/10 p-4 rounded-xl transition-all group">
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
    <script>document.getElementById('profileLink').href = 'perfil_proveedor.php';</script>

    <main class="max-w-6xl mx-auto px-6 py-12 animate-fade-in">

        <!-- HEADER PERFIL -->
        <div class="flex flex-col md:flex-row items-center gap-8 mb-12">
            <div class="relative group">
                <div class="w-40 h-40 rounded-full bg-gradient-to-tr from-blue-700 to-blue-400 flex items-center justify-center text-6xl text-white shadow-2xl border-4 border-white dark:border-slate-800 ring-4 ring-blue-500/20">
                    <i class="fas fa-user-tie"></i>
                </div>
                <!-- Placeholder for future profile update -->
                <div class="absolute bottom-2 right-2 w-10 h-10 bg-white dark:bg-slate-700 rounded-full shadow-lg flex items-center justify-center text-blue-600 dark:text-blue-300 cursor-pointer hover:scale-110 transition">
                    <i class="fas fa-camera text-sm"></i>
                </div>
            </div>

            <div class="text-center md:text-left">
                <div class="flex flex-col md:flex-row md:items-center gap-4 mb-4">
                    <h1 id="providerName" class="text-4xl font-extrabold text-slate-900 dark:text-white tracking-tight leading-tight">CARGANDO...</h1>
                    <div id="ratingStars" class="flex items-center justify-center md:justify-start"></div>
                </div>

                <div class="flex flex-wrap justify-center md:justify-start gap-4">
                    <div class="flex items-center gap-2 px-4 py-2 bg-blue-50 dark:bg-blue-900/20 rounded-full">
                        <i class="fas fa-map-marker-alt text-blue-500" aria-hidden="true"></i>
                        <span id="providerLocation" class="text-sm font-bold text-blue-800 dark:text-blue-300 uppercase tracking-wide">Ubicación...</span>
                    </div>
                    <div class="flex items-center gap-2 px-4 py-2 bg-slate-100 dark:bg-slate-800 rounded-full">
                        <i class="fas fa-envelope text-slate-500" aria-hidden="true"></i>
                        <span id="providerInfo" class="text-sm font-bold text-slate-700 dark:text-slate-300 lowercase italic">Info...</span>
                    </div>
                </div>

                <!-- ACCIONES CRUD MYSQL `users` (SOLO PARA EL PROVEEDOR DUEÑO DEL PERFIL) -->
                <div id="ownerCrudActions" class="hidden flex-wrap justify-center md:justify-start gap-3 mt-4">
                    <button type="button" onclick="abrirEditarProveedorSql()"
                        class="px-4 py-2.5 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black tracking-wide transition flex items-center gap-2 shadow-md">
                        <i class="fas fa-user-pen" aria-hidden="true"></i>
                        <span>Editar Datos en MySQL</span>
                    </button>
                    <button type="button" onclick="eliminarCuentaProveedorSql()"
                        class="px-4 py-2.5 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black tracking-wide transition flex items-center gap-2 shadow-md">
                        <i class="fas fa-user-xmark" aria-hidden="true"></i>
                        <span>Eliminar Cuenta</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
            
            <!-- COLUMNA IZQUIERDA: ACERCA DE & CATALOGO -->
            <div class="lg:col-span-2 space-y-10">
                
                <!-- ACERCA DE -->
                <section class="profile-card p-8">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xs font-black tracking-widest uppercase text-slate-500 dark:text-slate-400 flex items-center gap-3">
                            <span class="w-8 h-[2px] bg-slate-200"></span> Acerca del Profesional
                        </h2>
                        <button type="button" onclick="editarInfo()" aria-label="Editar biografía profesional" class="w-11 h-11 rounded-lg bg-blue-50 dark:bg-blue-900/20 text-blue-600 flex items-center justify-center hover:bg-blue-100 transition">
                            <i class="fas fa-pen text-xs" aria-hidden="true"></i>
                        </button>
                    </div>

                    <p id="textoInfo" class="text-lg leading-relaxed text-slate-600 dark:text-slate-300 font-medium">
                        Cargando biografía profesional...
                    </p>

                    <div id="editArea" class="hidden mt-4">
                        <label for="inputInfo" class="sr-only">Biografía profesional</label>
                        <textarea id="inputInfo" aria-label="Biografía profesional" class="w-full bg-slate-50 dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-700 focus:ring-2 focus:ring-blue-500 outline-none text-slate-800 dark:text-white mb-4 h-32" placeholder="Cuéntanos sobre tu experiencia profesional..."></textarea>
                        <div class="flex gap-2">
                            <button type="button" onclick="guardarInfo()" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-xl font-bold transition text-sm">Guardar Cambios</button>
                            <button type="button" onclick="cancelarEdicion()" class="bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 px-6 py-2 rounded-xl font-bold transition text-sm">Cancelar</button>
                        </div>
                    </div>
                </section>

                <!-- CATALOGO -->
                <section class="profile-card p-8">
                    <h2 class="text-xs font-black tracking-widest uppercase text-slate-500 dark:text-slate-400 flex items-center gap-3 mb-8">
                        <span class="w-8 h-[2px] bg-slate-200"></span> Galería de Trabajo
                    </h2>

                    <div class="relative px-12">
                        <div class="overflow-hidden rounded-2xl shadow-xl aspect-video bg-slate-100 dark:bg-slate-900 border-4 border-white dark:border-slate-800">
                            <img id="imagenCentral" alt="Muestra fotográfica del trabajo profesional del proveedor" class="w-full h-full object-cover transition-all duration-700" src="https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea">
                        </div>

                        <button type="button" onclick="cambiarImagen(-1)" aria-label="Imagen anterior del portafolio" class="carousel-btn absolute left-0 top-1/2 -translate-y-1/2">
                            <i class="fas fa-chevron-left" aria-hidden="true"></i>
                        </button>
                        <button type="button" onclick="cambiarImagen(1)" aria-label="Imagen siguiente del portafolio" class="carousel-btn absolute right-0 top-1/2 -translate-y-1/2">
                            <i class="fas fa-chevron-right" aria-hidden="true"></i>
                        </button>
                    </div>
                </section>
            </div>

            <!-- COLUMNA DERECHA: OPINIONES -->
            <div class="lg:col-span-1">
                <section class="profile-card p-8 h-full">
                    <h2 class="text-xs font-black tracking-widest uppercase text-slate-400 flex items-center gap-3 mb-8">
                        <span class="w-8 h-[2px] bg-slate-200"></span> Opiniones (<span id="commentCount">0</span>)
                    </h2>

                    <div id="commentsGrid" class="space-y-6">
                        <div class="text-center py-20 text-slate-400 italic">
                            Cargando opiniones...
                        </div>
                    </div>
                </section>
            </div>

        </div>
    </main>

    <!-- DIÁLOGO EDITAR PERFIL PROVEEDOR EN MYSQL (`UPDATE users`) -->
    <dialog id="editProvDialog" aria-labelledby="editProvTitle" class="rounded-3xl p-0 w-full max-w-lg bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-2xl border border-slate-200 dark:border-slate-700">
        <form id="editProvForm" class="p-6 sm:p-8 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-3">
                <h2 id="editProvTitle" class="text-lg font-black">Editar Perfil Profesional en MySQL (`users`)</h2>
                <button type="button" onclick="document.getElementById('editProvDialog').close()" aria-label="Cerrar edición de proveedor" class="w-10 h-10 rounded-full hover:bg-slate-100 dark:hover:bg-slate-700 flex items-center justify-center">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <label for="provEditNombre" class="block font-bold mb-1">Nombre del Responsable</label>
                    <input type="text" id="provEditNombre" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                </div>
                <div>
                    <label for="provEditServicio" class="block font-bold mb-1">Giro / Nombre Comercial</label>
                    <input type="text" id="provEditServicio" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                </div>
                <div>
                    <label for="provEditTelefono" class="block font-bold mb-1">Teléfono</label>
                    <input type="tel" id="provEditTelefono" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                </div>
                <div>
                    <label for="provEditEmail" class="block font-bold mb-1">Correo Electrónico</label>
                    <input type="email" id="provEditEmail" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                </div>
                <div class="sm:col-span-2">
                    <label for="provEditDomicilio" class="block font-bold mb-1">Ubicación / Domicilio</label>
                    <input type="text" id="provEditDomicilio" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold">
                </div>
            </div>
            <div class="flex justify-end gap-3 pt-4 border-t border-slate-200 dark:border-slate-700">
                <button type="button" onclick="document.getElementById('editProvDialog').close()" class="px-5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-700 font-bold text-xs">Cancelar</button>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-black text-xs">Guardar en MySQL</button>
            </div>
        </form>
    </dialog>

    <!-- MODULE LOGIC -->
    <script type="module">
        import { auth, onAuthStateChanged, signOut, database, ref, get, set, child } from './firebase-config.js';

        import { renderStars } from './utils-calificaciones.js';

        /* THEME & SIDEBAR INIT */
        const toggle = document.getElementById("darkToggle");
        if (localStorage.getItem("theme") === "dark") {
            document.documentElement.classList.add("dark");
            if (toggle) toggle.checked = true;
        }

        let currentProvData = null;

        onAuthStateChanged(auth, (user) => {
            const urlParams = new URLSearchParams(window.location.search);
            const viewId = urlParams.get('id');

            if (viewId) {
                fetchProviderData(viewId, true);
                const pen = document.querySelector('.fa-pen');
                if (pen) pen.closest('button').style.display = 'none';
                if (user) {
                    const profileLink = document.getElementById('profileLink');
                    if (profileLink) profileLink.href = 'perfil_proveedor.php';
                }
            } else if (user) {
                fetchProviderData(user.uid, false);
                const ownerBox = document.getElementById('ownerCrudActions');
                if (ownerBox) { ownerBox.classList.remove('hidden'); ownerBox.classList.add('flex'); }
                const profileLink = document.getElementById('profileLink');
                if (profileLink) profileLink.href = 'perfil_proveedor.php';
            } else {
                window.location.href = 'login.php';
            }
        });

        async function fetchProviderData(uid, isPublicView) {
            const dbRef = ref(database);
            try {
                const snapshot = await get(child(dbRef, `users/${uid}`));
                if (snapshot.exists()) {
                    const data = snapshot.val();
                    currentProvData = data;
                    document.title = `${data.nombre || 'Proveedor'} | Proxy`;
                    if (document.getElementById('providerName')) document.getElementById('providerName').innerText = data.servicio || data.nombre || 'Proveedor';
                    if (document.getElementById('providerLocation')) document.getElementById('providerLocation').innerText = data.direccion || data.domicilio || 'Sin ubicación';
                    if (document.getElementById('providerInfo')) document.getElementById('providerInfo').innerText = data.email || '';
                    if (document.getElementById('textoInfo')) document.getElementById('textoInfo').innerText = data.acercaDe || 'Sin información adicional disponible actualmente.';

                    const starsEl = document.getElementById('ratingStars');
                    if (starsEl) {
                        if (data.ratingStats) {
                            starsEl.innerHTML = renderStars(data.ratingStats.average) + ` <span class="text-xs font-black text-blue-600 dark:text-blue-400 ml-2">(${data.ratingStats.average})</span>`;
                        } else {
                            starsEl.innerHTML = '<span class="text-[10px] font-black opacity-60 tracking-widest uppercase">Sin reseñas</span>';
                        }
                    }
                    cargarComentarios(uid);
                } else {
                    alert("El perfil solicitado no existe.");
                    window.location.href = "muro_cliente.php";
                }
            } catch (error) { console.error(error); }
        }

        window.abrirEditarProveedorSql = () => {
            const d = currentProvData || auth.currentUser || {};
            document.getElementById('provEditNombre').value = d.nombre || '';
            document.getElementById('provEditServicio').value = d.servicio || '';
            document.getElementById('provEditTelefono').value = d.telefono || '';
            document.getElementById('provEditEmail').value = d.email || '';
            document.getElementById('provEditDomicilio').value = d.domicilio || d.direccion || '';
            document.getElementById('editProvDialog').showModal();
        };

        document.getElementById('editProvForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                const resp = await fetch('api/relational_crud.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'update_user',
                        user_id: currentProvData?.id || auth.currentUser?.mysqlId || 0,
                        uid: auth.currentUser?.uid || '',
                        nombre: document.getElementById('provEditNombre').value.trim(),
                        servicio: document.getElementById('provEditServicio').value.trim(),
                        telefono: document.getElementById('provEditTelefono').value.trim(),
                        email: document.getElementById('provEditEmail').value.trim(),
                        domicilio: document.getElementById('provEditDomicilio').value.trim()
                    })
                });
                const res = await resp.json();
                if (!resp.ok || !res.success) throw new Error(res.message || 'No se pudo actualizar en MySQL.');
                if (res.user) auth.setCurrentUser(res.user);
                document.getElementById('editProvDialog').close();
                await fetchProviderData(auth.currentUser.uid, false);
            } catch (err) {
                alert('Error: ' + err.message);
            }
        });

        window.eliminarCuentaProveedorSql = async () => {
            if (!confirm('¿Confirmas dar de baja permanentemente tu cuenta profesional de la tabla users en MySQL?')) return;
            try {
                const resp = await fetch('api/relational_crud.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'delete_user',
                        user_id: currentProvData?.id || auth.currentUser?.mysqlId || 0,
                        uid: auth.currentUser?.uid || '',
                        confirm_cascade: true
                    })
                });
                const res = await resp.json();
                if (!resp.ok || !res.success) throw new Error(res.message || 'No se pudo eliminar.');
                await signOut(auth);
                window.location.href = 'inicio.php';
            } catch (err) {
                alert('Error: ' + err.message);
            }
        };

        async function cargarComentarios(uid) {
            const grid = document.getElementById('commentsGrid');
            if (!grid) return;
            const countSpan = document.getElementById('commentCount');
            const dbRef = ref(database);

            try {
                const snap = await get(child(dbRef, `ratings/${uid}`));
                if (snap.exists()) {
                    const ratings = Object.values(snap.val());
                    countSpan.innerText = ratings.length;
                    grid.innerHTML = '';

                    ratings.reverse().forEach(r => {
                        const card = document.createElement('div');
                        card.className = "bg-slate-50 dark:bg-slate-900/50 p-6 rounded-2xl border border-slate-100 dark:border-slate-800 transition hover:border-blue-500/30";
                        card.innerHTML = `
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <p class="font-bold text-slate-800 dark:text-white truncate max-w-[150px]">${r.nombreCliente || 'Cliente'}</p>
                                    <div class="scale-75 origin-left mt-1">${renderStars(r.rating)}</div>
                                </div>
                                <span class="text-[10px] font-black opacity-30">${new Date(r.timestamp).toLocaleDateString()}</span>
                            </div>
                            <p class="text-sm italic text-slate-600 dark:text-slate-400 leading-relaxed border-l-2 border-blue-500 pl-4 py-1">
                                "${r.comentario || 'Buen servicio.'}"
                            </p>
                        `;
                        grid.appendChild(card);
                    });
                } else {
                    grid.innerHTML = '<div class="text-center py-20 text-slate-300 italic text-sm">Aún no hay opiniones.</div>';
                }
            } catch (e) { console.error(e); }
        }

        window.guardarInfoFirebase = async () => {
            const text = document.getElementById("inputInfo").value;
            if (auth.currentUser) {
                try {
                    const uid = auth.currentUser.uid;
                    await set(ref(database, `users/${uid}/acercaDe`), text);
                    document.getElementById('textoInfo').innerText = text;
                } catch (error) { alert("Error: " + error.message); }
            }
        };

        window.logout = async () => {
            await signOut(auth);
            window.location.href = 'inicio.php';
        };
    </script>

    <!-- UI SCRIPT -->
    <script>
        function toggleSidebar() { document.getElementById("sidebar").classList.toggle("translate-x-full"); }

        document.getElementById("darkToggle").addEventListener("change", (e) => {
            const isDark = e.target.checked;
            document.documentElement.classList.toggle("dark", isDark);
            localStorage.setItem("theme", isDark ? "dark" : "light");
        });

        function aumentarTexto() { document.body.classList.toggle("text-lg"); }

        function editarInfo() {
            document.getElementById("textoInfo").classList.add("hidden");
            document.getElementById("editArea").classList.remove("hidden");
            document.getElementById("inputInfo").value = document.getElementById("textoInfo").innerText;
        }

        function cancelarEdicion() {
            document.getElementById("textoInfo").classList.remove("hidden");
            document.getElementById("editArea").classList.add("hidden");
        }

        function guardarInfo() {
            window.guardarInfoFirebase();
            cancelarEdicion();
        }

        const imagenes = [
            "https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea",
            "https://images.unsplash.com/photo-1581578731548-c64695cc6952",
            "https://images.unsplash.com/photo-1503387762-592deb58ef4e",
            "https://images.unsplash.com/photo-1621905251918-48416bd8575a"
        ];
        let index = 0;
        function cambiarImagen(direccion) {
            index = (index + direccion + imagenes.length) % imagenes.length;
            const img = document.getElementById("imagenCentral");
            img.style.opacity = '0';
            setTimeout(() => {
                img.src = imagenes[index];
                img.style.opacity = '1';
            }, 300);
        }
    </script>
</body>

</html>