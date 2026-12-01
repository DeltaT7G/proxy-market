# Project Specification: Proxy Marketplace

Proxy is an e-commerce and professional services marketplace platform transforming a legacy service-request application into a hybrid marketplace with real-time publication and inventory management in Firebase, transactional user and order ticket management in MySQL (MariaDB), a reactive shopping cart, a simulated payment gateway, and an automated verification test suite.

---

## 1. Architecture

### 1.1 Overview & System Flow
The application employs a **Hybrid Client-Server Architecture** balancing real-time responsiveness with strict transactional consistency:

```
┌─────────────────────────────────────────────────────────────────────────────────┐
│                                CLIENT BROWSER                                   │
│  Tailwind CSS UI • HTML5 / ES Modules • Responsive Layout • Montserrat Font     │
│                                                                                 │
│   [ muro_cliente.php ]    [ vistapublicacion.php ]    [ carrito.php ]           │
│   Catalog & Search        Product / Service Detail    Interactive Cart          │
│                                                                                 │
│   [ checkout.php ]        [ ticket.php ]              [ perfil_cliente.php ]    │
│   Simulated Payment       Order Receipt & Invoice     User Profile & History    │
│                                                                                 │
│   State Management:                                                             │
│   - localStorage: 'proxy_cart' (Fast UI reactiveness, 0ms latency)             │
│   - Firebase SDK v10.7.1: Real-time listeners & WebSockets                     │
└───────────────────────┬─────────────────────────────────┬───────────────────────┘
                        │                                 │
           REST & SDK   │                    HTTP Fetch   │
           Direct Read  │                    & Sessions   │
                        ▼                                 ▼
┌───────────────────────────────┐       ┌─────────────────────────────────────────┐
│     FIREBASE CLOUD RTDB       │       │       LOCAL PHP BACKEND & REST API      │
│  (NoSQL Realtime Database)    │       │         (Apache 2.4 / PHP 8.3)          │
├───────────────────────────────┤       ├─────────────────────────────────────────┤
│ • /publicaciones/{pubId}      │       │ • api/auth.php (Login, Register, Sess)  │
│   - Tipo (producto/servicio)  │◄──────┤ • api/procesar_pago.php (Orchestration) │
│   - Stock cuantitativo        │  REST │ • api/get_tickets.php (Order History)   │
│   - Disponibilidad            │  Sync │ • db.php (Centralized PDO Connection)   │
│ • /users, /ratings, /chats    │       │ • Native PHP Sessions ($_SESSION)       │
└───────────────────────────────┘       └────────────────────┬────────────────────┘
                                                             │
                                                             │ PDO MySQL
                                                             │ Transactions
                                                             ▼
                                        ┌─────────────────────────────────────────┐
                                        │          MYSQL / MARIADB 10.11          │
                                        │               (Localhost)               │
                                        ├─────────────────────────────────────────┤
                                        │ • users (Credentials, BCrypt hash, rol) │
                                        │ • tickets (Folio, Total, Payment audit) │
                                        │ • ticket_items (Item details, Prices)   │
                                        │ • Strict Foreign Keys & ACID Integrity  │
                                        └─────────────────────────────────────────┘
```

### 1.2 Technology Stack
- **Web Server:** Apache 2.4 (XAMPP for Windows)
- **Backend Language:** PHP 8.3.36 (ZTS Visual C++ 2019 x64)
- **Database Engine:** MariaDB 10.11.16 on `127.0.0.1:3306` (Database: `proxy_marketplace`)
- **Database Driver:** PHP Data Objects (PDO) with `PDO_MYSQL` driver, UTF-8 (`utf8mb4_unicode_ci`)
- **Cloud Persistence:** Firebase Realtime Database (`proxy-8f384-default-rtdb.firebaseio.com`) via modular JavaScript SDK v10.7.1 and PHP cURL REST API
- **Frontend Framework:** Vanilla Modern JavaScript (ES Modules), Tailwind CSS CDN, FontAwesome 6, Glassmorphism design tokens
- **Testing Framework:** Standalone CLI PHP Test Runner (`tests/run_tests.php`) with ANSI formatting and zero external package dependencies

