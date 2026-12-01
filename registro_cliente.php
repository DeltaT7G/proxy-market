<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proxy - Registro Cliente</title>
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
                    <i class="fa-solid fa-user-circle text-3xl"></i>
                </div>
                <h1 class="reg-title text-3xl mb-2">Crear Cuenta</h1>
                <p class="text-slate-500 font-medium">Únete a Proxy y encuentra el servicio perfecto para ti.</p>
            </div>

            <!-- Segmented Control (Tabs) -->
            <div class="segmented-control">
                <a href="registro_cliente.php" class="tab-link active">Soy Cliente</a>
                <a href="registro_proveedor.php" class="tab-link">Soy Proveedor</a>
            </div>

            <!-- Form -->
            <form id="registroForm">
                
                <!-- Section: Datos Personales -->
                <h2 class="form-section-title">
                    <i class="fa-solid fa-id-card text-xs" aria-hidden="true"></i> Datos Personales
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6">
                    <div class="input-wrapper">
                        <label for="nombre" class="sr-only">Nombre(s)</label>
                        <input type="text" id="nombre" name="nombre" class="input-premium" placeholder="Nombre(s)" aria-label="Nombre(s)" required>
                        <i class="fa-solid fa-user" aria-hidden="true"></i>
                    </div>

                    <div class="input-wrapper">
                        <label for="apellidop" class="sr-only">Apellido paterno</label>
                        <input type="text" id="apellidop" name="apellidop" class="input-premium" placeholder="Apellido paterno" aria-label="Apellido paterno" required>
                        <i class="fa-solid fa-address-book" aria-hidden="true"></i>
                    </div>

                    <div class="input-wrapper">
                        <label for="apellidom" class="sr-only">Apellido materno</label>
                        <input type="text" id="apellidom" name="apellidom" class="input-premium" placeholder="Apellido materno" aria-label="Apellido materno" required>
                        <i class="fa-solid fa-address-book" aria-hidden="true"></i>
                    </div>

                    <div class="input-wrapper">
                        <div class="relative flex items-center">
                            <span class="absolute left-12 font-bold text-slate-400 border-r border-slate-200 pr-2 mr-2" aria-hidden="true">+52</span>
                            <label for="telefono" class="sr-only">Número de celular</label>
                            <input type="tel" id="telefono" name="telefono" class="input-premium !pl-24" placeholder="Número de celular" aria-label="Número de celular" required>
                            <i class="fa-solid fa-phone" aria-hidden="true"></i>
                        </div>
                    </div>

                    <div class="input-wrapper md:col-span-2">
                        <label for="domicilio" class="sr-only">Domicilio completo</label>
                        <input type="text" id="domicilio" name="domicilio" class="input-premium" placeholder="Domicilio completo" aria-label="Domicilio completo" required>
                        <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                    </div>

                    <div class="input-wrapper">
                        <label for="sexo" class="sr-only">Sexo</label>
                        <select id="sexo" name="sexo" class="input-premium appearance-none bg-no-repeat" aria-label="Sexo" style="background-position: right 1rem center; background-image: url('data:image/svg+xml;charset=utf-8,%3Csvg xmlns=%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22 fill=%22none%22 viewBox=%220%200%2020%2020%22%3E%3Cpath stroke=%22%236b7280%22 stroke-linecap=%22round%22 stroke-linejoin=%22round%22 stroke-width=%221.5%22 d=%22m6%208%204%204%204-4%22%2F%3E%3C%2Fsvg%3E');" required>
                            <option value="" disabled selected>Selecciona tu sexo</option>
                            <option value="H">Hombre</option>
                            <option value="M">Mujer</option>
                            <option value="O">Otro</option>
                        </select>
                        <i class="fa-solid fa-venus-mars" aria-hidden="true"></i>
                    </div>
                </div>

                <!-- Section: Seguridad -->
                <h2 class="form-section-title">
                    <i class="fa-solid fa-shield-halved text-xs" aria-hidden="true"></i> Cuenta y Seguridad
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6">
                    <div class="input-wrapper">
                        <label for="email" class="sr-only">Correo electrónico</label>
                        <input type="email" id="email" name="email" class="input-premium" placeholder="Correo electrónico" aria-label="Correo electrónico" required>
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
                        FINALIZAR REGISTRO <i class="fa-solid fa-arrow-right ml-2 text-sm opacity-50"></i>
                    </button>
                    
                    <label class="custom-checkbox">
                        <input type="checkbox" required>
                        <span>
                            He leído y acepto los <a href="Terms_cliente.php" target="_blank" class="text-blue-600 font-bold hover:underline">Términos y Condiciones</a> y el <a href="Terms_cliente.php#privacidad" target="_blank" class="text-blue-600 font-bold hover:underline">Aviso de Privacidad</a> de Proxy.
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

            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const nombre = document.getElementById('nombre').value.trim();
            const apellidop = document.getElementById('apellidop').value.trim();
            const apellidom = document.getElementById('apellidom').value.trim();
            const telefono = document.getElementById('telefono').value.trim();
            const domicilio = document.getElementById('domicilio').value.trim();
            const sexo = document.getElementById('sexo').value;

            submitBtn.disabled = true;
            submitBtn.innerHTML = 'REGISTRANDO EN MYSQL... <i class="fa-solid fa-circle-notch fa-spin ml-2"></i>';

            try {
                // REGISTRO OFICIAL 100% EN BASE DE DATOS MYSQL (api/auth.php)
                const payload = {
                    action: 'register',
                    rol: 'cliente',
                    nombre: nombre,
                    apellidop: apellidop,
                    apellidom: apellidom,
                    telefono: telefono,
                    domicilio: domicilio,
                    sexo: sexo,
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
                    throw new Error(data.message || 'Error al guardar el usuario en la base de datos MySQL.');
                }

                auth.setCurrentUser(data.user);

                // Redirigir al muro del cliente tras registro exitoso en MySQL
                window.location.href = 'muro_cliente.php';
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