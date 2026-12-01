// =============================================================================
// UNIVERSIDAD POLITÉCNICA DE TULANCINGO
// Licenciatura en Ingeniería en Tecnologías de la Información e Innovación Digital
// Asignatura: Bases de Datos Avanzadas (E-BDAV-2) | Unidad III
// Proyecto Integrador — Fase 3 de 3: Integración con Base No Relacional en la Nube
// Docente: Mtra. Gabriela García Velazco
// =============================================================================
// Archivo: Fase3_ProxyMarket_MongoDB.js
// Gestor No Relacional: MongoDB Atlas (Clúster M0 Free Tier)
// Ejecución desde terminal (sin exponer contraseñas en código):
//   mongosh "mongodb+srv://usr_app_mongo:<password>@cluster0.xxxxx.mongodb.net/ProxyMarket" database/Fase3_ProxyMarket_MongoDB.js
//
// CONTINUIDAD CON FASE 2 Y JUSTIFICACIÓN TÉCNICA (Reto 2.1, 2.2 y 2.3):
// - 100% compatible con bases creadas previamente mediante `ProyectoF2_ProxyMarket.js`
//   (incluye tipos BSON explícitos `Int32`, `Double`, `Date`/`ISODate` y `fecha_creacion`
//   para satisfacer el validador `$jsonSchema` estricto sin duplicar documentos con ObjectId).
// - En MongoDB Atlas residen `publicaciones` (catálogo polimórfico con `atributos_especificos`,
//   `ubicacion_cobertura`, `etiquetas`, `galeria_multimedia`), `ratings`, `solicitudes`,
//   `chats`, `chats_usuarios`, `historial`, `favorites` y `notificaciones`.
// =============================================================================

const dbName = "ProxyMarket";
db = db.getSiblingDB(dbName);

const asInt32 = (n) => (typeof Int32 === "function" ? Int32(n) : NumberInt(n));
const asDouble = (n) => (typeof Double === "function" ? Double(n) : Number(n));

print("=============================================================================");
print(" INICIALIZANDO BASE DE DATOS DOCUMENTAL EN MONGODB ATLAS: " + dbName);
print("=============================================================================\n");

const pubValidator = {
  $jsonSchema: {
    bsonType: "object",
    required: ["titulo", "tipo", "precio", "stock", "disponible"],
    properties: {
      codigo_publicacion: { bsonType: "string" },
      titulo: { bsonType: "string", minLength: 3 },
      tipo: { enum: ["producto", "servicio"] },
      categoria: { enum: ["Herramientas", "Electricidad", "Mantenimiento", "Tecnología", "Seguridad", "Plomería", "Carpintería"] },
      precio: { bsonType: ["double", "int", "long", "decimal"], minimum: 0 },
      stock: { bsonType: ["int", "long", "double"], minimum: 0 },
      disponible: { bsonType: "bool" },
      id_proveedor_sql: { bsonType: ["int", "long", "double"], minimum: 1 },
      ubicacion_cobertura: { bsonType: "object" },
      atributos_especificos: { bsonType: "object" },
      etiquetas: { bsonType: "array" }
    }
  }
};

// 1. Crear o armonizar colección principal `publicaciones`
if (!db.getCollectionNames().includes("publicaciones")) {
  db.createCollection("publicaciones", {
    validator: pubValidator,
    validationLevel: "moderate",
    validationAction: "error"
  });
} else {
  try {
    db.runCommand({
      collMod: "publicaciones",
      validator: pubValidator,
      validationLevel: "moderate",
      validationAction: "error"
    });
  } catch (ignoreCollMod) {
    // Si el usuario tiene rol readWrite sin dbAdmin, los documentos abajo cumplen $jsonSchema estricto de Fase 2
  }
}

// Índices para búsquedas de catálogo e inventario en tiempo real
db.publicaciones.createIndex({ codigo_publicacion: 1 }, { unique: false });
db.publicaciones.createIndex({ tipo: 1, disponible: 1 });
db.publicaciones.createIndex({ uidProveedor: 1 });

