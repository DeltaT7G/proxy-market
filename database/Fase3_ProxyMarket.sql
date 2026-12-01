-- =============================================================================
-- UNIVERSIDAD POLITÉCNICA DE TULANCINGO
-- Licenciatura en Ingeniería en Tecnologías de la Información e Innovación Digital
-- Asignatura: Bases de Datos Avanzadas (E-BDAV-2) | Unidad III
-- Proyecto Integrador — Fase 3 de 3: Integración de aplicaciones y bases de datos
-- Docente: Mtra. Gabriela García Velazco
-- =============================================================================
-- Archivo: Fase3_ProxyMarket.sql
-- Gestor Relacional: MySQL 8.0+ / MariaDB (Aiven, Railway, Azure, AWS RDS, TiDB Cloud o Local)
-- Base de Datos: ProxyMarket
--
-- SEGURIDAD Y CONTINUIDAD (Reto 1.1, Reto 1.2, Reto 1.4 y Reto 4.2):
-- 1. Ninguna contraseña real está escrita en este archivo: reemplace `<password>`
--    por una clave robusta al ejecutarlo como administrador en el servidor MySQL
--    en la nube, y configure esa misma clave en la variable de entorno `DB_PASS`.
-- 2. Crea las 3 tablas relacionadas (`users` -> `tickets` -> `ticket_items`),
--    las vistas públicas, los datos semilla y el usuario exclusivo de mínimo
--    privilegio `usr_app_proxy` ANTES del bloque opcional de triggers, garantizando
--    ejecución completa incluso en motores cloud serverless sin `SUPER`/triggers.
-- 3. Incluye bloque opcional de migración para actualizar en sitio una base creada
--    con el script de Fase 2 (`ProyectoF2_ProxyMarket.sql`).
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `ProxyMarket`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `ProxyMarket`;

-- =============================================================================
-- 1. CREACIÓN DE LAS 3 TABLAS RELACIONADAS ENTRE SÍ (RETO 1.2)
-- Relación jerárquica con claves foráneas e integridad referencial:
--   users (1) ──< fk_tickets_user >── (N) tickets (1) ──< fk_items_ticket >── (N) ticket_items
-- =============================================================================

