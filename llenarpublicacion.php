<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editor de Publicación | Proxy</title>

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
        body { font-family: 'Montserrat', sans-serif; }
        .premium-card {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
        }
        .dark .premium-card {
            background: rgba(30, 41, 59, 0.75);
            border-color: rgba(255, 255, 255, 0.08);
        }
        .form-input {
            background: transparent;
            border-bottom: 2px solid #cbd5e1;
            padding: 0.75rem 0;
            transition: all 0.3s;
            width: 100%;
        }
        .form-input:focus {
            border-color: #2563eb;
            outline: none;
        }
        .dark .form-input { border-color: #475569; color: white; }
        .dark .form-input:focus { border-color: #3b82f6; }
        .upload-zone {
            border: 2px dashed #cbd5e1;
            transition: all 0.3s;
        }
        .upload-zone:hover {
            border-color: #2563eb;
            background: #eff6ff;
        }
        .dark .upload-zone { border-color: #334155; }
        .dark .upload-zone:hover { border-color: #3b82f6; background: rgba(59, 130, 246, 0.05); }
        .sidebar-glass {
            background: rgba(30, 58, 138, 0.95);
            backdrop-filter: blur(10px);
        }
        .dark .sidebar-glass { background: rgba(15, 23, 42, 0.95); }
    </style>
</head>

<body class="min-h-screen bg-[#f8fafc] dark:bg-[#0f172a] text-slate-900 dark:text-white transition-colors duration-300">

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
                <button type="button" onclick="window.location.href='Historial.php'" class="w-full flex items-center gap-4 hover:bg-white/10 p-4 rounded-xl transition-all group">
                    <div class="w-10 h-10 rounded-lg bg-blue-500/20 flex items-center justify-center group-hover:bg-blue-500/40 transition-colors">
                        <i class="fas fa-history text-sm text-blue-300" aria-hidden="true"></i>
                    </div>
                    <span class="font-bold text-sm">Historial</span>
                </button>
                <button type="button" onclick="logout()" class="w-full flex items-center gap-4 hover:bg-red-500/10 p-4 rounded-xl transition-all group mt-10">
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

    <main class="container mx-auto px-6 py-12 flex justify-center">

        <div class="w-full max-w-5xl premium-card rounded-3xl overflow-hidden flex flex-col md:flex-row">

            <!-- LATERAL IZQUIERDO: MULTIMEDIA -->
            <div class="w-full md:w-80 bg-slate-50 dark:bg-slate-900/50 p-8 flex flex-col gap-6 border-r border-slate-100 dark:border-slate-800">
                <h2 class="text-xs font-black tracking-widest uppercase text-slate-500 dark:text-slate-400 mb-2">Multimedia</h2>

                <label for="imgInput" class="upload-zone h-48 flex flex-col items-center justify-center cursor-pointer rounded-2xl transition-all group relative overflow-hidden">
                    <div id="imgPlaceholder" class="flex flex-col items-center gap-2 group-hover:scale-110 transition-transform text-slate-500 dark:text-slate-400">
                        <i class="fas fa-image text-4xl" aria-hidden="true"></i>
                        <span class="text-[10px] font-bold uppercase tracking-wider">Imagen Principal</span>
                    </div>
                    <input type="file" id="imgInput" class="hidden" accept="image/*" aria-label="Seleccionar archivo de imagen principal">
                    <img id="previewImg" alt="Vista previa de la imagen de la publicación" class="hidden absolute inset-0 w-full h-full object-cover">
                    <div class="absolute inset-0 bg-blue-600/20 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                        <i class="fas fa-plus text-white text-2xl" aria-hidden="true"></i>
                    </div>
                </label>

                <label for="catalogInput" class="upload-zone h-36 flex flex-col items-center justify-center cursor-pointer rounded-2xl transition-all group text-slate-500 dark:text-slate-400">
                    <i class="fas fa-images text-3xl mb-2" aria-hidden="true"></i>
                    <span class="text-[10px] font-bold uppercase tracking-wider">Cargar Galería</span>
                    <input type="file" id="catalogInput" class="hidden" multiple aria-label="Seleccionar imágenes adicionales para galería">
                </label>

                <div class="relative group">
                    <label for="imgUrlInput" class="text-[10px] font-black tracking-widest uppercase text-slate-500 dark:text-slate-400">URL Directa de Imagen</label>
                    <input type="url" id="imgUrlInput" placeholder="https://ejemplo.com/foto.jpg" class="form-input text-xs font-semibold placeholder-slate-400">
                </div>

                <p class="text-[10px] text-slate-500 dark:text-slate-400 italic text-center">Se almacena en el arreglo <code>galeria_multimedia</code> de MongoDB Atlas.</p>
            </div>

            <!-- DERECHA: FORMULARIO DOCUMENTAL MONGODB ATLAS -->
            <div class="flex-1 p-8 md:p-12">
                <header class="text-center mb-10">
                    <span id="form-label" class="text-[10px] font-black tracking-widest uppercase text-blue-600 dark:text-blue-400 mb-2 block">Colección MongoDB: publicaciones</span>
                    <h1 id="form-header" class="text-3xl font-black text-slate-900 dark:text-white tracking-tight">Editor de Anuncios</h1>
                </header>

                <div class="space-y-7">
                    <!-- TITULO -->
                    <div class="relative group">
                        <label for="titulo" class="text-[10px] font-black tracking-widest uppercase text-slate-500 dark:text-slate-400 group-focus-within:text-blue-600 transition">Título de la Publicación</label>
                        <input type="text" id="titulo" placeholder="Ej: Taladro Inalámbrico 20V Profesional" class="form-input text-xl font-bold placeholder-slate-400">
                    </div>

                    <!-- TIPO Y STOCK / DISPONIBILIDAD -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 p-5 bg-slate-50 dark:bg-slate-900/40 rounded-2xl border border-slate-200 dark:border-slate-800">
                        <div class="relative group">
                            <label for="tipo" class="text-[10px] font-black tracking-widest uppercase text-slate-500 dark:text-slate-400">Tipo de Publicación</label>
                            <select id="tipo" class="form-input text-sm font-bold text-blue-600 dark:text-blue-400 bg-transparent cursor-pointer">
                                <option value="producto" class="text-slate-800 dark:bg-slate-800 dark:text-white">Producto (Artículo físico con stock)</option>
                                <option value="servicio" class="text-slate-800 dark:bg-slate-800 dark:text-white">Servicio (Mano de obra profesional)</option>
                            </select>
                        </div>

                        <!-- CONDICIONAL: STOCK PARA PRODUCTO -->
                        <div id="stockContainer" class="relative group">
                            <label for="stock" class="text-[10px] font-black tracking-widest uppercase text-slate-500 dark:text-slate-400">Stock Disponible (Unidades)</label>
                            <input type="number" id="stock" min="0" step="1" value="10" placeholder="Ej: 10" class="form-input text-base font-bold text-emerald-700 dark:text-emerald-400">
                        </div>

                        <!-- CONDICIONAL: DISPONIBILIDAD PARA SERVICIO -->
                        <div id="disponibleContainer" class="relative group hidden">
                            <label for="disponible" class="text-[10px] font-black tracking-widest uppercase text-slate-500 dark:text-slate-400">Estado de Disponibilidad</label>
                            <select id="disponible" class="form-input text-sm font-bold text-emerald-700 dark:text-emerald-400 bg-transparent cursor-pointer">
                                <option value="true" class="text-slate-800 dark:bg-slate-800 dark:text-white">Disponible (Aceptando solicitudes)</option>
                                <option value="false" class="text-slate-800 dark:bg-slate-800 dark:text-white">No disponible temporalmente</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="relative group">
                            <label for="tipoTrabajo" class="text-[10px] font-black tracking-widest uppercase text-slate-500 dark:text-slate-400">Categoría Oficial</label>
                            <select id="tipoTrabajo" class="form-input text-sm font-semibold bg-transparent cursor-pointer">
                                <option value="Herramientas" class="text-slate-800 dark:bg-slate-800 dark:text-white">Herramientas</option>
                                <option value="Electricidad" class="text-slate-800 dark:bg-slate-800 dark:text-white">Electricidad</option>
                                <option value="Mantenimiento" class="text-slate-800 dark:bg-slate-800 dark:text-white">Mantenimiento</option>
                                <option value="Tecnología" class="text-slate-800 dark:bg-slate-800 dark:text-white">Tecnología</option>
                                <option value="Seguridad" class="text-slate-800 dark:bg-slate-800 dark:text-white">Seguridad</option>
                                <option value="Plomería" class="text-slate-800 dark:bg-slate-800 dark:text-white">Plomería</option>
                                <option value="Carpintería" class="text-slate-800 dark:bg-slate-800 dark:text-white">Carpintería</option>
                            </select>
                        </div>
                        <div class="relative group">
                            <label for="horario" class="text-[10px] font-black tracking-widest uppercase text-slate-500 dark:text-slate-400">Horario de Atención</label>
                            <input type="text" id="horario" placeholder="Ej: Lunes a Sábado 9am - 6pm" class="form-input text-sm font-semibold">
                        </div>
                        <div class="relative group">
                            <label for="precio" class="text-[10px] font-black tracking-widest uppercase text-slate-500 dark:text-slate-400">Precio Unitario ($ MXN)</label>
                            <div class="relative">
                                <span class="absolute left-0 bottom-[10px] text-blue-600 font-bold" aria-hidden="true">$</span>
                                <input type="number" id="precio" step="0.01" min="1" placeholder="100.00" class="form-input pl-4 text-base font-bold text-blue-600">
                            </div>
                        </div>
                    </div>

                    <!-- SUBDOCUMENTO EMBEBIDO: COBERTURA Y ETIQUETAS (MODELO NO RELACIONAL) -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 p-5 bg-blue-50/50 dark:bg-slate-900/40 rounded-2xl border border-blue-100 dark:border-slate-800">
                        <div>
                            <label for="coberturaMunicipio" class="text-[10px] font-black tracking-widest uppercase text-slate-500 dark:text-slate-400">Municipio (Cobertura)</label>
                            <input type="text" id="coberturaMunicipio" value="Tulancingo de Bravo" class="form-input text-sm font-semibold">
                        </div>
                        <div>
                            <label for="coberturaModalidad" class="text-[10px] font-black tracking-widest uppercase text-slate-500 dark:text-slate-400">Modalidad de Entrega</label>
                            <select id="coberturaModalidad" class="form-input text-sm font-semibold bg-transparent cursor-pointer">
                                <option value="hibrido" class="text-slate-800 dark:bg-slate-800 dark:text-white">Híbrido (Sucursal + Envío)</option>
                                <option value="domicilio" class="text-slate-800 dark:bg-slate-800 dark:text-white">Servicio a Domicilio</option>
                                <option value="envio_nacional" class="text-slate-800 dark:bg-slate-800 dark:text-white">Envío Nacional</option>
                                <option value="sucursal" class="text-slate-800 dark:bg-slate-800 dark:text-white">Entrega en Sucursal</option>
                            </select>
                        </div>
                        <div>
                            <label for="etiquetasInput" class="text-[10px] font-black tracking-widest uppercase text-slate-500 dark:text-slate-400">Etiquetas (Separadas por coma)</label>
                            <input type="text" id="etiquetasInput" placeholder="industrial, garantía, 20V" class="form-input text-sm font-semibold">
                        </div>
                    </div>

                    <!-- ESQUEMA FLEXIBLE: ATRIBUTOS VARIABLES (JUSTIFICACIÓN NOSQL RETO 2.3) -->
                    <div class="p-5 bg-slate-50 dark:bg-slate-900/40 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-xs font-black uppercase tracking-wider text-blue-700 dark:text-blue-400">
                                    Atributos Variables Semiestructurados (`atributos_especificos`)
                                </h2>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Esquema polimórfico en MongoDB Atlas: agrega cualquier propiedad técnica específica de tu producto o servicio.
                                </p>
                            </div>
                            <button type="button" onclick="agregarFilaAtributo('', '')"
                                class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold flex items-center gap-1.5 transition">
                                <i class="fas fa-plus" aria-hidden="true"></i>
                                <span>Añadir Atributo</span>
                            </button>
                        </div>
                        <div id="atributosVariablesContainer" class="space-y-2.5"></div>
                    </div>

                    <div class="relative group">
                        <label for="descripcion" class="text-[10px] font-black tracking-widest uppercase text-slate-500 dark:text-slate-400">Descripción Detallada</label>
                        <textarea id="descripcion" rows="3" placeholder="Describe los beneficios, especificaciones y alcance..." class="form-input text-sm font-medium resize-none leading-relaxed"></textarea>
                    </div>

                    <div class="pt-4 flex justify-center">
                        <button type="button" onclick="publicarAnuncio()" class="bg-gradient-to-r from-blue-700 to-blue-500 hover:from-blue-600 hover:to-blue-400 text-white px-12 py-4 rounded-2xl font-bold flex items-center gap-3 shadow-xl shadow-blue-500/20 transition-all hover:-translate-y-1 active:scale-95">
                            <i class="fas fa-rocket" aria-hidden="true"></i>
                            <span id="btn-submit-text">Guardar en MongoDB Atlas</span>
                        </button>
                    </div>
                </div>
            </div>

        </div>

    </main>

    <!-- LOGIC -->
    <script type="module">
        import { auth, onAuthStateChanged, signOut, database, ref, push, set, get, child } from './firebase-config.js';

        let uidProveedor = null;
        let mysqlProveedorId = 2;
        let editPubId = null;
        window.imagenData = "";
        let attrCounter = 0;

        const darkToggle = document.getElementById('darkToggle');
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
            if (darkToggle) darkToggle.checked = true;
        }

        window.agregarFilaAtributo = (clave = '', valor = '') => {
            const container = document.getElementById('atributosVariablesContainer');
            const idx = ++attrCounter;
            const row = document.createElement('div');
            row.className = 'grid grid-cols-12 gap-2 items-center attr-row';
            row.innerHTML = `
                <div class="col-span-5">
                    <label for="attrKey_${idx}" class="sr-only">Nombre del atributo ${idx}</label>
                    <input type="text" id="attrKey_${idx}" value="${String(clave).replace(/"/g, '&quot;')}" placeholder="Ej: voltaje / norma"
                        class="attr-key w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold">
                </div>
                <div class="col-span-6">
                    <label for="attrVal_${idx}" class="sr-only">Valor del atributo ${idx}</label>
                    <input type="text" id="attrVal_${idx}" value="${String(valor).replace(/"/g, '&quot;')}" placeholder="Ej: 20V MAX / NOM-001"
                        class="attr-val w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-semibold">
                </div>
                <div class="col-span-1 flex justify-end">
                    <button type="button" onclick="this.closest('.attr-row').remove()" aria-label="Eliminar fila de atributo"
                        class="w-9 h-9 rounded-xl bg-rose-100 hover:bg-rose-600 text-rose-700 hover:text-white flex items-center justify-center transition">
                        <i class="fas fa-times text-xs" aria-hidden="true"></i>
                    </button>
                </div>
            `;
            container.appendChild(row);
        };

        function cargarPlantillaAtributosPorTipo(tipo) {
            const container = document.getElementById('atributosVariablesContainer');
            if (!container || editPubId) return;
            container.innerHTML = '';
            if (tipo === 'producto') {
                window.agregarFilaAtributo('marca', 'Industrial Pro');
                window.agregarFilaAtributo('garantia_meses', '12');
            } else {
                window.agregarFilaAtributo('norma_cumplimiento', 'NOM-001-SEDE');
                window.agregarFilaAtributo('tiempo_respuesta_horas', '2');
            }
        }

        function cambiarTipoPublicacion() {
            const tipo = document.getElementById("tipo").value;
            const stockContainer = document.getElementById("stockContainer");
            const disponibleContainer = document.getElementById("disponibleContainer");
            if (tipo === "producto") {
                stockContainer.classList.remove("hidden");
                disponibleContainer.classList.add("hidden");
            } else {
                stockContainer.classList.add("hidden");
                disponibleContainer.classList.remove("hidden");
            }
            cargarPlantillaAtributosPorTipo(tipo);
        }
        window.cambiarTipoPublicacion = cambiarTipoPublicacion;
        document.getElementById("tipo").addEventListener("change", cambiarTipoPublicacion);

        onAuthStateChanged(auth, async (user) => {
            if (user) {
                uidProveedor = user.uid;
                mysqlProveedorId = Number(user.mysqlId || user.id || 2) || 2;
                const urlParams = new URLSearchParams(window.location.search);
                editPubId = urlParams.get('id');
                if (editPubId) {
                    await cargarDatosEdicion(editPubId);
                } else {
                    cargarPlantillaAtributosPorTipo('producto');
                }
            } else {
                window.location.href = 'login.php';
            }
        });

        async function cargarDatosEdicion(id) {
            try {
                const snap = await get(child(ref(database), `publicaciones/${id}`));
                if (snap.exists()) {
                    const data = snap.val();
                    if (data.uidProveedor && data.uidProveedor !== auth.currentUser.uid) {
                        window.location.href = 'muro_publicaciones.php';
                        return;
                    }

                    document.getElementById("titulo").value = data.titulo || "";
                    const cat = data.categoria || data.tipoTrabajo || "Herramientas";
                    const selCat = document.getElementById("tipoTrabajo");
                    if (![...selCat.options].some(o => o.value === cat)) {
                        const opt = document.createElement('option');
                        opt.value = cat;
                        opt.textContent = cat;
                        selCat.appendChild(opt);
                    }
                    selCat.value = cat;

                    document.getElementById("horario").value = data.horario || data.horario_atencion || "";
                    document.getElementById("precio").value = data.precio || "";
                    document.getElementById("descripcion").value = data.descripcion || "";

                    const tipo = data.tipo || (data.stock !== undefined ? "producto" : "servicio");
                    document.getElementById("tipo").value = tipo;
                    document.getElementById("stockContainer").classList.toggle("hidden", tipo !== "producto");
                    document.getElementById("disponibleContainer").classList.toggle("hidden", tipo === "producto");

                    if (data.stock !== undefined) document.getElementById("stock").value = data.stock;
                    if (data.disponible !== undefined) document.getElementById("disponible").value = data.disponible ? "true" : "false";

                    if (data.ubicacion_cobertura) {
                        document.getElementById("coberturaMunicipio").value = data.ubicacion_cobertura.municipio || "Tulancingo de Bravo";
                        document.getElementById("coberturaModalidad").value = data.ubicacion_cobertura.modalidad || "hibrido";
                    }
                    if (Array.isArray(data.etiquetas)) {
                        document.getElementById("etiquetasInput").value = data.etiquetas.join(", ");
                    }

                    const attrContainer = document.getElementById("atributosVariablesContainer");
                    attrContainer.innerHTML = "";
                    if (data.atributos_especificos && typeof data.atributos_especificos === "object") {
                        Object.entries(data.atributos_especificos).forEach(([k, v]) => {
                            window.agregarFilaAtributo(k, typeof v === 'object' ? JSON.stringify(v) : String(v));
                        });
                    }

                    if (data.imagen) {
                        window.imagenData = data.imagen;
                        const previewImg = document.getElementById("previewImg");
                        const placeholder = document.getElementById("imgPlaceholder");
                        previewImg.src = data.imagen;
                        previewImg.classList.remove("hidden");
                        placeholder.classList.add("opacity-0");
                        const urlInput = document.getElementById("imgUrlInput");
                        if (urlInput && !data.imagen.startsWith("data:")) {
                            urlInput.value = data.imagen;
                        }
                    }

                    document.getElementById("form-label").innerText = "Modo Edición (MongoDB Atlas)";
                    document.getElementById("form-header").innerText = "Modificar Publicación";
                    document.getElementById("btn-submit-text").innerText = "Guardar Cambios en MongoDB";
                }
            } catch (error) { console.error(error); }
        }

        function recolectarAtributosVariables() {
            const rows = document.querySelectorAll('#atributosVariablesContainer .attr-row');
            const out = {};
            rows.forEach(r => {
                const k = r.querySelector('.attr-key')?.value.trim();
                const vRaw = r.querySelector('.attr-val')?.value.trim();
                if (k && vRaw !== undefined && vRaw !== '') {
                    if (/^\d+$/.test(vRaw)) out[k] = parseInt(vRaw, 10);
                    else if (/^\d+\.\d+$/.test(vRaw)) out[k] = parseFloat(vRaw);
                    else if (vRaw === 'true' || vRaw === 'false') out[k] = (vRaw === 'true');
                    else out[k] = vRaw;
                }
            });
            return out;
        }

        window.publicarAnuncio = async () => {
            if (!uidProveedor) return;

            const titulo = document.getElementById("titulo").value.trim();
            const tipo = document.getElementById("tipo").value;
            const tipoTrabajo = document.getElementById("tipoTrabajo").value.trim();
            const horario = document.getElementById("horario").value.trim();
            const precioVal = document.getElementById("precio").value;
            const descripcion = document.getElementById("descripcion").value.trim();
            const municipio = document.getElementById("coberturaMunicipio").value.trim() || "Tulancingo de Bravo";
            const modalidad = document.getElementById("coberturaModalidad").value || "hibrido";
            const etiquetasRaw = document.getElementById("etiquetasInput").value.trim();

            if (!titulo || titulo.length < 5 || !tipoTrabajo || !horario || !precioVal || !descripcion) {
                alert("Por favor, completa todos los campos obligatorios (el título debe tener al menos 5 caracteres).");
                return;
            }

            const precio = parseFloat(precioVal);
            if (isNaN(precio) || precio < 1) {
                alert("Por favor ingresa un precio válido mayor o igual a $1.00 MXN.");
                return;
            }

            let stock = 0;
            let disponible = true;

            if (tipo === "producto") {
                stock = parseInt(document.getElementById("stock").value, 10);
                if (isNaN(stock) || stock < 0) {
                    alert("El stock disponible para un producto debe ser un número entero mayor o igual a 0.");
                    return;
                }
                disponible = (stock > 0);
            } else {
                disponible = (document.getElementById("disponible").value === "true");
                stock = disponible ? 1 : 0;
            }

            const typedUrl = document.getElementById("imgUrlInput") ? document.getElementById("imgUrlInput").value.trim() : "";
            const finalImagen = window.imagenData || typedUrl || "service_placeholder.png";
            const etiquetas = etiquetasRaw
                ? etiquetasRaw.split(',').map(s => s.trim()).filter(Boolean)
                : [tipoTrabajo, tipo];
            const atributosEspecificos = recolectarAtributosVariables();

            try {
                const status = (tipo === "producto" && stock === 0) ? "out_of_stock" : (!disponible ? "out_of_stock" : "active");
                const data = {
                    titulo,
                    tipo,
                    categoria: tipoTrabajo,
                    tipoTrabajo,
                    stock,
                    disponible,
                    horario,
                    horario_atencion: horario,
                    precio,
                    descripcion,
                    imagen: finalImagen,
                    galeria_multimedia: [{ url: finalImagen, es_principal: true }],
                    uidProveedor,
                    uid_proveedor_legacy: uidProveedor,
                    id_proveedor_sql: mysqlProveedorId,
                    ubicacion_cobertura: {
                        municipio,
                        estado: "Hidalgo",
                        radio_cobertura_km: 35,
                        modalidad
                    },
                    etiquetas,
                    atributos_especificos: atributosEspecificos,
                    visitas: 0,
                    status,
                    estado: status,
                    fechaCreacion: new Date().toISOString()
                };

                if (editPubId) {
                    const existingRef = ref(database, `publicaciones/${editPubId}`);
                    const snap = await get(existingRef);
                    if (snap.exists()) {
                        const old = snap.val();
                        data.codigo_publicacion = old.codigo_publicacion || editPubId;
                        data.visitas = old.visitas || 0;
                        data.fechaCreacion = old.fechaCreacion || new Date().toISOString();
                        data.fechaUltimaModificacion = new Date().toISOString();
                    }
                    await set(existingRef, data);
                    alert("¡Publicación actualizada en MongoDB Atlas con éxito!");
                } else {
                    await push(ref(database, 'publicaciones'), data);
                    alert("¡Nueva publicación insertada en MongoDB Atlas con éxito!");
                }
                window.location.href = 'muro_publicaciones.php';
            } catch (error) {
                alert("Error al guardar en MongoDB: " + error.message);
            }
        };

        window.logout = async () => {
            await signOut(auth);
            window.location.href = 'inicio.php';
        };

        window.toggleSidebar = () => document.getElementById("sidebar").classList.toggle("translate-x-full");

        darkToggle?.addEventListener('change', () => {
            const isDark = darkToggle.checked;
            document.documentElement.classList.toggle('dark', isDark);
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        });
    </script>

    <script>
        document.addEventListener('click', (e) => {
            const sidebar = document.getElementById("sidebar");
            const bars = e.target.closest('.fa-bars');
            if (sidebar && !sidebar.contains(e.target) && !bars && !sidebar.classList.contains("translate-x-full")) {
                sidebar.classList.add("translate-x-full");
            }
        });

        document.getElementById("imgInput").addEventListener("change", e => {
            const file = e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = ev => {
                const rawSrc = ev.target.result;
                const imgObj = new Image();
                imgObj.onload = () => {
                    const maxDim = 900;
                    let w = imgObj.width || maxDim;
                    let h = imgObj.height || maxDim;
                    if (w > maxDim || h > maxDim) {
                        if (w >= h) { h = Math.round((h * maxDim) / w); w = maxDim; }
                        else { w = Math.round((w * maxDim) / h); h = maxDim; }
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(imgObj, 0, 0, w, h);
                    const compressed = canvas.toDataURL('image/jpeg', 0.82);
                    window.imagenData = compressed;
                    const previewImg = document.getElementById("previewImg");
                    const placeholder = document.getElementById("imgPlaceholder");
                    previewImg.src = compressed;
                    previewImg.classList.remove("hidden");
                    placeholder.classList.add("opacity-0");
                    const urlInput = document.getElementById("imgUrlInput");
                    if (urlInput) urlInput.value = "";
                };
                imgObj.onerror = () => {
                    window.imagenData = rawSrc;
                    const previewImg = document.getElementById("previewImg");
                    const placeholder = document.getElementById("imgPlaceholder");
                    previewImg.src = rawSrc;
                    previewImg.classList.remove("hidden");
                    placeholder.classList.add("opacity-0");
                };
                imgObj.src = rawSrc;
            };
            reader.readAsDataURL(file);
        });

        document.getElementById("imgUrlInput")?.addEventListener("input", (e) => {
            const url = e.target.value.trim();
            if (url) {
                window.imagenData = url;
                const previewImg = document.getElementById("previewImg");
                const placeholder = document.getElementById("imgPlaceholder");
                previewImg.src = url;
                previewImg.classList.remove("hidden");
                placeholder.classList.add("opacity-0");
            }
        });
    </script>
</body>

</html>