### 1.3 Hybrid Persistence Rationale
1. **Firebase Realtime Database:** Selected for dynamic product/service catalogs, immediate inventory availability reflection across browser tabs, fast client-side filtering, and existing real-time chat/notification listeners.
2. **MySQL / MariaDB:** Selected for relational integrity, secure server-side session authentication with BCrypt hashing, atomic multi-table order transactions (`tickets` + `ticket_items`), inmutable financial auditing, and queryable purchase histories.

---

## 2. Feature Inventory

| ID | Feature / Sub-Feature | Milestone | Source Requirement | Acceptance Criteria Summary |
|---|---|---|---|---|
| **F1.1** | Architecture Diagnostic & Gap Analysis | M1 | R1 | Complete assessment of pre-existing architecture, state, and security gaps. |
| **F1.2** | Master Staged Implementation Plan | M1 | R1 | Step-by-step milestone plan with dependencies, risks, and mitigations in Markdown. |
| **F2.1** | Schema Separation: Product vs. Service | M3 | R2 | Realtime Database publications include formal `tipo: 'producto' \| 'servicio'`. |
| **F2.2** | Stock & Availability Attributes | M3 | R2 | Products enforce numeric `stock >= 0`; services enforce boolean `disponible`. |
| **F2.3** | Publication UI Update & Media Persistence | M3 | R2 | `llenarpublicacion.php`, `vistapublicacion.php`, and `muro_*.php` reflect types and stock. |
| **F2.4** | Atomic Stock Deduction & Out-of-Stock Guard| M3, M5 | R2, R5 | Prevents adding/buying if `qty > stock`; deducts stock upon confirmed purchase. |
| **F3.1** | MySQL DDL Database & Tables Creation | M2 | R3 | Idempotent `schema.sql` creating `users`, `tickets`, `ticket_items` with foreign keys. |
| **F3.2** | Centralized PDO Database Helper | M2 | R3 | `db.php` singleton with environment variables and XAMPP default fallbacks. |
| **F3.3** | Backend Authentication & Password Hashing | M2 | R3 | `api/auth.php` managing register/login with `password_hash()` and PHP `$_SESSION`. |
| **F3.4** | Seed Data for Testing & Demo | M2 | R3 | Initial seed users and reference tickets inserted without duplicate errors. |
| **F4.1** | Reactive Cart State Manager | M4 | R4 | `cart.js` module storing items in `localStorage('proxy_cart')` with validation helpers. |
| **F4.2** | Header Cart Icon & Dynamic Badge | M4 | R4 | `header.html` displays cart icon with live badge counter matching total items. |
| **F4.3** | Interactive Shopping Cart View | M4 | R4 | `carrito.php` providing quantity steppers, item deletion, stock limits, and totals. |
| **F4.4** | Real-time Stock Verification on Cart Load | M4 | R4 | Dynamic sync against Firebase RTDB warning users if items became out of stock. |
| **F5.1** | Simulated Payment Checkout View | M5 | R5 | `checkout.php` with 16-digit card input, expiry, CVV, and rapid preset test buttons. |
| **F5.2** | Mock Payment Gateway Scenarios | M5 | R5 | Simulation logic for Approved cards, Declined cards (`...9999`), and Invalid CVV (`000`). |
| **F5.3** | Checkout Orchestration & Atomic Pipeline | M5 | R5 | `api/procesar_pago.php`: checks stock -> mocks payment -> deducts stock -> creates ticket. |
| **F5.4** | Order Receipt View & Purchase History | M5 | R5 | `ticket.php` printable invoice and MySQL ticket history tab in `perfil_cliente.php`. |
| **F6.1** | Master Test Runner & Reporter | M6 | R6 | `tests/run_tests.php` and `run_tests.ps1` executing via single command, exit code 0/1. |
| **F6.2** | MySQL Operations Test Suite | M6 | R6 | `test_mysql_operations.php` verifying connection, user hashing, tickets, and FKs. |
| **F6.3** | Firebase Inventory Test Suite | M6 | R6 | `test_firebase_inventory.php` verifying stock reading, deduction, and boundaries. |
| **F6.4** | Shopping Cart Operations Test Suite | M6 | R6 | `test_cart_operations.php` verifying add, quantity clamping, delete, and math totals. |
| **F6.5** | Payment Orchestration Test Suite | M6 | R6 | `test_payment_orchestration.php` verifying E2E approved/declined flows and stock sync. |