-- -----------------------------------------------------------------------------
-- TABLA 1: `users` (Clientes y Proveedores de ProxyMarket)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(191) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL COMMENT 'Hash BCrypt ($2y$10$...) generado por password_hash() en PHP',
  `password_salt` VARCHAR(64) DEFAULT NULL COMMENT 'Compatibilidad con cuentas SHA2-256 + sal de Fase 2',
  `nombre` VARCHAR(150) NOT NULL,
  `apellidop` VARCHAR(100) DEFAULT NULL,
  `apellidom` VARCHAR(100) DEFAULT NULL,
  `telefono` VARCHAR(50) DEFAULT NULL,
  `domicilio` TEXT DEFAULT NULL,
  `acerca_de` TEXT DEFAULT NULL,
  `rating_average` DECIMAL(3,2) DEFAULT NULL,
  `rating_count` INT NOT NULL DEFAULT 0,
  `rating_sum` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `rfc_cifrado` VARBINARY(256) DEFAULT NULL COMMENT 'Columna sensible opcional cifrada con AES_ENCRYPT',
  `clabe_cifrada` VARBINARY(256) DEFAULT NULL COMMENT 'Columna bancaria opcional cifrada con AES_ENCRYPT',
  `sexo` ENUM('H', 'M', 'O') DEFAULT NULL,
  `servicio` VARCHAR(255) DEFAULT NULL,
  `rol` ENUM('cliente', 'proveedor', 'admin') NOT NULL DEFAULT 'cliente',
  `firebase_uid` VARCHAR(128) DEFAULT NULL UNIQUE COMMENT 'Identificador de vínculo cruzado con documentos en MongoDB Atlas',
  `mongo_user_id` VARCHAR(64) DEFAULT NULL COMMENT 'Alias de compatibilidad con Fase 2',
  `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_rol` (`rol`),
  INDEX `idx_users_uid` (`firebase_uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Tabla 1: Usuarios del marketplace con autenticación BCrypt y perfil';

-- -----------------------------------------------------------------------------
-- TABLA 2: `tickets` (Órdenes y Comprobantes de Compra)
-- Relacionada con `users` mediante clave foránea `fk_tickets_user`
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
  `metodo_pago` VARCHAR(50) NOT NULL DEFAULT 'tarjeta_simulada',
  `tarjeta_ultimos4` VARCHAR(4) DEFAULT NULL,
  `tarjeta_token_cifrado` VARBINARY(256) DEFAULT NULL,
  `auth_code` VARCHAR(50) DEFAULT NULL,
  `transaccion_id` VARCHAR(100) DEFAULT NULL,
  `fecha` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `chk_tickets_totales` CHECK (`subtotal` >= 0 AND `total` >= 0),
  CONSTRAINT `fk_tickets_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX `idx_tickets_fecha` (`fecha`),
  INDEX `idx_tickets_estado` (`estado_pago`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Tabla 2: Encabezado transaccional de tickets de compra vinculado a users(id)';

-- -----------------------------------------------------------------------------
-- TABLA 3: `ticket_items` (Líneas de Detalle de Productos y Servicios por Ticket)
-- Relacionada con `tickets` mediante clave foránea `fk_items_ticket` y vinculada
-- lógicamente a la colección `publicaciones` de MongoDB Atlas (`item_id_firebase`)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ticket_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ticket_id` INT NOT NULL,
  `item_id_firebase` VARCHAR(128) NOT NULL COMMENT 'Referencia cruzada al documento de la colección publicaciones en MongoDB Atlas',
  `item_title` VARCHAR(255) NOT NULL,
  `item_type` ENUM('producto', 'servicio') NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `chk_items_valores` CHECK (`quantity` >= 1 AND `unit_price` >= 0 AND `subtotal` >= 0),
  CONSTRAINT `fk_items_ticket`
    FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`ticket_id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX `idx_items_firebase` (`item_id_firebase`),
  INDEX `idx_items_type` (`item_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Tabla 3: Conceptos adquiridos por ticket vinculados a tickets(ticket_id) y MongoDB';

-- -----------------------------------------------------------------------------
-- TABLA DE AUDITORÍA INMUTABLE (CONTINUIDAD FASE 2)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Bitacora_Auditoria` (
  `id_bitacora` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `tabla_afectada` VARCHAR(64) NOT NULL,
  `operacion` ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
  `id_registro_afectado` VARCHAR(64) NOT NULL,
  `usuario_bd` VARCHAR(128) NOT NULL,
  `fecha_hora` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `valores_anteriores` JSON DEFAULT NULL,
  `valores_nuevos` JSON DEFAULT NULL,
  INDEX `idx_bitacora_tabla_fecha` (`tabla_afectada`, `fecha_hora`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Bitácora forense alimentada automáticamente por triggers';

-- -----------------------------------------------------------------------------
-- NOTA DE MIGRACIÓN DESDE FASE 2 (Descomente SOLO si ejecuta sobre una base ya
-- creada previamente con ProyectoF2_ProxyMarket.sql sin recrear tablas):
-- -----------------------------------------------------------------------------
-- ALTER TABLE `users` MODIFY COLUMN `password_hash` VARCHAR(255) NOT NULL;
-- ALTER TABLE `users` MODIFY COLUMN `password_salt` VARCHAR(64) DEFAULT NULL;
-- ALTER TABLE `users` ADD COLUMN `firebase_uid` VARCHAR(128) DEFAULT NULL UNIQUE;
-- ALTER TABLE `users` ADD COLUMN `acerca_de` TEXT DEFAULT NULL;
-- ALTER TABLE `users` ADD COLUMN `rating_average` DECIMAL(3,2) DEFAULT NULL;
-- ALTER TABLE `users` ADD COLUMN `rating_count` INT NOT NULL DEFAULT 0;
-- ALTER TABLE `users` ADD COLUMN `rating_sum` DECIMAL(10,2) NOT NULL DEFAULT 0.00;
-- UPDATE `users` SET `firebase_uid` = `mongo_user_id` WHERE `firebase_uid` IS NULL AND `mongo_user_id` IS NOT NULL;
-- ALTER TABLE `ticket_items` CHANGE COLUMN `id_publicacion_mongo` `item_id_firebase` VARCHAR(128) NOT NULL;

-- =============================================================================
-- 2. VISTAS PÚBLICAS SIN DATOS SENSIBLES
-- =============================================================================
CREATE OR REPLACE VIEW `vw_Usuarios_Publico` AS
SELECT
  `id` AS `id_usuario`,
  CONCAT(`nombre`, ' ', COALESCE(`apellidop`, '')) AS `nombre_mostrado`,
  `rol`,
  COALESCE(`servicio`, 'No aplica (Cliente)') AS `giro_servicio`,
  `rating_average`,
  `rating_count`,
  `firebase_uid`,
  DATE(`fecha_registro`) AS `fecha_alta`
FROM `users`;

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

-- =============================================================================
-- 3. DATOS SEMILLA INICIALES (Contraseña de prueba: 'Password123!' en BCrypt)
-- =============================================================================
INSERT INTO `users` (
  `id`, `email`, `password_hash`, `nombre`, `apellidop`, `apellidom`,
  `telefono`, `domicilio`, `acerca_de`, `rating_average`, `rating_count`, `rating_sum`,
  `sexo`, `servicio`, `rol`, `firebase_uid`
) VALUES
(
  1, 'carlos.gomez@proxymarket.mx',
  '$2y$10$ESIrLBqKvCQY.X9F0/Qy1.vJhvVBRuweMVNr43xpSYNz59lL0fmV.',
  'Carlos', 'Gómez', 'Martínez',
  '7751234567', 'Av. Juárez 450, Col. Centro, Tulancingo, Hgo.',
  'Cliente frecuente de suministros eléctricos y mantenimiento residencial.', NULL, 0, 0.00,
  'H', NULL, 'cliente', 'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6'
),
(
  2, 'roberto.mendez@proxymarket.mx',
  '$2y$10$ESIrLBqKvCQY.X9F0/Qy1.vJhvVBRuweMVNr43xpSYNz59lL0fmV.',
  'Roberto', 'Méndez', 'Vega',
  '7759876543', 'Calle Hidalgo 120, Col. Reforma, Tulancingo, Hgo.',
  'Ingeniero electricista y distribuidor de herramienta industrial con más de 12 años de experiencia.', 4.90, 14, 68.60,
  'H', 'Soluciones Eléctricas e Industriales Méndez', 'proveedor', 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2'
),
(
  3, 'laura.gomez@proxymarket.mx',
  '$2y$10$ESIrLBqKvCQY.X9F0/Qy1.vJhvVBRuweMVNr43xpSYNz59lL0fmV.',
  'Laura', 'Gómez', 'Ramos',
  '7712349876', 'Blvd. Emiliano Zapata 89, Pachuca, Hgo.',
  'Especialistas en plomería hidrosanitaria, mantenimiento residencial y venta de kits de precisión.', 4.80, 9, 43.20,
  'M', 'Plomería, Soldadura y Herramientas Gómez', 'proveedor', 'bKM3Y7h3iUdURpS70iMSzfI7uUO2'
),
(
  4, 'mariana.torres@proxymarket.mx',
  '$2y$10$ESIrLBqKvCQY.X9F0/Qy1.vJhvVBRuweMVNr43xpSYNz59lL0fmV.',
  'Mariana', 'Torres', 'Domínguez',
  '7753344556', 'Priv. Los Pinos 14, Cuautepec, Hgo.',
  NULL, NULL, 0, 0.00,
  'M', NULL, 'cliente', 'usr_mongo_cli_004'
)
ON DUPLICATE KEY UPDATE
  `nombre` = VALUES(`nombre`),
  `password_hash` = VALUES(`password_hash`),
  `firebase_uid` = VALUES(`firebase_uid`);

INSERT INTO `tickets` (
  `ticket_id`, `folio`, `user_id`, `comprador_nombre`, `comprador_email`,
  `subtotal`, `impuestos`, `total`, `moneda`, `estado_pago`, `metodo_pago`,
  `tarjeta_ultimos4`, `auth_code`, `transaccion_id`, `fecha`
) VALUES
(
  1001, 'PRX-TKT-20261015-0001', 1, 'Carlos Gómez Martínez', 'carlos.gomez@proxymarket.mx',
  1349.50, 0.00, 1349.50, 'MXN', 'completado', 'tarjeta_simulada',
  '9010', 'AUTH-849201', 'TXN-984321AA', '2026-10-15 11:30:00'
),
(
  1002, 'PRX-TKT-20261018-0002', 4, 'Mariana Torres Domínguez', 'mariana.torres@proxymarket.mx',
  1270.00, 0.00, 1270.00, 'MXN', 'completado', 'tarjeta_simulada',
  '4421', 'AUTH-331094', 'TXN-772109BB', '2026-10-18 16:45:00'
)
ON DUPLICATE KEY UPDATE
  `total` = VALUES(`total`),
  `subtotal` = VALUES(`subtotal`);

INSERT INTO `ticket_items` (
  `id`, `ticket_id`, `item_id_firebase`, `item_title`, `item_type`, `unit_price`, `quantity`, `subtotal`
) VALUES
(1, 1001, '-OoTaWWlIZtmQbeuaBCg', 'Taladro Inalámbrico 20V Profesional', 'producto', 899.50, 1, 899.50),
(2, 1001, '-OoTbXXlJAmkQceuaFDh', 'Instalación Eléctrica Residencial Certificada', 'servicio', 450.00, 1, 450.00),
(3, 1002, '-OoThDDlPFnmQieuaQRr', 'Cámara de Seguridad WiFi Exterior 1080p con Visión Nocturna', 'producto', 720.00, 1, 720.00),
(4, 1002, '-OoTfBBlNDmkQgeuaMNn', 'Mantenimiento Preventivo de Aire Acondicionado', 'servicio', 550.00, 1, 550.00)
ON DUPLICATE KEY UPDATE
  `subtotal` = VALUES(`subtotal`);

-- =============================================================================
-- 4. RETO 1.4: USUARIO DE BASE DE DATOS EXCLUSIVO PARA LA APLICACIÓN
--    Principio de Mínimo Privilegio (PoLP) — NO se utiliza root ni administrador
-- =============================================================================
-- Sustituya `<password>` por la contraseña segura definida en su variable `DB_PASS`.

CREATE USER IF NOT EXISTS 'usr_app_proxy'@'%' IDENTIFIED BY '<password>';
CREATE USER IF NOT EXISTS 'usr_app_proxy'@'localhost' IDENTIFIED BY '<password>';

-- Permisos estrictamente mínimos para el CRUD de las 3 tablas operativas y vistas:
-- NO incluye DROP, ALTER, CREATE, GRANT OPTION, SUPER ni acceso directo a Bitacora_Auditoria.
GRANT SELECT, INSERT, UPDATE, DELETE ON `ProxyMarket`.`users` TO 'usr_app_proxy'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON `ProxyMarket`.`tickets` TO 'usr_app_proxy'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON `ProxyMarket`.`ticket_items` TO 'usr_app_proxy'@'%';
GRANT SELECT ON `ProxyMarket`.`vw_Usuarios_Publico` TO 'usr_app_proxy'@'%';
GRANT SELECT ON `ProxyMarket`.`vw_Reporte_Ventas` TO 'usr_app_proxy'@'%';

GRANT SELECT, INSERT, UPDATE, DELETE ON `ProxyMarket`.`users` TO 'usr_app_proxy'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `ProxyMarket`.`tickets` TO 'usr_app_proxy'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `ProxyMarket`.`ticket_items` TO 'usr_app_proxy'@'localhost';
GRANT SELECT ON `ProxyMarket`.`vw_Usuarios_Publico` TO 'usr_app_proxy'@'localhost';
GRANT SELECT ON `ProxyMarket`.`vw_Reporte_Ventas` TO 'usr_app_proxy'@'localhost';

FLUSH PRIVILEGES;

-- Verificación de permisos mínimos otorgados al usuario de la aplicación:
SHOW GRANTS FOR 'usr_app_proxy'@'%';

-- =============================================================================
-- 5. TRIGGERS DE AUDITORÍA AUTOMÁTICA (MYSQL 8 / MARIADB / AIVEN / RAILWAY)
-- Nota: Ubicados al final para que en motores cloud serverless que omiten triggers
-- (ej. TiDB Cloud Serverless) las tablas, datos semilla y usuario `usr_app_proxy`
-- queden 100% creados antes de esta sección.
-- =============================================================================
DROP TRIGGER IF EXISTS `trg_audit_users_insert`;
DROP TRIGGER IF EXISTS `trg_audit_users_update`;
DROP TRIGGER IF EXISTS `trg_audit_users_delete`;
DROP TRIGGER IF EXISTS `trg_audit_tickets_insert`;
DROP TRIGGER IF EXISTS `trg_audit_tickets_update`;
DROP TRIGGER IF EXISTS `trg_audit_tickets_delete`;

DELIMITER $$

CREATE TRIGGER `trg_audit_users_insert` AFTER INSERT ON `users` FOR EACH ROW
BEGIN
  INSERT INTO `Bitacora_Auditoria` (`tabla_afectada`, `operacion`, `id_registro_afectado`, `usuario_bd`, `valores_nuevos`)
  VALUES ('users', 'INSERT', CAST(NEW.id AS CHAR), USER(),
    JSON_OBJECT('id', NEW.id, 'email', NEW.email, 'nombre', NEW.nombre, 'rol', NEW.rol, 'firebase_uid', NEW.firebase_uid));
END$$

CREATE TRIGGER `trg_audit_users_update` AFTER UPDATE ON `users` FOR EACH ROW
BEGIN
  INSERT INTO `Bitacora_Auditoria` (`tabla_afectada`, `operacion`, `id_registro_afectado`, `usuario_bd`, `valores_anteriores`, `valores_nuevos`)
  VALUES ('users', 'UPDATE', CAST(NEW.id AS CHAR), USER(),
    JSON_OBJECT('nombre', OLD.nombre, 'telefono', OLD.telefono, 'domicilio', OLD.domicilio, 'servicio', OLD.servicio),
    JSON_OBJECT('nombre', NEW.nombre, 'telefono', NEW.telefono, 'domicilio', NEW.domicilio, 'servicio', NEW.servicio));
END$$

CREATE TRIGGER `trg_audit_users_delete` AFTER DELETE ON `users` FOR EACH ROW
BEGIN
  INSERT INTO `Bitacora_Auditoria` (`tabla_afectada`, `operacion`, `id_registro_afectado`, `usuario_bd`, `valores_anteriores`)
  VALUES ('users', 'DELETE', CAST(OLD.id AS CHAR), USER(),
    JSON_OBJECT('id', OLD.id, 'email', OLD.email, 'nombre', OLD.nombre, 'rol', OLD.rol));
END$$

CREATE TRIGGER `trg_audit_tickets_insert` AFTER INSERT ON `tickets` FOR EACH ROW
BEGIN
  INSERT INTO `Bitacora_Auditoria` (`tabla_afectada`, `operacion`, `id_registro_afectado`, `usuario_bd`, `valores_nuevos`)
  VALUES ('tickets', 'INSERT', NEW.folio, USER(),
    JSON_OBJECT('ticket_id', NEW.ticket_id, 'folio', NEW.folio, 'user_id', NEW.user_id, 'total', NEW.total, 'estado_pago', NEW.estado_pago));
END$$

CREATE TRIGGER `trg_audit_tickets_update` AFTER UPDATE ON `tickets` FOR EACH ROW
BEGIN
  INSERT INTO `Bitacora_Auditoria` (`tabla_afectada`, `operacion`, `id_registro_afectado`, `usuario_bd`, `valores_anteriores`, `valores_nuevos`)
  VALUES ('tickets', 'UPDATE', NEW.folio, USER(),
    JSON_OBJECT('comprador_nombre', OLD.comprador_nombre, 'total', OLD.total, 'estado_pago', OLD.estado_pago, 'metodo_pago', OLD.metodo_pago),
    JSON_OBJECT('comprador_nombre', NEW.comprador_nombre, 'total', NEW.total, 'estado_pago', NEW.estado_pago, 'metodo_pago', NEW.metodo_pago));
END$$

CREATE TRIGGER `trg_audit_tickets_delete` AFTER DELETE ON `tickets` FOR EACH ROW
BEGIN
  INSERT INTO `Bitacora_Auditoria` (`tabla_afectada`, `operacion`, `id_registro_afectado`, `usuario_bd`, `valores_anteriores`)
  VALUES ('tickets', 'DELETE', OLD.folio, USER(),
    JSON_OBJECT('ticket_id', OLD.ticket_id, 'folio', OLD.folio, 'user_id', OLD.user_id, 'total', OLD.total));
END$$

DELIMITER ;
