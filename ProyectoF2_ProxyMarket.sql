-- =============================================================================
-- UNIVERSIDAD POLITÉCNICA DE TULANCINGO
-- Licenciatura en Ingeniería en Tecnologías de la Información e Innovación Digital
-- Asignatura: Bases de datos en la nube | Unidad 2: Bases de datos no relacionales
-- Proyecto Integrador — Fase 2 de 3: Seguridad relacional y BD no relacional
-- Docente: MTI Gabriela García Velazco
-- =============================================================================
-- Archivo: ProyectoF2_ProxyMarket.sql
-- Gestor Relacional: MySQL 8.0+
-- Base de Datos: ProxyMarket (Continuidad con Fase 1: Proxy Marketplace)
-- NOTA DE USO RESPONSABLE: Todas las contraseñas y llaves sensibles han sido
-- sustituidas por el marcador <password> conforme a los lineamientos del documento.
-- Para ejecución en entorno local de pruebas, reemplace <password> por una
-- cadena válida (ej. 'Pr0xyS3cur3#2026!').
-- =============================================================================

-- =============================================================================
-- 0. ACTUALIZACIÓN DEL ESQUEMA DDL DE LA FASE 1 (CORRECCIONES Y EXTENSIÓN FASE 2)
-- =============================================================================
-- Cambios registrados respecto a la Fase 1:
-- 1. Se estandariza el nombre de la base de datos a `ProxyMarket` para mantener
--    continuidad exacta con la base de datos de MongoDB Atlas (`ProxyMarket`).
-- 2. Se reemplaza la referencia `firebase_uid` por `mongo_user_id` en `users` y
--    `item_id_firebase` por `id_publicacion_mongo` en `ticket_items` tras la
--    migración de los datos semiestructurados de Firebase RTDB hacia MongoDB Atlas.
-- 3. Se agregan columnas para el manejo de sal criptográfica (`password_salt`) y
--    columnas sensibles cifradas con AES-256 (`rfc_cifrado`, `clabe_cifrada` en
--    `users` y `tarjeta_token_cifrado` en `tickets`).
-- 4. Se incorpora la tabla `Bitacora_Auditoria` para el control de cambios mediante
--    triggers automáticos.
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `ProxyMarket`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `ProxyMarket`;

