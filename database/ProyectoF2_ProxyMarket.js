// =============================================================================
// UNIVERSIDAD POLITÉCNICA DE TULANCINGO
// Licenciatura en Ingeniería en Tecnologías de la Información e Innovación Digital
// Asignatura: Bases de datos en la nube | Unidad 2: Bases de datos no relacionales
// Proyecto Integrador — Fase 2 de 3: Seguridad relacional y BD no relacional
// Docente: MTI Gabriela García Velazco
// =============================================================================
// Archivo: ProyectoF2_ProxyMarket.js
// Gestor No Relacional: MongoDB Atlas (Ejecutable de principio a fin en mongosh)
// Base de Datos: ProxyMarket (Continuidad con la BD relacional MySQL)
// Propósito: Migración integral de la base de datos en tiempo real de Firebase
//            hacia un modelo de documentos en MongoDB Atlas, con validación
//            $jsonSchema, consultas de negocio, modificaciones, eliminaciones,
//            agregaciones e indexación con explain("executionStats").
// =============================================================================

// Conexión a la base de datos del proyecto
const dbName = "ProxyMarket";
db = db.getSiblingDB(dbName);

print("=============================================================================");
print(" INICIANDO IMPLEMENTACIÓN Y MIGRACIÓN FIREBASE -> MONGODB ATLAS: " + dbName);
print("=============================================================================\n");

// Limpieza idempotente de colecciones previas para permitir re-ejecución limpia
db.publicaciones.drop();
db.resenas_calificaciones.drop();
db.solicitudes_chats.drop();


// =============================================================================
// SECCIÓN G.1 Y G.2: CREACIÓN DE COLECCIONES CON VALIDADOR $jsonSchema
// =============================================================================

print("--- [1] Creando colección principal 'publicaciones' con validador $jsonSchema ---");

db.createCollection("publicaciones", {
  validator: {
    $jsonSchema: {
      bsonType: "object",
      required: [
        "codigo_publicacion",
        "titulo",
        "tipo",
        "categoria",
        "precio",
        "stock",
        "disponible",
        "id_proveedor_sql",
        "estado",
        "ubicacion_cobertura",
        "fecha_creacion"
      ],
      properties: {
        codigo_publicacion: {
          bsonType: "string",
          description: "Identificador único de la publicación (migrado de Firebase RTDB)"
        },
        titulo: {
          bsonType: "string",
          minLength: 5,
          description: "Título descriptivo del producto o servicio (obligatorio)"
        },
        tipo: {
          enum: ["producto", "servicio"],
          description: "Regla de negocio: solo permite 'producto' o 'servicio'"
        },
        categoria: {
          enum: ["Herramientas", "Electricidad", "Mantenimiento", "Tecnología", "Seguridad", "Plomería", "Carpintería"],
          description: "Categoría oficial del catálogo ProxyMarket"
        },
        precio: {
          bsonType: ["double", "int", "decimal"],
          minimum: 1,
          maximum: 100000,
          description: "Regla de negocio: el precio unitario debe ser positivo entre $1 y $100,000 MXN"
        },
        stock: {
          bsonType: "int",
          minimum: 0,
          description: "Regla de negocio: el stock no puede ser negativo (>= 0)"
        },
        disponible: {
          bsonType: "bool",
          description: "Indica si el artículo o servicio está activo para contratación/compra"
        },
        id_proveedor_sql: {
          bsonType: "int",
          minimum: 1,
          description: "Clave foránea lógica hacia la tabla relacional users(id) en MySQL"
        },
        uid_proveedor_legacy: {
          bsonType: "string",
          description: "UID original del proveedor en Firebase Auth para trazabilidad de migración"
        },
        estado: {
          enum: ["active", "out_of_stock", "paused", "deleted"],
          description: "Estado operativo de la publicación"
        },
        visitas: {
          bsonType: "int",
          minimum: 0
        },
        etiquetas: {
          bsonType: "array",
          items: { bsonType: "string" },
          description: "Arreglo de palabras clave para búsqueda rápida"
        },
        ubicacion_cobertura: {
          bsonType: "object",
          required: ["municipio", "estado", "modalidad"],
          properties: {
            municipio: { bsonType: "string" },
            estado: { bsonType: "string" },
            radio_cobertura_km: { bsonType: "int", minimum: 0 },
            modalidad: { enum: ["domicilio", "envio_nacional", "sucursal", "hibrido"] }
          },
          description: "Documento embebido con datos geográficos y de cobertura"
        },
        atributos_especificos: {
          bsonType: "object",
          description: "Documento embebido de esquema flexible (varía entre productos y servicios)"
        },
        galeria_multimedia: {
          bsonType: "array",
          items: {
            bsonType: "object",
            required: ["url", "es_principal"],
            properties: {
              url: { bsonType: "string" },
              es_principal: { bsonType: "bool" }
            }
          }
        },
        fecha_creacion: {
          bsonType: "date"
        }
      }
    }
  },
  validationLevel: "strict",
  validationAction: "error"
});

print("--- [2] Creando colección 'resenas_calificaciones' con validador $jsonSchema ---");

db.createCollection("resenas_calificaciones", {
  validator: {
    $jsonSchema: {
      bsonType: "object",
      required: ["codigo_publicacion", "id_cliente_sql", "id_proveedor_sql", "calificacion", "comentario", "fecha"],
      properties: {
        codigo_publicacion: { bsonType: "string" },
        id_cliente_sql: { bsonType: "int", minimum: 1 },
        id_proveedor_sql: { bsonType: "int", minimum: 1 },
        folio_ticket_sql: { bsonType: "string" },
        calificacion: {
          bsonType: "int",
          minimum: 1,
          maximum: 5,
          description: "Regla de negocio: calificación entera entre 1 y 5 estrellas"
        },
        comentario: { bsonType: "string" },
        verificada_compra: { bsonType: "bool" },
        etiquetas: {
          bsonType: "array",
          items: { bsonType: "string" }
        },
        respuesta_proveedor: {
          bsonType: "object",
          properties: {
            texto: { bsonType: "string" },
            fecha: { bsonType: "date" },
            usuario: { bsonType: "string" }
          }
        },
        fecha: { bsonType: "date" }
      }
    }
  }
});

print("--- [3] Creando colección 'solicitudes_chats' ---");
db.createCollection("solicitudes_chats");


// =============================================================================
// POBLADO DE LA COLECCIÓN PRINCIPAL: `publicaciones` (16 DOCUMENTOS REALISTAS)
// Incluye las 10 publicaciones migradas de Firebase RTDB + 6 extendidas del caso
// =============================================================================

print("\n--- [4] Insertando 16 documentos en la colección principal 'publicaciones' ---");

