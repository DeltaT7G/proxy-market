<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proxy | Iniciar Sesión</title>
    <!-- FontAwesome for icons -->
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <!-- Google Fonts -->
    <link rel="stylesheet" href="assets/vendor/fonts/montserrat.css">
    <!-- Tailwind -->
    <script src="assets/vendor/tailwindcss/tailwind.js"></script>
    <link rel="stylesheet" href="styles.css">
    <style>
        body {
            font-family: 'Montserrat', sans-serif;
            background-image: url("fondo_sesion.svg");
            background-size: cover;
            background-attachment: fixed;
            background-position: center;
            position: relative;
        }

        /* Dark Overlay for better contrast */
        body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.4);
            z-index: -1;
        }

        /* Glassmorphism Card */
        .glass-card-login {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px) saturate(160%);
            -webkit-backdrop-filter: blur(20px) saturate(160%);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 28px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        /* Adjusting input-premium for glass background */
        .input-premium-glass {
            background: rgba(255, 255, 255, 0.05) !important;
            border-color: rgba(255, 255, 255, 0.2) !important;
            color: white !important;
        }

        .input-premium-glass:focus {
            background: rgba(255, 255, 255, 0.1) !important;
            border-color: rgba(255, 255, 255, 0.5) !important;
            box-shadow: 0 0 0 4px rgba(255, 255, 255, 0.1) !important;
        }

        .input-premium-glass::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        .input-premium-glass + i {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        .input-premium-glass:focus + i {
            color: white !important;
        }

        .btn-login-premium {
            background: white;
            color: #1e3a8a;
            border: none;
            padding: 16px;
            border-radius: 12px;
            font-weight: 800;
            font-size: 16px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.2);
        }

        .btn-login-premium:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
            background: #f8fafc;
        }

        .btn-login-premium:active {
            transform: translateY(0);
        }

        .btn-login-premium:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        .animate-fade-up {
            animation: fadeInUp 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>

<body class="min-h-screen flex flex-col">

    <!-- HEADER ESTANDARIZADO -->
    <?php include 'header.html'; ?>

    <main class="flex-grow flex items-center justify-center px-4 py-12">
        <div class="w-full max-w-md glass-card-login p-8 md:p-10 animate-fade-up">
            
            <!-- Welcome Header -->
            <div class="text-center mb-10">
                <div class="inline-flex items-center justify-center w-20 h-20 bg-white/10 text-white rounded-3xl mb-6 shadow-xl backdrop-blur-md border border-white/20">
                    <i class="fa-solid fa-shield-cat text-4xl"></i>
                </div>
                <h1 class="text-4xl font-extrabold text-white tracking-tight mb-2">Bienvenido!</h1>
                <p class="text-blue-100/70 font-medium">Ingresa tus credenciales para continuar con Proxy.</p>
            </div>

            <!-- Form -->
            <form id="loginForm" class="space-y-6">
                
                <div class="input-wrapper">
                    <label for="email" class="sr-only">Correo electrónico</label>
                    <input type="email" id="email" name="email" class="input-premium input-premium-glass" placeholder="Correo electrónico" aria-label="Correo electrónico" required>
                    <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                </div>

                <div class="input-wrapper">
                    <label for="password" class="sr-only">Contraseña</label>
                    <input type="password" id="password" name="password" class="input-premium input-premium-glass" placeholder="Contraseña" aria-label="Contraseña" required>
                    <i class="fa-solid fa-lock" aria-hidden="true"></i>
                </div>

                <div class="flex items-center text-sm">
                    <label class="flex items-center gap-2 cursor-pointer text-blue-100/80 hover:text-white transition-colors">
                        <input type="checkbox" class="accent-white rounded border-none w-4 h-4">
                        <span>Recuérdame</span>
                    </label>
                </div>

                <button type="submit" id="submitBtn" class="btn-login-premium w-full flex items-center justify-center gap-3">
                    <span id="btnText">INICIAR SESIÓN</span>
                    <i id="btnIcon" class="fa-solid fa-arrow-right-to-bracket text-sm opacity-60"></i>
                </button>
            </form>

            <!-- Footer -->
            <div class="mt-8 pt-8 border-t border-white/10 text-center">
                <p class="text-blue-100/70 text-sm font-medium">
                    ¿Aún no tienes una cuenta? 
                    <a href="registro_cliente.php" class="text-white font-bold hover:underline ml-1">Regístrate ahora</a>
                </p>
            </div>
        </div>
    </main>

    <footer class="py-8 text-center text-white/30 text-xs">
        &copy; 2026 Proxy Inc. Todos los derechos reservados.
    </footer>

    <script type="module">
        import { auth } from './firebase-config.js';

        document.getElementById('loginForm').addEventListener('submit', async (e) => {
            e.preventDefault();

            const submitBtn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            const btnIcon = document.getElementById('btnIcon');
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;

            // Loading state
            submitBtn.disabled = true;
            btnText.innerText = "ACCEDIENDO...";
            btnIcon.className = "fa-solid fa-circle-notch fa-spin text-sm";

            try {
                // AUTENTICACIÓN OFICIAL 100% EN MYSQL (api/auth.php)
                const resp = await fetch('api/auth.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        action: 'login',
                        email: email,
                        password: password
                    })
                });

                const data = await resp.json();

                if (!resp.ok || !data.success || !data.user) {
                    throw new Error(data.message || 'Credenciales inválidas. Verifica tu correo y contraseña.');
                }

                const mysqlUser = data.user;
                auth.setCurrentUser(mysqlUser);

                // Redirección según rol registrado en MySQL
                const role = mysqlUser.rol || 'cliente';
                if (role === 'cliente') {
                    window.location.href = 'muro_cliente.php';
                } else if (role === 'proveedor') {
                    window.location.href = 'muro_publicaciones.php';
                } else {
                    window.location.href = 'inicio.php';
                }

            } catch (error) {
                console.error("Error al iniciar sesión: ", error);
                
                // Reset button
                submitBtn.disabled = false;
                btnText.innerText = "INICIAR SESIÓN";
                btnIcon.className = "fa-solid fa-arrow-right-to-bracket text-sm opacity-60";
                
                alert('Error al iniciar sesión: ' + error.message);
            }
        });
    </script>

</body>

</html>