// 2. Poblado idempotente compatible con Fase 2 (respeta _id ObjectId existente si ya fue migrado)
const seedPublicaciones = [
  {
    _id: "-OoTaWWlIZtmQbeuaBCg",
    codigo_publicacion: "-OoTaWWlIZtmQbeuaBCg",
    titulo: "Taladro Inalámbrico 20V Profesional",
    tipo: "producto",
    categoria: "Herramientas",
    tipoTrabajo: "Herramientas",
    precio: asDouble(899.50),
    stock: asInt32(15),
    disponible: true,
    id_proveedor_sql: asInt32(2),
    uidProveedor: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
    uid_proveedor_legacy: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
    descripcion: "Taladro percutor atornillador inalámbrico de 20V con 2 baterías de litio, cargador rápido y maletín de uso rudo.",
    horario: "Lunes a Sábado 9:00 - 18:00",
    horario_atencion: "Lunes a Sábado 9:00 - 18:00",
    imagen: "https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&fit=crop&w=800&q=80",
    status: "active",
    estado: "active",
    visitas: asInt32(58),
    etiquetas: ["taladro", "inalámbrico", "20V", "percutor", "batería litio"],
    ubicacion_cobertura: {
      municipio: "Tulancingo de Bravo",
      estado: "Hidalgo",
      radio_cobertura_km: asInt32(40),
      modalidad: "hibrido"
    },
    atributos_especificos: {
      marca: "DeWalt Industrial",
      modelo: "DCD778-20V",
      voltaje: "20V MAX",
      rpm_max: asInt32(1750),
      incluye_baterias: asInt32(2),
      garantia_meses: asInt32(24)
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fechaCreacion: "2026-10-12T07:50:22.000Z",
    fecha_creacion: new Date("2026-10-12T07:50:22.000Z")
  },
  {
    _id: "-OoTbXXlJAmkQceuaFDh",
    codigo_publicacion: "-OoTbXXlJAmkQceuaFDh",
    titulo: "Instalación Eléctrica Residencial Certificada",
    tipo: "servicio",
    categoria: "Electricidad",
    tipoTrabajo: "Electricidad",
    precio: asDouble(450.00),
    stock: asInt32(1),
    disponible: true,
    id_proveedor_sql: asInt32(2),
    uidProveedor: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
    uid_proveedor_legacy: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
    descripcion: "Diagnóstico de carga, cableado estructurado, centros de carga y balanceo de fases bajo norma NOM-001-SEDE.",
    horario: "Lunes a Viernes 8:00 - 19:00",
    horario_atencion: "Lunes a Viernes 8:00 - 19:00",
    imagen: "https://images.unsplash.com/photo-1621905251918-48416bd8575a?auto=format&fit=crop&w=800&q=80",
    status: "active",
    estado: "active",
    visitas: asInt32(94),
    etiquetas: ["electricista", "NOM-001", "centros de carga", "residencial"],
    ubicacion_cobertura: {
      municipio: "Tulancingo de Bravo",
      estado: "Hidalgo",
      radio_cobertura_km: asInt32(35),
      modalidad: "domicilio"
    },
    atributos_especificos: {
      norma_cumplimiento: "NOM-001-SEDE-2012",
      tiempo_respuesta_horas: asInt32(2),
      incluye_diagnostico_termografico: true,
      garantia_mano_obra_dias: asInt32(90)
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1621905251918-48416bd8575a?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fechaCreacion: "2026-10-14T09:15:00.000Z",
    fecha_creacion: new Date("2026-10-14T09:15:00.000Z")
  },
  {
    _id: "-OoThDDlPFnmQieuaQRr",
    codigo_publicacion: "-OoThDDlPFnmQieuaQRr",
    titulo: "Cámara de Seguridad WiFi Exterior 1080p con Visión Nocturna",
    tipo: "producto",
    categoria: "Seguridad",
    tipoTrabajo: "Seguridad",
    precio: asDouble(720.00),
    stock: asInt32(8),
    disponible: true,
    id_proveedor_sql: asInt32(2),
    uidProveedor: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
    uid_proveedor_legacy: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
    descripcion: "Cámara IP motorizada PTZ con protección IP66 contra lluvia, detección humana por IA y audio bidireccional.",
    horario: "Envíos Lunes a Sábado",
    horario_atencion: "Envíos Lunes a Sábado",
    imagen: "https://images.unsplash.com/photo-1557597774-9d273605dfa9?auto=format&fit=crop&w=800&q=80",
    status: "active",
    estado: "active",
    visitas: asInt32(41),
    etiquetas: ["CCTV", "WiFi", "IP66", "seguridad", "visión nocturna"],
    ubicacion_cobertura: {
      municipio: "Pachuca de Soto",
      estado: "Hidalgo",
      radio_cobertura_km: asInt32(100),
      modalidad: "envio_nacional"
    },
    atributos_especificos: {
      resolucion: "1920x1080 Full HD",
      proteccion_intemperie: "IP66",
      almacenamiento_microsd_gb: asInt32(128),
      conectividad: "WiFi 2.4GHz + Ethernet RJ45"
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1557597774-9d273605dfa9?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fechaCreacion: "2026-10-16T12:30:00.000Z",
    fecha_creacion: new Date("2026-10-16T12:30:00.000Z")
  },
  {
    _id: "-OoTfBBlNDmkQgeuaMNn",
    codigo_publicacion: "-OoTfBBlNDmkQgeuaMNn",
    titulo: "Mantenimiento Preventivo de Aire Acondicionado",
    tipo: "servicio",
    categoria: "Mantenimiento",
    tipoTrabajo: "Mantenimiento",
    precio: asDouble(550.00),
    stock: asInt32(1),
    disponible: true,
    id_proveedor_sql: asInt32(3),
    uidProveedor: "bKM3Y7h3iUdURpS70iMSzfI7uUO2",
    uid_proveedor_legacy: "bKM3Y7h3iUdURpS70iMSzfI7uUO2",
    descripcion: "Lavado a presión de serpentines, revisión de gas refrigerante R410A, limpieza de drenaje y sanitización.",
    horario: "Lunes a Sábado 9:00 - 17:00",
    horario_atencion: "Lunes a Sábado 9:00 - 17:00",
    imagen: "https://images.unsplash.com/photo-1581578731548-c64695cc6952?auto=format&fit=crop&w=800&q=80",
    status: "active",
    estado: "active",
    visitas: asInt32(37),
    etiquetas: ["minisplit", "HVAC", "refrigeración", "mantenimiento"],
    ubicacion_cobertura: {
      municipio: "Pachuca de Soto",
      estado: "Hidalgo",
      radio_cobertura_km: asInt32(50),
      modalidad: "domicilio"
    },
    atributos_especificos: {
      capacidad_soportada: "1 a 3 Toneladas",
      gas_revision: "R410A / R32",
      duracion_estimada_min: asInt32(75)
    },
    galeria_multimedia: [
      { url: "https://images.unsplash.com/photo-1581578731548-c64695cc6952?auto=format&fit=crop&w=800&q=80", es_principal: true }
    ],
    fechaCreacion: "2026-10-18T14:00:00.000Z",
    fecha_creacion: new Date("2026-10-18T14:00:00.000Z")
  }
];

seedPublicaciones.forEach(doc => {
  const existing = db.publicaciones.findOne({
    $or: [{ _id: doc._id }, { codigo_publicacion: doc.codigo_publicacion }]
  });
  if (existing) {
    const copyWithoutId = Object.assign({}, doc);
    delete copyWithoutId._id;
    db.publicaciones.replaceOne({ _id: existing._id }, copyWithoutId, { upsert: false });
  } else {
    db.publicaciones.insertOne(doc);
  }
});

// 3. Colecciones operativas complementarias (reseñas, solicitudes, favoritos, historial, notificaciones, chats)
db.ratings.replaceOne(
  { _id: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2" },
  {
    _id: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
    FT3kP9mN2xWqZvL8rJ5sK1dH4gB6: {
      rating: asInt32(5),
      comentario: "Excelente herramienta e instalación impecable cumpliendo la norma eléctrica.",
      nombreCliente: "Carlos Gómez",
      pubId: "-OoTaWWlIZtmQbeuaBCg",
      folioTicketSql: "PRX-TKT-20261015-0001",
      timestamp: 1760540000000
    }
  },
  { upsert: true }
);

db.solicitudes.replaceOne(
  { _id: "-OoTbXXlJAmkQceuaFDh" },
  {
    _id: "-OoTbXXlJAmkQceuaFDh",
    FT3kP9mN2xWqZvL8rJ5sK1dH4gB6: {
      uidCliente: "FT3kP9mN2xWqZvL8rJ5sK1dH4gB6",
      nombre: "Carlos Gómez",
      fecha: "2026-10-15T11:00:00.000Z",
      estado: "aceptada",
      timestamp: 1760526000000
    }
  },
  { upsert: true }
);

db.favorites.replaceOne(
  { _id: "FT3kP9mN2xWqZvL8rJ5sK1dH4gB6" },
  {
    _id: "FT3kP9mN2xWqZvL8rJ5sK1dH4gB6",
    "-OoTaWWlIZtmQbeuaBCg": true,
    "-OoTbXXlJAmkQceuaFDh": true
  },
  { upsert: true }
);

db.historial.replaceOne(
  { _id: "FT3kP9mN2xWqZvL8rJ5sK1dH4gB6" },
  {
    _id: "FT3kP9mN2xWqZvL8rJ5sK1dH4gB6",
    "-OoTbXXlJAmkQceuaFDh": {
      titulo: "Instalación Eléctrica Residencial Certificada",
      tipoTrabajo: "Electricidad",
      precio: asDouble(450.00),
      uidProveedor: "TeuIDvAjRaWHNCWfEzqVu8QssaZ2",
      fecha: "2026-10-15T11:30:00.000Z",
      folioTicketSql: "PRX-TKT-20261015-0001"
    }
  },
  { upsert: true }
);

["chats", "chats_usuarios", "notificaciones"].forEach(col => {
  if (!db.getCollectionNames().includes(col)) {
    db.createCollection(col);
  }
});

print("Colecciones pobladas exitosamente en MongoDB Atlas (" + dbName + "):");
db.getCollectionNames().forEach(c => {
  print("  - " + c + ": " + db.getCollection(c).countDocuments() + " documento(s)");
});
