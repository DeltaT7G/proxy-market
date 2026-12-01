<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proxy - Registro Proveedor</title>
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="assets/vendor/fonts/montserrat.css">
    <!-- Tailwind -->
    <script src="assets/vendor/tailwindcss/tailwind.js"></script>
    <link rel="stylesheet" href="styles.css">
</head>

<body class="reg-bg-solid min-h-screen">

    <!-- HEADER ESTANDARIZADO -->
    <?php include 'header.html'; ?>

    <main class="container mx-auto px-4 py-8">
        
        <div class="reg-card animate-fade-up">
            
            <!-- Welcome Header -->
            <div class="text-center mb-10">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-blue-50 text-blue-600 rounded-2xl mb-4">
                    <i class="fa-solid fa-user-gear text-3xl"></i>
                </div>
                <h1 class="reg-title text-3xl mb-2">Registro de Proveedor</h1>
                <p class="text-slate-500 font-medium">Ofrece tus servicios y llega a miles de clientes.</p>
            </div>

            <!-- Segmented Control (Tabs) -->
            <div class="segmented-control">
                <a href="registro_cliente.php" class="tab-link">Soy Cliente</a>
                <a href="registro_proveedor.php" class="tab-link active">Soy Proveedor</a>
            </div>

            <!-- Form -->
            <form id="registroForm">
                
                <!-- Section: Datos del Servicio -->
                <h2 class="form-section-title">
                    <i class="fa-solid fa-briefcase text-xs" aria-hidden="true"></i> Información del Servicio
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6">
                    <div class="input-wrapper md:col-span-2">
                        <label for="nombre" class="sr-only">Nombre del titular o empresa</label>
                        <input type="text" id="nombre" name="nombre" class="input-premium" placeholder="Nombre del titular o empresa" aria-label="Nombre del titular o empresa" required>
                        <i class="fa-solid fa-user-tie" aria-hidden="true"></i>
                    </div>

                    <div class="input-wrapper md:col-span-2">
                        <label for="servicio" class="sr-only">Servicio que ofreces</label>
                        <input type="text" id="servicio" name="servicio" class="input-premium" placeholder="¿Qué servicio ofreces? (ej: Plomería, Diseño, Carpintería)" aria-label="Servicio que ofreces" required>
                        <i class="fa-solid fa-toolbox" aria-hidden="true"></i>
                    </div>

                    <div class="input-wrapper md:col-span-2">
                        <label for="direccion" class="sr-only">Dirección del local o zona de servicio</label>
                        <input type="text" id="direccion" name="direccion" class="input-premium" placeholder="Dirección del local o zona de servicio" aria-label="Dirección del local o zona de servicio" required>
                        <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                    </div>

                    <div class="input-wrapper">
                        <div class="relative flex items-center">
                            <span class="absolute left-12 font-bold text-slate-400 border-r border-slate-200 pr-2 mr-2" aria-hidden="true">+52</span>
                            <label for="telefono" class="sr-only">Teléfono de contacto</label>
                            <input type="tel" id="telefono" name="telefono" class="input-premium !pl-24" placeholder="Teléfono de contacto" aria-label="Teléfono de contacto" required>
                            <i class="fa-solid fa-phone" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>

                <!-- Section: Seguridad -->
                <h2 class="form-section-title">
                    <i class="fa-solid fa-shield-halved text-xs" aria-hidden="true"></i> Cuenta y Seguridad
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6">
                    <div class="input-wrapper">
                        <label for="email" class="sr-only">Correo electrónico corporativo</label>
                        <input type="email" id="email" name="email" class="input-premium" placeholder="Correo electrónico corporativo" aria-label="Correo electrónico corporativo" required>
                        <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                    </div>

                    <div class="input-wrapper">
                        <label for="password" class="sr-only">Contraseña segura</label>
                        <input type="password" id="password" name="password" class="input-premium" placeholder="Contraseña segura" aria-label="Contraseña segura" required>
                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                    </div>
                </div>

                <!-- Footer Section -->
                <div class="mt-8">
                    <button type="submit" class="btn-register">
                        REGISTRARSE COMO PROVEEDOR <i class="fa-solid fa-arrow-right ml-2 text-sm opacity-50"></i>
                    </button>
                    
                    <label class="custom-checkbox">
                        <input type="checkbox" required>
                        <span>
                            He leído y acepto los <a href="Terms_proveedor.php" target="_blank" class="text-blue-600 font-bold hover:underline">Términos y Condiciones para Proveedores</a> y el <a href="Terms_proveedor.php#privacidad" target="_blank" class="text-blue-600 font-bold hover:underline">Aviso de Privacidad</a> de Proxy.
                        </span>
                    </label>
                </div>
            </form>
        </div>
    </main>

    <script type="module">
        import { auth } from './firebase-config.js';

        document.getElementById('registroForm').addEventListener('submit', async (e) => {
            e.preventDefault();

            const submitBtn = e.target.querySelector('button[type="submit"]');
            const originalBtnHtml = submitBtn.innerHTML;

            const nombre = document.getElementById('nombre').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const servicio = document.getElementById('servicio').value.trim();
            const direccion = document.getElementById('direccion').value.trim();
            const telefono = document.getElementById('telefono').value.trim();

            submitBtn.disabled = true;
            submitBtn.innerHTML = 'REGISTRANDO EN MYSQL... <i class="fa-solid fa-circle-notch fa-spin ml-2"></i>';

            try {
                // REGISTRO OFICIAL 100% EN BASE DE DATOS MYSQL (api/auth.php)
                const payload = {
                    action: 'register',
                    rol: 'proveedor',
                    nombre: nombre || servicio,
                    servicio: servicio,
                    domicilio: direccion,
                    telefono: telefono,
                    email: email,
                    password: password
                };

                const response = await fetch('api/auth.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Error al guardar el proveedor en la base de datos MySQL.');
                }

                auth.setCurrentUser(data.user);

                window.location.href = 'muro_publicaciones.php';
            } catch (error) {
                console.error("Error al registrar: ", error);
                alert('Error al registrar: ' + error.message);
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnHtml;
            }
        });
    </script>

    <style>
        .animate-fade-up {
            animation: fadeInUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>

</body>

</html>