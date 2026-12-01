<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proxy - Términos y Condiciones Proveedor</title>
    <!-- FontAwesome for icons -->
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <!-- Google Fonts -->
    <link rel="stylesheet" href="assets/vendor/fonts/montserrat.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        body {
            background-color: #F0F7FF;
            color: #1E3A8A;
        }

        .terms-container {
            max-width: 900px;
            margin: 140px auto 40px;
            padding: 40px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .terms-header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid var(--primary-blue);
            padding-bottom: 20px;
        }

        .terms-header h1 {
            color: var(--primary-blue);
            font-size: 28px;
            font-weight: 700;
        }

        .terms-content h2 {
            color: var(--dark-blue);
            font-size: 20px;
            margin-top: 30px;
            margin-bottom: 15px;
            border-left: 4px solid var(--primary-blue);
            padding-left: 15px;
        }

        .terms-content p {
            line-height: 1.6;
            margin-bottom: 15px;
            text-align: justify;
        }

        .terms-content ul {
            margin-left: 20px;
            margin-bottom: 15px;
        }

        .terms-content li {
            margin-bottom: 10px;
        }

        .back-btn-container {
            text-align: center;
            margin-top: 40px;
        }

        .btn-back {
            display: inline-block;
            padding: 12px 30px;
            background-color: var(--primary-blue);
            color: #fff;
            border-radius: 6px;
            font-weight: 600;
            transition: background 0.3s;
        }

        .btn-back:hover {
            background-color: var(--dark-blue);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .terms-container {
                margin-top: 120px;
                padding: 20px;
            }
        }
    </style>
</head>

<body>

    <!-- Top Header Navigation -->
    <header class="top-header">
        <div class="header-logo">
            <a href="inicio.php"><img src="logo_proxy_comp.svg" alt="Proxy Icon" class="logo-icon"></a>
        </div>
        <div class="header-actions">
            <a href="registro_proveedor.php" class="back-link" aria-label="Regresar al registro de proveedor" title="Regresar al registro"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a>
        </div>
    </header>

    <main class="terms-container">
        <div class="terms-header">
            <h1>TÉRMINOS Y CONDICIONES – PROVEEDORES PROXY</h1>
        </div>

        <div class="terms-content">
            <p><strong>Introducción</strong></p>
            <p>Bienvenido a Proxy. Al registrarte como proveedor, aceptas cumplir con los siguientes términos y condiciones. Estos términos regulan la relación entre Proxy y los profesionales que ofrecen sus servicios a través de nuestra plataforma.</p>

            <h2>1. El Contrato de Proveedor</h2>
            <p>Al crear una cuenta de proveedor en Proxy, aceptas suscribir un contrato vinculante. Eres responsable de la veracidad de la información proporcionada sobre tus servicios, experiencia y certificaciones.</p>

            <h2>2. Responsabilidades del Proveedor</h2>
            <p>Como proveedor, te comprometes a prestar tus servicios de manera profesional, puntual y respetuosa. Proxy actúa únicamente como intermediario entre clientes y proveedores, por lo que no se hace responsable de la ejecución técnica de los servicios prestados.</p>

            <h2 id="privacidad">3. Uso de Datos y Privacidad</h2>
            <p>Tus datos de contacto y profesionales serán visibles para los clientes interesados en tus servicios. Al utilizar Proxy, autorizas el tratamiento de tus datos personales conforme a nuestra Política de Privacidad.</p>

            <h2>4. Licencia de Contenido</h2>
            <p>Al publicar información sobre tus servicios, nos concedes una licencia para mostrar dicha información en la plataforma con fines promocionales y de operación del servicio.</p>

            <h2>5. Cancelación de Cuenta</h2>
            <p>Proxy se reserva el derecho de suspender o cancelar cuentas de proveedores que incumplan estos términos o reciban valoraciones negativas reiteradas que afecten la calidad del servicio.</p>
        </div>

        <div class="back-btn-container">
            <a href="registro_proveedor.php" class="btn-back">REGRESAR AL REGISTRO</a>
        </div>
    </main>

</body>

</html>
