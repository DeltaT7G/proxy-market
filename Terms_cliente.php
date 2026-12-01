<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proxy - Términos y Condiciones Cliente</title>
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
            <a href="registro_cliente.php" class="back-link" aria-label="Regresar al registro de cliente" title="Regresar al registro"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a>
        </div>
    </header>

    <main class="terms-container">
        <div class="terms-header">
            <h1>TÉRMINOS Y CONDICIONES – CLIENTES PROXY</h1>
        </div>

        <div class="terms-content">
            <p><strong>Introducción</strong></p>
            <p>Bienvenido a Proxy. Al utilizar nuestra aplicación, aceptas cumplir con los siguientes términos y condiciones. Tu uso de nuestros Servicios también está sujeto a nuestra Política de Privacidad, que describe cómo recopilamos, utilizamos y protegemos tu información personal.</p>

            <h2>1. El Contrato</h2>
            <p>Al crear una cuenta en Proxy o acceder a nuestros Servicios, aceptas suscribir un contrato vinculante desde el punto de vista jurídico con Proxy. Si no estás conforme con este contrato, no crees una cuenta y no accedas ni utilices nuestros Servicios. Puedes poner fin a este contrato en cualquier momento cerrando tu cuenta.</p>

            <h2>2. Tu Cuenta</h2>
            <p>Como titular de la cuenta, te comprometes a: (1) proteger tu cuenta utilizando una contraseña segura y manteniéndola confidencial; (2) no transferir ninguna parte de tu cuenta. Eres responsable de todo lo que suceda en tu cuenta a menos que la cierres o nos informes de un uso indebido.</p>

            <h2>3. Derechos y Limitaciones</h2>
            <p>Al publicar contenido e información en Proxy, nos concedes una licencia no exclusiva para utilizar, copiar, modificar y distribuir dicho contenido para la prestación de nuestros servicios. Esta licencia es transferible y libre de regalías.</p>

            <h2 id="privacidad">4. Aviso de Privacidad</h2>
            <p>Proxy se compromete a la transparencia sobre los datos que recopilamos. Recopilamos información necesaria para el registro (nombre, email, teléfono, etc.) y para mejorar la experiencia del usuario al conectar con proveedores de servicios.</p>

            <h2>5. Derechos ARCO</h2>
            <p>Tienes derecho a Acceder, Rectificar, Cancelar u Oponerte al tratamiento de tus datos personales. Para ejercer estos derechos, puedes ponerte en contacto con nosotros a través de los canales oficiales proporcionados en la aplicación.</p>
        </div>

        <div class="back-btn-container">
            <a href="registro_cliente.php" class="btn-back">REGRESAR AL REGISTRO</a>
        </div>
    </main>

</body>

</html>
