<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proxy Marketplace | Encuentra tu producto o servicio ideal</title>

    <!-- Librerías locales con fallback -->
    <script src="assets/vendor/tailwindcss/tailwind.js"></script>
    <script>
        if (typeof tailwind !== 'undefined') {
            tailwind.config = {
                darkMode: 'class',
                theme: {
                    extend: {
                        colors: {
                            brand: {
                                blue: '#2563eb',
                                dark: '#1e3a8a',
                            }
                        },
                        backdropBlur: {
                            xs: '2px',
                        }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="assets/vendor/fonts/montserrat.css">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <!-- CDN Fallback en caso de contingencia -->
    <noscript>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    </noscript>

    <style>
        body {
            font-family: 'Montserrat', sans-serif;
            background-image: url("assets/img/fondo_inicio_test.svg");
            background-size: cover;
            background-attachment: fixed;
            background-position: center;
            position: relative;
            overflow-x: hidden;
        }

        /* Gradient Overlay for Readability & High Contrast */
        body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.78) 0%, rgba(30, 58, 138, 0.55) 100%);
            z-index: -1;
        }

        /* Glassmorphism Classes */
        .glass-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(12px) saturate(180%);
            -webkit-backdrop-filter: blur(12px) saturate(180%);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .glass-input {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: white;
            transition: all 0.3s ease;
        }

        .glass-input:focus {
            background: rgba(255, 255, 255, 0.18);
            border-color: rgba(255, 255, 255, 0.5);
            box-shadow: 0 0 20px rgba(37, 99, 235, 0.3);
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-up {
            animation: fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.1);
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.3);
        }
    </style>
</head>

<body class="min-h-screen text-white flex flex-col">

    <!-- HEADER ESTANDARIZADO -->
    <?php include 'header.html'; ?>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="flex-grow flex flex-col items-center justify-center px-6 py-12">
        
        <div class="w-full max-w-5xl text-center space-y-12">
            
            <!-- HERO TEXT -->
            <div class="animate-fade-up opacity-0">
                <h1 class="text-5xl md:text-7xl font-extrabold tracking-tight mb-6">
                    Tu puente al <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-cyan-300">Marketplace Perfecto</span>
                </h1>
                <p class="text-xl md:text-2xl font-light text-blue-100 max-w-3xl mx-auto">
                    Conectamos la demanda y oferta de productos y servicios con inventario en tiempo real, compras protegidas y pagos simulados.
                </p>
            </div>

            <!-- SEARCH AREA (Accesible con labels para screen readers) -->
            <div class="animate-fade-up opacity-0 delay-1">
                <form onsubmit="event.preventDefault(); buscar();" class="glass-card p-2 rounded-2xl md:rounded-full shadow-2xl flex flex-col md:flex-row items-stretch md:items-center gap-2 max-w-4xl mx-auto" role="search" aria-label="Búsqueda de productos y servicios">
                    
                    <div class="flex-grow flex items-center px-6 py-2">
                        <label for="busquedaInput" class="sr-only">¿Qué producto o servicio necesitas hoy?</label>
                        <i class="fas fa-search text-blue-400 mr-4 text-xl" aria-hidden="true"></i>
                        <input type="text" id="busquedaInput" name="q" placeholder="¿Qué producto o servicio necesitas hoy?" 
                            aria-label="Buscar producto o servicio"
                            class="bg-transparent border-none outline-none w-full text-lg placeholder-white/60 text-white focus:ring-2 focus:ring-blue-400/50 rounded-lg py-1 px-2">
                    </div>

                    <div class="hidden md:block w-px h-10 bg-white/20 mx-2" aria-hidden="true"></div>

                    <div class="flex items-center px-6 py-2 md:w-48">
                        <label for="precioInput" class="sr-only">Precio máximo en pesos</label>
                        <i class="fas fa-dollar-sign text-blue-400 mr-4 text-xl" aria-hidden="true"></i>
                        <input type="number" id="precioInput" name="p" min="0" placeholder="Precio máx." 
                            aria-label="Precio máximo en pesos"
                            class="bg-transparent border-none outline-none w-full text-lg placeholder-white/60 text-white focus:ring-2 focus:ring-blue-400/50 rounded-lg py-1 px-2">
                    </div>

                    <button type="submit" aria-label="Buscar en el catálogo de marketplace" class="bg-blue-600 hover:bg-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-400/60 text-white px-10 py-4 rounded-xl md:rounded-full font-bold text-lg transition-all active:scale-95 shadow-lg flex items-center justify-center gap-2">
                        <span>Buscar</span>
                        <i class="fas fa-arrow-right text-sm" aria-hidden="true"></i>
                    </button>
                </form>
            </div>

            <!-- CTA SECTION -->
            <div class="animate-fade-up opacity-0 delay-2 flex flex-col items-center">
                <div class="flex flex-wrap justify-center gap-6 mb-12">
                    <button type="button" onclick="irLogin()" aria-label="Comenzar ahora e iniciar sesión" class="group relative px-8 py-4 bg-white text-blue-900 font-bold rounded-xl overflow-hidden transition-all hover:scale-105 active:scale-95 shadow-xl focus:outline-none focus:ring-4 focus:ring-blue-300">
                        <span class="relative z-10">Comenzar ahora</span>
                        <div class="absolute inset-0 bg-gradient-to-r from-blue-50 to-white opacity-0 group-hover:opacity-100 transition-opacity" aria-hidden="true"></div>
                    </button>
                </div>

                <div class="space-y-4">
                    <p class="text-blue-100 font-medium">¿Aún no tienes cuenta?</p>
                    <nav class="flex items-center justify-center gap-8" aria-label="Opciones de registro">
                        <a href="registro_cliente.php" class="text-sm font-semibold hover:text-white transition-colors border-b border-white/20 hover:border-white pb-1 flex items-center gap-2 focus:outline-none focus:ring-2 focus:ring-white rounded px-2" aria-label="Registrarse como cliente comprador">
                            <i class="fas fa-user" aria-hidden="true"></i> Soy Cliente
                        </a>
                        <span class="text-white/30" aria-hidden="true">|</span>
                        <a href="registro_proveedor.php" class="text-sm font-semibold hover:text-white transition-colors border-b border-white/20 hover:border-white pb-1 flex items-center gap-2 focus:outline-none focus:ring-2 focus:ring-white rounded px-2" aria-label="Registrarse como proveedor de productos o servicios">
                            <i class="fas fa-briefcase" aria-hidden="true"></i> Soy Proveedor
                        </a>
                    </nav>
                </div>
            </div>

        </div>
    </main>

    <!-- FOOTER SIMPLE -->
    <footer class="py-10 text-center text-white/50 text-sm">
        <p>&copy; 2026 Proxy Inc. Todos los derechos reservados.</p>
    </footer>

    <script>
        function irLogin() {
            window.location.href = "login.php";
        }

        function buscar() {
            const query = document.getElementById('busquedaInput').value.trim();
            const price = document.getElementById('precioInput').value.trim();
            window.location.href = `muro_cliente.php?q=${encodeURIComponent(query)}&p=${encodeURIComponent(price)}`;
        }

        /* Sincronización de Tema */
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>

</body>

</html>
