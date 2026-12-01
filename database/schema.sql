-- =============================================================================
-- PROXY MARKETPLACE - ESQUEMA DE BASE DE DATOS MYSQL / MARIADB
-- =============================================================================
-- Persistencia relacional para usuarios, tickets de compra y detalle de ítems.
-- Este archivo es idempotente y seguro para múltiples ejecuciones.

CREATE DATABASE IF NOT EXISTS `proxy_marketplace`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `proxy_marketplace`;

-- -----------------------------------------------------------------------------
-- 1. TABLA DE USUARIOS (users)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(191) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `password_salt` VARCHAR(64) DEFAULT NULL,
  `nombre` VARCHAR(150) NOT NULL,
  `apellidop` VARCHAR(100) DEFAULT NULL,
  `apellidom` VARCHAR(100) DEFAULT NULL,
  `telefono` VARCHAR(50) DEFAULT NULL,
  `domicilio` TEXT DEFAULT NULL,
  `acerca_de` TEXT DEFAULT NULL,
  `rating_average` DECIMAL(3,2) DEFAULT NULL,
  `rating_count` INT NOT NULL DEFAULT 0,
  `rating_sum` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `sexo` ENUM('H', 'M', 'O') DEFAULT NULL,
  `servicio` VARCHAR(255) DEFAULT NULL,
  `rol` ENUM('cliente', 'proveedor', 'admin') NOT NULL DEFAULT 'cliente',
  `firebase_uid` VARCHAR(128) DEFAULT NULL UNIQUE,
  `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_rol` (`rol`),
  INDEX `idx_users_firebase_uid` (`firebase_uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Usuarios del marketplace con credenciales BCrypt y roles';

-- -----------------------------------------------------------------------------
-- 2. TABLA DE TICKETS DE COMPRA / ÓRDENES (tickets)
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
  `auth_code` VARCHAR(50) DEFAULT NULL,
  `transaccion_id` VARCHAR(100) DEFAULT NULL,
  `fecha` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_tickets_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX `idx_tickets_fecha` (`fecha`),
  INDEX `idx_tickets_estado` (`estado_pago`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Tickets de compra y órdenes generadas en el checkout';

-- -----------------------------------------------------------------------------
-- 3. TABLA DE DETALLE DE ÍTEMS DE COMPRA (ticket_items)
-- -----------------------------------------------------------------------------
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Líneas de detalle de productos y servicios por ticket';

-- =============================================================================
-- DATOS SEMILLA PARA PRUEBAS Y DEMOSTRACIÓN (SEED DATA)
-- Contraseña para los usuarios semilla: 'Password123!' (BCrypt verificado)
-- =============================================================================
INSERT INTO `users` (`id`, `email`, `password_hash`, `nombre`, `apellidop`, `apellidom`, `telefono`, `domicilio`, `acerca_de`, `rating_average`, `rating_count`, `rating_sum`, `sexo`, `servicio`, `rol`, `firebase_uid`, `fecha_registro`)
VALUES
(1, 'cliente.demo@proxy.test', '$2y$10$ESIrLBqKvCQY.X9F0/Qy1.vJhvVBRuweMVNr43xpSYNz59lL0fmV.', 'Carlos', 'Gómez', 'Martínez', '7751234567', 'Av. Juárez 450, Tulancingo, Hgo.', NULL, NULL, 0, 0.00, 'H', NULL, 'cliente', 'FT3kP9mN2xWqZvL8rJ5sK1dH4gB6', NOW()),
(2, 'proveedor.demo@proxy.test', '$2y$10$ESIrLBqKvCQY.X9F0/Qy1.vJhvVBRuweMVNr43xpSYNz59lL0fmV.', 'Roberto', 'Méndez', 'Vega', '7759876543', 'Calle Hidalgo 120, Tulancingo, Hgo.', 'Ingeniero electricista y proveedor de herramienta industrial con 12 años de experiencia.', 4.90, 14, 68.60, 'H', 'Soluciones Eléctricas e Industriales Méndez', 'proveedor', 'TeuIDvAjRaWHNCWfEzqVu8QssaZ2', NOW())
ON DUPLICATE KEY UPDATE
  `nombre` = VALUES(`nombre`),
  `password_hash` = VALUES(`password_hash`),
  `rol` = VALUES(`rol`);

INSERT INTO `tickets` (`ticket_id`, `folio`, `user_id`, `comprador_nombre`, `comprador_email`, `subtotal`, `impuestos`, `total`, `moneda`, `estado_pago`, `metodo_pago`, `tarjeta_ultimos4`, `auth_code`, `transaccion_id`, `fecha`)
VALUES
(1001, 'PRX-TKT-20261103-0001', 1, 'Carlos Gómez Martínez', 'cliente.demo@proxy.test', 1349.50, 0.00, 1349.50, 'MXN', 'completado', 'tarjeta_simulada', '9010', 'AUTH-849201', 'SIM-TXN-984321', NOW())
ON DUPLICATE KEY UPDATE
  `folio` = VALUES(`folio`),
  `total` = VALUES(`total`);

INSERT INTO `ticket_items` (`id`, `ticket_id`, `item_id_firebase`, `item_title`, `item_type`, `unit_price`, `quantity`, `subtotal`, `created_at`)
VALUES
(1, 1001, '-OoTaWWlIZtmQbeuaBCg', 'Taladro Inalámbrico 20V Profesional', 'producto', 899.50, 1, 899.50, NOW()),
(2, 1001, '-OoTbXXlJAmkQceuaFDh', 'Instalación Eléctrica Residencial Certificada', 'servicio', 450.00, 1, 450.00, NOW())
ON DUPLICATE KEY UPDATE
  `item_title` = VALUES(`item_title`),
  `unit_price` = VALUES(`unit_price`),
  `subtotal` = VALUES(`subtotal`);