---

## 3. Milestones Table

| Milestone | Description | Status | Dependencies | Scope & Key Deliverables |
|---|---|---|---|---|
| **M1** | Technical Analysis & Master Plan | **In Progress** | None | `ANALISIS_Y_PLAN_TECNICO.md`, `PROJECT.md`. |
| **M2** | Relational Backend & Auth Persistence | Planned | M1 | `schema.sql`, `db.php`, `api/auth.php`, `api/get_tickets.php`, session integration. |
| **M3** | Firebase Inventory & Publications Refactor | Planned | M1 | `firebase-config.js`, `llenarpublicacion.php`, `vistapublicacion.php`, `muro_*.php`. |
| **M4** | Shopping Cart & UI Navigation Integration | Planned | M3 | `cart.js`, `header.html`, `carrito.php`, dynamic badge and stock boundary enforcement. |
| **M5** | Simulated Payment Gateway & Checkout Flow | Planned | M2, M3, M4 | `checkout.php`, `api/procesar_pago.php`, `ticket.php`, `perfil_cliente.php` tickets tab. |
| **M6** | Automated Test Suite & Final Audit | Planned | M2, M3, M4, M5 | `tests/run_tests.php`, 4 test suites, `run_tests.ps1`, zero-exit-code verification. |

---

## 4. Interface Contracts

### 4.1 Relational Database DDL Contract (`schema.sql`)

```sql
CREATE DATABASE IF NOT EXISTS `proxy_marketplace`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `proxy_marketplace`;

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
```

---

### 4.2 Firebase Realtime Database Data Models

#### Path: `/publicaciones/{pubId}`
```typescript
interface Publication {
  titulo: string;
  tipo: 'producto' | 'servicio';
  stock: number;          // Mandatory for products (>= 0); 1 for services
  disponible: boolean;    // Mandatory for services (true/false)
  precio: number;         // Unit cost > 0
  tipoTrabajo: string;    // Category
  descripcion: string;
  horario: string;
  imagen: string;         // URL or Base64 Data URL
  uidProveedor: string;   // Firebase UID of owner
  status: 'active' | 'deleted' | 'out_of_stock';
  visitas: number;
  fechaCreacion: string;  // ISO 8601 string
}
```

---

### 4.3 REST API Endpoints

#### 1. Authentication API (`api/auth.php`)
- **Login:**
  - Method: `POST` (or `GET` with query params `?action=login`)
  - Payload:
    ```json
    { "action": "login", "email": "user@proxy.test", "password": "Password123!" }
    ```
  - Response:
    ```json
    {
      "success": true,
      "message": "Autenticación exitosa",
      "user": {
        "id": 1,
        "email": "user@proxy.test",
        "nombre": "Carlos Gómez",
        "rol": "cliente",
        "firebase_uid": "fb_uid_01"
      }
    }
    ```
- **Register:**
  - Method: `POST` (`action=register`)
  - Payload: `{ email, password, nombre, apellidop, apellidom, telefono, domicilio, sexo, rol, firebase_uid }`
  - Response: `{ success: true, user_id: 12 }`