db.publicaciones.insertMany([
  // 1. Migrado de Firebase: -OoTaWWlIZtmQbeuaBCg (Producto con atributos técnicos de herramienta eléctrica)
  {
    codigo_publicacion: "-OoTaWWlIZtmQbeuaBCg",
    titulo: "Taladro Inalámbrico 20V Profesional",
    tipo: "producto",
    categoria: "Herramientas",
    precio: Double(899.50),
    stock: Int32(15),
    disponible: true,
    id_proveedor_sql: Int32(2),
    uid_proveedor_legacy: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
    descripcion: "Taladro percutor atornillador inalámbrico de 20V con 2 baterías de litio, cargador rápido y maletín de transporte.",
    horario_atencion: "Lunes a Sábado 9:00 - 18:00",
    estado: "active",
    visitas: Int32(58),
    etiquetas: ["taladro", "inalámbrico", "20V", "percutor", "batería litio", "promocion_temporal"],
    ubicacion_cobertura: {
      municipio: "Tulancingo de Bravo",
      estado: "Hidalgo",
      radio_cobertura_km: Int32(40),
      modalidad: "hibrido"
    },
    // ESQUEMA FLEXIBLE: Atributos propios de un producto electromecánico
    atributos_especificos: {
      marca: "DeWalt Industrial",
      modelo: "DCD778-20V",
      voltaje: "20V MAX",
      rpm_max: Int32(1750),
      peso_kg: Double(1.52),
      incluye_baterias: Int32(2),
      garantia_meses: Int32(24)
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&fit=crop&w=800&q=80", es_principal: true },
      { url: "https://images.unsplash.com/photo-1581092160607-ee22621dd758?auto=format&fit=crop&w=800&q=80", es_principal: false }
    ],
    fecha_creacion: ISODate("2026-04-12T07:50:22Z")
  },

  // 2. Migrado de Firebase: -OoTbXXlJAmkQceuaFDh (Servicio con atributos de certificación y cuadrilla)
  {
    codigo_publicacion: "-OoTbXXlJAmkQceuaFDh",
    titulo: "Instalación Eléctrica Residencial Certificada",
    tipo: "servicio",
    categoria: "Electricidad",
    precio: Double(450.00),
    stock: Int32(1),
    disponible: true,
    id_proveedor_sql: Int32(2),
    uid_proveedor_legacy: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
    descripcion: "Servicio integral de diagnóstico, balanceo de fases, corrección de cortos y colocación de tableros y luminarias.",
    horario_atencion: "Lunes a Viernes 8:00 - 17:00",
    estado: "active",
    visitas: Int32(34),
    etiquetas: ["electricista", "residencial", "balanceo de fases", "cortos", "certificado"],
    ubicacion_cobertura: {
      municipio: "Tulancingo de Bravo",
      estado: "Hidalgo",
      radio_cobertura_km: Int32(25),
      modalidad: "domicilio"
    },
    // ESQUEMA FLEXIBLE: Atributos exclusivos de un servicio técnico en sitio
    atributos_especificos: {
      norma_cumplimiento: "NOM-001-SEDE-2012",
      incluye_material_basico: false,
      tiempo_respuesta_horas: Int32(3),
      atencion_emergencias_24h: true,
      personal_asegurado: true
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1621905251189-08b45d6a269e?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fecha_creacion: ISODate("2026-04-13T10:00:00Z")
  },

  // 3. Migrado de Firebase: -OoTcYYlKAmkQdeuaGHi
  {
    codigo_publicacion: "-OoTcYYlKAmkQdeuaGHi",
    titulo: "Kit de Destornilladores de Precisión 32 en 1",
    tipo: "producto",
    categoria: "Herramientas",
    precio: Double(280.00),
    stock: Int32(25),
    disponible: true,
    id_proveedor_sql: Int32(3),
    uid_proveedor_legacy: "bKM3Y7h3iUdURpS70iMSzfI7uUO2",
    descripcion: "Juego de puntas imantadas de acero S2 para reparación de smartphones, laptops, consolas y electrónicos.",
    horario_atencion: "Lunes a Sábado 9:00 - 19:00",
    estado: "active",
    visitas: Int32(21),
    etiquetas: ["destornilladores", "precisión", "electrónica", "acero S2", "imantado"],
    ubicacion_cobertura: {
      municipio: "Pachuca de Soto",
      estado: "Hidalgo",
      radio_cobertura_km: Int32(60),
      modalidad: "envio_nacional"
    },
    atributos_especificos: {
      marca: "Truper Expert",
      material_puntas: "Acero S2 Cr-V",
      numero_piezas: Int32(32),
      estuche_antiderrapante: true,
      garantia_meses: Int32(12)
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1581783898377-1c85bf937427?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fecha_creacion: ISODate("2026-04-14T11:20:00Z")
  },

  // 4. Migrado de Firebase: -OoTdZZlLBmkQeeuaIJk
  {
    codigo_publicacion: "-OoTdZZlLBmkQeeuaIJk",
    titulo: "Multímetro Digital Autorango True-RMS",
    tipo: "producto",
    categoria: "Herramientas",
    precio: Double(650.00),
    stock: Int32(5),
    disponible: true,
    id_proveedor_sql: Int32(2),
    uid_proveedor_legacy: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
    descripcion: "Medición de voltaje AC/DC, resistencia, capacitancia, frecuencia, temperatura y detección de voltaje sin contacto (NCV).",
    horario_atencion: "Lunes a Viernes 9:00 - 18:00",
    estado: "active",
    visitas: Int32(14),
    etiquetas: ["multímetro", "digital", "True-RMS", "medición", "electricista"],
    ubicacion_cobertura: {
      municipio: "Tulancingo de Bravo",
      estado: "Hidalgo",
      radio_cobertura_km: Int32(35),
      modalidad: "hibrido"
    },
    atributos_especificos: {
      marca: "Fluke / Klein Tools",
      categoria_seguridad: "CAT III 600V",
      cuentas_pantalla: Int32(6000),
      incluye_termopar: true,
      garantia_meses: Int32(18)
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1581092160607-ee22621dd758?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fecha_creacion: ISODate("2026-04-14T15:30:00Z")
  },

  // 5. Migrado de Firebase: -OoTeAAlMCmkQfeuaKLm (Agotado)
  {
    codigo_publicacion: "-OoTeAAlMCmkQfeuaKLm",
    titulo: "Soldadora Inverter 160A Portátil IGBT",
    tipo: "producto",
    categoria: "Herramientas",
    precio: Double(2350.00),
    stock: Int32(0),
    disponible: false,
    id_proveedor_sql: Int32(3),
    uid_proveedor_legacy: "bKM3Y7h3iUdURpS70iMSzfI7uUO2",
    descripcion: "Equipo para electrodo revestido y TIG raspante con protección térmica y pantalla digital. Temporalmente agotado.",
    horario_atencion: "Lunes a Sábado 10:00 - 17:00",
    estado: "out_of_stock",
    visitas: Int32(77),
    etiquetas: ["soldadora", "inverter", "160A", "IGBT", "herrería"],
    ubicacion_cobertura: {
      municipio: "Pachuca de Soto",
      estado: "Hidalgo",
      radio_cobertura_km: Int32(50),
      modalidad: "sucursal"
    },
    atributos_especificos: {
      marca: "Infra / Lincoln",
      amperaje_max: Int32(160),
      voltaje_alimentacion: "110V / 220V Bivoltaje",
      ciclo_trabajo_pct: Int32(60),
      peso_kg: Double(4.8)
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1504917599217-d4dc5ebe6122?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fecha_creacion: ISODate("2026-04-15T09:15:00Z")
  },

  // 6. Migrado de Firebase: -OoTfBBlNDmkQgeuaMNn
  {
    codigo_publicacion: "-OoTfBBlNDmkQgeuaMNn",
    titulo: "Mantenimiento Preventivo de Aire Acondicionado",
    tipo: "servicio",
    categoria: "Mantenimiento",
    precio: Double(550.00),
    stock: Int32(1),
    disponible: true,
    id_proveedor_sql: Int32(5),
    uid_proveedor_legacy: "prov_mongo_003",
    descripcion: "Lavado de serpentines, revisión de presiones de gas refrigerante, desobstrucción de drenaje y sanitización profunda.",
    horario_atencion: "Lunes a Sábado 8:00 - 18:00",
    estado: "active",
    visitas: Int32(42),
    etiquetas: ["aire acondicionado", "minisplit", "mantenimiento", "refrigeración", "sanitización"],
    ubicacion_cobertura: {
      municipio: "Tulancingo de Bravo",
      estado: "Hidalgo",
      radio_cobertura_km: Int32(30),
      modalidad: "domicilio"
    },
    atributos_especificos: {
      capacidad_equipos_ton: "1 a 3 Toneladas",
      incluye_quimicos_biodegradables: true,
      garantia_servicio_dias: Int32(30),
      duracion_estimada_min: Int32(90)
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1621905252507-b35492cc74b4?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fecha_creacion: ISODate("2026-04-15T12:00:00Z")
  },

  // 7. Migrado de Firebase: -OoTgCClOEmlQheuaOPp
  {
    codigo_publicacion: "-OoTgCClOEmlQheuaOPp",
    titulo: "Consultoría en Infraestructura de Redes y Servidores",
    tipo: "servicio",
    categoria: "Tecnología",
    precio: Double(1200.00),
    stock: Int32(0),
    disponible: false,
    id_proveedor_sql: Int32(5),
    uid_proveedor_legacy: "prov_mongo_003",
    descripcion: "Auditoría de cableado estructurado Cat6A, switches administrables y routers empresariales. Agenda actualmente no disponible.",
    horario_atencion: "Previa Cita",
    estado: "out_of_stock",
    visitas: Int32(18),
    etiquetas: ["redes", "cableado estructurado", "Cat6A", "servidores", "VLAN"],
    ubicacion_cobertura: {
      municipio: "Pachuca de Soto",
      estado: "Hidalgo",
      radio_cobertura_km: Int32(80),
      modalidad: "domicilio"
    },
    atributos_especificos: {
      certificacion_ingeniero: "CCNA / CompTIA Network+",
      entrega_memoria_tecnica: true,
      escaneo_nodos_fluke: true,
      nodos_incluidos_base: Int32(12)
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1558494949-ef010cbdcc31?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fecha_creacion: ISODate("2026-04-15T14:45:00Z")
  },

  // 8. Migrado de Firebase: -OoThDDlPFnmQieuaQRr
  {
    codigo_publicacion: "-OoThDDlPFnmQieuaQRr",
    titulo: "Cámara de Seguridad WiFi Exterior 1080p con Visión Nocturna",
    tipo: "producto",
    categoria: "Seguridad",
    precio: Double(720.00),
    stock: Int32(10),
    disponible: true,
    id_proveedor_sql: Int32(5),
    uid_proveedor_legacy: "prov_mongo_003",
    descripcion: "Cámara domo con sensor de movimiento inteligente, audio bidireccional, resistencia IP66 a la intemperie y ranura micro SD.",
    horario_atencion: "Soporte 24/7",
    estado: "active",
    visitas: Int32(49),
    etiquetas: ["cámara", "CCTV", "WiFi", "visión nocturna", "IP66", "seguridad"],
    ubicacion_cobertura: {
      municipio: "Tulancingo de Bravo",
      estado: "Hidalgo",
      radio_cobertura_km: Int32(45),
      modalidad: "hibrido"
    },
    atributos_especificos: {
      marca: "Hikvision / EZVIZ",
      resolucion: "Full HD 1080p (2MP)",
      proteccion_intemperie: "IP66",
      almacenamiento_max_gb: Int32(256),
      compatibilidad_app: ["Android", "iOS", "PC RTSP"]
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1557597774-9d273605dfa9?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fecha_creacion: ISODate("2026-04-15T16:10:00Z")
  },

  // 9. Migrado de Firebase: -OoTiEElQGomRjeuaSTs
  {
    codigo_publicacion: "-OoTiEElQGomRjeuaSTs",
    titulo: "Servicio de Plomería e Instalación Sanitaria",
    tipo: "servicio",
    categoria: "Plomería",
    precio: Double(380.00),
    stock: Int32(1),
    disponible: true,
    id_proveedor_sql: Int32(3),
    uid_proveedor_legacy: "bKM3Y7h3iUdURpS70iMSzfI7uUO2",
    descripcion: "Reparación de fugas de agua y gas, instalación de bombas presurizadoras, calentadores de paso y tinacos.",
    horario_atencion: "Lunes a Domingo 7:00 - 20:00",
    estado: "active",
    visitas: Int32(26),
    etiquetas: ["plomería", "fugas", "tinacos", "calentador solar", "presurizador"],
    ubicacion_cobertura: {
      municipio: "Cuautepec de Hinojosa",
      estado: "Hidalgo",
      radio_cobertura_km: Int32(20),
      modalidad: "domicilio"
    },
    atributos_especificos: {
      especialidades: ["Termofusión PPR", "Cobre tipo M y L", "Detección ultrasónica de fugas"],
      atencion_urgencias: true,
      garantia_mano_obra_dias: Int32(60)
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fecha_creacion: ISODate("2026-04-15T18:00:00Z")
  },

  // 10. Migrado de Firebase: -OoTjFFlRHpnSkeuaUVt
  {
    codigo_publicacion: "-OoTjFFlRHpnSkeuaUVt",
    titulo: "Esmeriladora Angular 4-1/2 Pulgadas 850W",
    tipo: "producto",
    categoria: "Herramientas",
    precio: Double(950.00),
    stock: Int32(8),
    disponible: true,
    id_proveedor_sql: Int32(2),
    uid_proveedor_legacy: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
    descripcion: "Motor de alto rendimiento de 850W, guarda de ajuste rápido, empuñadura lateral de 2 posiciones y bloqueo de eje.",
    horario_atencion: "Lunes a Sábado 9:00 - 18:00",
    estado: "active",
    visitas: Int32(31),
    etiquetas: ["esmeriladora", "angular", "850W", "corte", "desbaste", "promocion_temporal"],
    ubicacion_cobertura: {
      municipio: "Tulancingo de Bravo",
      estado: "Hidalgo",
      radio_cobertura_km: Int32(35),
      modalidad: "hibrido"
    },
    atributos_especificos: {
      marca: "Bosch Professional",
      potencia_watts: Int32(850),
      diametro_disco_pulg: "4-1/2",
      rpm_sin_carga: Int32(11000),
      garantia_meses: Int32(12)
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1581092160607-ee22621dd758?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fecha_creacion: ISODate("2026-04-15T19:30:00Z")
  },

  // 11. Publicación 11
  {
    codigo_publicacion: "-OoTkGGlSIqoTlevaWXu",
    titulo: "Bomba Periférica de Agua 1/2 HP Embobinado de Cobre",
    tipo: "producto",
    categoria: "Plomería",
    precio: Double(680.00),
    stock: Int32(12),
    disponible: true,
    id_proveedor_sql: Int32(3),
    uid_proveedor_legacy: "bKM3Y7h3iUdURpS70iMSzfI7uUO2",
    descripcion: "Bomba hidráulica periférica ideal para subir agua a tinacos de hasta 3 pisos con impulsor de latón.",
    horario_atencion: "Lunes a Sábado 9:00 - 18:00",
    estado: "active",
    visitas: Int32(39),
    etiquetas: ["bomba de agua", "plomería", "1/2 HP", "tinaco", "hidráulica"],
    ubicacion_cobertura: {
      municipio: "Pachuca de Soto",
      estado: "Hidalgo",
      radio_cobertura_km: Int32(45),
      modalidad: "hibrido"
    },
    atributos_especificos: {
      marca: "Evans / Pedrollo",
      potencia_hp: Double(0.5),
      altura_max_metros: Int32(35),
      flujo_max_lpm: Int32(40),
      impulsor: "Latón anticorrosivo"
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1581092160607-ee22621dd758?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fecha_creacion: ISODate("2026-05-01T10:15:00Z")
  },

  // 12. Publicación 12
  {
    codigo_publicacion: "-OoTlHHlTJrpUmfwaYZv",
    titulo: "Fabricación y Montaje de Closets y Cocinas Integrales",
    tipo: "servicio",
    categoria: "Carpintería",
    precio: Double(1850.00),
    stock: Int32(1),
    disponible: true,
    id_proveedor_sql: Int32(2),
    uid_proveedor_legacy: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
    descripcion: "Diseño a medida en madera de pino estufado, encino o MDF melamínico con herrajes de cierre suave.",
    horario_atencion: "Lunes a Sábado 9:00 - 18:00",
    estado: "active",
    visitas: Int32(64),
    etiquetas: ["carpintería", "closets", "cocina integral", "madera", "MDF"],
    ubicacion_cobertura: {
      municipio: "Tulancingo de Bravo",
      estado: "Hidalgo",
      radio_cobertura_km: Int32(50),
      modalidad: "domicilio"
    },
    atributos_especificos: {
      tipos_madera_manejados: ["Pino de primera", "Encino americano", "MDF Chileno 18mm"],
      incluye_render_3d: true,
      tiempo_entrega_dias: Int32(15),
      anticipo_requerido_pct: Int32(50)
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fecha_creacion: ISODate("2026-05-03T11:40:00Z")
  },

  // 13. Publicación 13
  {
    codigo_publicacion: "-OoTmIIlUKsqVngxbZAw",
    titulo: "Cerradura Inteligente Biométrica WiFi con Huella y PIN",
    tipo: "producto",
    categoria: "Seguridad",
    precio: Double(1980.00),
    stock: Int32(6),
    disponible: true,
    id_proveedor_sql: Int32(5),
    uid_proveedor_legacy: "prov_mongo_003",
    descripcion: "Cerradura digital con apertura por huella dactilar, código numérico, tarjeta RFID, llave física y app móvil.",
    horario_atencion: "Lunes a Viernes 9:00 - 19:00",
    estado: "active",
    visitas: Int32(83),
    etiquetas: ["cerradura inteligente", "biométrica", "huella", "WiFi", "seguridad"],
    ubicacion_cobertura: {
      municipio: "Tulancingo de Bravo",
      estado: "Hidalgo",
      radio_cobertura_km: Int32(60),
      modalidad: "envio_nacional"
    },
    atributos_especificos: {
      marca: "Yale / Tuya Smart",
      metodos_apertura: ["Huella 360°", "PIN antiespía", "Tarjeta Mifare", "App Tuya WiFi", "Llave mecánica"],
      capacidad_huellas: Int32(100),
      alimentacion: "4 Baterías AA + Puerto USB-C de emergencia"
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1558002038-1055907df827?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fecha_creacion: ISODate("2026-05-05T14:20:00Z")
  },

  // 14. Publicación 14
  {
    codigo_publicacion: "-OoTnJJlVLtrWohycABx",
    titulo: "Instalación de Kit de 4 Cámaras CCTV DVR 5MP con Disco 1TB",
    tipo: "servicio",
    categoria: "Seguridad",
    precio: Double(950.00),
    stock: Int32(1),
    disponible: true,
    id_proveedor_sql: Int32(5),
    uid_proveedor_legacy: "prov_mongo_003",
    descripcion: "Mano de obra profesional para montaje, canalización con tubería conduit/canaleta y configuración de visualización remota.",
    horario_atencion: "Lunes a Sábado 8:30 - 18:30",
    estado: "active",
    visitas: Int32(51),
    etiquetas: ["instalación CCTV", "cámaras", "seguridad", "DVR", "configuración remota"],
    ubicacion_cobertura: {
      municipio: "Santiago Tulantepec",
      estado: "Hidalgo",
      radio_cobertura_km: Int32(35),
      modalidad: "domicilio"
    },
    atributos_especificos: {
      altura_max_montaje_m: Int32(6),
      configuracion_app_incluida: true,
      garantia_instalacion_dias: Int32(90)
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1557597774-9d273605dfa9?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fecha_creacion: ISODate("2026-05-07T09:00:00Z")
  },

  // 15. Publicación 15
  {
    codigo_publicacion: "-OoToKKlWMsuXpizdBCy",
    titulo: "Juego de Llaves Combinadas Milimétricas 14 Piezas Cromo Vanadio",
    tipo: "producto",
    categoria: "Herramientas",
    precio: Double(540.00),
    stock: Int32(18),
    disponible: true,
    id_proveedor_sql: Int32(3),
    uid_proveedor_legacy: "bKM3Y7h3iUdURpS70iMSzfI7uUO2",
    descripcion: "Set de llaves combinadas de 6mm a 24mm con acabado satinado resistente a la corrosión y estuche organizador.",
    horario_atencion: "Lunes a Sábado 9:00 - 19:00",
    estado: "active",
    visitas: Int32(29),
    etiquetas: ["llaves combinadas", "mecánica", "cromo vanadio", "milimétricas", "herramientas"],
    ubicacion_cobertura: {
      municipio: "Pachuca de Soto",
      estado: "Hidalgo",
      radio_cobertura_km: Int32(50),
      modalidad: "envio_nacional"
    },
    atributos_especificos: {
      marca: "Urrea Profesional",
      medidas_incluidas_mm: [6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 17, 19, 22, 24],
      aleacion: "Acero Cromo-Vanadio",
      garantia_vitalicia: true
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1581783898377-1c85bf937427?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fecha_creacion: ISODate("2026-05-10T16:45:00Z")
  },

  // 16. Publicación 16 (Registro de lote descontinuado para demostración posterior de deleteOne)
  {
    codigo_publicacion: "-OoTpLLlXNtvYqjzeCDz",
    titulo: "Lote Demo Multímetro Analógico Descontinuado (Baja de Catálogo)",
    tipo: "producto",
    categoria: "Herramientas",
    precio: Double(150.00),
    stock: Int32(0),
    disponible: false,
    id_proveedor_sql: Int32(2),
    uid_proveedor_legacy: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
    descripcion: "Artículo descontinuado en proceso de depuración del catálogo.",
    horario_atencion: "N/A",
    estado: "deleted",
    visitas: Int32(2),
    etiquetas: ["descontinuado", "baja_catalogo"],
    ubicacion_cobertura: {
      municipio: "Tulancingo de Bravo",
      estado: "Hidalgo",
      radio_cobertura_km: Int32(10),
      modalidad: "sucursal"
    },
    atributos_especificos: {
      motivo_baja: "Sustituido por modelo True-RMS Digital"
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1581092160607-ee22621dd758?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fecha_creacion: ISODate("2026-03-01T08:00:00Z")
  }
]);

print("Total documentos insertados en 'publicaciones': " + db.publicaciones.countDocuments());


// =============================================================================
// DEMOSTRACIÓN DEL VALIDADOR $jsonSchema: insertOne() RECHAZADO
// =============================================================================

print("\n--- [5] Prueba de rechazo del validador $jsonSchema en 'publicaciones' ---");
try {
  db.publicaciones.insertOne({
    codigo_publicacion: "-OoInvalidTest999",
    titulo: "Artículo Inválido de Prueba",
    tipo: "alquiler_invalido", // Viola enum: ["producto", "servicio"]
    categoria: "Herramientas",
    precio: Double(-250.00),   // Viola minimum: 1
    stock: Int32(-5),          // Viola minimum: 0
    disponible: true,
    id_proveedor_sql: Int32(2),
    estado: "active"
    // Además omite 'ubicacion_cobertura' y 'fecha_creacion' que son obligatorios
  });
} catch (validationError) {
  print(">>> [EVIDENCIA EXITOSA] MongoDB rechazó el insertOne() por incumplir $jsonSchema:");
  print("    Código de error: " + validationError.code + " (" + validationError.codeName + ")");
  print("    Mensaje: " + validationError.message);
}


// =============================================================================
// POBLADO DE LA COLECCIÓN 2: `resenas_calificaciones` (10 DOCUMENTOS)
// Migración del nodo `/ratings` de Firebase RTDB + vínculo con `users` y `tickets`
// =============================================================================

print("\n--- [6] Insertando 10 documentos en 'resenas_calificaciones' ---");

db.resenas_calificaciones.insertMany([
  {
    codigo_publicacion: "-OoTaWWlIZtmQbeuaBCg",
    id_cliente_sql: Int32(1),
    id_proveedor_sql: Int32(2),
    folio_ticket_sql: "PRX-TKT-20261015-0001",
    calificacion: Int32(5),
    comentario: "Excelente taladro, las dos baterías duran muchísimo y el maletín llegó impecable.",
    verificada_compra: true,
    etiquetas: ["rápido", "excelente calidad", "original"],
    respuesta_proveedor: {
      texto: "¡Muchas gracias por tu compra Carlos! Recuerda que cuentas con 2 años de garantía.",
      fecha: ISODate("2026-10-16T09:20:00Z"),
      usuario: "Ana Sofía López"
    },
    // Esquema flexible: métricas de producto físico
    evaluacion_producto: { empaque_intacto: true, cumple_especificaciones: true },
    fecha: ISODate("2026-10-15T18:30:00Z")
  },
  {
    codigo_publicacion: "-OoTbXXlJAmkQceuaFDh",
    id_cliente_sql: Int32(1),
    id_proveedor_sql: Int32(2),
    folio_ticket_sql: "PRX-TKT-20261015-0001",
    calificacion: Int32(5),
    comentario: "Corrigieron el corto en el centro de carga y balancearon las fases en menos de dos horas.",
    verificada_compra: true,
    etiquetas: ["puntual", "profesional", "limpio"],
    respuesta_proveedor: {
      texto: "Fue un gusto atenderte Carlos, quedamos a tus órdenes para cualquier revisión futura.",
      fecha: ISODate("2026-10-16T10:00:00Z"),
      usuario: "Ana Sofía López"
    },
    // Esquema flexible: métricas de servicio en domicilio
    evaluacion_servicio_sitio: { puntualidad_min: Int32(5), dejo_area_limpia: true, uso_epp: true },
    fecha: ISODate("2026-10-15T20:10:00Z")
  },
  {
    codigo_publicacion: "-OoThDDlPFnmQieuaQRr",
    id_cliente_sql: Int32(4),
    id_proveedor_sql: Int32(5),
    folio_ticket_sql: "PRX-TKT-20261018-0002",
    calificacion: Int32(4),
    comentario: "La visión nocturna de la cámara WiFi es muy nítida, solo tardé un poco en vincular la app.",
    verificada_compra: true,
    etiquetas: ["buena imagen", "visión nocturna", "recomendado"],
    respuesta_proveedor: {
      texto: "Hola Mariana, gracias por tu reseña. Te enviamos por chat la guía rápida de configuración RTSP.",
      fecha: ISODate("2026-10-19T11:15:00Z"),
      usuario: "Luis Fernando Ramírez"
    },
    fecha: ISODate("2026-10-18T21:00:00Z")
  },
  {
    codigo_publicacion: "-OoTfBBlNDmkQgeuaMNn",
    id_cliente_sql: Int32(4),
    id_proveedor_sql: Int32(5),
    folio_ticket_sql: "PRX-TKT-20261018-0002",
    calificacion: Int32(5),
    comentario: "El minisplit volvió a enfriar como nuevo y no dejaron nada de humedad ni suciedad.",
    verificada_compra: true,
    etiquetas: ["puntual", "amable", "experto"],
    respuesta_proveedor: {
      texto: "Gracias por la confianza Mariana. Recomendamos el próximo mantenimiento en 6 meses.",
      fecha: ISODate("2026-10-19T11:20:00Z"),
      usuario: "Luis Fernando Ramírez"
    },
    evaluacion_servicio_sitio: { puntualidad_min: Int32(0), dejo_area_limpia: true, uso_epp: true },
    fecha: ISODate("2026-10-18T22:15:00Z")
  },
  {
    codigo_publicacion: "-OoTiEElQGomRjeuaSTs",
    id_cliente_sql: Int32(1),
    id_proveedor_sql: Int32(3),
    folio_ticket_sql: "PRX-TKT-20261022-0003",
    calificacion: Int32(4),
    comentario: "Repararon la fuga del calentador solar con termofusión muy rápido, aunque llegaron 15 min tarde.",
    verificada_compra: true,
    etiquetas: ["buen trabajo", "termofusión", "garantía"],
    fecha: ISODate("2026-10-22T17:40:00Z")
  },
  {
    codigo_publicacion: "-OoTjFFlRHpnSkeuaUVt",
    id_cliente_sql: Int32(4),
    id_proveedor_sql: Int32(2),
    folio_ticket_sql: "PRX-TKT-20261025-0004",
    calificacion: Int32(5),
    comentario: "Compramos dos esmeriladoras para el taller y tienen gran potencia sin calentarse.",
    verificada_compra: true,
    etiquetas: ["potente", "uso rudo", "rápido"],
    respuesta_proveedor: {
      texto: "Excelente elección Mariana, el motor de 850W es ideal para jornada continua.",
      fecha: ISODate("2026-10-26T08:45:00Z"),
      usuario: "Ana Sofía López"
    },
    fecha: ISODate("2026-10-25T19:00:00Z")
  },
  {
    codigo_publicacion: "-OoTcYYlKAmkQdeuaGHi",
    id_cliente_sql: Int32(1),
    id_proveedor_sql: Int32(3),
    folio_ticket_sql: "PRX-TKT-20261015-0001",
    calificacion: Int32(3),
    comentario: "Las puntas son buenas pero el broche del estuche plástico venía un poco duro.",
    verificada_compra: true,
    etiquetas: ["económico", "cumple"],
    fecha: ISODate("2026-10-26T12:30:00Z")
  },
  {
    codigo_publicacion: "-OoTmIIlUKsqVngxbZAw",
    id_cliente_sql: Int32(4),
    id_proveedor_sql: Int32(5),
    folio_ticket_sql: "PRX-TKT-20261018-0002",
    calificacion: Int32(5),
    comentario: "La cerradura biométrica funciona al primer toque y me avisa al celular cada vez que abren.",
    verificada_compra: true,
    etiquetas: ["tecnología", "seguridad", "excelente calidad"],
    fecha: ISODate("2026-10-27T15:10:00Z")
  },
  {
    codigo_publicacion: "-OoTlHHlTJrpUmfwaYZv",
    id_cliente_sql: Int32(1),
    id_proveedor_sql: Int32(2),
    folio_ticket_sql: "PRX-TKT-20261015-0001",
    calificacion: Int32(5),
    comentario: "El diseño 3D del closet quedó idéntico al resultado final y los herrajes cierran sin ruido.",
    verificada_compra: true,
    etiquetas: ["carpintería fina", "puntual", "excelente calidad"],
    fecha: ISODate("2026-10-28T18:00:00Z")
  },
  {
    codigo_publicacion: "-OoTkGGlSIqoTlevaWXu",
    id_cliente_sql: Int32(7),
    id_proveedor_sql: Int32(3),
    folio_ticket_sql: "PRX-TKT-20261022-0003",
    calificacion: Int32(2),
    comentario: "Reseña duplicada de prueba sin verificar para depuración administrativa.",
    verificada_compra: false,
    etiquetas: ["duplicada_prueba"],
    fecha: ISODate("2026-10-29T09:00:00Z")
  }
]);

print("Total documentos insertados en 'resenas_calificaciones': " + db.resenas_calificaciones.countDocuments());


// =============================================================================
// POBLADO DE LA COLECCIÓN 3: `solicitudes_chats` (10 DOCUMENTOS)
// Migración unificada de `/solicitudes`, `/chats` e `/historial` de Firebase RTDB
// =============================================================================

print("\n--- [7] Insertando 10 documentos en 'solicitudes_chats' ---");

db.solicitudes_chats.insertMany([
  {
    codigo_solicitud: "SOL-2026-001",
    canal_ably_legacy: "chat_-OoTbXXlJAmkQceuaFDh_usr_mongo_cli_001",
    codigo_publicacion: "-OoTbXXlJAmkQceuaFDh",
    titulo_publicacion: "Instalación Eléctrica Residencial Certificada",
    id_cliente_sql: Int32(1),
    id_proveedor_sql: Int32(2),
    estado_solicitud: "completada",
    prioridad: "alta",
    cotizacion: {
      monto_acordado: Double(450.00),
      moneda: "MXN",
      incluye_materiales: false,
      fecha_visita_programada: ISODate("2026-10-15T10:00:00Z")
    },
    etiquetas_seguimiento: ["urgente", "pagado", "garantia_activa"],
    mensajes: [
      { remitente_id_sql: Int32(1), rol: "cliente", texto: "Hola Ana Sofía, se bota la pastilla principal cuando prendo el horno.", fecha: ISODate("2026-10-14T19:00:00Z"), leido: true },
      { remitente_id_sql: Int32(2), rol: "proveedor", texto: "Hola Carlos, seguro tienes desbalanceada la carga en esa fase. Puedo ir mañana a las 10 AM.", fecha: ISODate("2026-10-14T19:05:00Z"), leido: true },
      { remitente_id_sql: Int32(1), rol: "cliente", texto: "Perfecto, te confirmo la dirección en Av. Juárez 450.", fecha: ISODate("2026-10-14T19:10:00Z"), leido: true }
    ],
    fecha_creacion: ISODate("2026-10-14T19:00:00Z")
  },
  {
    codigo_solicitud: "SOL-2026-002",
    canal_ably_legacy: "chat_-OoTfBBlNDmkQgeuaMNn_usr_mongo_cli_004",
    codigo_publicacion: "-OoTfBBlNDmkQgeuaMNn",
    titulo_publicacion: "Mantenimiento Preventivo de Aire Acondicionado",
    id_cliente_sql: Int32(4),
    id_proveedor_sql: Int32(5),
    estado_solicitud: "completada",
    prioridad: "normal",
    cotizacion: {
      monto_acordado: Double(550.00),
      moneda: "MXN",
      incluye_materiales: true,
      fecha_visita_programada: ISODate("2026-10-18T12:00:00Z")
    },
    etiquetas_seguimiento: ["pagado", "mantenimiento_semestral"],
    mensajes: [
      { remitente_id_sql: Int32(4), rol: "cliente", texto: "Buenas tardes, ¿el mantenimiento incluye lavado de condensadora en azotea?", fecha: ISODate("2026-10-17T14:20:00Z"), leido: true },
      { remitente_id_sql: Int32(5), rol: "proveedor", texto: "Sí Mariana, incluye evaporadora, condensadora con hidrolavadora y revisión de amperaje.", fecha: ISODate("2026-10-17T14:25:00Z"), leido: true }
    ],
    fecha_creacion: ISODate("2026-10-17T14:20:00Z")
  },
  {
    codigo_solicitud: "SOL-2026-003",
    canal_ably_legacy: "chat_-OoTiEElQGomRjeuaSTs_usr_mongo_cli_001",
    codigo_publicacion: "-OoTiEElQGomRjeuaSTs",
    titulo_publicacion: "Servicio de Plomería e Instalación Sanitaria",
    id_cliente_sql: Int32(1),
    id_proveedor_sql: Int32(3),
    estado_solicitud: "en_proceso",
    prioridad: "urgente",
    cotizacion: {
      monto_acordado: Double(380.00),
      moneda: "MXN",
      incluye_materiales: false,
      fecha_visita_programada: ISODate("2026-10-22T09:00:00Z")
    },
    etiquetas_seguimiento: ["fuga_agua", "spei_pendiente"],
    mensajes: [
      { remitente_id_sql: Int32(1), rol: "cliente", texto: "Roberto, tengo una fuga en el jarro de aire del calentador solar.", fecha: ISODate("2026-10-21T21:00:00Z"), leido: true },
      { remitente_id_sql: Int32(3), rol: "proveedor", texto: "Llevo mañana temprano la termofusora y tubo PPR de 3/4.", fecha: ISODate("2026-10-21T21:12:00Z"), leido: true }
    ],
    fecha_creacion: ISODate("2026-10-21T21:00:00Z")
  },
  {
    codigo_solicitud: "SOL-2026-004",
    canal_ably_legacy: "chat_-OoTlHHlTJrpUmfwaYZv_usr_mongo_cli_001",
    codigo_publicacion: "-OoTlHHlTJrpUmfwaYZv",
    titulo_publicacion: "Fabricación y Montaje de Closets y Cocinas Integrales",
    id_cliente_sql: Int32(1),
    id_proveedor_sql: Int32(2),
    estado_solicitud: "aceptada",
    prioridad: "normal",
    cotizacion: {
      monto_acordado: Double(8500.00),
      moneda: "MXN",
      incluye_materiales: true,
      fecha_visita_programada: ISODate("2026-11-05T11:00:00Z")
    },
    etiquetas_seguimiento: ["cotizado", "render_aprobado"],
    mensajes: [
      { remitente_id_sql: Int32(1), rol: "cliente", texto: "Me interesa cotizar un closet de 2.40m x 2.20m en MDF color nogal.", fecha: ISODate("2026-10-26T10:00:00Z"), leido: true },
      { remitente_id_sql: Int32(2), rol: "proveedor", texto: "Con correderas telescópicas y maletero superior queda en $8,500 instalado.", fecha: ISODate("2026-10-26T10:30:00Z"), leido: true }
    ],
    fecha_creacion: ISODate("2026-10-26T10:00:00Z")
  },
  {
    codigo_solicitud: "SOL-2026-005",
    canal_ably_legacy: "chat_-OoTnJJlVLtrWohycABx_usr_mongo_cli_004",
    codigo_publicacion: "-OoTnJJlVLtrWohycABx",
    titulo_publicacion: "Instalación de Kit de 4 Cámaras CCTV DVR 5MP con Disco 1TB",
    id_cliente_sql: Int32(4),
    id_proveedor_sql: Int32(5),
    estado_solicitud: "pendiente",
    prioridad: "alta",
    cotizacion: {
      monto_acordado: Double(1450.00),
      moneda: "MXN",
      incluye_materiales: true,
      fecha_visita_programada: ISODate("2026-11-06T09:30:00Z")
    },
    etiquetas_seguimiento: ["cotizado", "requiere_escalera_6m"],
    mensajes: [
      { remitente_id_sql: Int32(4), rol: "cliente", texto: "Hola Luis, necesito instalar 4 cámaras en el exterior de mi negocio en Cuautepec.", fecha: ISODate("2026-10-28T16:00:00Z"), leido: true },
      { remitente_id_sql: Int32(5), rol: "proveedor", texto: "Claro Mariana, con tubería conduit pared gruesa para exterior son $1,450.", fecha: ISODate("2026-10-28T16:15:00Z"), leido: false }
    ],
    fecha_creacion: ISODate("2026-10-28T16:00:00Z")
  },
  {
    codigo_solicitud: "SOL-2026-006",
    canal_ably_legacy: "chat_-OoTaWWlIZtmQbeuaBCg_usr_mongo_cli_004",
    codigo_publicacion: "-OoTaWWlIZtmQbeuaBCg",
    titulo_publicacion: "Taladro Inalámbrico 20V Profesional",
    id_cliente_sql: Int32(4),
    id_proveedor_sql: Int32(2),
    estado_solicitud: "completada",
    prioridad: "normal",
    cotizacion: {
      monto_acordado: Double(899.50),
      moneda: "MXN",
      incluye_materiales: true,
      fecha_visita_programada: ISODate("2026-10-25T13:00:00Z")
    },
    etiquetas_seguimiento: ["entrega_inmediata", "facturado"],
    mensajes: [
      { remitente_id_sql: Int32(4), rol: "cliente", texto: "¿Tienes disponible para entrega hoy mismo en Tulancingo?", fecha: ISODate("2026-10-25T11:00:00Z"), leido: true },
      { remitente_id_sql: Int32(2), rol: "proveedor", texto: "Sí, tenemos 15 unidades en stock listas para entrega.", fecha: ISODate("2026-10-25T11:04:00Z"), leido: true }
    ],
    fecha_creacion: ISODate("2026-10-25T11:00:00Z")
  },
  {
    codigo_solicitud: "SOL-2026-007",
    canal_ably_legacy: "chat_-OoTmIIlUKsqVngxbZAw_usr_mongo_cli_001",
    codigo_publicacion: "-OoTmIIlUKsqVngxbZAw",
    titulo_publicacion: "Cerradura Inteligente Biométrica WiFi con Huella y PIN",
    id_cliente_sql: Int32(1),
    id_proveedor_sql: Int32(5),
    estado_solicitud: "aceptada",
    prioridad: "normal",
    cotizacion: {
      monto_acordado: Double(2480.00),
      moneda: "MXN",
      incluye_materiales: true,
      fecha_visita_programada: ISODate("2026-11-08T10:00:00Z")
    },
    etiquetas_seguimiento: ["incluye_instalacion", "puerta_madera"],
    mensajes: [
      { remitente_id_sql: Int32(1), rol: "cliente", texto: "¿Cuánto me cobras por la cerradura ya instalada en puerta de madera de 45mm?", fecha: ISODate("2026-10-29T12:00:00Z"), leido: true },
      { remitente_id_sql: Int32(5), rol: "proveedor", texto: "Con perforación con plantilla e instalación completa queda en $2,480.", fecha: ISODate("2026-10-29T12:20:00Z"), leido: true }
    ],
    fecha_creacion: ISODate("2026-10-29T12:00:00Z")
  },
  {
    codigo_solicitud: "SOL-2026-008",
    canal_ably_legacy: "chat_-OoTiEElQGomRjeuaSTs_usr_mongo_cli_007",
    codigo_publicacion: "-OoTiEElQGomRjeuaSTs",
    titulo_publicacion: "Servicio de Plomería e Instalación Sanitaria",
    id_cliente_sql: Int32(7),
    id_proveedor_sql: Int32(3),
    estado_solicitud: "pendiente",
    prioridad: "urgente",
    cotizacion: {
      monto_acordado: Double(1150.00),
      moneda: "MXN",
      incluye_materiales: true,
      fecha_visita_programada: ISODate("2026-11-04T08:00:00Z")
    },
    etiquetas_seguimiento: ["instalacion_bomba", "domicilio_verificado"],
    mensajes: [
      { remitente_id_sql: Int32(7), rol: "cliente", texto: "Hola Roberto, necesito instalar la bomba periférica con check de columpio y flotador eléctrico.", fecha: ISODate("2026-11-01T17:30:00Z"), leido: true }
    ],
    fecha_creacion: ISODate("2026-11-01T17:30:00Z")
  },
  {
    codigo_solicitud: "SOL-2026-009",
    canal_ably_legacy: "chat_-OoTbXXlJAmkQceuaFDh_usr_mongo_cli_007",
    codigo_publicacion: "-OoTbXXlJAmkQceuaFDh",
    titulo_publicacion: "Instalación Eléctrica Residencial Certificada",
    id_cliente_sql: Int32(7),
    id_proveedor_sql: Int32(2),
    estado_solicitud: "en_proceso",
    prioridad: "alta",
    cotizacion: {
      monto_acordado: Double(1600.00),
      moneda: "MXN",
      incluye_materiales: true,
      fecha_visita_programada: ISODate("2026-11-04T12:00:00Z")
    },
    etiquetas_seguimiento: ["tierra_fisica", "centro_de_carga"],
    mensajes: [
      { remitente_id_sql: Int32(7), rol: "cliente", texto: "Requiero instalación de varilla Copperweld para tierra física y centro de carga QO8.", fecha: ISODate("2026-11-02T09:15:00Z"), leido: true },
      { remitente_id_sql: Int32(2), rol: "proveedor", texto: "Claro que sí Jorge, llevamos varilla de 1.5m y conector de bronce.", fecha: ISODate("2026-11-02T09:30:00Z"), leido: true }
    ],
    fecha_creacion: ISODate("2026-11-02T09:15:00Z")
  },
  {
    codigo_solicitud: "SOL-2026-010",
    canal_ably_legacy: "chat_spam_cancelada_999",
    codigo_publicacion: "-OoTcYYlKAmkQdeuaGHi",
    titulo_publicacion: "Kit de Destornilladores de Precisión 32 en 1",
    id_cliente_sql: Int32(1),
    id_proveedor_sql: Int32(3),
    estado_solicitud: "cancelada",
    prioridad: "normal",
    cotizacion: {
      monto_acordado: Double(0.00),
      moneda: "MXN",
      incluye_materiales: false,
      fecha_visita_programada: ISODate("2026-09-01T00:00:00Z")
    },
    etiquetas_seguimiento: ["cancelada_por_usuario", "depurar"],
    mensajes: [
      { remitente_id_sql: Int32(1), rol: "cliente", texto: "Solicitud creada por error, favor de cancelar.", fecha: ISODate("2026-09-01T10:00:00Z"), leido: true }
    ],
    fecha_creacion: ISODate("2026-09-01T10:00:00Z")
  }
]);

print("Total documentos insertados en 'solicitudes_chats': " + db.solicitudes_chats.countDocuments());


// =============================================================================
// SECCIÓN G.3: 10 CONSULTAS DE NEGOCIO CON find()
// (Usando en conjunto: proyección, operadores de comparación, $in, $or,
//  notación de punto, operadores de arreglos y sort()/limit())
// =============================================================================

print("\n=============================================================================");
print(" SECCIÓN G.3: EJECUCIÓN DE LAS 10 CONSULTAS DE NEGOCIO CON find()");
print("=============================================================================\n");

// CONSULTA 1: Comparación ($gte, $lte) + Proyección + sort()
print("Q1. ¿Cuáles son los productos disponibles cuyo precio se encuentra entre $500 y $1,000 MXN, ordenados de menor a mayor precio?");
printjson(
  db.publicaciones.find(
    { tipo: "producto", disponible: true, precio: { $gte: 500, $lte: 1000 } },
    { _id: 0, codigo_publicacion: 1, titulo: 1, categoria: 1, precio: 1, stock: 1 }
  ).sort({ precio: 1 }).toArray()
);

// CONSULTA 2: Operador $in + Notación de punto sobre documento embebido
print("\nQ2. ¿Qué servicios o productos se ofrecen en las categorías 'Electricidad', 'Plomería' o 'Seguridad' dentro del municipio de 'Tulancingo de Bravo'?");
printjson(
  db.publicaciones.find(
    {
      categoria: { $in: ["Electricidad", "Plomería", "Seguridad"] },
      "ubicacion_cobertura.municipio": "Tulancingo de Bravo"
    },
    { _id: 0, titulo: 1, tipo: 1, categoria: 1, "ubicacion_cobertura.municipio": 1, precio: 1 }
  ).toArray()
);

// CONSULTA 3: Operador lógico $or + Operador de comparación ($lte) para alerta de inventario
print("\nQ3. ¿Cuáles son los productos del catálogo que requieren reabastecimiento urgente porque están agotados (disponible: false) o tienen un stock menor o igual a 6 unidades?");
printjson(
  db.publicaciones.find(
    {
      tipo: "producto",
      $or: [
        { disponible: false },
        { stock: { $lte: 6 } }
      ]
    },
    { _id: 0, codigo_publicacion: 1, titulo: 1, stock: 1, disponible: 1, estado: 1 }
  ).sort({ stock: 1 }).toArray()
);

// CONSULTA 4: Operadores de arreglos ($all) + Proyección
print("\nQ4. ¿Qué publicaciones contienen simultáneamente las etiquetas 'taladro' e 'inalámbrico' en su arreglo de palabras clave?");
printjson(
  db.publicaciones.find(
    { etiquetas: { $all: ["taladro", "inalámbrico"] } },
    { _id: 0, titulo: 1, precio: 1, etiquetas: 1 }
  ).toArray()
);

// CONSULTA 5: Evidencia del Esquema Flexible ($exists sobre subdocumento variable)
print("\nQ5. ¿Cuáles son los servicios técnicos a domicilio que ofrecen atención de emergencias o urgencias (evidencia de esquema flexible en atributos_especificos)?");
printjson(
  db.publicaciones.find(
    {
      tipo: "servicio",
      $or: [
        { "atributos_especificos.atencion_emergencias_24h": true },
        { "atributos_especificos.atencion_urgencias": true }
      ]
    },
    { _id: 0, titulo: 1, categoria: 1, atributos_especificos: 1 }
  ).toArray()
);

// CONSULTA 6: Ranking con sort() descendente + limit()
print("\nQ6. ¿Cuáles son las 5 publicaciones con mayor número de visitas en todo el marketplace?");
printjson(
  db.publicaciones.find(
    { estado: "active" },
    { _id: 0, titulo: 1, tipo: 1, categoria: 1, visitas: 1, precio: 1 }
  ).sort({ visitas: -1 }).limit(5).toArray()
);

// CONSULTA 7: Notación de punto y operador $exists sobre documento embebido en `resenas_calificaciones`
print("\nQ7. ¿Cuáles son las reseñas de clientes verificados con calificación de 5 estrellas que ya recibieron una respuesta oficial por parte del proveedor?");
printjson(
  db.resenas_calificaciones.find(
    {
      calificacion: 5,
      verificada_compra: true,
      "respuesta_proveedor.texto": { $exists: true }
    },
    { _id: 0, codigo_publicacion: 1, id_cliente_sql: 1, calificacion: 1, comentario: 1, "respuesta_proveedor.usuario": 1, "respuesta_proveedor.texto": 1 }
  ).toArray()
);

// CONSULTA 8: Operador de arreglo $elemMatch sobre arreglo de documentos embebidos (`mensajes`)
print("\nQ8. ¿Qué solicitudes de servicio tienen mensajes enviados por un proveedor que aún no han sido leídos por el cliente (leido: false)?");
printjson(
  db.solicitudes_chats.find(
    {
      mensajes: {
        $elemMatch: { rol: "proveedor", leido: false }
      }
    },
    { _id: 0, codigo_solicitud: 1, titulo_publicacion: 1, id_cliente_sql: 1, mensajes: 1 }
  ).toArray()
);

// CONSULTA 9: Notación de punto sobre subdocumento `cotizacion` + operador $gt + $in
print("\nQ9. ¿Cuáles son las solicitudes activas ('pendiente', 'aceptada' o 'en_proceso') cuyo monto cotizado supera los $1,000 MXN?");
printjson(
  db.solicitudes_chats.find(
    {
      estado_solicitud: { $in: ["pendiente", "aceptada", "en_proceso"] },
      "cotizacion.monto_acordado": { $gt: 1000 }
    },
    { _id: 0, codigo_solicitud: 1, titulo_publicacion: 1, estado_solicitud: 1, "cotizacion.monto_acordado": 1, prioridad: 1 }
  ).sort({ "cotizacion.monto_acordado": -1 }).toArray()
);

// CONSULTA 10: Operador de arreglo $size sobre `galeria_multimedia` o `mensajes`
print("\nQ10. ¿Qué conversaciones de solicitudes de servicio cuentan exactamente con 3 mensajes registrados en su historial?");
printjson(
  db.solicitudes_chats.find(
    { mensajes: { $size: 3 } },
    { _id: 0, codigo_solicitud: 1, titulo_publicacion: 1, estado_solicitud: 1, total_mensajes: { $size: "$mensajes" } }
  ).toArray()
);


// =============================================================================
// SECCIÓN G.4: 4 OPERACIONES DE MODIFICACIÓN (updateOne / updateMany)
// (Usando $set, $inc, $push y $pull) Y 2 ELIMINACIONES CON VERIFICACIÓN PREVIA
// =============================================================================

print("\n=============================================================================");
print(" SECCIÓN G.4: 4 MODIFICACIONES ($set, $inc, $push, $pull) Y 2 ELIMINACIONES");
print("=============================================================================\n");

// MODIFICACIÓN 1: updateOne con $set (Reactivar producto agotado e ingresar nuevo precio y stock)
print("M1. [updateOne + $set] Reactivando la Soldadora Inverter (-OoTeAAlMCmkQfeuaKLm) con nuevo lote de inventario:");
printjson(
  db.publicaciones.updateOne(
    { codigo_publicacion: "-OoTeAAlMCmkQfeuaKLm" },
    {
      $set: {
        stock: Int32(7),
        disponible: true,
        estado: "active",
        precio: Double(2290.00),
        "atributos_especificos.lote_importacion": "LOTE-2026-Q4"
      }
    }
  )
);

// MODIFICACIÓN 2: updateOne con $inc (Descontar 2 unidades de stock por venta e incrementar 5 visitas)
print("\nM2. [updateOne + $inc] Descontando 2 unidades de stock e incrementando 5 visitas al Taladro 20V (-OoTaWWlIZtmQbeuaBCg):");
printjson(
  db.publicaciones.updateOne(
    { codigo_publicacion: "-OoTaWWlIZtmQbeuaBCg" },
    {
      $inc: {
        stock: Int32(-2),
        visitas: Int32(5)
      }
    }
  )
);

// MODIFICACIÓN 3: updateOne con $push (Agregar un nuevo mensaje al chat de la solicitud SOL-2026-005 y una etiqueta)
print("\nM3. [updateOne + $push] Agregando nuevo mensaje de confirmación del cliente en la solicitud SOL-2026-005:");
printjson(
  db.solicitudes_chats.updateOne(
    { codigo_solicitud: "SOL-2026-005" },
    {
      $push: {
        mensajes: {
          remitente_id_sql: Int32(4),
          rol: "cliente",
          texto: "De acuerdo Luis, acepto el presupuesto con tubería conduit. Nos vemos el viernes.",
          fecha: new Date(),
          leido: true
        },
        etiquetas_seguimiento: "presupuesto_aceptado"
      },
      $set: { estado_solicitud: "aceptada" }
    }
  )
);

// MODIFICACIÓN 4: updateMany con $pull (Retirar la etiqueta 'promocion_temporal' al finalizar campaña en Herramientas)
print("\nM4. [updateMany + $pull] Retirando la etiqueta 'promocion_temporal' de todas las publicaciones de Herramientas:");
printjson(
  db.publicaciones.updateMany(
    { categoria: "Herramientas", etiquetas: "promocion_temporal" },
    {
      $pull: { etiquetas: "promocion_temporal" }
    }
  )
);

// -----------------------------------------------------------------------------
// ELIMINACIÓN 1: deleteOne con verificación previa y posterior
// -----------------------------------------------------------------------------
print("\nE1. [deleteOne] Eliminación de publicación descontinuada (-OoTpLLlXNtvYqjzeCDz):");
print(" -> Verificación PREVIA (documento encontrado):");
printjson(db.publicaciones.findOne({ codigo_publicacion: "-OoTpLLlXNtvYqjzeCDz" }, { _id: 0, codigo_publicacion: 1, titulo: 1, estado: 1 }));

const delPubResult = db.publicaciones.deleteOne({ codigo_publicacion: "-OoTpLLlXNtvYqjzeCDz", estado: "deleted" });
print(" -> Resultado deleteOne:");
printjson(delPubResult);

print(" -> Verificación POSTERIOR (debe ser null y quedar 15 publicaciones activas):");
printjson({
  documento_tras_borrado: db.publicaciones.findOne({ codigo_publicacion: "-OoTpLLlXNtvYqjzeCDz" }),
  total_publicaciones_restantes: db.publicaciones.countDocuments()
});

// -----------------------------------------------------------------------------
// ELIMINACIÓN 2: deleteMany con verificación previa y posterior
// -----------------------------------------------------------------------------
print("\nE2. [deleteMany] Depuración de reseñas no verificadas marcadas como prueba y solicitudes canceladas:");
print(" -> Verificación PREVIA de reseñas con verificada_compra: false:");
printjson(db.resenas_calificaciones.find({ verificada_compra: false }, { _id: 0, codigo_publicacion: 1, id_cliente_sql: 1, comentario: 1 }).toArray());

const delResenasResult = db.resenas_calificaciones.deleteMany({ verificada_compra: false });
print(" -> Resultado deleteMany en resenas_calificaciones:");
printjson(delResenasResult);
print(" -> Total reseñas verificadas restantes: " + db.resenas_calificaciones.countDocuments());


// =============================================================================
// SECCIÓN G.5: 3 AGREGACIONES CON aggregate()
// (Al menos una con $unwind y una con $match después de $group)
// =============================================================================

print("\n=============================================================================");
print(" SECCIÓN G.5: 3 AGREGACIONES CON aggregate() PARA INDICADORES DE NEGOCIO");
print("=============================================================================\n");

// AGREGACIÓN 1: Uso obligatorio de $unwind sobre arreglo `$etiquetas`
print("A1. [Con $unwind] Top 6 etiquetas/especialidades con mayor número de visitas acumuladas y precio promedio en el catálogo:");
printjson(
  db.publicaciones.aggregate([
    { $match: { disponible: true } },
    { $unwind: "$etiquetas" },
    {
      $group: {
        _id: "$etiquetas",
        total_publicaciones: { $sum: 1 },
        visitas_acumuladas: { $sum: "$visitas" },
        precio_promedio_mxn: { $avg: "$precio" }
      }
    },
    {
      $project: {
        _id: 0,
        etiqueta: "$_id",
        total_publicaciones: 1,
        visitas_acumuladas: 1,
        precio_promedio_mxn: { $round: ["$precio_promedio_mxn", 2] }
      }
    },
    { $sort: { visitas_acumuladas: -1 } },
    { $limit: 6 }
  ]).toArray()
);

// AGREGACIÓN 2: Uso obligatorio de $match DESPUÉS de $group
print("\nA2. [Con $match después de $group] Proveedores Destacados: proveedores con al menos 2 reseñas verificadas y calificación promedio >= 4.5:");
printjson(
  db.resenas_calificaciones.aggregate([
    { $match: { verificada_compra: true } },
    {
      $group: {
        _id: "$id_proveedor_sql",
        total_resenas: { $sum: 1 },
        calificacion_promedio: { $avg: "$calificacion" },
        calificacion_minima: { $min: "$calificacion" },
        calificacion_maxima: { $max: "$calificacion" }
      }
    },
    // Filtro posterior al agrupamiento (equivalente a HAVING en SQL)
    {
      $match: {
        total_resenas: { $gte: 2 },
        calificacion_promedio: { $gte: 4.5 }
      }
    },
    {
      $project: {
        _id: 0,
        id_proveedor_sql: "$_id",
        total_resenas: 1,
        calificacion_promedio: { $round: ["$calificacion_promedio", 2] },
        calificacion_minima: 1,
        calificacion_maxima: 1
      }
    },
    { $sort: { calificacion_promedio: -1 } }
  ]).toArray()
);

// AGREGACIÓN 3: Indicador operativo y financiero de solicitudes y actividad de chat por proveedor
print("\nA3. [Indicador de Conversión y Mensajería] Resumen de monto cotizado total, promedio de mensajes por chat y solicitudes activas por proveedor:");
printjson(
  db.solicitudes_chats.aggregate([
    { $match: { estado_solicitud: { $ne: "cancelada" } } },
    {
      $project: {
        id_proveedor_sql: 1,
        estado_solicitud: 1,
        monto_cotizado: "$cotizacion.monto_acordado",
        cantidad_mensajes: { $size: "$mensajes" }
      }
    },
    {
      $group: {
        _id: "$id_proveedor_sql",
        total_solicitudes: { $sum: 1 },
        monto_total_cotizado_mxn: { $sum: "$monto_cotizado" },
        promedio_mensajes_por_solicitud: { $avg: "$cantidad_mensajes" },
        solicitudes_pendientes_o_proceso: {
          $sum: {
            $cond: [{ $in: ["$estado_solicitud", ["pendiente", "en_proceso", "aceptada"]] }, 1, 0]
          }
        }
      }
    },
    {
      $project: {
        _id: 0,
        id_proveedor_sql: "$_id",
        total_solicitudes: 1,
        solicitudes_pendientes_o_proceso: 1,
        monto_total_cotizado_mxn: { $round: ["$monto_total_cotizado_mxn", 2] },
        promedio_mensajes_por_solicitud: { $round: ["$promedio_mensajes_por_solicitud", 1] }
      }
    },
    { $sort: { monto_total_cotizado_mxn: -1 } }
  ]).toArray()
);


// =============================================================================
// SECCIÓN H.1: ADMINISTRACIÓN NO RELACIONAL — ÍNDICES Y explain("executionStats")
// =============================================================================

print("\n=============================================================================");
print(" SECCIÓN H.1: CREACIÓN DE ÍNDICES Y COMPARATIVA explain('executionStats')");
print("=============================================================================\n");

// 1. Ejecución de explain("executionStats") ANTES de crear el índice compuesto
print("--- [ANTES DEL ÍNDICE] explain('executionStats') sobre búsqueda por categoria + tipo + precio ---");
const explainAntes = db.publicaciones.find({
  categoria: "Herramientas",
  tipo: "producto",
  precio: { $gte: 500, $lte: 1000 }
}).sort({ precio: 1 }).explain("executionStats");

printjson({
  etapa_plan: explainAntes.queryPlanner.winningPlan.stage,
  inputStage: explainAntes.queryPlanner.winningPlan.inputStage ? explainAntes.queryPlanner.winningPlan.inputStage.stage : "COLLSCAN",
  nReturned: explainAntes.executionStats.nReturned,
  totalKeysExamined: explainAntes.executionStats.totalKeysExamined,
  totalDocsExamined: explainAntes.executionStats.totalDocsExamined,
  executionTimeMillis: explainAntes.executionStats.executionTimeMillis
});

// 2. Creación de los 2 índices justificados (1 Compuesto + 1 sobre FK lógica y calificación)
print("\n--- Creando Índice 1 (Compuesto): { categoria: 1, tipo: 1, precio: 1 } en 'publicaciones' ---");
printjson(
  db.publicaciones.createIndex(
    { categoria: 1, tipo: 1, precio: 1 },
    { name: "idx_compuesto_cat_tipo_precio" }
  )
);

print("\n--- Creando Índice 2: { id_proveedor_sql: 1, calificacion: -1 } en 'resenas_calificaciones' ---");
printjson(
  db.resenas_calificaciones.createIndex(
    { id_proveedor_sql: 1, calificacion: -1 },
    { name: "idx_proveedor_calificacion" }
  )
);

print("\n--- Creando Índice 3 (Apoyo a consulta híbrida): { id_cliente_sql: 1, estado_solicitud: 1 } en 'solicitudes_chats' ---");
printjson(
  db.solicitudes_chats.createIndex(
    { id_cliente_sql: 1, estado_solicitud: 1 },
    { name: "idx_cliente_estado_solicitud" }
  )
);

// 3. Ejecución de explain("executionStats") DESPUÉS de crear el índice compuesto
print("\n--- [DESPUÉS DEL ÍNDICE] explain('executionStats') sobre la misma consulta ---");
const explainDespues = db.publicaciones.find({
  categoria: "Herramientas",
  tipo: "producto",
  precio: { $gte: 500, $lte: 1000 }
}).sort({ precio: 1 }).explain("executionStats");

printjson({
  etapa_plan: explainDespues.queryPlanner.winningPlan.stage,
  inputStage: explainDespues.queryPlanner.winningPlan.inputStage ? explainDespues.queryPlanner.winningPlan.inputStage.stage : "IXSCAN",
  indice_utilizado: explainDespues.queryPlanner.winningPlan.inputStage ? explainDespues.queryPlanner.winningPlan.inputStage.indexName : "idx_compuesto_cat_tipo_precio",
  nReturned: explainDespues.executionStats.nReturned,
  totalKeysExamined: explainDespues.executionStats.totalKeysExamined,
  totalDocsExamined: explainDespues.executionStats.totalDocsExamined,
  executionTimeMillis: explainDespues.executionStats.executionTimeMillis
});


// =============================================================================
// ACTIVIDAD AUTÓNOMA (PARTE II): PREGUNTA DE NEGOCIO HÍBRIDA (MYSQL + MONGODB)
// Pregunta: "¿Cuáles son los clientes con solicitudes de servicio activas o en
// proceso en MongoDB, cuántos mensajes han intercambiado, cuál es el monto
// cotizado en negociación y cuál es su gasto histórico facturado y saldo
// pendiente en tickets de MySQL?"
// =============================================================================

print("\n=============================================================================");
print(" ACTIVIDAD AUTÓNOMA: AGREGACIÓN EN MONGODB PARA PREGUNTA HÍBRIDA CON MYSQL");
print("=============================================================================\n");

printjson(
  db.solicitudes_chats.aggregate([
    {
      $match: {
        estado_solicitud: { $in: ["pendiente", "aceptada", "en_proceso"] }
      }
    },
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
  ]).toArray()
);


// =============================================================================
// SECCIÓN H.2 Y H.3: GUÍA DE COMANDOS PARA USUARIOS DE ATLAS Y RESPALDO
// =============================================================================
// 1. USUARIOS EN MONGODB ATLAS (Configuración en Database Access o Atlas CLI):
//    - Usuario de solo lectura (Reportes):
//      Usuario: usr_reportes_mongo | Contraseña: <password>
//      Rol asignado: read@ProxyMarket
//      Cadena de conexión:
//      mongosh "mongodb+srv://usr_reportes_mongo:<password>@cluster0.xxxxx.mongodb.net/ProxyMarket"
//
//      Prueba de bloqueo de escritura conectado como usr_reportes_mongo:
//      db.publicaciones.insertOne({ codigo_publicacion: "test_bloqueo", titulo: "Intento no autorizado" })
//      --> Resultado esperado: MongoServerError[Unauthorized]: not authorized on ProxyMarket to execute command { insert: "publicaciones" ... }
//
//    - Usuario de lectura y escritura (Aplicación Fase 3):
//      Usuario: usr_app_mongo | Contraseña: <password>
//      Rol asignado: readWrite@ProxyMarket
//      Cadena de conexión:
//      mongosh "mongodb+srv://usr_app_mongo:<password>@cluster0.xxxxx.mongodb.net/ProxyMarket"
//
// 2. COMANDOS DE RESPALDO (mongodump) Y RESTAURACIÓN (mongorestore) EN TERMINAL:
//    a) Generar respaldo de la base ProxyMarket:
//       mongodump --uri="mongodb+srv://usr_app_mongo:<password>@cluster0.xxxxx.mongodb.net/ProxyMarket" --out=./respaldo_proxymarket
//
//    b) Restaurar en la base de prueba ProxyMarket_Test:
//       mongorestore --uri="mongodb+srv://usr_app_mongo:<password>@cluster0.xxxxx.mongodb.net/" --nsFrom="ProxyMarket.*" --nsTo="ProxyMarket_Test.*" ./respaldo_proxymarket
//
//    c) Verificación del conteo de documentos en ProxyMarket_Test dentro de mongosh:
//       use ProxyMarket_Test;
//       printjson({
//         publicaciones: db.publicaciones.countDocuments(),
//         resenas_calificaciones: db.resenas_calificaciones.countDocuments(),
//         solicitudes_chats: db.solicitudes_chats.countDocuments()
//       });
// =============================================================================

// =============================================================================
// MIGRACIÓN INTEGRAL DE LAS 9 COLECCIONES OPERATIVAS DE FIREBASE RTDB A MONGODB
// (chats, chats_usuarios, favorites, historial, notificaciones, publicaciones,
//  ratings, solicitudes, users) PARA COMPATIBILIDAD EN TIEMPO REAL CON LA APP WEB
// =============================================================================

print("\n=============================================================================");
print(" SINCRONIZACIÓN DE LAS 9 COLECCIONES OPERATIVAS DE LA APLICACIÓN WEB");
print("=============================================================================\n");

[
  "chats",
  "chats_usuarios",
  "favorites",
  "historial",
  "notificaciones",
  "ratings",
  "solicitudes",
  "users"
].forEach(function(colName) {
  if (!db.getCollectionNames().includes(colName)) {
    db.createCollection(colName);
  }
});

// Poblado base de las colecciones operativas de la aplicación web
db.users.updateOne(
  { _id: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2" },
  {
    $set: {
      nombre: "Roberto Méndez",
      servicio: "Soluciones Eléctricas e Industriales Méndez",
      email: "roberto.mendez@proxymarket.mx",
      telefono: "7751234567",
      rol: "proveedor",
      direccion: "Tulancingo de Bravo, Hidalgo",
      verificado: true,
      ratingStats: { average: 4.9, count: 14, sum: 68.6 }
    }
  },
  { upsert: true }
);

db.users.updateOne(
  { _id: "bKM3Y7h3iUdURpS70iMSzfI7uUO2" },
  {
    $set: {
      nombre: "Laura Gómez",
      servicio: "Plomería, Soldadura y Herramientas Gómez",
      email: "laura.gomez@proxymarket.mx",
      telefono: "7759876543",
      rol: "proveedor",
      direccion: "Pachuca de Soto, Hidalgo",
      verificado: true,
      ratingStats: { average: 4.7, count: 9, sum: 42.3 }
    }
  },
  { upsert: true }
);

db.users.updateOne(
  { _id: "FT3kP9mN2xWqZvL8rJ5sK1dH4gB6" },
  {
    $set: {
      nombre: "Carlos Hernández",
      email: "carlos.hernandez@cliente.mx",
      telefono: "7752223344",
      rol: "cliente",
      direccion: "Centro, Tulancingo, Hgo.",
      ratingStats: { average: 5.0, count: 5, sum: 25.0 }
    }
  },
  { upsert: true }
);

db.ratings.updateOne(
  { _id: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2" },
  {
    $set: {
      FT3kP9mN2xWqZvL8rJ5sK1dH4gB6: {
        rating: 5,
        comentario: "Excelente servicio eléctrico, puntual y muy limpio en la instalación del centro de carga.",
        nombreCliente: "Carlos Hernández",
        pubId: "-OoTbXXlJAmkQceuaFDh",
        timestamp: 1776200000000
      }
    }
  },
  { upsert: true }
);

db.solicitudes.updateOne(
  { _id: "-OoTbXXlJAmkQceuaFDh" },
  {
    $set: {
      FT3kP9mN2xWqZvL8rJ5sK1dH4gB6: {
        uidCliente: "FT3kP9mN2xWqZvL8rJ5sK1dH4gB6",
        nombre: "Carlos Hernández",
        fecha: "2026-04-16T10:30:00.000Z",
        estado: "aceptada",
        timestamp: 1776335400000
      }
    }
  },
  { upsert: true }
);

db.historial.updateOne(
  { _id: "FT3kP9mN2xWqZvL8rJ5sK1dH4gB6" },
  {
    $set: {
      "-OoTbXXlJAmkQceuaFDh": {
        id: "-OoTbXXlJAmkQceuaFDh",
        titulo: "Instalación Eléctrica Residencial Certificada",
        tipo: "servicio",
        precio: 450.0,
        tipoTrabajo: "Electricidad",
        uidProveedor: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
        fecha: "2026-04-16T10:30:00.000Z"
      }
    }
  },
  { upsert: true }
);

db.favorites.updateOne(
  { _id: "FT3kP9mN2xWqZvL8rJ5sK1dH4gB6" },
  {
    $set: {
      "-OoTaWWlIZtmQbeuaBCg": true,
      "-OoTbXXlJAmkQceuaFDh": true
    }
  },
  { upsert: true }
);

db.chats.updateOne(
  { _id: "chat_-OoTbXXlJAmkQceuaFDh_FT3kP9mN2xWqZvL8rJ5sK1dH4gB6" },
  {
    $set: {
      msg_001: {
        texto: "Hola Ing. Roberto, solicité el servicio de instalación eléctrica residencial.",
        remitente: "FT3kP9mN2xWqZvL8rJ5sK1dH4gB6",
        nombre: "Carlos Hernández",
        fecha: "2026-04-16T10:31:00.000Z"
      }
    }
  },
  { upsert: true }
);

db.chats_usuarios.updateOne(
  { _id: "FT3kP9mN2xWqZvL8rJ5sK1dH4gB6" },
  {
    $set: {
      "chat_-OoTbXXlJAmkQceuaFDh_FT3kP9mN2xWqZvL8rJ5sK1dH4gB6": {
        chatId: "chat_-OoTbXXlJAmkQceuaFDh_FT3kP9mN2xWqZvL8rJ5sK1dH4gB6",
        pubId: "-OoTbXXlJAmkQceuaFDh",
        pubTitulo: "Instalación Eléctrica Residencial Certificada",
        targetUid: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
        ultimoMensaje: "Hola Ing. Roberto, solicité el servicio de instalación eléctrica residencial.",
        fechaActualizacion: "2026-04-16T10:31:00.000Z"
      }
    }
  },
  { upsert: true }
);

db.notificaciones.updateOne(
  { _id: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2" },
  {
    $set: {
      notif_001: {
        tipo: "solicitud",
        mensaje: "¡Carlos Hernández solicitó tu servicio de Instalación Eléctrica Residencial Certificada!",
        link: "Historial.php",
        leido: false,
        fecha: "2026-04-16T10:30:05.000Z",
        timestamp: 1776335405000
      }
    }
  },
  { upsert: true }
);

printjson({
  colecciones_operativas_migradas: [
    "chats",
    "chats_usuarios",
    "favorites",
    "historial",
    "notificaciones",
    "publicaciones",
    "ratings",
    "solicitudes",
    "users"
  ],
  total_colecciones_en_db: db.getCollectionNames().length
});

print("\n=============================================================================");
print(" EJECUCIÓN DE ProyectoF2_ProxyMarket.js FINALIZADA EXITOSAMENTE");
print("=============================================================================\n");
