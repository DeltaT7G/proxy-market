# Documento de Análisis Técnico y Plan de Implementación Maestro
## Transformación de Proxy en Marketplace Híbrido de Productos y Servicios

- **Proyecto:** Proxy Marketplace
- **Ubicación:** `c:\xampp\htdocs\Proxy`
- **Fecha:** Noviembre 2026
- **Entorno de Ejecución:** Apache 2.4 / PHP 8.3.36 (XAMPP Windows) / MariaDB 10.11.16 / Firebase Realtime Database (v10.7.1)
- **Autor / Rol:** Technical Analyst & Master Planner (`worker_m1`)
- **Cumplimiento Normativo:** Requerimiento R1 y Criterios de Aceptación del Proyecto

---

## Índice General

1. [Diagnóstico Profundo de la Arquitectura Actual](#1-diagnóstico-profundo-de-la-arquitectura-actual)
   - 1.1 Arquitectura Preexistente y Paradigma de Ejecución
   - 1.2 Persistencia y Servicios en la Nube (Firebase RTDB, Auth y Ably)
   - 1.3 Análisis de Publicaciones y Carencias de Inventario
   - 1.4 Gestión de Usuarios, Sesiones y Seguridad
   - 1.5 Ausencia de Flujos Comerciales y Pruebas Automatizadas
2. [Justificación Técnica del Diseño Híbrido](#2-justificación-técnica-del-diseño-híbrido)
   - 2.1 Principio de Responsabilidad Única de Persistencia (NoSQL vs. RDBMS)
   - 2.2 Firebase RTDB para Publicaciones, Catálogo e Inventario Reactivo
   - 2.3 MySQL (MariaDB) para Usuarios, Transacciones y Tickets de Compra
   - 2.4 Consistencia Transaccional y Estrategia de Compensación
3. [Especificación Técnica Detallada de Componentes (R2 a R6)](#3-especificación-técnica-detallada-de-componentes-r2-a-r6)
   - 3.1 Requerimiento R2: Publicaciones de Productos/Servicios e Inventario en Firebase
   - 3.2 Requerimiento R3: Base de Datos MySQL para Usuarios y Tickets de Compra
   - 3.3 Requerimiento R4: Carrito de Compras Reactivo
   - 3.4 Requerimiento R5: Pasarela de Pagos Simulada y Orquestación Atómica
   - 3.5 Requerimiento R6: Suite de Pruebas y Verificación Automatizada
4. [Plan de Trabajo por Etapas / Hitos de Implementación](#4-plan-de-trabajo-por-etapas--hitos-de-implementación)
   - 4.1 Definición de Hitos (Milestones M1 a M6)
   - 4.2 Matriz de Dependencias entre Tareas
   - 4.3 Matriz de Riesgos Técnicos y Estrategias de Mitigación
5. [Criterios de Aceptación y Auditoría Forense](#5-criterios-de-aceptación-y-auditoría-forense)

---

## 1. Diagnóstico Profundo de la Arquitectura Actual

### 1.1 Arquitectura Preexistente y Paradigma de Ejecución

La aplicación web **Proxy** se concibió originalmente como una plataforma orientada a la contratación y solicitud de servicios profesionales y técnicos. El relevamiento exhaustivo del repositorio revela un desacoplamiento drástico entre el frontend y el backend tradicional:

1. **Uso de PHP como Cascarón Estático:** A pesar de que los archivos principales poseen la extensión `.php` (`inicio.php`, `login.php`, `muro_cliente.php`, `vistapublicacion.php`, `Historial.php`, etc.), su única funcionalidad en el lado del servidor consistía en incluir la cabecera visual común mediante `<?php include 'header.html'; ?>`. No existía lógica de negocio, manipulación de variables de servidor, ni procesamiento de formularios en PHP.
2. **Ausencia de Sesiones de Servidor (`$_SESSION`):** La aplicación no ejecutaba `session_start()` ni gestionaba cookies de sesión seguras (como `PHPSESSID` con directivas `HttpOnly` o `SameSite`).
3. **Seguridad Front-End Exclusiva:** La restricción de acceso a páginas protegidas (por ejemplo, `perfil_cliente.php` o `muro_publicaciones.php`) se realizaba puramente en el navegador del cliente mediante la función de Firebase `onAuthStateChanged()`. Si el observador detectaba la ausencia de un usuario autenticado, ejecutaba `window.location.href = 'login.php'`. Esta estrategia presenta una grave vulnerabilidad: cualquier usuario con herramientas de inspección o con JavaScript deshabilitado puede visualizar la estructura HTML y datos residuales del DOM.

### 1.2 Persistencia y Servicios en la Nube (Firebase RTDB, Auth y Ably)

El subsistema de persistencia original depende exclusivamente de servicios en la nube configurados en `firebase-config.js` (Firebase JavaScript SDK v10.7.1 modular):

- **Firebase Realtime Database (RTDB):** Utiliza la instancia `https://proxy-8f384-default-rtdb.firebaseio.com`. En ella se almacenan las ramas:
  - `/publicaciones`: Datos de anuncios publicados.
  - `/users`: Perfiles de clientes y proveedores.
  - `/solicitudes`: Peticiones de contacto para servicios entre clientes y proveedores.
  - `/favorites`: Marcadores de publicaciones favoritas.
  - `/historial`: Registro cronológico de solicitudes aceptadas.
  - `/ratings` y `/calificaciones`: Puntuaciones y reseñas con estrellas.
  - `/notificaciones`: Avisos en tiempo real para la campana de notificaciones.
- **Firebase Authentication:** Utiliza el dominio `proxy-8f384.firebaseapp.com` para la creación y autenticación de cuentas vía correo electrónico y contraseña (`createUserWithEmailAndPassword`, `signInWithEmailAndPassword`).
- **Ably Realtime Messaging:** Se integra como servicio de mensajería instantánea para canales de chat (`chat_{pubId}_{uidCliente}`) con respaldo complementario en `/chats/` de RTDB.
- **Servicios Inactivos:** Firebase Storage (`proxy-8f384.firebasestorage.app`) y Cloud Firestore están configurados o referenciados teóricamente, pero **no se encuentran inicializados ni en uso**. El tratamiento de imágenes se realizaba mediante URLs fijas externas (Unsplash) o placeholders locales estáticos (`service_placeholder.png`).

### 1.3 Análisis de Publicaciones y Carencias de Inventario

El análisis de la rama `/publicaciones/{pubId}` en la base de datos RTDB existente evidencia las siguientes características y limitaciones estructurales:

| Campo Actual | Tipo | Propósito Original | Diagnóstico de Deficiencia para Marketplace |
|---|---|---|---|
| `titulo` | String | Nombre del anuncio | Correcto para ambos tipos. |
| `tipoTrabajo` | String | Categoría / Rubro | Ingresado como texto libre; no categoriza formalmente productos vs servicios. |
| `horario` | String | Ventana de atención | Válido para servicios presenciales, pero carece de sentido para artículos físicos que requieren plazos de envío/entrega. |
| `precio` | Number | Tarifa base del servicio | Correcto, pero no permite calcular subtotales ni inventario multi-unidad. |
| `descripcion` | String | Detalle de la oferta | Adecuado. |
| `uidProveedor` | String | UID del vendedor | Correcto para atribución de la publicación. |
| `visitas` | Integer | Contador de aperturas | Métrica de engagement. |
| `status` | String | Estado (`active` / `deleted`) | Solo implementa borrado lógico; no contempla estados de stock (`out_of_stock`, `disponible`, `agotado`). |
| **`tipo`** | *Inexistente* | *No existe* | **BRECHA CRÍTICA:** No existe distinción entre si el ítem es un producto físico o un servicio profesional intangible. |
| **`stock`** | *Inexistente* | *No existe* | **BRECHA CRÍTICA:** No hay campo numérico para cuantificar existencias ni control de límites al comprar. |
| **`disponible`** | *Inexistente* | *No existe* | **BRECHA CRÍTICA:** No hay flag booleano de operatividad para servicios profesionales. |

Adicionalmente, en `llenarpublicacion.php`, el selector de archivos multimedia realizaba una lectura base64 exclusivamente para previsualización local, omitiendo el guardado de la imagen en la carga útil enviada a Firebase.

### 1.4 Gestión de Usuarios, Sesiones y Seguridad

Los datos de usuario se bifurcaban en Firebase: la identidad y credenciales en Firebase Auth, y la información de perfil en Firebase RTDB `/users/{uid}`. No existía ninguna tabla relacional ni base de datos local asociada:
- Los clientes poseían atributos: `nombre`, `apellidop`, `apellidom`, `telefono`, `domicilio`, `sexo`, `userType: 'cliente'`.
- Los proveedores poseían: `servicio`, `direccion`, `telefono`, `userType: 'proveedor'`, `ratingStats`.
- **Inexistencia de hash de contraseña en el servidor local:** Toda la validación criptográfica ocurría en los servidores de Google Firebase, dejando al entorno XAMPP sin registros de usuarios ni capacidad de aplicar llaves foráneas sobre compras efectuadas.

### 1.5 Ausencia de Flujos Comerciales y Pruebas Automatizadas

1. **Cero Funcionalidad de Carrito (R4):** La interfaz solo permitía "Solicitar Servicio", acción que abría un canal de chat. No existía almacenamiento local ni de sesión para agrupar múltiples ítems, modificar cantidades, calcular subtotales o totalizar una orden.
2. **Cero Pasarela de Pago (R5):** No existía interfaz de checkout, validación de tarjetas simuladas, descuento de existencias ni confirmación transaccional.
3. **Cero Tickets de Compra (R3):** No existía persistencia de comprobantes u órdenes con desglose de ítems, montos unitarios, impuestos, fecha y comprador.
4. **Cero Pruebas Automatizadas (R6):** El proyecto carecía por completo de suites de pruebas (`tests/`), impidiendo la validación continua y verificación de regresiones.

---

## 2. Justificación Técnica del Diseño Híbrido

### 2.1 Principio de Responsabilidad Única de Persistencia (NoSQL vs. RDBMS)

Para transformar la aplicación en un marketplace robusto y escalable sin descartar la inversión de código y los componentes de tiempo real preexistentes (como el chat Ably y los listeners de notificaciones), se adopta formalmente una **Arquitectura Híbrida de Persistencia**:

```
                       ┌────────────────────────────────────────────────────────┐
                       │                   PROXY MARKETPLACE                    │
                       └────────────────────────────────────────────────────────┘
                                                    │
                 ┌──────────────────────────────────┴──────────────────────────────────┐
                 ▼                                                                     ▼
    ┌─────────────────────────┐                                           ┌─────────────────────────┐
    │   FIREBASE RTDB (NoSQL)  │                                           │  MYSQL / MARIADB (RDBMS) │
    └─────────────────────────┘                                           └─────────────────────────┘
    │                                                                     │
    ├─ Publicaciones dinámicas (Catálogo)                                 ├─ Usuarios y Perfiles (ACID)
    ├─ Clasificación Producto vs Servicio                                 ├─ Contraseñas Hacheadas (BCrypt)
    ├─ Inventario (Stock cuantitativo)                                    ├─ Sesiones de Servidor PHP
    ├─ Disponibilidad de Servicios                                        ├─ Tickets de Compra (Órdenes)
    ├─ Visitas, Calificaciones, Solicitudes                               ├─ Desglose de Ítems (ticket_items)
    └─ Listeners reactivos WebSocket (0ms)                                └─ Integridad Referencial Estricta
```

### 2.2 Firebase RTDB para Publicaciones, Catálogo e Inventario Reactivo

**Justificación Técnica:**
1. **Baja Latencia y Notificación Inmediata:** Firebase Realtime Database opera sobre conexiones WebSocket continuas. Los clientes navegando el catálogo (`muro_cliente.php` o `vistapublicacion.php`) reciben actualizaciones inmediatas del stock sin necesidad de realizar polling manual HTTP.
2. **Preservación del Ecosistema Preexistente:** La arquitectura actual de búsqueda en cliente, visualización de publicaciones, registro de visitas y calificación de proveedores ya interactúa fluidamente con las APIs de Firebase RTDB.
3. **Capacidad de Descuento Atómico:** Mediante el protocolo REST (usado desde el backend PHP) y la función modular `runTransaction` del SDK cliente, Firebase RTDB garantiza la atomicidad de las operaciones de modificación de stock.

### 2.3 MySQL (MariaDB) para Usuarios, Transacciones y Tickets de Compra

**Justificación Técnica:**
1. **Garantía Transaccional ACID:** El registro de compras, facturación y tickets exige atomicidad, consistencia, aislamiento y durabilidad. Una compra no puede registrarse a medias: el encabezado del ticket (`tickets`) y cada una de sus líneas (`ticket_items`) deben consolidarse en una sola transacción atómica (`BEGIN ... COMMIT`) protegida contra fallos.
2. **Integridad Referencial Estricta:** La base relacional impide la existencia de tickets huérfanos mediante restricciones de clave foránea (`FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE` y `FOREIGN KEY (ticket_id) REFERENCES tickets(ticket_id) ON DELETE CASCADE`).
3. **Seguridad y Control de Sesión:** Almacenar usuarios en MySQL permite ejecutar `password_hash()` con algoritmos robustos (BCrypt), autenticar mediante sesiones nativas de PHP en el servidor, e implementar control de acceso por roles (`cliente`, `proveedor`, `admin`) inmune a manipulaciones en el navegador.

### 2.4 Consistencia Transaccional y Estrategia de Compensación

La orquestación de una compra que involucra dos motores de persistencia heterogéneos (Firebase NoSQL remoto + MySQL local) implementa el patrón de **Transacción Compensatoria (Saga Liviana)**:

```
[Paso 1: Verificación] ──> Verificar existencia y stock en Firebase RTDB vía REST.
[Paso 2: Pasarela]     ──> Validar reglas de tarjeta simulada (Luhn, CVV, fondos).
[Paso 3: Descuento FB] ──> Enviar PATCH a Firebase deduciendo el stock: new_stock = stock - qty.
[Paso 4: MySQL Trans]  ──> Iniciar PDO transaction; INSERT tickets; INSERT ticket_items; COMMIT.
                             │
                             ├─ Si MySQL falla: Ejecutar ROLLBACK en MySQL y emitir PATCH
                             │  compensatorio a Firebase restituyendo el stock descontado.
                             ▼
[Paso 5: Finalización] ──> Retornar éxito HTTP 200 con Folio; vaciar carrito en cliente.
```

Esta secuencia garantiza que ante cualquier excepción durante la inserción en la base de datos local, el inventario en la nube no sufra pérdidas ni inconsistencias.

---

## 3. Especificación Técnica Detallada de Componentes (R2 a R6)

### 3.1 Requerimiento R2: Publicaciones de Productos/Servicios e Inventario en Firebase

#### A. Modelo de Datos Ampliado para `/publicaciones/{pubId}`
Cada nodo de publicación admitirá dos tipologías claramente diferenciadas:

**Ejemplo de Publicación de Tipo Producto:**
```json
{
  "titulo": "Compresor de Aire Portátil 12V 150 PSI",
  "tipo": "producto",
  "stock": 12,
  "disponible": true,
  "precio": 899.50,
  "tipoTrabajo": "Automotriz y Herramientas",
  "descripcion": "Compresor digital para inflado rápido de neumáticos con luz LED de emergencia.",
  "horario": "Entrega inmediata / Envío 24 hrs",
  "imagen": "service_placeholder.png",
  "uidProveedor": "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
  "status": "active",
  "visitas": 45,
  "fechaCreacion": "2026-11-03T10:00:00.000Z"
}
```

**Ejemplo de Publicación de Tipo Servicio:**
```json
{
  "titulo": "Servicio de Afinación Mayor y Diagnóstico por Escáner",
  "tipo": "servicio",
  "stock": 1,
  "disponible": true,
  "precio": 1250.00,
  "tipoTrabajo": "Mecánica Automotriz",
  "descripcion": "Cambio de bujías, filtros, aceite sintético y escaneo computarizado.",
  "horario": "Lunes a Viernes 08:00 - 17:00",
  "imagen": "service_placeholder.png",
  "uidProveedor": "v2zVoh3wxwQyYb5Kbs27oVmb8L12",
  "status": "active",
  "visitas": 112,
  "fechaCreacion": "2026-11-03T10:00:00.000Z"
}
```

#### B. Reglas de Validación de Negocio
1. **Regla de Producto:** El campo `stock` es obligatorio, de tipo numérico entero mayor o igual a cero (`stock >= 0`). Si `stock === 0`, el estado comercial se marca como **"Agotado"** y se inhabilitan las opciones de compra y adición al carrito.
2. **Regla de Servicio:** El campo `disponible` es un booleano (`true` o `false`). No se descuentan unidades cuantitativas infinitas, pero si `disponible === false`, el servicio no podrá contratarse ni añadirse al carrito.
3. **Compatibilidad hacia Atrás (Backward Compatibility):** En publicaciones creadas con anterioridad sin estos atributos, el sistema aplicará los valores predeterminados seguros:
   $$\text{tipo} = \text{pub.tipo} \parallel \text{'servicio'}$$
   $$\text{disponible} = (\text{pub.disponible} \neq \text{undefined}) \ ? \ \text{pub.disponible} : \text{true}$$
   $$\text{stock} = (\text{pub.stock} \neq \text{undefined}) \ ? \ \text{pub.stock} : (\text{tipo} === \text{'producto'} \ ? \ 0 : 1)$$

#### C. Modificaciones en Interfaz de Usuario
- **`llenarpublicacion.php`:**
  - Inclusión de selector de tipo: `<select id="tipoPublicacion"><option value="producto">Producto Físico</option><option value="servicio">Servicio Profesional</option></select>`.
  - Campo condicional dinámico para ingresar `Stock Inicial` (visible para productos) o selector de `Disponibilidad Inmediata` (visible para servicios).
  - Persistencia efectiva de la imagen (Data URL base64 o ruta local).
- **`vistapublicacion.php`:**
  - Badges visuales identificando el tipo (`PRODUCTO` en azul, `SERVICIO` en púrpura).
  - Indicador numérico de existencias (`Stock disponible: X unidades` o badge rojo `Agotado`).
  - Selector de cantidad (mínimo 1, máximo `stock`).
  - Botones "Agregar al Carrito" y "Comprar Ahora" conectados con las validaciones de existencias.
- **`muro_cliente.php` y `muro_publicaciones.php`:**
  - Filtro por tipo de publicación (Todos / Productos / Servicios).
  - Visualización del nivel de stock en la tarjeta del catálogo y botón de compra rápida.

---

### 3.2 Requerimiento R3: Base de Datos MySQL para Usuarios y Tickets de Compra

#### A. Entorno y Especificaciones Técnicas
- **Motor:** MariaDB 10.11.16 / MySQL 8.0+
- **Host / Puerto:** `127.0.0.1:3306`
- **Juego de Caracteres y Collation:** `utf8mb4` / `utf8mb4_unicode_ci` (compatibilidad total con acentos, caracteres especiales y emojis).
- **Base de Datos:** `proxy_marketplace`
- **Manejador PHP:** Módulo PDO (`PDO_MYSQL`) con manejo estricto de excepciones (`PDO::ERRMODE_EXCEPTION`).

#### B. Esquema DDL Idempotente (`schema.sql`)
A continuación se presenta el DDL completo que debe crearse en `c:\xampp\htdocs\Proxy\schema.sql`:

```sql
-- =============================================================================
-- PROXY MARKETPLACE - ESQUEMA DE BASE DE DATOS LOCAL MYSQL
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `proxy_marketplace`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `proxy_marketplace`;

-- 1. TABLA DE USUARIOS (users)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(191) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `nombre` VARCHAR(150) NOT NULL,
  `apellidop` VARCHAR(100) DEFAULT NULL,
  `apellidom` VARCHAR(100) DEFAULT NULL,
  `telefono` VARCHAR(50) DEFAULT NULL,
  `domicilio` TEXT DEFAULT NULL,
  `sexo` ENUM('H', 'M', 'O') DEFAULT NULL,
  `servicio` VARCHAR(255) DEFAULT NULL,
  `rol` ENUM('cliente', 'proveedor', 'admin') NOT NULL DEFAULT 'cliente',
  `firebase_uid` VARCHAR(128) DEFAULT NULL UNIQUE,
  `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_rol` (`rol`),
  INDEX `idx_users_firebase_uid` (`firebase_uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. TABLA DE TICKETS DE COMPRA / ÓRDENES (tickets)
CREATE TABLE IF NOT EXISTS `tickets` (
  `ticket_id` INT AUTO_INCREMENT PRIMARY KEY,
  `folio` VARCHAR(50) NOT NULL UNIQUE,
  `user_id` INT NOT NULL,
  `comprador_nombre` VARCHAR(150) NOT NULL,
  `comprador_email` VARCHAR(191) NOT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `impuestos` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `moneda` VARCHAR(10) NOT NULL DEFAULT 'MXN',
  `estado_pago` ENUM('aprobado', 'completado', 'pendiente', 'rechazado') NOT NULL DEFAULT 'completado',
  `metodo_pago` VARCHAR(50) NOT NULL DEFAULT 'tarjeta_simulada',
  `tarjeta_ultimos4` VARCHAR(4) DEFAULT NULL,
  `auth_code` VARCHAR(50) DEFAULT NULL,
  `transaccion_id` VARCHAR(100) DEFAULT NULL,
  `fecha` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_tickets_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX `idx_tickets_fecha` (`fecha`),
  INDEX `idx_tickets_estado` (`estado_pago`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. TABLA DE DETALLE DE ÍTEMS DE COMPRA (ticket_items)
CREATE TABLE IF NOT EXISTS `ticket_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ticket_id` INT NOT NULL,
  `item_id_firebase` VARCHAR(128) NOT NULL,
  `item_title` VARCHAR(255) NOT NULL,
  `item_type` ENUM('producto', 'servicio') NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_items_ticket`
    FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`ticket_id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX `idx_items_firebase` (`item_id_firebase`),
  INDEX `idx_items_type` (`item_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- DATOS SEMILLA PARA PRUEBAS Y DEMOSTRACIÓN
-- =============================================================================
-- Contraseña de prueba para ambos usuarios: 'Password123!' (BCrypt)
INSERT INTO `users` (`id`, `email`, `password_hash`, `nombre`, `apellidop`, `apellidom`, `telefono`, `domicilio`, `sexo`, `servicio`, `rol`, `firebase_uid`, `fecha_registro`)
VALUES
(1, 'cliente.demo@proxy.test', '$2y$10$wT8Kz54bZ4z3m0Z6Qx6CGeAknVfZgI4qj2H1mO0mGzI4mG6o3eGqy', 'Carlos', 'Gómez', 'Martínez', '3312345678', 'Av. Juárez 450, Guadalajara', 'H', NULL, 'cliente', 'fb_demo_cliente_001', NOW()),
(2, 'proveedor.demo@proxy.test', '$2y$10$wT8Kz54bZ4z3m0Z6Qx6CGeAknVfZgI4qj2H1mO0mGzI4mG6o3eGqy', 'Ana Sofía', 'López', 'Ramos', '3398765432', 'Calle Hidalgo 120, Zapopan', 'M', 'Carpintería Fina', 'proveedor', 'fb_demo_proveedor_002', NOW())
ON DUPLICATE KEY UPDATE `email` = `email`;

INSERT INTO `tickets` (`ticket_id`, `folio`, `user_id`, `comprador_nombre`, `comprador_email`, `subtotal`, `impuestos`, `total`, `moneda`, `estado_pago`, `metodo_pago`, `tarjeta_ultimos4`, `auth_code`, `transaccion_id`, `fecha`)
VALUES
(1001, 'PRX-TKT-20261103-0001', 1, 'Carlos Gómez Martínez', 'cliente.demo@proxy.test', 1399.00, 0.00, 1399.00, 'MXN', 'completado', 'tarjeta_simulada', '9010', 'AUTH-849201', 'SIM-TXN-984321', NOW())
ON DUPLICATE KEY UPDATE `folio` = `folio`;

INSERT INTO `ticket_items` (`id`, `ticket_id`, `item_id_firebase`, `item_title`, `item_type`, `unit_price`, `quantity`, `subtotal`, `created_at`)
VALUES
(1, 1001, 'prod_demo_herramienta_01', 'Kit Taladro Percutor 20V', 'producto', 899.00, 1, 899.00, NOW()),
(2, 1001, 'serv_demo_instalacion_02', 'Servicio de Armado de Muebles', 'servicio', 500.00, 1, 500.00, NOW())
ON DUPLICATE KEY UPDATE `id` = `id`;
```

#### C. Módulo Centralizado de Conexión PDO (`db.php`)
Ubicado en la raíz del proyecto, implementa el patrón Singleton/Factory asegurando configuración flexible mediante variables de entorno con fallbacks para XAMPP:

```php
<?php
// db.php - Conector Centralizado PDO para Proxy Marketplace
class Database {
    private static ?PDO $instance = null;

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $host = getenv('DB_HOST') ?: '127.0.0.1';
            $port = getenv('DB_PORT') ?: '3306';
            $dbname = getenv('DB_NAME') ?: 'proxy_marketplace';
            $user = getenv('DB_USER') ?: 'root';
            $pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

            $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, $user, $pass, $options);
            } catch (PDOException $e) {
                throw new Exception("Error de conexión a la base de datos MySQL: " . $e->getMessage());
            }
        }
        return self::$instance;
    }
}
```

---

### 3.3 Requerimiento R4: Carrito de Compras Reactivo

#### A. Arquitectura de Estado Híbrido
- **Almacenamiento en Cliente (`localStorage`):** Clave `'proxy_cart'`. Proporciona reactividad instantánea (latencia 0 ms), sobrevive a recargas de página y cambios de pestaña, y permite añadir ítems antes del inicio de sesión.
- **Validación Autoritativa en Servidor:** Al acceder al checkout y antes de procesar el pago, el backend PHP no confía en los precios ni existencias provistos por el navegador; consulta directamente el nodo Firebase RTDB para cada ítem.

#### B. Estructura del Carrito
```json
[
  {
    "id": "-OoTaWWlIZtmQbeuaBCg",
    "titulo": "Taladro Inalámbrico 20V",
    "tipo": "producto",
    "precio": 899.50,
    "cantidad": 2,
    "stock": 10,
    "imagen": "service_placeholder.png",
    "uidProveedor": "TeuIDvAjRaWHNCWfEzqVu8QssaZ2"
  },
  {
    "id": "-OoTbXXlJAmkQceuaFDh",
    "titulo": "Mantenimiento Eléctrico",
    "tipo": "servicio",
    "precio": 450.00,
    "cantidad": 1,
    "stock": 1,
    "imagen": "service_placeholder.png",
    "uidProveedor": "v2zVoh3wxwQyYb5Kbs27oVmb8L12"
  }
]
```

#### C. Especificación del Módulo Gestor (`cart.js`)
El archivo `cart.js` expone las siguientes funciones modulares:
- `getCart()`: Retorna el array deserializado del carrito.
- `addToCart(item, requestedQty = 1)`:
  - Valida que `requestedQty > 0`.
  - Si el ítem ya existe en el carrito:
    - Para productos: verifica que `(cantidadActual + requestedQty) <= item.stock`. Si excede, fija la cantidad en el stock máximo disponible y notifica al usuario con un Toast de advertencia.
    - Para servicios: mantiene la cantidad fija en 1.
  - Guarda en `localStorage` y actualiza el contador del badge.
- `updateQuantity(itemId, newQty)`: Ajusta la cantidad asegurando los límites `1 <= newQty <= item.stock`.
- `removeFromCart(itemId)`: Elimina el ítem y recalcula los totales de la orden.
- `clearCart()`: Remueve `'proxy_cart'` de `localStorage` y oculta el badge.
- `getCartTotals()`: Calcula dinámicamente $\text{subtotal} = \sum (\text{precio} \times \text{cantidad})$, total a pagar y número total de piezas.
- `updateCartBadge()`: Actualiza visualmente el badge `#cartBadge` en la barra de navegación de `header.html`.

#### D. Pantalla Dedicada `carrito.php`
- Componentes:
  - Tabla / tarjetas reactivas de ítems con imagen, título, badge de tipo (`PRODUCTO`/`SERVICIO`), precio unitario y subtotal.
  - Steppers de cantidad dinámicos `[-] [cantidad] [+]` que impiden sobrepasar el stock.
  - Botón de remoción individual con confirmación no intrusiva.
  - Tarjeta de Resumen con desglose de Subtotal, Envío/Gestión ($0.00) y Total Final a Pagar.
  - Botón de acción principal: "Proceder al Pago" (dirige a `checkout.php`).
  - Alerta reactiva si algún ítem se agotó mientras estaba en el carrito.

---

### 3.4 Requerimiento R5: Pasarela de Pagos Simulada y Orquestación Atómica

#### A. Reglas de Validación de la Pasarela Simulada
La pasarela opera de forma totalmente aislada sin interactuar con bancos ni APIs de cobro monetario real (cumplimiento estricto del Integrity Mode).

1. **Validaciones de Formato:**
   - Número de tarjeta: Exactamente 16 dígitos numéricos (aplica algoritmo de comprobación o máscara bancaria estándar).
   - Fecha de vencimiento: Mes válido (01-12) y año igual o posterior al actual.
   - Código CVV: Exactamente 3 dígitos (4 para Amex).
   - Nombre del titular: Mínimo 4 caracteres alfabéticos.
2. **Matriz de Escenarios Simulados:**
   | Escenario | Condición de Activación | Respuesta del Gateway | Efecto en Inventario / BD |
   |---|---|---|---|
   | **Pago Aprobado (Éxito)** | Tarjeta válida que **no** termine en `9999` ni tenga CVV `000` (Ej. `4000 1234 5678 9010`, CVV `123`, Exp `12/28`) | `status: "approved"`, `auth_code: "AUTH-XXXXXX"` | Stock descontado en Firebase; ticket persistido en MySQL; carrito vaciado. |
   | **Fondos Insuficientes (Rechazo)** | Tarjeta terminada en `9999` (Ej. `4000 0000 0000 9999`) | `status: "declined"`, error: "Fondos insuficientes en la cuenta simulada." | **Cero** descuento de stock; **Cero** tickets creados; carrito permanece intacto. |
   | **CVV Inválido (Rechazo)** | CVV igual a `000` | `status: "declined"`, error: "Código de seguridad (CVV) incorrecto." | Ninguna afectación a persistencia. |
   | **Tarjeta Vencida (Rechazo)** | Fecha de vencimiento anterior a la actual (Ej. `01/22`) | `status: "declined"`, error: "La tarjeta ingresada está vencida." | Ninguna afectación a persistencia. |
   | **Quiebre de Stock (Concurrencia)** | La cantidad de algún producto supera el stock real en Firebase al momento del cobro | `status: "error"`, error: "El producto '[Título]' ya no cuenta con stock suficiente." | Cancelación inmediata previa al cobro simulado. |

#### B. Pipeline de Orquestación del Checkout (`api/procesar_pago.php`)
El backend procesa la petición en los siguientes pasos estrictos:

```
[Entrada: Payload JSON con carrito, comprador y tarjeta]
                       │
                       ▼
 1. Saneamiento y Validación de Carrito (No vacío, cantidades > 0)
                       │
                       ▼
 2. Consulta y Verificación en Firebase RTDB vía REST
    - GET /publicaciones/{itemId}.json
    - Validar precio unitario auténtico y stock >= cantidad
                       │
                       ▼
 3. Evaluación de Reglas de la Pasarela de Pago Simulada
    - Verificar terminación 9999, CVV 000, fecha expirada
    - Si falla -> Retornar HTTP 402 con mensaje de rechazo
                       │ (Aprobado)
                       ▼
 4. Descuento de Stock en Firebase RTDB
    - Para cada producto: PATCH /publicaciones/{itemId}.json
      Payload: { "stock": nuevoStock }
                       │
                       ▼
 5. Persistencia Atómica en MySQL (MariaDB)
    - Iniciar PDO Transaction ($pdo->beginTransaction())
    - Generar folio único: "PRX-TKT-" + Ymd + "-" + HexAleatorio
    - INSERT INTO tickets (...)
    - INSERT INTO ticket_items (...)
    - Confirmar PDO Transaction ($pdo->commit())
                       │
                       ▼
 6. Respuesta Exitosa y Vaciado de Carrito
    - Retornar JSON: { success: true, folio: "...", ticket_id: ... }
    - Frontend ejecuta: localStorage.removeItem('proxy_cart')
    - Redirección automática a ticket.php?folio=...
```

#### C. Pantallas `checkout.php` y `ticket.php`
- **`checkout.php`:**
  - Layout dividido en dos columnas: Izquierda (Resumen detallado de la orden con desglose de ítems y total), Derecha (Formulario de pago con detección visual de tipo de tarjeta: Visa, MasterCard, Amex).
  - Banner informativo del Modo Simulación Académica.
  - Botones de llenado rápido (Preset Chips) para probar inmediatamente: `[🟢 Aprobado]`, `[🔴 Fondos Insuficientes]`, `[🟡 CVV Inválido]`, `[⚪ Vencida]`.
- **`ticket.php`:**
  - Comprobante formal de compra con membrete oficial de Proxy Marketplace.
  - Indicador de estado: `PAGO APROBADO (SIMULADO)`.
  - Metadatos: Folio único, fecha/hora, datos del comprador, tarjeta enmascarada (`**** 9010`), código de autorización.
  - Tabla desglosada con cada ítem, tipo (Producto o Servicio), precio unitario, cantidad y subtotal.
  - Botón de impresión limpia optimizada (`window.print()`).

---

### 3.5 Requerimiento R6: Suite de Pruebas y Verificación Automatizada

#### A. Arquitectura y Comando Único de Ejecución
El proyecto incluirá una suite integral sin dependencias complejas de terceros, basada en scripts PHP ejecutables nativamente por el intérprete de XAMPP.

**Comando Único de Ejecución:**
```powershell
C:\xampp\php\php.exe tests/run_tests.php
```
O alternativamente mediante el script wrapper de PowerShell en la raíz:
```powershell
powershell -ExecutionPolicy Bypass -File run_tests.ps1
```

**Contrato de Código de Salida:**
- **Código de Salida 0 (`exit(0);`):** Todas las aserciones de todas las suites pasaron satisfactoriamente.
- **Código de Salida 1 (`exit(1);`):** Se presentó al menos un fallo o discrepancia en las aserciones.

#### B. Estructura y Cobertura de las Suites
```
tests/
├── run_tests.php                  # Ejecutor maestro y formateador de consola CLI
├── TestHelper.php                 # Motor de aserciones, colores ANSI y helpers
├── test_mysql_operations.php      # Suite 1: MySQL (Conexión, Usuarios, Tickets, Ítems)
├── test_firebase_inventory.php    # Suite 2: Firebase RTDB (Lectura, Descuento, Límites de Stock)
├── test_cart_operations.php       # Suite 3: Lógica del Carrito (Adición, Límites, Totales)
└── test_payment_orchestration.php # Suite 4: Orquestación E2E (Aprobados, Rechazados, Stock)
```

1. **Suite 1: Operaciones de Usuarios y Tickets en MySQL (`test_mysql_operations.php`)**
   - Validación de conexión PDO a MariaDB (`127.0.0.1:3306`).
   - Registro de usuario de prueba y validación de hash de contraseña (`password_hash` / `password_verify`).
   - Inserción de ticket con folio único e inserción de ítems hijos vinculados por clave foránea.
   - Consulta del ticket y verificación de correspondencia exacta entre sumatoria de ítems y total general.
   - Limpieza automática de datos transitorios.
2. **Suite 2: Gestión de Inventario en Firebase (`test_firebase_inventory.php`)**
   - Conectividad REST HTTPS contra la base de datos RTDB.
   - Lectura de atributos de publicación (`tipo`, `precio`, `stock`, `disponible`).
   - Descuento exitoso de stock mediante llamada REST controlada ($S - Q$).
   - Verificación de rechazo ante intento de descuento que supere las existencias disponibles.
   - Restauración segura del estado original de prueba.
3. **Suite 3: Lógica y Cálculos del Carrito de Compras (`test_cart_operations.php`)**
   - Adición de productos y servicios con validación de tipos.
   - Cálculo dinámico de subtotales y total de la orden.
   - Restricción de límites: impedimento de superar el stock disponible de un producto.
   - Modificación de cantidades y eliminación de ítems individuales.
   - Operación de vaciado total del carrito.
4. **Suite 4: Pasarela Simulada y Orquestación E2E (`test_payment_orchestration.php`)**
   - Caso Exitoso (Happy Path): Tarjeta válida -> Descuento verificado en Firebase -> Ticket creado en MySQL -> Folio generado.
   - Caso Rechazado por Fondos: Tarjeta terminada en `9999` -> Error emitido -> Stock intacto (0 cambio) -> Cero registros en MySQL.
   - Caso Rechazado por Falta de Stock: Carrito solicitando unidades superiores al inventario real -> Bloqueo previo al cobro -> 0 transacciones.

---

## 4. Plan de Trabajo por Etapas / Hitos de Implementación

Para asegurar un desarrollo ordenado, verificable y libre de regresiones, la implementación se estructura en **6 Hitos Progresivos (Milestones M1 a M6)**:

```
┌─────────┐      ┌─────────┐      ┌─────────┐      ┌─────────┐      ┌─────────┐      ┌─────────┐
│   M1    │ ───> │   M2    │ ───> │   M3    │ ───> │   M4    │ ───> │   M5    │ ───> │   M6    │
│ Análisis│      │  MySQL  │      │ Firebase│      │ Carrito │      │ Pasarela│      │ Pruebas │
│ & Plan  │      │ Backend │      │Inventar.│      │Compras  │      │ Pagos   │      │ Verific.│
└─────────┘      └─────────┘      └─────────┘      └─────────┘      └─────────┘      └─────────┘
```

### 4.1 Definición de Hitos (Milestones M1 a M6)

#### Hito 1 (M1): Diagnóstico Arquitectónico y Plan Maestro (Requerimiento R1)
- **Alcance:** Generación de `ANALISIS_Y_PLAN_TECNICO.md` y `PROJECT.md` a partir de los relevamientos técnicos.
- **Entregables:** Documentos maestros en la raíz del proyecto.
- **Criterio de Éxito:** Diagnóstico exhaustivo del estado actual, justificación del modelo híbrido, especificaciones DDL/API y plan detallado formalizados.

#### Hito 2 (M2): Persistencia Relacional MySQL y Sesiones Backend (Requerimiento R3)
- **Alcance:**
  - Creación del script `schema.sql` con creación de base de datos, tablas (`users`, `tickets`, `ticket_items`), restricciones, índices y datos semilla.
  - Implementación del conector centralizado `db.php` (PDO Singleton/Factory).
  - Implementación del backend de autenticación `api/auth.php` (`register`, `login`, `logout`, `session_status`) con soporte de sesiones PHP (`$_SESSION`) y hashing seguro BCrypt.
  - Actualización de `login.php` y formularios de registro para sincronizar sesión PHP local y Firebase Auth.
  - Implementación de `api/get_tickets.php` para consulta de tickets de usuario.
- **Criterio de Éxito:** Base de datos `proxy_marketplace` operativa; usuarios se registran y loguean en MySQL con sesiones de servidor activas.

#### Hito 3 (M3): Adaptación de Publicaciones e Inventario en Firebase (Requerimiento R2)
- **Alcance:**
  - Actualización de `firebase-config.js` para exportar utilidades transaccionales.
  - Modificación de `llenarpublicacion.php`: selectores para Producto/Servicio, campo de stock, campo de disponibilidad y persistencia de imagen.
  - Actualización de `vistapublicacion.php`: badges de tipo, visualizador de stock/disponibilidad, selector de cantidades con topes y bloqueo en caso de agotado.
  - Actualización de `muro_cliente.php` y `muro_publicaciones.php`: distintivos de tipo, filtros por catálogo y nivel de existencias.
  - Script de migración / siembra `seed_firebase_data.php` para dotar a publicaciones existentes de tipo y stock de prueba.
- **Criterio de Éxito:** Publicaciones distinguidas entre productos y servicios; inventario visible y controlado en la interfaz web.

#### Hito 4 (M4): Carrito de Compras Reactivo e Integración UI (Requerimiento R4)
- **Alcance:**
  - Creación del módulo frontend `cart.js` (`getCart`, `addToCart`, `updateQuantity`, `removeFromCart`, `clearCart`, `getCartTotals`, `updateCartBadge`).
  - Modificación de `header.html`: inclusión del icono de carrito y badge dinámico de artículos con actualización en tiempo real.
  - Creación de la página completa `carrito.php`: listado interactivo, steppers de cantidad restringidos por stock, subtotales dinámicos, vaciado y botón de checkout.
  - Conexión de botones "Añadir al Carrito" en `vistapublicacion.php` y `muro_cliente.php`.
- **Criterio de Éxito:** Carrito reactivo completamente funcional; cálculo en vivo de totales; control de no exceder existencias.

#### Hito 5 (M5): Pasarela de Pagos Simulada y Generación de Tickets (Requerimiento R5)
- **Alcance:**
  - Implementación de la vista `checkout.php` con formulario de tarjeta simulada, chips de llenado rápido (Aprobada, Fondos Insuficientes, CVV Inválido, Vencida) y resumen de orden.
  - Creación del endpoint de orquestación atómica `api/procesar_pago.php`: verificación de inventario en Firebase -> evaluación de reglas de pasarela -> descuento de stock en Firebase vía REST -> transacción PDO en MySQL (`tickets` y `ticket_items`) -> rollback compensatorio en caso de excepción.
  - Creación de la vista de comprobante `ticket.php` con folio único, desglose de ítems adquiridos, datos del comprador, estado de pago e impresión estilizada.
  - Integración de pestaña "Mis Comprobantes y Compras" en `perfil_cliente.php` y enlace en el historial.
- **Criterio de Éxito:** Flujo de compra completo de punta a punta: tarjeta aprobada descuenta stock en Firebase, guarda ticket en MySQL y vacía carrito; tarjeta rechazada notifica error sin alterar stock ni crear tickets.

#### Hito 6 (M6): Suite de Pruebas Automatizadas y Auditoría de Integridad (Requerimiento R6)
- **Alcance:**
  - Creación del framework de aserciones `tests/TestHelper.php`.
  - Creación de las suites independientes: `test_mysql_operations.php`, `test_firebase_inventory.php`, `test_cart_operations.php`, `test_payment_orchestration.php`.
  - Creación del ejecutor maestro `tests/run_tests.php` y del script de PowerShell `run_tests.ps1`.
  - Ejecución de la suite completa validando que todas las pruebas pasen con código de salida 0.
- **Criterio de Éxito:** Un solo comando ejecuta todas las pruebas localmente y finaliza con código de salida 0 demostrando el cumplimiento de los 6 requerimientos.

---

### 4.2 Matriz de Dependencias entre Tareas

```
[M1: Documento Análisis y Plan]
       │
       ├─────────────────────────────────┐
       ▼                                 ▼
[M2: MySQL Backend & Auth]      [M3: Firebase Inventario & Tipos]
       │                                 │
       ├─────────────────────────────────┘
       ▼
[M4: Carrito de Compras Reactivo]
       │
       ▼
[M5: Pasarela Simulada, Orquestación & Tickets]
       │
       ▼
[M6: Suite de Verificación Automatizada]
```

| Tarea / Hito | Dependencias Previas | Justificación de la Secuencia |
|---|---|---|
| **M1 (Análisis y Plan)** | Ninguna | Establece los contratos de interfaz, DDL y directrices antes de modificar código. |
| **M2 (MySQL & Auth)** | M1 | Se requiere la base de datos local y sesiones PHP antes de vincular usuarios a órdenes. |
| **M3 (Firebase Inventario)** | M1 | Se deben normalizar los atributos `tipo` y `stock` en Firebase para que el carrito pueda validarlos. |
| **M4 (Carrito de Compras)** | M3 | El carrito necesita validar las existencias y tipologías establecidas en M3. |
| **M5 (Pasarela y Tickets)** | M2, M3, M4 | La orquestación de pago necesita el carrito (M4), el descuento de Firebase (M3) y el guardado de tickets en MySQL (M2). |
| **M6 (Pruebas Automatizadas)**| M2, M3, M4, M5 | La suite verifica de forma cruzada e independiente todos los componentes integrados. |

---

### 4.3 Matriz de Riesgos Técnicos y Estrategias de Mitigación

| Riesgo Identificado | Impacto | Probabilidad | Estrategia de Mitigación |
|---|---|---|---|
| **Condición de carrera / Sobrevive de stock (Overselling)** | Alto | Media | Verificación de stock en tiempo real en el endpoint de checkout previo al cobro y uso de transacciones REST condicionales en Firebase. |
| **Inconsistencia ante fallos distribuidos (Firebase actualizado pero MySQL falla)** | Crítico | Baja | Patrón de transacción compensatoria en `api/procesar_pago.php`: ante cualquier fallo en el `commit()` de MySQL, el servidor revierte automáticamente el descuento de stock en Firebase mediante una llamada compensatoria. |
| **Bloqueo de socket MySQL en CLI bajo sandbox restringido de Windows** | Medio | Alta | Documentación y uso del flag de privilegios adecuado (`BypassSandbox: true` / Medium Mandatory Level) y verificación previa del puerto `127.0.0.1:3306` en los scripts de prueba. |
| **Incompatibilidad con publicaciones preexistentes sin stock** | Medio | Media | Lógica de respaldo (fallback) en frontend y backend: si una publicación carece de `tipo`, se asume `'servicio'`; si carece de `stock`, se asume `0` o `1` según corresponda. |
| **Manipulación de precios desde el cliente en `localStorage`** | Crítico | Media | El endpoint de cobro (`api/procesar_pago.php`) toma únicamente el ID del ítem y la cantidad solicitada desde el cliente, pero consulta el precio unitario oficial directamente de Firebase RTDB. |

---

## 5. Criterios de Aceptación y Auditoría Forense

Para asegurar que la implementación supere sin observaciones la auditoría de integridad, cada criterio de aceptación de `ORIGINAL_REQUEST.md` se mapea a su evidencia comprobable:

| Requerimiento | Criterio de Aceptación | Evidencia Comprobable / Método de Verificación |
|---|---|---|
| **R1. Análisis y Plan** | Documento Markdown con diagnóstico profundo y plan paso a paso. | Inspección de `ANALISIS_Y_PLAN_TECNICO.md` y `PROJECT.md` en la raíz del repositorio. |
| **R2. Publicaciones e Inventario** | Publicaciones registradas con distinción Producto/Servicio y stock/disponibilidad. Descuento automático tras compra e impedimento de compra si cantidad > stock. | 1. Inspección de nodos en Firebase RTDB.<br>2. Verificación en `vistapublicacion.php` y `muro_cliente.php`.<br>3. Ejecución de `test_firebase_inventory.php`. |
| **R3. MySQL Usuarios y Tickets** | Script SQL ejecutable para tablas `users`, `tickets` y `ticket_items`. Usuarios registrados/autenticados. Tickets creados con folio único, desglose y fecha. | 1. Archivo `schema.sql` ejecutable en MariaDB.<br>2. Tablas creadas con claves foráneas activas.<br>3. Ejecución de `test_mysql_operations.php`. |
| **R4. Carrito de Compras** | Usuarios agregan productos/servicios, ajustan cantidades, eliminan ítems y visualizan subtotal/total dinámico. | 1. Funcionamiento del módulo `cart.js`.<br>2. Interfaz visual completa en `carrito.php` y badge en `header.html`.<br>3. Ejecución de `test_cart_operations.php`. |
| **R5. Pasarela Simulada** | Checkout con datos de tarjeta simulada sin cobros reales. Descuento de stock en Firebase, guardado de ticket en MySQL y vaciado de carrito. Manejo de escenarios de éxito y rechazo. | 1. Pruebas interactivas en `checkout.php` y visualización de `ticket.php`.<br>2. Validación de rechazo en tarjetas `...9999`.<br>3. Ejecución de `test_payment_orchestration.php`. |
| **R6. Pruebas Automatizadas** | Script de pruebas local que valida MySQL, Firebase, Carrito y Pasarela. Ejecución con un solo comando finalizando con código de salida 0. | Ejecución del comando de prueba:<br>`C:\xampp\php\php.exe tests/run_tests.php`<br>Verificación de código de salida (`$LASTEXITCODE -eq 0`). |

---
*Fin del Documento de Análisis Técnico y Plan de Implementación Maestro.*