- **Session Status:**
  - Method: `GET` (`action=session_status`)
  - Response: `{ logged_in: true, user: { ... } }` or `{ logged_in: false }`
- **Logout:**
  - Method: `POST` (`action=logout`)
  - Response: `{ success: true }`

#### 2. Checkout & Payment Orchestration API (`api/procesar_pago.php`)
- **Method:** `POST`
- **Content-Type:** `application/json`
- **Request Payload:**
  ```json
  {
    "user_id": 1,
    "comprador_nombre": "Carlos Gómez Martínez",
    "comprador_email": "cliente.demo@proxy.test",
    "items": [
      {
        "id": "-OoTaWWlIZtmQbeuaBCg",
        "titulo": "Taladro Inalámbrico 20V",
        "tipo": "producto",
        "precio": 899.50,
        "cantidad": 2
      },
      {
        "id": "-OoTbXXlJAmkQceuaFDh",
        "titulo": "Instalación Eléctrica",
        "tipo": "servicio",
        "precio": 450.00,
        "cantidad": 1
      }
    ],
    "payment": {
      "card_number": "4000123456789010",
      "card_holder": "Carlos Gómez",
      "exp_month": "12",
      "exp_year": "2028",
      "cvv": "123"
    }
  }
  ```
- **Success Response (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Pago simulado aprobado y compra registrada con éxito.",
    "ticket": {
      "ticket_id": 1042,
      "folio": "PRX-TKT-20261103-E4A1B2",
      "subtotal": 2249.00,
      "impuestos": 0.00,
      "total": 2249.00,
      "moneda": "MXN",
      "estado_pago": "completado",
      "metodo_pago": "tarjeta_simulada",
      "tarjeta_ultimos4": "9010",
      "auth_code": "AUTH-893201",
      "fecha": "2026-11-03 14:35:10"
    }
  }
  ```
- **Declined Card Response (HTTP 402):**
  ```json
  {
    "success": false,
    "error_code": "PAYMENT_DECLINED",
    "message": "Fondos insuficientes en la tarjeta simulada (terminación 9999)."
  }
  ```
- **Insufficient Stock Response (HTTP 409):**
  ```json
  {
    "success": false,
    "error_code": "INSUFFICIENT_STOCK",
    "message": "El producto 'Taladro Inalámbrico 20V' solo cuenta con 1 unidades disponibles (se solicitaron 2)."
  }
  ```

#### 3. Tickets Query API (`api/get_tickets.php`)
- **Method:** `GET`
- **Query Params:** `?action=user_tickets&user_id={id}` or `?action=ticket_detail&folio={folio}`
- **Response:** JSON list of tickets or detailed ticket record joined with `ticket_items`.

---

### 4.4 Client-Side Cart Contract (`cart.js` & `localStorage`)

- **Storage Key:** `'proxy_cart'`
- **Item Schema:**
  ```typescript
  interface CartItem {
    id: string;             // Firebase publication key
    titulo: string;
    tipo: 'producto' | 'servicio';
    precio: number;
    cantidad: number;       // Integer >= 1
    stock: number;          // Current available stock limit
    imagen: string;
    uidProveedor: string;
  }
  ```
- **Exported Methods:**
  - `getCart(): CartItem[]`
  - `addToCart(item: CartItem, requestedQty: number): { success: boolean, message: string }`
  - `updateQuantity(itemId: string, newQty: number): void`
  - `removeFromCart(itemId: string): void`
  - `clearCart(): void`
  - `getCartTotals(): { subtotal: number, total: number, itemCount: number }`
  - `updateCartBadge(): void`

---

### 4.5 Automated Test Suite Execution Contract

- **Execution Command:**
  ```powershell
  C:\xampp\php\php.exe tests/run_tests.php
  ```
- **Exit Code Specification:**
  - `0`: All assertions passed across all 4 suites.
  - `1`: At least one test failed or threw an unhandled exception.

---

## 5. Code Layout

```
c:\xampp\htdocs\Proxy/
├── .agents/                      # Agent orchestration metadata (DO NOT PLACE SOURCE CODE HERE)
│   └── teamwork/
│       ├── worker_m1/            # BRIEFING.md, DISPATCH.md, progress.md, handoff.md
│       ├── teamwork_explorer_*/  # Pre-existing survey reports
│       └── ORIGINAL_REQUEST.md   # Official user requirements
│
├── api/                          # Server-Side PHP REST Endpoints
│   ├── auth.php                  # Authentication, registration, and PHP session controller
│   ├── procesar_pago.php         # Orchestrated payment processing, stock decrement & ticket persistence
│   └── get_tickets.php           # User purchase history and ticket retrieval
│
├── config/ (or root helper)
│   └── db.php                    # Centralized PDO Database Singleton / Factory
│
├── tests/                        # Automated Verification Suite (R6)
│   ├── TestHelper.php            # Assertion library, color formatting, mock generators
│   ├── run_tests.php             # Master CLI Test Runner (Exit code 0 on pass)
│   ├── test_mysql_operations.php # Suite 1: MySQL Users, Tickets, and FK Items
│   ├── test_firebase_inventory.php # Suite 2: Firebase RTDB Stock Reading & Decrement
│   ├── test_cart_operations.php  # Suite 3: Cart Logic, Clamping, and Totals Calculation
│   └── test_payment_orchestration.php # Suite 4: End-to-End Payment Simulation & Sync
│
├── assets / icons / graphics
│   ├── Logo.svg
│   ├── logo_proxy_comp.svg
│   ├── Letrasdeproxy.svg
│   ├── service_placeholder.png
│   └── fondo_*.svg
│
├── scripts & modules
│   ├── cart.js                   # Reactive Shopping Cart Engine (R4)
│   ├── firebase-config.js        # Firebase Modular SDK v10.7.1 Configuration & Exports
│   ├── utils-calificaciones.js   # Rating and review calculations
│   └── utils-notificaciones.js   # Real-time notification badge listener
│
├── templates & views
│   ├── header.html               # Global navigation header with Shopping Cart Icon & Badge
│   ├── inicio.php                # Landing page
│   ├── login.php                 # Dual MySQL + Firebase login interface
│   ├── registro_cliente.php      # Customer registration
│   ├── registro_proveedor.php    # Provider registration
│   ├── muro_cliente.php          # Marketplace catalog with product/service filters & badges
│   ├── muro_publicaciones.php    # Provider dashboard with stock indicators
│   ├── llenarpublicacion.php     # Publication editor with Product/Service and Stock inputs
│   ├── vistapublicacion.php      # Detailed view with Quantity stepper & "Add to Cart"
│   ├── carrito.php               # Dedicated Shopping Cart view (R4)
│   ├── checkout.php              # Dedicated Simulated Payment Gateway view (R5)
│   ├── ticket.php                # Order Receipt & Printable Invoice view (R5)
│   ├── perfil_cliente.php        # Customer profile with "Mis Comprobantes / Tickets" tab
│   ├── perfil_proveedor.php      # Provider profile
│   ├── Historial.php             # Unified hiring and sales history
│   └── mensajes.php              # Real-time chat (Ably + Firebase)
│
├── database scripts
│   ├── schema.sql                # Complete MySQL DDL & Seed Data (R3)
│   └── seed_firebase_data.php    # Firebase test publication seeder
│
├── run_tests.ps1                 # Root PowerShell wrapper for automated testing
├── ANALISIS_Y_PLAN_TECNICO.md    # Master Technical Analysis & Implementation Plan (R1)
├── PROJECT.md                    # Architecture, Contracts & Feature Layout (This file)
└── styles.css                    # Tailwind CSS custom additions & theme styles
```

---
*End of PROJECT.md.*
