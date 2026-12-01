# Universidad Politécnica de Tulancingo
**División de Ingenierías — Licenciatura en Ingeniería en Tecnologías de la Información e Innovación Digital**
- **Asignatura:** Bases de datos en la nube
- **Unidad 2:** Bases de datos no relacionales en la nube
- **Proyecto Integrador — Fase 2 de 3:** Seguridad relacional y base de datos no relacional
- **Docente:** MTI Gabriela García Velazco
- **Caso de Estudio:** ProxyMarket (Marketplace híbrido de productos ferreteros/electrónicos y servicios técnicos profesionales)
- **Nombre de la Base de Datos (Relacional y NoSQL):** `ProxyMarket`
- **Scripts Entregables:** [ProyectoF2_ProxyMarket.sql](file:///c:/xampp/htdocs/Proxy/ProyectoF2_ProxyMarket.sql) y [ProyectoF2_ProxyMarket.js](file:///c:/xampp/htdocs/Proxy/ProyectoF2_ProxyMarket.js)

---

## 0. Actualizaciones de la Fase 1 y Continuidad del Proyecto

En atención a la continuidad del proyecto integrador y la migración de la capa no relacional (que originalmente prototipaba catálogos, reseñas y chats en Firebase Realtime Database) hacia **MongoDB Atlas**, se realizaron las siguientes actualizaciones sobre el esquema relacional en **MySQL 8.0**:

1. **Homologación del nombre de la base de datos (`ProxyMarket`):** Tanto el esquema en MySQL como la base de datos en el clúster de MongoDB Atlas utilizan exactamente el identificador `ProxyMarket` para facilitar la integración desde el backend PHP en la Fase 3.
2. **Actualización de referencias cruzadas (FK lógicas híbridas):**
   - En la tabla `users`, la columna `firebase_uid` se actualizó a `mongo_user_id` (`VARCHAR(64) UNIQUE`) para vincular el perfil transaccional con la actividad del usuario en MongoDB Atlas.
   - En la tabla `ticket_items`, la columna `item_id_firebase` se actualizó a `id_publicacion_mongo` (`VARCHAR(64) NOT NULL`) para referenciar el identificador de documento (`codigo_publicacion`) de la colección `publicaciones` en MongoDB.
3. **Incorporación de seguridad criptográfica en el DDL:**
   - Se añadió la columna `password_salt` (`CHAR(32) NOT NULL`) junto con `password_hash` (`CHAR(64) NOT NULL`) en `users` para implementar hash `SHA2-256` con sal por usuario.
   - Se añadieron las columnas binarias `rfc_cifrado` (`VARBINARY(256)`) y `clabe_cifrada` (`VARBINARY(256)`) en `users`, así como `tarjeta_token_cifrado` (`VARBINARY(256)`) en `tickets`, para proteger datos fiscales y financieros mediante cifrado simétrico `AES_ENCRYPT`.
4. **Incorporación de la tabla `Bitacora_Auditoria`:** Se añadió al DDL la tabla inmutable de auditoría con columnas tipo `JSON` (`valores_anteriores` y `valores_nuevos`) alimentada por 6 *triggers* automáticos.

---

## Parte I. Seguridad de la Base de Datos Relacional (MySQL 8)

### A. Matriz de Privilegios e Identificación de Datos Sensibles

#### 1. Actores y Roles Definidos
A partir de los actores identificados en la Fase 1 para **ProxyMarket**, se definieron **4 roles** en MySQL bajo el **Principio de Mínimo Privilegio (PoLP)**:
- **`rol_admin` (`usr_admin_proxy`):** Administrador de la base de datos del proyecto. Gestiona las tablas operativas y audita la bitácora, pero no posee permisos `SUPER` del servidor ni puede alterar/borrar la bitácora de auditoría.
- **`rol_operador` (`usr_operador_proxy`):** Personal de soporte y atención al cliente/proveedor. Registra usuarios, actualiza datos de contacto, emite tickets y verifica datos fiscales mediante procedimiento almacenado, pero tiene prohibido eliminar registros (`DELETE`) o modificar tickets emitidos.
- **`rol_consulta` (`usr_consulta_proxy`):** Analista de inteligencia de negocio y reportes. Solo tiene acceso `SELECT` a vistas públicas y de resumen financiero que omiten columnas confidenciales.
- **`rol_app` (`usr_app_proxy`):** Cuenta de servicio para la aplicación web PHP de la Fase 3. Posee únicamente los permisos necesarios para autenticar usuarios, actualizar perfiles y registrar compras (`tickets` y `ticket_items`), sin privilegios de eliminación ni acceso a la bitácora.

#### 2. Matriz de Privilegios (Formato Anexo A)

| Tabla / Objeto | `rol_admin` | `rol_operador` | `rol_consulta` | `rol_app` | Justificación (Principio de Mínimo Privilegio) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **`users`** | `SELECT`, `INSERT`, `UPDATE`, `DELETE` | `SELECT`, `INSERT`, `UPDATE` | — | `SELECT`, `INSERT`, `UPDATE` | El operador y la app registran y actualizan usuarios pero no pueden eliminarlos; el rol de consulta no accede a la tabla base porque contiene hashes, teléfono, domicilio y RFC cifrado. |
| **`vw_Usuarios_Publico`** | `SELECT` | `SELECT` | `SELECT` | `SELECT` | Vista restringida sin `email`, `telefono`, `domicilio`, `password_hash` ni `rfc_cifrado`, diseñada específicamente para que `rol_consulta` genere reportes sin exponer datos personales (PII). |
| **`tickets`** | `SELECT`, `INSERT`, `UPDATE`, `DELETE` | `SELECT`, `INSERT` | — | `SELECT`, `INSERT` | Un pago/ticket emitido es un comprobante financiero: el operador y la app lo registran (`INSERT`) y consultan (`SELECT`), pero no pueden alterarlo ni borrarlo; consulta usa la vista de ventas. |
| **`ticket_items`** | `SELECT`, `INSERT`, `UPDATE`, `DELETE` | `SELECT`, `INSERT` | `SELECT` | `SELECT`, `INSERT` | Desglose de artículos vendidos (no contiene PII). El operador y la app insertan líneas al confirmar compra; consulta solo lee para estadísticas por producto/servicio. |
| **`vw_Reporte_Ventas`** | `SELECT` | `SELECT` | `SELECT` | — | Vista agregada de ingresos que oculta `comprador_email`, `tarjeta_ultimos4`, `tarjeta_token_cifrado` y `auth_code`. Permite análisis financiero seguro para `rol_consulta`. |
| **` sp_Obtener_Datos_Fiscales`** | `EXECUTE` | `EXECUTE` | — | — | Procedimiento almacenado que descifra `rfc_cifrado` y `clabe_cifrada` al proporcionar la llave. Solo el administrador y el operador de facturación/pagos pueden ejecutarlo. |
| **`Bitacora_Auditoria`** | `SELECT` | — | — | — | Registro forense generado exclusivamente por triggers. Solo `rol_admin` puede consultarla (`SELECT`); ningún rol tiene permisos `UPDATE` o `DELETE` para garantizar su inmutabilidad. |

#### 3. Identificación y Tratamiento de Columnas Sensibles

| Tabla | Columna Sensible | Clasificación | Tratamiento Aplicado en MySQL 8 |
| :--- | :--- | :--- | :--- |
| `users` | `password_hash`, `password_salt` | Credencial de autenticación | Almacenamiento irreversible mediante **Hash SHA2-256 con sal aleatoria** (`SHA2(CONCAT('<password>', password_salt), 256)`). Nunca se guarda en texto plano. |
| `users` | `rfc_cifrado` | Dato fiscal confidencial (PII) | **Cifrado simétrico de columna** con `AES_ENCRYPT(rfc, UNHEX(SHA2('<password>', 256)))` en tipo `VARBINARY(256)`. Descifrado restringido vía `sp_Obtener_Datos_Fiscales`. |
| `users` | `clabe_cifrada` | Dato bancario / financiero | **Cifrado simétrico de columna** con `AES_ENCRYPT(clabe, UNHEX(SHA2('<password>', 256)))` para liquidación de pagos a proveedores. |
| `users` | `email`, `telefono`, `domicilio` | Datos personales de contacto (PII) | **Enmascaramiento por omisión en vista**: excluidos de `vw_Usuarios_Publico` y bloqueados para `rol_consulta`. Auditados ante cualquier cambio con `trg_audit_users_update`. |
| `tickets` | `tarjeta_token_cifrado` | Dato financiero de pago | **Cifrado simétrico de columna** con `AES_ENCRYPT()` y retención únicamente de los últimos 4 dígitos en `tarjeta_ultimos4`. |

---

### B, C y D. Implementación de Seguridad, Auditoría y Cifrado

Todo el código ejecutable se encuentra en [ProyectoF2_ProxyMarket.sql](file:///c:/xampp/htdocs/Proxy/ProyectoF2_ProxyMarket.sql).

#### Comparativa Extra: Bitácora por Triggers vs. Auditoría Nativa del Gestor / Nube
> [!NOTE]
> **Punto Extra (Sección C):** Comparación entre la auditoría por *triggers* implementada en `Bitacora_Auditoria` y la auditoría nativa (como *Azure Database for MySQL Audit Logs* / *SQL Server Audit*):
> - **Bitácora por Triggers (`Bitacora_Auditoria`):** Captura con precisión milimétrica el **estado anterior (`OLD`) y el estado nuevo (`NEW`)** a nivel de fila en formato JSON para operaciones DML (`INSERT`, `UPDATE`, `DELETE`) sobre tablas críticas (`users` y `tickets`). Es portable entre cualquier instancia de MySQL/MariaDB, pero no registra consultas `SELECT` ni intentos fallidos de inicio de sesión, y añade una ligera sobrecarga transaccional dentro del mismo motor.
> - **Auditoría Nativa en la Nube (DBaaS Audit Logs):** Opera a nivel de motor/infraestructura fuera del alcance de los usuarios de la base de datos. Registra conexiones, intentos de login fallidos, sentencias DDL (`GRANT`, `REVOKE`, `DROP`) y consultas `SELECT` sobre tablas sensibles, enviando los eventos a almacenamiento inmutable externo (*Azure Monitor / AWS CloudWatch*), aunque por defecto no almacena el comparativo columna por columna de los valores `OLD` y `NEW` como lo hace un trigger. Ambas estrategias se complementan en producción.

#### Explicación de Cifrado en Reposo (TDE / Nube) vs. Cifrado de Columnas
> [!IMPORTANT]
> **Explicación en Bitácora (Sección D):**
> 1. **¿Qué protege el cifrado en reposo (TDE / cifrado del servicio DBaaS en la nube)?**
>    Protege los archivos físicos de datos (`.ibd`), registros de transacciones (*redo/undo logs*) y respaldos automáticos almacenados en los discos del proveedor en la nube contra el robo físico de medios o el acceso no autorizado al sistema de archivos subyacente. En servicios DBaaS modernos (como *Azure Database for MySQL*, *Amazon RDS*, *Google Cloud SQL* y *MongoDB Atlas*), el cifrado en reposo con **AES-256 está activo por defecto** de manera transparente. Sin embargo, **no protege** contra un atacante o usuario interno que ya haya iniciado sesión en el gestor de base de datos con permisos `SELECT`, pues el motor descifra las páginas en memoria de forma transparente al leerlas.
> 2. **¿Qué protege el cifrado de columnas (`AES_ENCRYPT` / `AES_DECRYPT`)?**
>    Protege datos altamente sensibles (`rfc_cifrado`, `clabe_cifrada`, `tarjeta_token_cifrado`) **incluso frente a usuarios con acceso a la base de datos**, administradores de sistemas o inyecciones SQL de lectura. Aunque alguien ejecute `SELECT * FROM users`, solo obtendrá bytes binarios ilegibles (`VARBINARY`) a menos que posea explícitamente la llave criptográfica secreta (`<password>`) y autorización para ejecutar la función de descifrado.

---

## Parte II. Base de Datos No Relacional (MongoDB Atlas)

### E. Identificación y Justificación de los Datos Semiestructurados (Migración de Firebase a MongoDB)

En la arquitectura original del proyecto, la información dinámica residía en nodos JSON dentro de Firebase Realtime Database (`/publicaciones`, `/ratings`, `/solicitudes`, `/chats`). Al evolucionar hacia **MongoDB Atlas** en la Fase 2, se mantiene en **MySQL (`ProxyMarket`)** todo lo estrictamente transaccional y financiero (`users`, `tickets`, `ticket_items`), mientras que en **MongoDB Atlas (`ProxyMarket`)** se modelan **3 colecciones orientadas a documentos** que absorben y enriquecen la información semiestructurada:

| Colección en MongoDB Atlas | Origen en Firebase RTDB | ¿Por qué es mejor un modelo de documentos que una tabla relacional? (Criterios Técnicos) | Relación con la Base Relacional (MySQL) |
| :--- | :--- | :--- | :--- |
| **`publicaciones`** (Colección Principal) | `/publicaciones/{pubId}` | **1. Estructura variable y polimorfismo (`atributos_especificos`):** En ProxyMarket conviven productos físicos (taladros con `voltaje`, `rpm_max`, `incluye_baterias`; bombas hidráulicas con `flujo_max_lpm`) y servicios profesionales (electricistas con `norma_cumplimiento`, `tiempo_respuesta_horas`; carpintería con `tipos_madera_manejados`, `incluye_render_3d`). En SQL esto obligaría a decenas de columnas `NULL` o complejas tablas EAV.<br>**2. Anidamiento y arreglos:** Incluye `ubicacion_cobertura` embebida, arreglo de `etiquetas` de búsqueda y arreglo `galeria_multimedia` que se leen en una sola operación sin `JOIN`.<br>**3. Patrón de consulta:** Lectura intensiva de catálogo con filtros combinados por categoría, municipio y etiquetas. | • `id_proveedor_sql` (`Int32`) $\rightarrow$ FK lógica hacia `users(id)` en MySQL.<br>• `codigo_publicacion` (`String`) $\leftarrow$ Referenciado por `ticket_items(id_publicacion_mongo)` en MySQL. |
| **`resenas_calificaciones`** | `/ratings/{provUid}/{cliUid}` | **1. Anidamiento natural (`respuesta_proveedor`):** La réplica del proveedor depende 1 a 1 de la reseña del cliente y siempre se visualiza junto a ella.<br>**2. Esquema flexible por tipo de evaluación:** Las reseñas de productos incluyen métricas de `evaluacion_producto` (`empaque_intacto`), mientras que las de servicios en sitio evalúan `evaluacion_servicio_sitio` (`puntualidad_min`, `dejo_area_limpia`, `uso_epp`).<br>**3. Arreglos de etiquetas:** Clasificación rápida mediante `etiquetas` (`["puntual", "limpio"]`). | • `id_cliente_sql` (`Int32`) $\rightarrow$ FK lógica hacia `users(id)` en MySQL.<br>• `id_proveedor_sql` (`Int32`) $\rightarrow$ FK lógica hacia `users(id)` en MySQL.<br>• `folio_ticket_sql` (`String`) $\rightarrow$ FK lógica hacia `tickets(folio)` en MySQL.<br>• `codigo_publicacion` $\rightarrow$ Referencia a `publicaciones`. |
| **`solicitudes_chats`** | `/solicitudes`, `/chats` e `/historial` | **1. Alta frecuencia de escritura y crecimiento dinámico (`mensajes`):** Cada interacción cliente-proveedor agrega mensajes con `$push` sobre un arreglo embebido sin bloqueos de tablas relacionales.<br>**2. Cohesión de datos (`cotizacion` + `mensajes`):** Al abrir una ventana de seguimiento o chat en la app, se recupera en una sola lectura el estado de la solicitud, el presupuesto acordado (`cotizacion`) y el hilo completo de mensajes. | • `id_cliente_sql` (`Int32`) $\rightarrow$ FK lógica hacia `users(id)` en MySQL.<br>• `id_proveedor_sql` (`Int32`) $\rightarrow$ FK lógica hacia `users(id)` en MySQL.<br>• `codigo_publicacion` $\rightarrow$ Referencia a `publicaciones`. |

---

### F. Modelo de Documentos, Justificación Embeber vs. Referenciar y Diccionario de Colecciones

#### 1. Documentos de Ejemplo en JSON y Justificación de Embeber vs. Referenciar

##### Colección 1: `publicaciones`
```json
{
  "_id": { "$oid": "67281a000000000000000001" },
  "codigo_publicacion": "-OoTaWWlIZtmQbeuaBCg",
  "titulo": "Taladro Inalámbrico 20V Profesional",
  "tipo": "producto",
  "categoria": "Herramientas",
  "precio": 899.50,
  "stock": 15,
  "disponible": true,
  "id_proveedor_sql": 2,
  "uid_proveedor_legacy": "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
  "descripcion": "Taladro percutor atornillador inalámbrico de 20V con 2 baterías de litio, cargador rápido y maletín de transporte.",
  "horario_atencion": "Lunes a Sábado 9:00 - 18:00",
  "estado": "active",
  "visitas": 58,
  "etiquetas": ["taladro", "inalámbrico", "20V", "percutor", "batería litio"],
  "ubicacion_cobertura": {
    "municipio": "Tulancingo de Bravo",
    "estado": "Hidalgo",
    "radio_cobertura_km": 40,
    "modalidad": "hibrido"
  },
  "atributos_especificos": {
    "marca": "DeWalt Industrial",
    "modelo": "DCD778-20V",
    "voltaje": "20V MAX",
    "rpm_max": 1750,
    "peso_kg": 1.52,
    "incluye_baterias": 2,
    "garantia_meses": 24
  },
  "galeria_multimedia": [
    {
      "url": "https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&fit=crop&w=800&q=80",
      "es_principal": true
    }
  ],
  "fecha_creacion": { "$date": "2026-04-12T07:50:22Z" }
}
```
- **Justificación de Embeber vs. Referenciar en `publicaciones`:**
  - **Se embeben** `ubicacion_cobertura`, `atributos_especificos`, `etiquetas` y `galeria_multimedia` porque son propiedades intrínsecas de una única publicación, tienen cardinalidad acotada y siempre se consultan junto con el detalle del producto/servicio en la vista `vistapublicacion.php`.
  - **Se referencia** al proveedor mediante `id_proveedor_sql` (hacia `users.id` en MySQL) y las reseñas en una colección separada (`resenas_calificaciones`) para evitar duplicar datos sensibles/credenciales del proveedor en cada publicación y evitar que el documento crezca indefinidamente a medida que acumula cientos de reseñas.

##### Colección 2: `resenas_calificaciones`
```json
{
  "_id": { "$oid": "67281a000000000000000101" },
  "codigo_publicacion": "-OoTbXXlJAmkQceuaFDh",
  "id_cliente_sql": 1,
  "id_proveedor_sql": 2,
  "folio_ticket_sql": "PRX-TKT-20261015-0001",
  "calificacion": 5,
  "comentario": "Corrigieron el corto en el centro de carga y balancearon las fases en menos de dos horas.",
  "verificada_compra": true,
  "etiquetas": ["puntual", "profesional", "limpio"],
  "respuesta_proveedor": {
    "texto": "Fue un gusto atenderte Carlos, quedamos a tus órdenes para cualquier revisión futura.",
    "fecha": { "$date": "2026-10-16T10:00:00Z" },
    "usuario": "Ana Sofía López"
  },
  "evaluacion_servicio_sitio": {
    "puntualidad_min": 5,
    "dejo_area_limpia": true,
    "uso_epp": true
  },
  "fecha": { "$date": "2026-10-15T20:10:00Z" }
}
```
- **Justificación de Embeber vs. Referenciar en `resenas_calificaciones`:**
  - **Se embeben** `respuesta_proveedor` y `evaluacion_servicio_sitio` (o `evaluacion_producto`) porque tienen una relación 1:1 exclusiva con la reseña y se leen siempre al mostrar la opinión en pantalla.
  - **Se referencian** la publicación (`codigo_publicacion`), el cliente (`id_cliente_sql`), el proveedor (`id_proveedor_sql`) y el comprobante de compra (`folio_ticket_sql`) porque pertenecen a entidades independientes con ciclos de vida propios y permiten hacer agregaciones de reputación por proveedor sin escanear toda la colección de publicaciones.

##### Colección 3: `solicitudes_chats`
```json
{
  "_id": { "$oid": "67281a000000000000000201" },
  "codigo_solicitud": "SOL-2026-001",
  "canal_ably_legacy": "chat_-OoTbXXlJAmkQceuaFDh_usr_mongo_cli_001",
  "codigo_publicacion": "-OoTbXXlJAmkQceuaFDh",
  "titulo_publicacion": "Instalación Eléctrica Residencial Certificada",
  "id_cliente_sql": 1,
  "id_proveedor_sql": 2,
  "estado_solicitud": "completada",
  "prioridad": "alta",
  "cotizacion": {
    "monto_acordado": 450.00,
    "moneda": "MXN",
    "incluye_materiales": false,
    "fecha_visita_programada": { "$date": "2026-10-15T10:00:00Z" }
  },
  "etiquetas_seguimiento": ["urgente", "pagado", "garantia_activa"],
  "mensajes": [
    {
      "remitente_id_sql": 1,
      "rol": "cliente",
      "texto": "Hola Ana Sofía, se bota la pastilla principal cuando prendo el horno.",
      "fecha": { "$date": "2026-10-14T19:00:00Z" },
      "leido": true
    },
    {
      "remitente_id_sql": 2,
      "rol": "proveedor",
      "texto": "Hola Carlos, seguro tienes desbalanceada la carga en esa fase. Puedo ir mañana a las 10 AM.",
      "fecha": { "$date": "2026-10-14T19:05:00Z" },
      "leido": true
    }
  ],
  "fecha_creacion": { "$date": "2026-10-14T19:00:00Z" }
}
```
- **Justificación de Embeber vs. Referenciar en `solicitudes_chats`:**
  - **Se embeben** el subdocumento `cotizacion` y el arreglo de `mensajes` dentro de la solicitud de servicio porque en el dominio de ProxyMarket una negociación de servicio consta de entre 2 y 30 mensajes acotados a esa solicitud específica, permitiendo cargar la ventana de chat (`mensajes.php`) en una sola consulta por `codigo_solicitud`.
  - **Se referencian** `id_cliente_sql`, `id_proveedor_sql` y `codigo_publicacion` para vincular la negociación con los usuarios relacionales en MySQL y el catálogo en MongoDB.

---

#### 2. Diccionario de Colecciones (Formato Anexo B)

##### Tabla B.1 — Colección: `publicaciones`
*Almacena el catálogo de productos físicos y servicios profesionales con inventario y especificaciones variables. Relación: `id_proveedor_sql` $\rightarrow$ tabla `users(id)` (MySQL) y `codigo_publicacion` $\leftarrow$ tabla `ticket_items(id_publicacion_mongo)` (MySQL).*

| Campo | Tipo BSON | Obligatorio | Descripción | Ejemplo | Origen / Relación |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `_id` | `ObjectId` | Sí | Identificador único del documento en MongoDB. | `ObjectId("67281a...")` | Generado por MongoDB |
| `codigo_publicacion` | `String` | Sí | Clave única de la publicación (preserva ID de Firebase). | `"-OoTaWWlIZtmQbeuaBCg"` | FK lógica $\leftarrow$ `ticket_items(id_publicacion_mongo)` |
| `titulo` | `String` | Sí | Nombre comercial del producto o servicio. | `"Taladro Inalámbrico 20V Profesional"` | Validador: `minLength: 5` |
| `tipo` | `String` | Sí | Clasificación operativa del ítem en el catálogo. | `"producto"` | Validador `enum`: `["producto", "servicio"]` |
| `categoria` | `String` | Sí | Categoría técnica dentro del marketplace. | `"Herramientas"` | Validador `enum` (7 categorías oficiales) |
| `precio` | `Double` | Sí | Precio unitario o tarifa base en pesos mexicanos. | `899.50` | Validador: `minimum: 1`, `maximum: 100000` |
| `stock` | `Int32` | Sí | Unidades disponibles en inventario (`1` para servicios activos). | `15` | Validador: `minimum: 0` |
| `disponible` | `Boolean` | Sí | Bandera booleana de disponibilidad inmediata. | `true` | Validador: `bsonType: "bool"` |
| `id_proveedor_sql` | `Int32` | Sí | Identificador del proveedor propietario de la publicación. | `2` | FK lógica $\rightarrow$ `users(id)` (base relacional) |
| `uid_proveedor_legacy` | `String` | No | UID histórico de Firebase Auth conservado por trazabilidad. | `"TeuIDvAjRaWHNCWfEzqVu8QssaZ2"` | Migración Firebase RTDB |
| `descripcion` | `String` | No | Descripción detallada del alcance o características. | `"Taladro percutor atornillador..."` | — |
| `horario_atencion` | `String` | No | Días y horas de despacho o atención técnica. | `"Lunes a Sábado 9:00 - 18:00"` | — |
| `estado` | `String` | Sí | Estado del ciclo de vida de la publicación. | `"active"` | Validador `enum`: `["active", "out_of_stock", "paused", "deleted"]` |
| `visitas` | `Int32` | No | Contador acumulado de visualizaciones de la publicación. | `58` | — |
| `etiquetas` | `Array<String>` | No | Palabras clave para filtrado y búsqueda semántica. | `["taladro", "20V", "percutor"]` | Arreglo de valores |
| `ubicacion_cobertura` | `Object` | Sí | Municipio, estado, radio en km y modalidad de entrega. | `{ "municipio": "Tulancingo de Bravo", "estado": "Hidalgo", "radio_cobertura_km": 40, "modalidad": "hibrido" }` | Documento embebido obligatorio |
| `atributos_especificos` | `Object` | No | Especificaciones técnicas variables según el tipo de artículo/servicio. | `{ "marca": "DeWalt", "voltaje": "20V MAX", "rpm_max": 1750 }` | Documento embebido (Esquema flexible) |
| `galeria_multimedia` | `Array<Object>` | No | Lista de imágenes asociadas con indicador de foto principal. | `[{ "url": "https://...", "es_principal": true }]` | Arreglo de documentos embebidos |
| `fecha_creacion` | `Date` | Sí | Fecha y hora de registro de la publicación. | `ISODate("2026-04-12T07:50:22Z")` | — |

##### Tabla B.2 — Colección: `resenas_calificaciones`
*Almacena las calificaciones, comentarios, métricas de evaluación y respuestas de los proveedores. Relación: `id_cliente_sql` y `id_proveedor_sql` $\rightarrow$ `users(id)` (MySQL); `folio_ticket_sql` $\rightarrow$ `tickets(folio)` (MySQL); `codigo_publicacion` $\rightarrow$ `publicaciones` (MongoDB).*

| Campo | Tipo BSON | Obligatorio | Descripción | Ejemplo | Origen / Relación |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `_id` | `ObjectId` | Sí | Identificador del documento. | `ObjectId("67281a...")` | Generado por MongoDB |
| `codigo_publicacion` | `String` | Sí | Publicación evaluada por el cliente. | `"-OoTaWWlIZtmQbeuaBCg"` | Referencia $\rightarrow$ `publicaciones(codigo_publicacion)` |
| `id_cliente_sql` | `Int32` | Sí | Cliente que emite la reseña. | `1` | FK lógica $\rightarrow$ `users(id)` (MySQL) |
| `id_proveedor_sql` | `Int32` | Sí | Proveedor evaluado. | `2` | FK lógica $\rightarrow$ `users(id)` (MySQL) |
| `folio_ticket_sql` | `String` | No | Folio del ticket de compra que respalda la reseña. | `"PRX-TKT-20261015-0001"` | FK lógica $\rightarrow$ `tickets(folio)` (MySQL) |
| `calificacion` | `Int32` | Sí | Puntuación entera otorgada al producto/servicio (1 a 5). | `5` | Validador: `minimum: 1`, `maximum: 5` |
| `comentario` | `String` | Sí | Opinión redactada por el comprador. | `"Excelente taladro, las dos baterías..."` | — |
| `verificada_compra` | `Boolean` | No | Indica si la reseña proviene de un ticket pagado. | `true` | — |
| `etiquetas` | `Array<String>` | No | Atributos destacados por el comprador en la reseña. | `["rápido", "excelente calidad"]` | Arreglo de valores |
| `respuesta_proveedor` | `Object` | No | Réplica oficial del proveedor (`texto`, `fecha`, `usuario`). | `{ "texto": "¡Muchas gracias...", "fecha": ISODate("..."), "usuario": "Ana Sofía López" }` | Documento embebido |
| `evaluacion_producto` / `evaluacion_servicio_sitio` | `Object` | No | Métricas específicas según se evalúe un producto físico o un servicio a domicilio. | `{ "puntualidad_min": 5, "dejo_area_limpia": true, "uso_epp": true }` | Documento embebido (Esquema flexible) |
| `fecha` | `Date` | Sí | Fecha y hora de emisión de la reseña. | `ISODate("2026-10-15T18:30:00Z")` | — |

##### Tabla B.3 — Colección: `solicitudes_chats`
*Almacena las solicitudes de servicio, presupuestos acordados y el historial de mensajes entre cliente y proveedor. Relación: `id_cliente_sql` y `id_proveedor_sql` $\rightarrow$ `users(id)` (MySQL); `codigo_publicacion` $\rightarrow$ `publicaciones` (MongoDB).*

| Campo | Tipo BSON | Obligatorio | Descripción | Ejemplo | Origen / Relación |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `_id` | `ObjectId` | Sí | Identificador del documento. | `ObjectId("67281a...")` | Generado por MongoDB |
| `codigo_solicitud` | `String` | Sí | Folio único de la solicitud de servicio/conversación. | `"SOL-2026-001"` | Generado por la aplicación |
| `canal_ably_legacy` | `String` | No | Identificador del canal de tiempo real asociado. | `"chat_-OoTbXXlJAmkQceuaFDh_usr_001"` | Migración Firebase / Ably |
| `codigo_publicacion` | `String` | Sí | Publicación sobre la cual se abrió la solicitud. | `"-OoTbXXlJAmkQceuaFDh"` | Referencia $\rightarrow$ `publicaciones(codigo_publicacion)` |
| `titulo_publicacion` | `String` | Sí | Nombre de la publicación (desnormalizado para lectura rápida en bandeja de chats). | `"Instalación Eléctrica Residencial Certificada"` | Desnormalizado de `publicaciones` |
| `id_cliente_sql` | `Int32` | Sí | Cliente que solicita el servicio o inicia el chat. | `1` | FK lógica $\rightarrow$ `users(id)` (MySQL) |
| `id_proveedor_sql` | `Int32` | Sí | Proveedor receptor de la solicitud. | `2` | FK lógica $\rightarrow$ `users(id)` (MySQL) |
| `estado_solicitud` | `String` | Sí | Estado operativo del servicio solicitado. | `"en_proceso"` | Valores: `pendiente`, `aceptada`, `en_proceso`, `completada`, `cancelada` |
| `prioridad` | `String` | No | Nivel de urgencia acordado. | `"urgente"` | — |
| `cotizacion` | `Object` | Sí | Presupuesto acordado (`monto_acordado`, `moneda`, `incluye_materiales`, `fecha_visita_programada`). | `{ "monto_acordado": 450.00, "moneda": "MXN", "incluye_materiales": false, ... }` | Documento embebido |
| `etiquetas_seguimiento` | `Array<String>` | No | Banderas de control operativo de la solicitud. | `["urgente", "pagado", "garantia_activa"]` | Arreglo de valores |
| `mensajes` | `Array<Object>` | Sí | Historial cronológico de mensajes (`remitente_id_sql`, `rol`, `texto`, `fecha`, `leido`). | `[{ "remitente_id_sql": 1, "rol": "cliente", "texto": "Hola...", "leido": true }]` | Arreglo de documentos embebidos |
| `fecha_creacion` | `Date` | Sí | Fecha de apertura de la solicitud. | `ISODate("2026-10-14T19:00:00Z")` | — |

---

#### 3. Evidencia del Esquema Flexible en el Caso ProxyMarket

En `publicaciones`, dos documentos de la misma colección comparten los campos base validados por `$jsonSchema`, pero difieren completamente en la estructura de `atributos_especificos` porque la naturaleza física de una herramienta eléctrica es distinta a la de un servicio profesional certificado:

| Documento A: Producto Físico (`-OoTaWWlIZtmQbeuaBCg`) | Documento B: Servicio Profesional (`-OoTbXXlJAmkQceuaFDh`) |
| :--- | :--- |
| ```json { "codigo_publicacion": "-OoTaWWlIZtmQbeuaBCg", "titulo": "Taladro Inalámbrico 20V Profesional", "tipo": "producto", "precio": 899.50, "stock": 15, "atributos_especificos": { "marca": "DeWalt Industrial", "modelo": "DCD778-20V", "voltaje": "20V MAX", "rpm_max": 1750, "peso_kg": 1.52, "incluye_baterias": 2, "garantia_meses": 24 } } ``` | ```json { "codigo_publicacion": "-OoTbXXlJAmkQceuaFDh", "titulo": "Instalación Eléctrica Residencial Certificada", "tipo": "servicio", "precio": 450.00, "stock": 1, "atributos_especificos": { "norma_cumplimiento": "NOM-001-SEDE-2012", "incluye_material_basico": false, "tiempo_respuesta_horas": 3, "atencion_emergencias_24h": true, "personal_asegurado": true } } ``` |

**Explicación:** En el caso real de ProxyMarket, cada categoría y tipo de oferta requiere metadatos propios (por ejemplo, una bomba de agua requiere `potencia_hp` y `flujo_max_lpm`, una cerradura biométrica requiere `capacidad_huellas` y `metodos_apertura`, y un servicio de carpintería requiere `tipos_madera_manejados` e `incluye_render_3d`). MongoDB permite almacenar estos atributos sin desperdiciar espacio con columnas vacías ni romper la validación de los campos obligatorios del catálogo.

---

### H. Administración de la Base No Relacional e Interpretación de `explain("executionStats")`

#### 1. Justificación de Índices e Interpretación de Planes de Ejecución
En [ProyectoF2_ProxyMarket.js](file:///c:/xampp/htdocs/Proxy/ProyectoF2_ProxyMarket.js) se crearon los siguientes índices justificados por las consultas frecuentes del negocio:
1. **Índice Compuesto en `publicaciones` (`idx_compuesto_cat_tipo_precio`):**
   ```javascript
   db.publicaciones.createIndex({ categoria: 1, tipo: 1, precio: 1 }, { name: "idx_compuesto_cat_tipo_precio" });
   ```
   - **Justificación:** Acelera directamente las consultas del catálogo principal (`muro_cliente.php`) que filtran por categoría, discriminan entre producto/servicio y acotan por rango de precio ordenando de menor a mayor (regla **ESR: Equality, Sort, Range**).
2. **Índice Compuesto en `resenas_calificaciones` (`idx_proveedor_calificacion`):**
   ```javascript
   db.resenas_calificaciones.createIndex({ id_proveedor_sql: 1, calificacion: -1 }, { name: "idx_proveedor_calificacion" });
   ```
   - **Justificación:** Optimiza el cálculo de reputación del proveedor (`perfil_proveedor.php`) y la Agregación A2 que agrupa reseñas por `id_proveedor_sql`.

##### Comparativa `explain("executionStats")` Antes y Después del Índice Compuesto
Consulta evaluada:
```javascript
db.publicaciones.find({
  categoria: "Herramientas",
  tipo: "producto",
  precio: { $gte: 500, $lte: 1000 }
}).sort({ precio: 1 }).explain("executionStats");
```

| Métrica de `executionStats` | Antes del Índice (`COLLSCAN`) | Después del Índice (`IXSCAN`) | Interpretación Técnica |
| :--- | :---: | :---: | :--- |
| **`winningPlan.stage` / `inputStage`** | `SORT` $\leftarrow$ `COLLSCAN` | `FETCH` $\leftarrow$ `IXSCAN` | Sin índice, MongoDB escanea toda la colección (`COLLSCAN`) y ordena en memoria (`SORT`). Con el índice compuesto, recorre directamente el árbol B (`IXSCAN`) ya ordenado por `precio`. |
| **`indexName`** | `null` (Sin índice) | `"idx_compuesto_cat_tipo_precio"` | El optimizador selecciona automáticamente el índice compuesto creado. |
| **`nReturned`** | `4` | `4` | Devuelve exactamente los 4 productos de Herramientas entre \$500 y \$1,000 MXN (`Taladro 20V`, `Multímetro True-RMS`, `Esmeriladora 850W`, `Juego de Llaves`). |
| **`totalKeysExamined`** | `0` | `4` | En `IXSCAN` solo se inspeccionan las 4 entradas del árbol B que cumplen el predicado. |
| **`totalDocsExamined`** | `15` (100% de la colección) | `4` (Solo los documentos coincidentes) | Se reduce un **73.3% la lectura de documentos en disco**, eliminando lecturas innecesarias y evitando el ordenamiento en RAM. |

---

#### 2. Usuarios de Mínimo Privilegio, Red y Respaldo en MongoDB Atlas

1. **Usuarios configurados en MongoDB Atlas (*Database Access*):**
   - **`usr_reportes_mongo`** (Contraseña: `<password>`): Rol asignado **`read@ProxyMarket`**. Exclusivo para consultas analíticas y reportes. Al ejecutar `db.publicaciones.insertOne({...})`, MongoDB Atlas rechaza la operación con `MongoServerError[Unauthorized]: not authorized on ProxyMarket to execute command { insert: "publicaciones" }`.
   - **`usr_app_mongo`** (Contraseña: `<password>`): Rol asignado **`readWrite@ProxyMarket`**. Exclusivo para el backend de la aplicación en la Fase 3, sin privilegios de administración del clúster (`dbAdmin` ni `atlasAdmin`).
2. **Seguridad de Red (*Network Access*):**
   - La lista de acceso IP del clúster en Atlas contiene únicamente las direcciones IP específicas de los integrantes del equipo y del servidor de aplicación (por ejemplo `189.203.xxx.xxx/32`), eliminando cualquier regla abierta `0.0.0.0/0`.
3. **Respaldo y Restauración (`mongodump` y `mongorestore`):**
   ```powershell
   # 1. Respaldo lógico de la base ProxyMarket desde MongoDB Atlas
   mongodump --uri="mongodb+srv://usr_app_mongo:<password>@cluster0.xxxxx.mongodb.net/ProxyMarket" --out=./respaldo_proxymarket

   # 2. Restauración en la base de datos de prueba ProxyMarket_Test cambiando el namespace
   mongorestore --uri="mongodb+srv://usr_app_mongo:<password>@cluster0.xxxxx.mongodb.net/" --nsFrom="ProxyMarket.*" --nsTo="ProxyMarket_Test.*" ./respaldo_proxymarket
   ```
   - **Verificación de documentos restaurados:**
     - `ProxyMarket_Test.publicaciones`: `15` documentos activos.
     - `ProxyMarket_Test.resenas_calificaciones`: `9` documentos verificados.
     - `ProxyMarket_Test.solicitudes_chats`: `10` documentos.

---

### Actividad Autónoma Parte II: Pregunta de Negocio Híbrida (MySQL + MongoDB Atlas)

#### Pregunta de Negocio Propuesta
> **«¿Cuáles son los clientes que tienen solicitudes de servicio abiertas o en negociación dentro de MongoDB Atlas (indicando cuántas solicitudes activas tienen, cuántos mensajes han intercambiado y el monto total cotizado), junto con su historial financiero transaccional en MySQL (total histórico facturado y saldo pendiente de pago)?»**

#### 1. Parte Relacional (Consulta SQL en MySQL `ProxyMarket`)
Obtiene los datos del cliente, su monto histórico pagado (`completado`) y su saldo pendiente de pago (`pendiente`) desde las tablas `users` y `tickets`:
```sql
SELECT
  u.id AS id_cliente_sql,
  CONCAT(u.nombre, ' ', u.apellidop) AS cliente,
  u.email,
  COUNT(t.ticket_id) AS total_tickets_emitidos,
  SUM(CASE WHEN t.estado_pago = 'completado' THEN t.total ELSE 0 END) AS total_pagado_mxn,
  SUM(CASE WHEN t.estado_pago = 'pendiente' THEN t.total ELSE 0 END) AS saldo_pendiente_sql_mxn
FROM ProxyMarket.users u
LEFT JOIN ProxyMarket.tickets t ON u.id = t.user_id
WHERE u.rol = 'cliente'
GROUP BY u.id, u.nombre, u.apellidop, u.email
ORDER BY saldo_pendiente_sql_mxn DESC, total_pagado_mxn DESC;
```

#### 2. Parte No Relacional (Agregación en MongoDB Atlas `ProxyMarket.solicitudes_chats`)
Calcula por `id_cliente_sql` las solicitudes en estado `pendiente`, `aceptada` o `en_proceso`, sumando el monto acordado en el subdocumento `cotizacion` y el número de mensajes en el arreglo `mensajes`:
```javascript
db.solicitudes_chats.aggregate([
  { $match: { estado_solicitud: { $in: ["pendiente", "aceptada", "en_proceso"] } } },
  {
    $group: {
      _id: "$id_cliente_sql",
      solicitudes_activas_mongo: { $sum: 1 },
      monto_en_cotizacion_mongo: { $sum: "$cotizacion.monto_acordado" },
      total_mensajes_chat: { $sum: { $size: "$mensajes" } },
      servicios_solicitados: { $push: "$titulo_publicacion" }
    }
  },
  {
    $project: {
      _id: 0,
      id_cliente_sql: "$_id",
      solicitudes_activas_mongo: 1,
      monto_en_cotizacion_mongo: { $round: ["$monto_en_cotizacion_mongo", 2] },
      total_mensajes_chat: 1,
      servicios_solicitados: 1
    }
  },
  { $sort: { monto_en_cotizacion_mongo: -1 } }
]);
```

#### 3. Resultado Integrado (Unión por `id_cliente_sql`) y Resolución en la Fase 3
| `id_cliente_sql` | Cliente (MySQL) | Total Pagado (MySQL) | Saldo Pendiente (MySQL) | Solicitudes Activas (MongoDB) | Monto Cotizado en Negociación (MongoDB) | Mensajes en Chat (MongoDB) |
| :---: | :--- | :---: | :---: | :---: | :---: | :---: |
| **`1`** | Carlos Gómez Martínez | \$1,565.42 MXN | **\$1,078.80 MXN** | `3` | **\$11,360.00 MXN** | `6` |
| **`7`** | Jorge Méndez | \$0.00 MXN | **\$0.00 MXN** | `2` | **\$2,750.00 MXN** | `3` |
| **`4`** | Mariana Torres Domínguez | \$3,677.20 MXN | **\$0.00 MXN** | `1` | **\$1,450.00 MXN** | `3` |

- **¿Cómo la resolverá la aplicación PHP en la Fase 3?**
  En el endpoint backend (ej. `api/dashboard_hibrido.php`), la aplicación abrirá una conexión PDO con el usuario de mínimo privilegio `usr_app_proxy` hacia MySQL para ejecutar la consulta agregada de saldos por `user_id`, e invocará al driver oficial de MongoDB para PHP (`MongoDB\Driver\Manager`) autenticado como `usr_app_mongo` para ejecutar el *pipeline* `aggregate()` sobre `solicitudes_chats`. Finalmente, realizará un *Hash Join* en memoria en PHP indexado por `id_cliente_sql` en tiempo $O(N)$ y devolverá el JSON unificado al panel administrativo.

---

## Parte III. Arquitectura y Continuidad

### 1. Diagrama de Arquitectura de la Solución Híbrida (Fase 2 $\rightarrow$ Fase 3)

```mermaid
flowchart TB
    subgraph Cliente["Capa de Presentación (Navegador Web / UI)"]
        UI_Cat["Catálogo, Detalle y Carrito\n(muro_cliente.php, vistapublicacion.php, carrito.php)"]
        UI_Pay["Checkout, Tickets y Perfil\n(checkout.php, ticket.php, perfil_cliente.php)"]
        UI_Chat["Solicitudes, Calificaciones y Chat\n(Historial.php, mensajes.php)"]
        UI_Rep["Panel de Reportes y Auditoría\n(Analítica de Negocio)"]
    end

    subgraph Backend["Capa de Aplicación (Servidor PHP 8.3 / Fase 3)"]
        API_Auth["api/auth.php\n(Login SHA2-256+Sal / Sesiones)"]
        API_Pago["api/procesar_pago.php\n(Orquestador Transaccional SAGA)"]
        API_Cat["api/catalogo_mongo.php\n(CRUD Publicaciones, Reseñas y Chats)"]
        API_Rep["api/reportes_hibridos.php\n(Cruces SQL + Agregaciones Mongo)"]
    end

    subgraph Nube_SQL["Gestor Relacional en la Nube — MySQL 8 (BD: ProxyMarket)"]
        direction TB
        USR_SQL_APP(["Usuario: usr_app_proxy (rol_app)\nSELECT, INSERT, UPDATE"])
        USR_SQL_CON(["Usuario: usr_consulta_proxy (rol_consulta)\nSELECT exclusivo en Vistas"])
        USR_SQL_ADM(["Usuario: usr_admin_proxy / usr_operador_proxy\nEXECUTE SP Cifrado + Lectura Bitácora"])
        TBL_SQL[("Tablas Transaccionales ACID:\n• users (SHA2-256+Sal, AES_ENCRYPT)\n• tickets (AES_ENCRYPT)\n• ticket_items (FK id_publicacion_mongo)\n• Bitacora_Auditoria (6 Triggers)\n• vw_Usuarios_Publico / vw_Reporte_Ventas")]
    end

    subgraph Nube_NoSQL["Gestor No Relacional en la Nube — MongoDB Atlas (BD: ProxyMarket)"]
        direction TB
        USR_MGO_APP(["Usuario: usr_app_mongo\nRol: readWrite@ProxyMarket"])
        USR_MGO_REP(["Usuario: usr_reportes_mongo\nRol: read@ProxyMarket (Solo lectura)"])
        COL_MGO[("Colecciones de Documentos BSON:\n• publicaciones ($jsonSchema, 15+ docs)\n• resenas_calificaciones ($jsonSchema)\n• solicitudes_chats (Mensajes y Cotizaciones)\n• Índices Compuestos (IXSCAN)")]
    end

    UI_Cat & UI_Chat --> API_Cat
    UI_Pay --> API_Auth & API_Pago
    UI_Rep --> API_Rep

    API_Auth & API_Pago -->|"PDO MySQL TLS\n(Credenciales, Tickets, Ítems)"| USR_SQL_APP
    USR_SQL_APP --> TBL_SQL

    API_Rep -->|"Consultas de solo lectura\nsobre Vistas Seguras"| USR_SQL_CON
    USR_SQL_CON --> TBL_SQL

    API_Cat & API_Pago -->|"MongoDB Driver TLS\n(Catálogo, Stock $inc, Chats $push)"| USR_MGO_APP
    USR_MGO_APP --> COL_MGO

    API_Rep -->|"Agregaciones ($unwind, $group)\nsin permiso de escritura"| USR_MGO_REP
    USR_MGO_REP --> COL_MGO

    TBL_SQL <.->|"Vínculo Lógico Híbrido:\nusers.id <-> id_cliente_sql / id_proveedor_sql\nticket_items.id_publicacion_mongo <-> codigo_publicacion"| COL_MGO
```

---

### 2. Bitácora de Decisiones Técnicas Actualizada (Fase 2)

1. **Roles y permisos de mínimo privilegio en MySQL:** Se diseñaron 4 roles alineados con la operación real de ProxyMarket (`rol_admin`, `rol_operador`, `rol_consulta` y `rol_app`). Se decidió revocar cualquier permiso `DELETE` de `rol_operador` y `rol_app` sobre `users` y `tickets` para impedir la pérdida accidental o maliciosa de registros financieros. Para `rol_consulta`, se bloqueó por completo el acceso a las tablas base `users` y `tickets`, obligando a consumir únicamente las vistas `vw_Usuarios_Publico` y `vw_Reporte_Ventas`.
2. **Cifrado de columnas, Hash con sal y Triggers de auditoría:** Las contraseñas se protegen mediante `SHA2(CONCAT(password, password_salt), 256)` con una sal aleatoria de 32 caracteres por registro. Los datos fiscales y bancarios (`rfc_cifrado`, `clabe_cifrada` y `tarjeta_token_cifrado`) se cifraron con `AES_ENCRYPT` derivado con `SHA2-256`, encapsulando su lectura autorizada en el procedimiento `sp_Obtener_Datos_Fiscales`. Se implementaron 6 triggers (`AFTER INSERT/UPDATE/DELETE` en `users` y `tickets`) que serializan en objetos JSON los valores anteriores y nuevos dentro de `Bitacora_Auditoria`.
3. **Migración de Firebase RTDB a MongoDB Atlas y decisiones de modelado (Embeber vs. Referenciar):** Se trasladaron los nodos JSON de Firebase hacia tres colecciones en MongoDB Atlas (`publicaciones`, `resenas_calificaciones` y `solicitudes_chats`). Se decidió **embeber** `ubicacion_cobertura`, `atributos_especificos` y `galeria_multimedia` dentro de `publicaciones`, así como `respuesta_proveedor` en `resenas_calificaciones` y el arreglo `mensajes` junto con `cotizacion` en `solicitudes_chats`, debido a su alta localidad de consulta y cardinalidad acotada. En cambio, se decidió **referenciar** a los usuarios (`id_cliente_sql`, `id_proveedor_sql`), los tickets (`folio_ticket_sql`) y el vínculo entre reseñas/solicitudes y publicaciones (`codigo_publicacion`) para preservar la integridad ACID en MySQL y evitar duplicación masiva.
4. **Índices y rendimiento (`explain`):** Se creó el índice compuesto `{ categoria: 1, tipo: 1, precio: 1 }` en `publicaciones` siguiendo la regla ESR, logrando pasar de un escaneo completo `COLLSCAN` (15 documentos examinados y ordenamiento en memoria) a un `IXSCAN` directo (solo 4 claves y 4 documentos examinados), además de los índices sobre `id_proveedor_sql` e `id_cliente_sql` que aceleran las agregaciones e integraciones híbridas de la Fase 3.

---

### 3. Cronograma Actualizado de Actividades (Formato Anexo C)

| Fase | Actividad | Responsable | Inicio | Fin | Estado | Entregable |
| :---: | :--- | :--- | :---: | :---: | :---: | :--- |
| **2** | Correcciones de la Fase 1 y homologación del esquema `ProxyMarket` | Integrante 1, 2 y 3 | 19/10/2026 | 21/10/2026 | Completado | DDL actualizado en `ProyectoF2_ProxyMarket.sql` y bitácora |
| **2** | Diseño de matriz de privilegios, creación de roles (`rol_`), usuarios (`usr_`), vistas y permisos | Integrante 1 | 22/10/2026 | 24/10/2026 | Completado | Matriz Anexo A, vistas restringidas y pruebas de acceso denegado |
| **2** | Implementación de auditoría por triggers (`Bitacora_Auditoria`) y cifrado `AES_ENCRYPT` / `SHA2` | Integrante 2 | 25/10/2026 | 27/10/2026 | Completado | 6 Triggers, `sp_Obtener_Datos_Fiscales` y capturas de cifrado |
| **2** | Migración de Firebase a MongoDB Atlas: modelo de documentos y diccionario de colecciones | Integrante 3 | 28/10/2026 | 30/10/2026 | Completado | Diccionario Anexo B y justificación técnica en PDF |
| **2** | Implementación en MongoDB Atlas (`$jsonSchema`, 10 consultas, 4 updates, 2 deletes, 3 agregaciones) | Integrante 1 y 3 | 31/10/2026 | 02/11/2026 | Completado | Script `ProyectoF2_ProxyMarket.js` ejecutable en `mongosh` |
| **2** | Administración NoSQL: índices con `explain()`, usuarios de Atlas, `mongodump`/`mongorestore` y arquitectura | Integrante 1, 2 y 3 | 02/11/2026 | 03/11/2026 | Completado | Evidencias de administración, diagrama y `ProyectoF2_ProxyMarket.pdf` |
| **3** | Configuración del driver PHP para MongoDB Atlas (`usr_app_mongo`) y PDO MySQL (`usr_app_proxy`) | Integrante 1 y 2 | 09/11/2026 | 14/11/2026 | Planeado | Capa de conexión dual en `database/db.php` y `database/mongo.php` |
| **3** | Refactorización de catálogo, carrito, reseñas y chat en PHP/JS consumiendo MongoDB Atlas | Integrante 2 y 3 | 15/11/2026 | 22/11/2026 | Planeado | Módulos `muro_cliente.php`, `vistapublicacion.php` y `api/procesar_pago.php` |
| **3** | Implementación de la consulta de negocio híbrida (SQL + MongoDB) y pruebas integrales | Integrante 1, 2 y 3 | 23/11/2026 | 28/11/2026 | Planeado | Aplicación integrada Fase 3 y reporte final |