-- -----------------------------------------------------------------------------
-- 0.1 TABLA DE USUARIOS (users)
-- Contiene datos de identidad, autenticación con hash + sal y datos fiscales/
-- bancarios cifrados a nivel de columna.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(191) NOT NULL UNIQUE,
  `password_hash` CHAR(64) NOT NULL COMMENT 'Hash SHA2-256 concatenado con password_salt',
  `password_salt` CHAR(32) NOT NULL COMMENT 'Sal aleatoria única por usuario para evitar ataques de diccionario/rainbow tables',
  `nombre` VARCHAR(150) NOT NULL,
  `apellidop` VARCHAR(100) DEFAULT NULL,
  `apellidom` VARCHAR(100) DEFAULT NULL,
  `telefono` VARCHAR(50) DEFAULT NULL,
  `domicilio` TEXT DEFAULT NULL,
  `rfc_cifrado` VARBINARY(256) DEFAULT NULL COMMENT 'Columna sensible cifrada con AES_ENCRYPT (RFC fiscal)',
  `clabe_cifrada` VARBINARY(256) DEFAULT NULL COMMENT 'Columna sensible cifrada con AES_ENCRYPT (CLABE interbancaria 18 dígitos)',
  `sexo` ENUM('H', 'M', 'O') DEFAULT NULL,
  `servicio` VARCHAR(255) DEFAULT NULL COMMENT 'Especialidad o giro comercial para proveedores',
  `rol` ENUM('cliente', 'proveedor', 'admin') NOT NULL DEFAULT 'cliente',
  `mongo_user_id` VARCHAR(64) DEFAULT NULL UNIQUE COMMENT 'Referencia cruzada con documentos de usuario/proveedor en MongoDB Atlas',
  `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_rol` (`rol`),
  INDEX `idx_users_mongo_uid` (`mongo_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Usuarios del marketplace con contraseñas en hash SHA2-256+sal y columnas sensibles cifradas con AES';

-- -----------------------------------------------------------------------------
-- 0.2 TABLA DE TICKETS DE COMPRA / ÓRDENES (tickets)
-- Registro transaccional de pagos y órdenes de compra con integridad ACID.
-- -----------------------------------------------------------------------------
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
  `estado_pago` ENUM('aprobado', 'completado', 'pendiente', 'rechazado', 'cancelado') NOT NULL DEFAULT 'completado',
  `metodo_pago` VARCHAR(50) NOT NULL DEFAULT 'tarjeta_credito',
  `tarjeta_ultimos4` VARCHAR(4) DEFAULT NULL,
  `tarjeta_token_cifrado` VARBINARY(256) DEFAULT NULL COMMENT 'Token bancario/PAN enmascarado cifrado con AES_ENCRYPT',
  `auth_code` VARCHAR(50) DEFAULT NULL,
  `transaccion_id` VARCHAR(100) DEFAULT NULL,
  `fecha` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_tickets_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX `idx_tickets_fecha` (`fecha`),
  INDEX `idx_tickets_estado` (`estado_pago`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Tickets de compra y órdenes transaccionales generadas en el checkout';

-- -----------------------------------------------------------------------------
-- 0.3 TABLA DE DETALLE DE ÍTEMS DE COMPRA (ticket_items)
-- Vincula cada línea del ticket relacional con el documento de publicación en MongoDB.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ticket_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ticket_id` INT NOT NULL,
  `id_publicacion_mongo` VARCHAR(64) NOT NULL COMMENT 'FK lógica hacia el campo codigo_publicacion / _id en MongoDB Atlas',
  `item_title` VARCHAR(255) NOT NULL,
  `item_type` ENUM('producto', 'servicio') NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_items_ticket`
    FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`ticket_id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX `idx_items_mongo` (`id_publicacion_mongo`),
  INDEX `idx_items_type` (`item_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Desglose de productos y servicios adquiridos por ticket';


-- =============================================================================
-- PARTE I. SECCIÓN C: AUDITORÍA (TABLA DE BITÁCORA Y TRIGGERS)
-- =============================================================================
-- Se crea primero la tabla de bitácora y sus triggers para que todos los
-- movimientos de inserción/actualización posteriores queden debidamente
-- auditados desde el primer momento.
-- =============================================================================

CREATE TABLE IF NOT EXISTS `Bitacora_Auditoria` (
  `id_bitacora` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `tabla_afectada` VARCHAR(64) NOT NULL,
  `operacion` ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
  `id_registro_afectado` VARCHAR(64) NOT NULL,
  `usuario_bd` VARCHAR(128) NOT NULL COMMENT 'Usuario de MySQL que ejecutó la sentencia (USER() / CURRENT_USER())',
  `fecha_hora` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `valores_anteriores` JSON DEFAULT NULL COMMENT 'Estado previo del registro en formato JSON (NULL en INSERT)',
  `valores_nuevos` JSON DEFAULT NULL COMMENT 'Estado nuevo del registro en formato JSON (NULL en DELETE)',
  INDEX `idx_bitacora_tabla_fecha` (`tabla_afectada`, `fecha_hora`),
  INDEX `idx_bitacora_usuario` (`usuario_bd`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Bitácora inmutable de auditoría para tablas críticas (users y tickets)';

-- Limpieza previa de triggers para ejecución idempotente
DROP TRIGGER IF EXISTS `trg_audit_users_insert`;
DROP TRIGGER IF EXISTS `trg_audit_users_update`;
DROP TRIGGER IF EXISTS `trg_audit_users_delete`;
DROP TRIGGER IF EXISTS `trg_audit_tickets_insert`;
DROP TRIGGER IF EXISTS `trg_audit_tickets_update`;
DROP TRIGGER IF EXISTS `trg_audit_tickets_delete`;

DELIMITER $$

-- -----------------------------------------------------------------------------
-- Trigger 1: Auditoría de INSERT en tabla crítica `users`
-- -----------------------------------------------------------------------------
CREATE TRIGGER `trg_audit_users_insert`
AFTER INSERT ON `users`
FOR EACH ROW
BEGIN
  INSERT INTO `Bitacora_Auditoria` (
    `tabla_afectada`, `operacion`, `id_registro_afectado`, `usuario_bd`, `fecha_hora`,
    `valores_anteriores`, `valores_nuevos`
  ) VALUES (
    'users',
    'INSERT',
    CAST(NEW.id AS CHAR),
    USER(),
    NOW(),
    NULL,
    JSON_OBJECT(
      'id', NEW.id,
      'email', NEW.email,
      'nombre', NEW.nombre,
      'apellidop', NEW.apellidop,
      'rol', NEW.rol,
      'servicio', NEW.servicio,
      'mongo_user_id', NEW.mongo_user_id,
      'rfc_cifrado_hex', HEX(NEW.rfc_cifrado)
    )
  );
END$$

-- -----------------------------------------------------------------------------
-- Trigger 2: Auditoría de UPDATE en tabla crítica `users`
-- -----------------------------------------------------------------------------
CREATE TRIGGER `trg_audit_users_update`
AFTER UPDATE ON `users`
FOR EACH ROW
BEGIN
  INSERT INTO `Bitacora_Auditoria` (
    `tabla_afectada`, `operacion`, `id_registro_afectado`, `usuario_bd`, `fecha_hora`,
    `valores_anteriores`, `valores_nuevos`
  ) VALUES (
    'users',
    'UPDATE',
    CAST(NEW.id AS CHAR),
    USER(),
    NOW(),
    JSON_OBJECT(
      'id', OLD.id,
      'email', OLD.email,
      'nombre', OLD.nombre,
      'telefono', OLD.telefono,
      'domicilio', OLD.domicilio,
      'rol', OLD.rol,
      'servicio', OLD.servicio,
      'password_hash', OLD.password_hash,
      'rfc_cifrado_hex', HEX(OLD.rfc_cifrado)
    ),
    JSON_OBJECT(
      'id', NEW.id,
      'email', NEW.email,
      'nombre', NEW.nombre,
      'telefono', NEW.telefono,
      'domicilio', NEW.domicilio,
      'rol', NEW.rol,
      'servicio', NEW.servicio,
      'password_hash', NEW.password_hash,
      'rfc_cifrado_hex', HEX(NEW.rfc_cifrado)
    )
  );
END$$

-- -----------------------------------------------------------------------------
-- Trigger 3: Auditoría de DELETE en tabla crítica `users`
-- -----------------------------------------------------------------------------
CREATE TRIGGER `trg_audit_users_delete`
AFTER DELETE ON `users`
FOR EACH ROW
BEGIN
  INSERT INTO `Bitacora_Auditoria` (
    `tabla_afectada`, `operacion`, `id_registro_afectado`, `usuario_bd`, `fecha_hora`,
    `valores_anteriores`, `valores_nuevos`
  ) VALUES (
    'users',
    'DELETE',
    CAST(OLD.id AS CHAR),
    USER(),
    NOW(),
    JSON_OBJECT(
      'id', OLD.id,
      'email', OLD.email,
      'nombre', OLD.nombre,
      'rol', OLD.rol,
      'mongo_user_id', OLD.mongo_user_id
    ),
    NULL
  );
END$$

-- -----------------------------------------------------------------------------
-- Trigger 4: Auditoría de INSERT en tabla crítica `tickets` (Pagos)
-- -----------------------------------------------------------------------------
CREATE TRIGGER `trg_audit_tickets_insert`
AFTER INSERT ON `tickets`
FOR EACH ROW
BEGIN
  INSERT INTO `Bitacora_Auditoria` (
    `tabla_afectada`, `operacion`, `id_registro_afectado`, `usuario_bd`, `fecha_hora`,
    `valores_anteriores`, `valores_nuevos`
  ) VALUES (
    'tickets',
    'INSERT',
    NEW.folio,
    USER(),
    NOW(),
    NULL,
    JSON_OBJECT(
      'ticket_id', NEW.ticket_id,
      'folio', NEW.folio,
      'user_id', NEW.user_id,
      'total', NEW.total,
      'estado_pago', NEW.estado_pago,
      'metodo_pago', NEW.metodo_pago,
      'tarjeta_ultimos4', NEW.tarjeta_ultimos4,
      'auth_code', NEW.auth_code
    )
  );
END$$

-- -----------------------------------------------------------------------------
-- Trigger 5: Auditoría de UPDATE en tabla crítica `tickets` (Pagos)
-- -----------------------------------------------------------------------------
CREATE TRIGGER `trg_audit_tickets_update`
AFTER UPDATE ON `tickets`
FOR EACH ROW
BEGIN
  INSERT INTO `Bitacora_Auditoria` (
    `tabla_afectada`, `operacion`, `id_registro_afectado`, `usuario_bd`, `fecha_hora`,
    `valores_anteriores`, `valores_nuevos`
  ) VALUES (
    'tickets',
    'UPDATE',
    NEW.folio,
    USER(),
    NOW(),
    JSON_OBJECT(
      'ticket_id', OLD.ticket_id,
      'folio', OLD.folio,
      'total', OLD.total,
      'estado_pago', OLD.estado_pago,
      'auth_code', OLD.auth_code
    ),
    JSON_OBJECT(
      'ticket_id', NEW.ticket_id,
      'folio', NEW.folio,
      'total', NEW.total,
      'estado_pago', NEW.estado_pago,
      'auth_code', NEW.auth_code
    )
  );
END$$

-- -----------------------------------------------------------------------------
-- Trigger 6: Auditoría de DELETE en tabla crítica `tickets` (Pagos)
-- -----------------------------------------------------------------------------
CREATE TRIGGER `trg_audit_tickets_delete`
AFTER DELETE ON `tickets`
FOR EACH ROW
BEGIN
  INSERT INTO `Bitacora_Auditoria` (
    `tabla_afectada`, `operacion`, `id_registro_afectado`, `usuario_bd`, `fecha_hora`,
    `valores_anteriores`, `valores_nuevos`
  ) VALUES (
    'tickets',
    'DELETE',
    OLD.folio,
    USER(),
    NOW(),
    JSON_OBJECT(
      'ticket_id', OLD.ticket_id,
      'folio', OLD.folio,
      'user_id', OLD.user_id,
      'total', OLD.total,
      'estado_pago', OLD.estado_pago
    ),
    NULL
  );
END$$

DELIMITER ;


-- =============================================================================
-- PARTE I. SECCIÓN B: VISTAS Y PROCEDIMIENTOS DE ACCESO RESTRINGIDO
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 1. Vista Pública de Usuarios (`vw_Usuarios_Publico`)
-- Oculta columnas sensibles: email, password_hash, password_salt, telefono,
-- domicilio, rfc_cifrado y clabe_cifrada. Exclusiva para reportes y consulta.
-- -----------------------------------------------------------------------------
CREATE OR REPLACE VIEW `vw_Usuarios_Publico` AS
SELECT
  `id` AS `id_usuario`,
  CONCAT(`nombre`, ' ', COALESCE(`apellidop`, '')) AS `nombre_mostrado`,
  `rol`,
  COALESCE(`servicio`, 'No aplica (Cliente)') AS `giro_servicio`,
  `mongo_user_id`,
  DATE(`fecha_registro`) AS `fecha_alta`
FROM `users`;

-- -----------------------------------------------------------------------------
-- 2. Vista de Reportes Financieros sin Datos Sensibles (`vw_Reporte_Ventas`)
-- Permite al rol de consulta analizar ingresos sin exponer correos de clientes,
-- tokens bancarios cifrados ni códigos de autorización privados.
-- -----------------------------------------------------------------------------
CREATE OR REPLACE VIEW `vw_Reporte_Ventas` AS
SELECT
  t.`ticket_id`,
  t.`folio`,
  t.`user_id`,
  t.`subtotal`,
  t.`impuestos`,
  t.`total`,
  t.`moneda`,
  t.`estado_pago`,
  t.`metodo_pago`,
  t.`fecha`,
  COUNT(ti.`id`) AS `total_articulos`
FROM `tickets` t
LEFT JOIN `ticket_items` ti ON t.`ticket_id` = ti.`ticket_id`
GROUP BY
  t.`ticket_id`, t.`folio`, t.`user_id`, t.`subtotal`,
  t.`impuestos`, t.`total`, t.`moneda`, t.`estado_pago`,
  t.`metodo_pago`, t.`fecha`;

-- -----------------------------------------------------------------------------
-- 3. Procedimiento Almacenado para Descifrado Autorizado (`sp_Obtener_Datos_Fiscales`)
-- Recibe la llave simétrica y devuelve el RFC y CLABE descifrados únicamente
-- a los roles con permiso EXECUTE sobre este procedimiento (`rol_admin` y `rol_operador`).
-- -----------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS `sp_Obtener_Datos_Fiscales`;

DELIMITER $$
CREATE PROCEDURE `sp_Obtener_Datos_Fiscales`(
  IN p_user_id INT,
  IN p_llave_secreta VARCHAR(128)
)
BEGIN
  SELECT
    `id`,
    `nombre`,
    `apellidop`,
    `email`,
    `rol`,
    HEX(`rfc_cifrado`) AS `rfc_en_reposo_hex`,
    CAST(AES_DECRYPT(`rfc_cifrado`, UNHEX(SHA2(p_llave_secreta, 256))) AS CHAR(50)) AS `rfc_descifrado`,
    CAST(AES_DECRYPT(`clabe_cifrada`, UNHEX(SHA2(p_llave_secreta, 256))) AS CHAR(50)) AS `clabe_descifrada`
  FROM `users`
  WHERE `id` = p_user_id;
END$$
DELIMITER ;


-- =============================================================================
-- PARTE I. SECCIÓN D: POBLADO DE DATOS CON CIFRADO AES Y HASH SHA2-256 CON SAL
-- =============================================================================
-- Definición de la frase llave simétrica para cifrado de columnas (sustituida por <password>)
SET @llave_cifrado = '<password>';

-- Inserción de 6 usuarios representativos del caso Proxy Marketplace (clientes, proveedores y admin)
-- Las contraseñas utilizan SHA2(CONCAT('<password>', salt), 256) y las columnas sensibles
-- `rfc_cifrado` y `clabe_cifrada` se almacenan con AES_ENCRYPT().
INSERT INTO `users` (
  `id`, `email`, `password_salt`, `password_hash`,
  `nombre`, `apellidop`, `apellidom`, `telefono`, `domicilio`,
  `rfc_cifrado`, `clabe_cifrada`, `sexo`, `servicio`, `rol`, `mongo_user_id`
) VALUES
(
  1,
  'carlos.gomez@proxymarket.mx',
  'a1b2c3d4e5f60718293a4b5c6d7e8f90',
  SHA2(CONCAT('<password>', 'a1b2c3d4e5f60718293a4b5c6d7e8f90'), 256),
  'Carlos', 'Gómez', 'Martínez', '7751234567', 'Av. Juárez 450, Col. Centro, Tulancingo, Hgo.',
  AES_ENCRYPT('GOMC920415HGR', UNHEX(SHA2(@llave_cifrado, 256))),
  AES_ENCRYPT('012180001234567890', UNHEX(SHA2(@llave_cifrado, 256))),
  'H', NULL, 'cliente', 'usr_mongo_cli_001'
),
(
  2,
  'anasofia.lopez@proxymarket.mx',
  'f0e9d8c7b6a594837261504f3e2d1c0b',
  SHA2(CONCAT('<password>', 'f0e9d8c7b6a594837261504f3e2d1c0b'), 256),
  'Ana Sofía', 'López', 'Ramos', '7759876543', 'Calle Hidalgo 120, Col. Reforma, Tulancingo, Hgo.',
  AES_ENCRYPT('LORA881120MDF', UNHEX(SHA2(@llave_cifrado, 256))),
  AES_ENCRYPT('014180009876543210', UNHEX(SHA2(@llave_cifrado, 256))),
  'M', 'Instalaciones Eléctricas y Herramientas Pro', 'proveedor', 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2'
),
(
  3,
  'roberto.hernandez@proxymarket.mx',
  '11223344556677889900aabbccddeeff',
  SHA2(CONCAT('<password>', '11223344556677889900aabbccddeeff'), 256),
  'Roberto', 'Hernández', 'Vega', '7712349876', 'Blvd. Emiliano Zapata 89, Pachuca, Hgo.',
  AES_ENCRYPT('HEVR850603HPL', UNHEX(SHA2(@llave_cifrado, 256))),
  AES_ENCRYPT('072180005544332211', UNHEX(SHA2(@llave_cifrado, 256))),
  'H', 'Plomería Industrial y Soldadura Especializada', 'proveedor', 'bKM3Y7h3iUdURpS70iMSzfI7uUO2'
),
(
  4,
  'mariana.torres@proxymarket.mx',
  '99887766554433221100ffeeddccbbaa',
  SHA2(CONCAT('<password>', '99887766554433221100ffeeddccbbaa'), 256),
  'Mariana', 'Torres', 'Domínguez', '7753344556', 'Priv. Los Pinos 14, Cuautepec, Hgo.',
  AES_ENCRYPT('TODM950918MHG', UNHEX(SHA2(@llave_cifrado, 256))),
  AES_ENCRYPT('021180006677889900', UNHEX(SHA2(@llave_cifrado, 256))),
  'M', NULL, 'cliente', 'usr_mongo_cli_004'
),
(
  5,
  'luis.ramirez@proxymarket.mx',
  'abcdef0123456789abcdef0123456789',
  SHA2(CONCAT('<password>', 'abcdef0123456789abcdef0123456789'), 256),
  'Luis Fernando', 'Ramírez', 'Solís', '7754455667', 'Av. 21 de Marzo 310, Tulancingo, Hgo.',
  AES_ENCRYPT('RASL900125HGT', UNHEX(SHA2(@llave_cifrado, 256))),
  AES_ENCRYPT('044180003322114455', UNHEX(SHA2(@llave_cifrado, 256))),
  'H', 'Climatización, Redes y CCTV', 'proveedor', 'prov_mongo_003'
),
(
  6,
  'admin.seguridad@proxymarket.mx',
  '0123456789abcdef0123456789abcdef',
  SHA2(CONCAT('<password>', '0123456789abcdef0123456789abcdef'), 256),
  'Gabriela', 'Castillo', 'Mendoza', '7750001122', 'Sede Central ProxyMarket, Tulancingo, Hgo.',
  AES_ENCRYPT('CAMG870312MHG', UNHEX(SHA2(@llave_cifrado, 256))),
  AES_ENCRYPT('012180000000111122', UNHEX(SHA2(@llave_cifrado, 256))),
  'M', NULL, 'admin', 'usr_mongo_adm_006'
)
ON DUPLICATE KEY UPDATE
  `nombre` = VALUES(`nombre`),
  `rfc_cifrado` = VALUES(`rfc_cifrado`),
  `clabe_cifrada` = VALUES(`clabe_cifrada`);

-- Inserción de tickets transaccionales con `tarjeta_token_cifrado` mediante AES_ENCRYPT
INSERT INTO `tickets` (
  `ticket_id`, `folio`, `user_id`, `comprador_nombre`, `comprador_email`,
  `subtotal`, `impuestos`, `total`, `moneda`, `estado_pago`, `metodo_pago`,
  `tarjeta_ultimos4`, `tarjeta_token_cifrado`, `auth_code`, `transaccion_id`, `fecha`
) VALUES
(
  1001, 'PRX-TKT-20261015-0001', 1, 'Carlos Gómez Martínez', 'carlos.gomez@proxymarket.mx',
  1349.50, 215.92, 1565.42, 'MXN', 'completado', 'tarjeta_credito',
  '9010', AES_ENCRYPT('TOK_VISA_4111_XXXX_XXXX_9010_EXP_0829', UNHEX(SHA2(@llave_cifrado, 256))),
  'AUTH-849201', 'TXN-984321AA', '2026-10-15 11:30:00'
),
(
  1002, 'PRX-TKT-20261018-0002', 4, 'Mariana Torres Domínguez', 'mariana.torres@proxymarket.mx',
  1270.00, 203.20, 1473.20, 'MXN', 'completado', 'tarjeta_debito',
  '4421', AES_ENCRYPT('TOK_MC_5412_XXXX_XXXX_4421_EXP_1128', UNHEX(SHA2(@llave_cifrado, 256))),
  'AUTH-331094', 'TXN-772109BB', '2026-10-18 16:45:00'
),
(
  1003, 'PRX-TKT-20261022-0003', 1, 'Carlos Gómez Martínez', 'carlos.gomez@proxymarket.mx',
  930.00, 148.80, 1078.80, 'MXN', 'pendiente', 'transferencia_spei',
  '7890', AES_ENCRYPT('TOK_SPEI_012180001234567890', UNHEX(SHA2(@llave_cifrado, 256))),
  'AUTH-559102', 'TXN-661230CC', '2026-10-22 09:15:00'
),
(
  1004, 'PRX-TKT-20261025-0004', 4, 'Mariana Torres Domínguez', 'mariana.torres@proxymarket.mx',
  1900.00, 304.00, 2204.00, 'MXN', 'completado', 'tarjeta_credito',
  '4421', AES_ENCRYPT('TOK_MC_5412_XXXX_XXXX_4421_EXP_1128', UNHEX(SHA2(@llave_cifrado, 256))),
  'AUTH-992011', 'TXN-440192DD', '2026-10-25 14:20:00'
)
ON DUPLICATE KEY UPDATE
  `total` = VALUES(`total`),
  `tarjeta_token_cifrado` = VALUES(`tarjeta_token_cifrado`);

-- Inserción de líneas de detalle vinculadas a las publicaciones migradas a MongoDB
INSERT INTO `ticket_items` (
  `id`, `ticket_id`, `id_publicacion_mongo`, `item_title`, `item_type`, `unit_price`, `quantity`, `subtotal`
) VALUES
(1, 1001, '-OoTaWWlIZtmQbeuaBCg', 'Taladro Inalámbrico 20V Profesional', 'producto', 899.50, 1, 899.50),
(2, 1001, '-OoTbXXlJAmkQceuaFDh', 'Instalación Eléctrica Residencial Certificada', 'servicio', 450.00, 1, 450.00),
(3, 1002, '-OoThDDlPFnmQieuaQRr', 'Cámara de Seguridad WiFi Exterior 1080p con Visión Nocturna', 'producto', 720.00, 1, 720.00),
(4, 1002, '-OoTfBBlNDmkQgeuaMNn', 'Mantenimiento Preventivo de Aire Acondicionado', 'servicio', 550.00, 1, 550.00),
(5, 1003, '-OoTiEElQGomRjeuaSTs', 'Servicio de Plomería e Instalación Sanitaria', 'servicio', 380.00, 1, 380.00),
(6, 1003, '-OoTfBBlNDmkQgeuaMNn', 'Mantenimiento Preventivo de Aire Acondicionado', 'servicio', 550.00, 1, 550.00),
(7, 1004, '-OoTjFFlRHpnSkeuaUVt', 'Esmeriladora Angular 4-1/2 Pulgadas 850W', 'producto', 950.00, 2, 1900.00)
ON DUPLICATE KEY UPDATE
  `subtotal` = VALUES(`subtotal`);


-- =============================================================================
-- PARTE I. SECCIÓN B: CREACIÓN DE ROLES, USUARIOS Y ASIGNACIÓN DE PRIVILEGIOS
-- =============================================================================
-- Se aplica el Principio de Mínimo Privilegio (PoLP) para los 4 actores del caso:
-- 1. rol_admin    -> Administrador de Base de Datos del proyecto (sin SUPER global)
-- 2. rol_operador -> Operador / Capturista de atención a clientes y pagos
-- 3. rol_consulta -> Analista de negocio / Reportes (solo lectura sobre vistas)
-- 4. rol_app      -> Servicio backend de la aplicación PHP (Fase 3)
-- =============================================================================

-- 1. Creación de Roles (con prefijo explícito `rol_`)
CREATE ROLE IF NOT EXISTS
  'rol_admin',
  'rol_operador',
  'rol_consulta',
  'rol_app';

-- 2. Limpieza de permisos previos de los roles para garantizar idempotencia
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'rol_admin', 'rol_operador', 'rol_consulta', 'rol_app';

-- 3. Asignación de privilegios a `rol_admin`
-- Tiene control sobre las tablas del esquema ProxyMarket y lectura de la bitácora,
-- pero NO puede eliminar ni alterar registros de `Bitacora_Auditoria` para preservar
-- la inmutabilidad forense.
GRANT SELECT, INSERT, UPDATE, DELETE ON `ProxyMarket`.`users` TO 'rol_admin';
GRANT SELECT, INSERT, UPDATE, DELETE ON `ProxyMarket`.`tickets` TO 'rol_admin';
GRANT SELECT, INSERT, UPDATE, DELETE ON `ProxyMarket`.`ticket_items` TO 'rol_admin';
GRANT SELECT ON `ProxyMarket`.`Bitacora_Auditoria` TO 'rol_admin';
GRANT SELECT ON `ProxyMarket`.`vw_Usuarios_Publico` TO 'rol_admin';
GRANT SELECT ON `ProxyMarket`.`vw_Reporte_Ventas` TO 'rol_admin';
GRANT EXECUTE ON PROCEDURE `ProxyMarket`.`sp_Obtener_Datos_Fiscales` TO 'rol_admin';

-- 4. Asignación de privilegios a `rol_operador` (Operador / Capturista)
-- Puede registrar y actualizar usuarios, registrar tickets y consultar vistas,
-- pero NO tiene permiso DELETE en ninguna tabla ni acceso a `Bitacora_Auditoria`.
GRANT SELECT, INSERT, UPDATE ON `ProxyMarket`.`users` TO 'rol_operador';
GRANT SELECT, INSERT ON `ProxyMarket`.`tickets` TO 'rol_operador';
GRANT SELECT, INSERT ON `ProxyMarket`.`ticket_items` TO 'rol_operador';
GRANT SELECT ON `ProxyMarket`.`vw_Usuarios_Publico` TO 'rol_operador';
GRANT SELECT ON `ProxyMarket`.`vw_Reporte_Ventas` TO 'rol_operador';
GRANT EXECUTE ON PROCEDURE `ProxyMarket`.`sp_Obtener_Datos_Fiscales` TO 'rol_operador';

-- 5. Asignación de privilegios a `rol_consulta` (Analista / Reportes)
-- Mínimo privilegio estricto: ÚNICAMENTE lectura (`SELECT`) sobre las vistas
-- seguras (`vw_Usuarios_Publico` y `vw_Reporte_Ventas`) y `ticket_items`.
-- NO tiene permiso SELECT directo sobre la tabla `users` (que contiene hashes y RFC)
-- ni permiso INSERT, UPDATE o DELETE en ningún objeto.
GRANT SELECT ON `ProxyMarket`.`vw_Usuarios_Publico` TO 'rol_consulta';
GRANT SELECT ON `ProxyMarket`.`vw_Reporte_Ventas` TO 'rol_consulta';
GRANT SELECT ON `ProxyMarket`.`ticket_items` TO 'rol_consulta';

-- 6. Asignación de privilegios a `rol_app` (Conexión Backend PHP Fase 3)
-- Permite autenticar y registrar usuarios, insertar órdenes de compra y consultar
-- comprobantes, sin permisos de borrado (`DELETE`) ni lectura de la bitácora.
GRANT SELECT, INSERT, UPDATE ON `ProxyMarket`.`users` TO 'rol_app';
GRANT SELECT, INSERT ON `ProxyMarket`.`tickets` TO 'rol_app';
GRANT SELECT, INSERT ON `ProxyMarket`.`ticket_items` TO 'rol_app';
GRANT SELECT ON `ProxyMarket`.`vw_Usuarios_Publico` TO 'rol_app';

-- 7. Demostración explícita de REVOKE (en caso de que algún permiso de modificación
-- sobre `tickets` se hubiera concedido a `rol_operador` o `rol_consulta`)
REVOKE UPDATE, DELETE ON `ProxyMarket`.`tickets` FROM 'rol_operador';
REVOKE INSERT, UPDATE, DELETE ON `ProxyMarket`.`ticket_items` FROM 'rol_consulta';

-- 8. Creación de Usuarios de Base de Datos (con prefijo explícito `usr_`)
-- Ninguno de estos usuarios posee privilegios de administrador del servidor.
CREATE USER IF NOT EXISTS 'usr_admin_proxy'@'%' IDENTIFIED BY '<password>';
CREATE USER IF NOT EXISTS 'usr_operador_proxy'@'%' IDENTIFIED BY '<password>';
CREATE USER IF NOT EXISTS 'usr_consulta_proxy'@'%' IDENTIFIED BY '<password>';
CREATE USER IF NOT EXISTS 'usr_app_proxy'@'%' IDENTIFIED BY '<password>';

-- También se crean para @'localhost' en caso de pruebas locales desde XAMPP/CLI
CREATE USER IF NOT EXISTS 'usr_admin_proxy'@'localhost' IDENTIFIED BY '<password>';
CREATE USER IF NOT EXISTS 'usr_operador_proxy'@'localhost' IDENTIFIED BY '<password>';
CREATE USER IF NOT EXISTS 'usr_consulta_proxy'@'localhost' IDENTIFIED BY '<password>';
CREATE USER IF NOT EXISTS 'usr_app_proxy'@'localhost' IDENTIFIED BY '<password>';

-- 9. Vinculación de cada Rol a su Usuario correspondiente y activación por defecto
GRANT 'rol_admin' TO 'usr_admin_proxy'@'%', 'usr_admin_proxy'@'localhost';
GRANT 'rol_operador' TO 'usr_operador_proxy'@'%', 'usr_operador_proxy'@'localhost';
GRANT 'rol_consulta' TO 'usr_consulta_proxy'@'%', 'usr_consulta_proxy'@'localhost';
GRANT 'rol_app' TO 'usr_app_proxy'@'%', 'usr_app_proxy'@'localhost';

SET DEFAULT ROLE ALL TO
  'usr_admin_proxy'@'%', 'usr_admin_proxy'@'localhost',
  'usr_operador_proxy'@'%', 'usr_operador_proxy'@'localhost',
  'usr_consulta_proxy'@'%', 'usr_consulta_proxy'@'localhost',
  'usr_app_proxy'@'%', 'usr_app_proxy'@'localhost';

FLUSH PRIVILEGES;


-- =============================================================================
-- PARTE I. ACTIVIDAD AUTÓNOMA: GUÍA DE EJECUCIÓN Y PRUEBAS DE SEGURIDAD
-- =============================================================================
-- Ejecute los siguientes bloques para generar las capturas de pantalla
-- solicitadas en el documento de la Fase 2.
-- =============================================================================

-- -----------------------------------------------------------------------------
-- PRUEBA 1: Verificación de permisos y bloqueo de operaciones con `usr_consulta_proxy`
-- (Conéctese a MySQL como: mysql -u usr_consulta_proxy -p ProxyMarket)
-- -----------------------------------------------------------------------------
-- 1.A Consulta permitida sobre las vistas públicas de reportes (EXITOSA):
SELECT * FROM `ProxyMarket`.`vw_Usuarios_Publico`;
SELECT * FROM `ProxyMarket`.`vw_Reporte_Ventas`;

-- 1.B Intento de lectura directa sobre la tabla restringida `users` (DEBE FALLAR):
-- Resultado esperado: ERROR 1142 (42000): SELECT command denied to user 'usr_consulta_proxy' for table 'users'
-- SELECT * FROM `ProxyMarket`.`users`;

-- 1.C Intento de INSERT con el usuario de consulta (DEBE FALLAR):
-- Resultado esperado: ERROR 1142 (42000): INSERT command denied to user 'usr_consulta_proxy' for table 'ticket_items'
-- INSERT INTO `ProxyMarket`.`ticket_items` (`ticket_id`, `id_publicacion_mongo`, `item_title`, `item_type`, `unit_price`, `quantity`, `subtotal`)
-- VALUES (1001, 'test_denied', 'Intento No Autorizado', 'producto', 100.00, 1, 100.00);

-- 1.D Intento de DELETE con el usuario de consulta (DEBE FALLAR):
-- Resultado esperado: ERROR 1142 (42000): DELETE command denied to user 'usr_consulta_proxy' for table 'ticket_items'
-- DELETE FROM `ProxyMarket`.`ticket_items` WHERE `id` = 1;


-- -----------------------------------------------------------------------------
-- PRUEBA 2: Demostración de Cifrado de Columnas SIN llave y CON llave autorizada
-- -----------------------------------------------------------------------------
-- 2.A Consulta de la columna cifrada SIN la llave (o con una llave incorrecta):
SELECT
  `id`,
  `nombre`,
  `email`,
  `password_hash` AS `hash_sha256_con_sal`,
  HEX(`rfc_cifrado`) AS `rfc_cifrado_ilegible_hex`,
  CAST(AES_DECRYPT(`rfc_cifrado`, UNHEX(SHA2('llave_incorrecta_intrusion', 256))) AS CHAR(50)) AS `intento_sin_llave`
FROM `ProxyMarket`.`users`
WHERE `id` IN (1, 2, 3);

-- 2.B Consulta de la columna cifrada CON la llave correcta mediante el procedimiento autorizado:
CALL `ProxyMarket`.`sp_Obtener_Datos_Fiscales`(1, '<password>');
CALL `ProxyMarket`.`sp_Obtener_Datos_Fiscales`(2, '<password>');


-- -----------------------------------------------------------------------------
-- PRUEBA 3: Demostración de Triggers en `Bitacora_Auditoria` con dos usuarios distintos
-- -----------------------------------------------------------------------------
-- 3.A Acción ejecutada por `usr_operador_proxy` (inserción de un nuevo cliente y actualización de teléfono):
INSERT INTO `ProxyMarket`.`users` (
  `email`, `password_salt`, `password_hash`, `nombre`, `apellidop`, `telefono`, `rol`, `rfc_cifrado`
) VALUES (
  'jorge.mendez@proxymarket.mx',
  '5566778899aabbccddeeff0011223344',
  SHA2(CONCAT('<password>', '5566778899aabbccddeeff0011223344'), 256),
  'Jorge', 'Méndez', '7751112233', 'cliente',
  AES_ENCRYPT('MEMJ940810HGR', UNHEX(SHA2('<password>', 256)))
);

UPDATE `ProxyMarket`.`users`
SET `telefono` = '7759998877', `domicilio` = 'Av. Universidad 500, Tulancingo, Hgo.'
WHERE `email` = 'jorge.mendez@proxymarket.mx';

-- 3.B Acción ejecutada por `usr_admin_proxy` (actualización del estado de pago de un ticket):
UPDATE `ProxyMarket`.`tickets`
SET `estado_pago` = 'completado', `auth_code` = 'AUTH-SPEI-OK99'
WHERE `folio` = 'PRX-TKT-20261022-0003';

-- 3.C Consulta de la Bitácora de Auditoría (exclusiva para `usr_admin_proxy`):
SELECT
  `id_bitacora`,
  `tabla_afectada`,
  `operacion`,
  `id_registro_afectado`,
  `usuario_bd`,
  `fecha_hora`,
  `valores_anteriores`,
  `valores_nuevos`
FROM `ProxyMarket`.`Bitacora_Auditoria`
ORDER BY `id_bitacora` DESC;
