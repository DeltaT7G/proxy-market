/**
 * firebase-config.js - Adaptador de Arquitectura Híbrida (MySQL + MongoDB Local)
 *
 * Firebase ha sido reemplazado por completo:
 * 1. AUTENTICACIÓN Y USUARIOS (MySQL):
 *    - Inicio de sesión, registro, sesiones y perfiles ('users') se gestionan en MySQL
 *      mediante api/auth.php y la tabla relacional `users`.
 * 2. TICKETS DE COMPRA (MySQL):
 *    - Comprobantes y líneas de orden ('tickets', 'ticket_items') se guardan en MySQL.
 * 3. COLECCIONES DOCUMENTALES Y TIEMPO REAL (MongoDB Local 127.0.0.1:27017 / ProxyMarket):
 *    - publicaciones, notificaciones, ratings, solicitudes, historial, favorites,
 *      chats y chats_usuarios se gestionan en MongoDB a través de api/mongo_rtdb.php.
 */

const baseDirUrl = import.meta.url.includes('/assets/js/')
  ? new URL('../../', import.meta.url).href
  : new URL('./', import.meta.url).href;

const MONGO_API_URL = new URL('api/mongo_rtdb.php', baseDirUrl).href;
const AUTH_API_URL  = new URL('api/auth.php', baseDirUrl).href;

// ============================================================================
// 1. AUTENTICACIÓN BASADA 100% EN MYSQL (api/auth.php)
// ============================================================================

const STORAGE_AUTH_KEY = 'proxy_mysql_auth_user';
const authListeners = new Set();

function buildAuthUser(rawUser) {
  if (!rawUser || (!rawUser.id && !rawUser.uid && !rawUser.firebase_uid)) {
    return null;
  }
  const uid = rawUser.uid || rawUser.firebase_uid || `usr_mysql_${rawUser.id}`;
  return {
    id: Number(rawUser.id || 0),
    mysqlId: Number(rawUser.id || 0),
    uid: String(uid),
    firebase_uid: String(uid),
    email: rawUser.email || '',
    displayName: rawUser.nombre || 'Usuario',
    nombre: rawUser.nombre || 'Usuario',
    rol: rawUser.rol || rawUser.userType || 'cliente',
    telefono: rawUser.telefono || '',
    domicilio: rawUser.domicilio || rawUser.direccion || '',
    servicio: rawUser.servicio || ''
  };
}

function getCachedUser() {
  try {
    const raw = localStorage.getItem(STORAGE_AUTH_KEY);
    if (!raw) return null;
    return buildAuthUser(JSON.parse(raw));
  } catch (e) {
    return null;
  }
}

function setCachedUser(userObj) {
  try {
    if (userObj) {
      localStorage.setItem(STORAGE_AUTH_KEY, JSON.stringify(userObj));
    } else {
      localStorage.removeItem(STORAGE_AUTH_KEY);
    }
  } catch (e) {}
}

const auth = {
  type: 'mysql_session_auth',
  endpoint: AUTH_API_URL,
  currentUser: getCachedUser(),
  setCurrentUser(userObj) {
    this.currentUser = buildAuthUser(userObj);
    setCachedUser(this.currentUser);
    notifyAuthListeners();
    return this.currentUser;
  }
};

function notifyAuthListeners() {
  for (const cb of authListeners) {
    try {
      cb(auth.currentUser);
    } catch (err) {
      console.error('Error en listener de autenticación MySQL:', err);
    }
  }
}

let initialSessionCheckPromise = null;

async function verifyMysqlSession() {
  try {
    const resp = await fetch(`${AUTH_API_URL}?action=session_status&_t=${Date.now()}`, {
      method: 'GET',
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin',
      cache: 'no-store'
    });
    if (resp.ok) {
      const data = await resp.json();
      if (data && data.logged_in && data.user) {
        auth.currentUser = buildAuthUser(data.user);
        setCachedUser(auth.currentUser);
        return auth.currentUser;
      } else if (data && data.logged_in === false) {
        auth.currentUser = null;
        setCachedUser(null);
        return null;
      }
    }
  } catch (err) {
    console.warn('No se pudo verificar sesión MySQL en línea, usando caché local:', err);
  }
  return auth.currentUser;
}

function ensureSessionChecked() {
  if (!initialSessionCheckPromise) {
    initialSessionCheckPromise = verifyMysqlSession();
  }
  return initialSessionCheckPromise;
}

function onAuthStateChanged(authInstanceOrCallback, maybeCallback, errorCallback) {
  const callback = typeof authInstanceOrCallback === 'function'
    ? authInstanceOrCallback
    : maybeCallback;

  if (typeof callback !== 'function') {
    return () => {};
  }

  authListeners.add(callback);

  ensureSessionChecked()
    .then((user) => {
      callback(user);
    })
    .catch((err) => {
      if (typeof errorCallback === 'function') errorCallback(err);
      else callback(auth.currentUser);
    });

  return () => {
    authListeners.delete(callback);
  };
}

async function signInWithEmailAndPassword(authInstance, email, password) {
  const response = await fetch(AUTH_API_URL, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    credentials: 'same-origin',
    body: JSON.stringify({
      action: 'login',
      email: String(email || '').trim(),
      password: String(password || '')
    })
  });

  const data = await response.json();
  if (!response.ok || !data.success || !data.user) {
    const err = new Error(data.message || 'Credenciales inválidas en MySQL.');
    err.code = response.status === 401 ? 'auth/invalid-credential' : 'auth/login-failed';
    throw err;
  }

  const loggedUser = auth.setCurrentUser(data.user);
  initialSessionCheckPromise = Promise.resolve(loggedUser);
  return { user: loggedUser };
}

async function createUserWithEmailAndPassword(authInstance, email, password, extraData = {}) {
  const payload = {
    action: 'register',
    email: String(email || '').trim(),
    password: String(password || ''),
    nombre: extraData.nombre || email.split('@')[0] || 'Usuario Proxy',
    rol: extraData.rol || extraData.userType || 'cliente',
    ...extraData
  };

  const response = await fetch(AUTH_API_URL, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    credentials: 'same-origin',
    body: JSON.stringify(payload)
  });

  const data = await response.json();
  if (!response.ok || !data.success || !data.user) {
    const err = new Error(data.message || 'No se pudo registrar el usuario en MySQL.');
    err.code = response.status === 409 ? 'auth/email-already-in-use' : 'auth/register-failed';
    throw err;
  }

  const registeredUser = auth.setCurrentUser(data.user);
  initialSessionCheckPromise = Promise.resolve(registeredUser);
  return { user: registeredUser };
}

async function signOut(authInstance) {
  try {
    await fetch(`${AUTH_API_URL}?action=logout`, {
      method: 'POST',
      credentials: 'same-origin'
    });
  } catch (e) {}
  auth.setCurrentUser(null);
  initialSessionCheckPromise = Promise.resolve(null);
}

// ============================================================================
// 2. PERSISTENCIA DOCUMENTAL EN MONGODB LOCAL (Y PERFILES USERS EN MYSQL)
// ============================================================================

const database = {
  type: 'mongodb_mysql_hybrid',
  databaseName: 'ProxyMarket',
  endpoint: MONGO_API_URL
};

function normalizePath(p) {
  return String(p || '')
    .replace(/^\/+|\/+$/g, '')
    .replace(/\/+/g, '/');
}

class MongoReference {
  constructor(db, path = '') {
    this.db = db;
    this.path = normalizePath(path);
    const parts = this.path ? this.path.split('/') : [];
    this.key = parts.length > 0 ? parts[parts.length - 1] : null;
    this.name = this.key;
  }

  toString() {
    return `${MONGO_API_URL}?path=${encodeURIComponent(this.path)}`;
  }
}

class MongoSnapshot {
  constructor(key, data) {
    this.key = key;
    this._data = data === undefined ? null : data;
  }

  exists() {
    return this._data !== null && this._data !== undefined;
  }

  val() {
    return this._data;
  }
}

const activeListeners = new Map();

function ref(db, path = '') {
  if (db instanceof MongoReference && !path) {
    return db;
  }
  return new MongoReference(db || database, path);
}

function child(parentRef, subPath = '') {
  const base = parentRef && parentRef.path ? parentRef.path : '';
  const combined = base ? `${base}/${subPath}` : subPath;
  return new MongoReference(database, combined);
}

async function get(refObj) {
  const targetPath = refObj instanceof MongoReference ? refObj.path : normalizePath(refObj);
  const key = refObj instanceof MongoReference ? refObj.key : targetPath.split('/').pop();

  const url = `${MONGO_API_URL}?path=${encodeURIComponent(targetPath)}&_t=${Date.now()}`;
  const response = await fetch(url, {
    method: 'GET',
    headers: { 'Accept': 'application/json' },
    credentials: 'same-origin',
    cache: 'no-store'
  });

  if (!response.ok) {
    let detail = '';
    try {
      const errJson = await response.json();
      detail = errJson.message || errJson.error || '';
    } catch (e) {}
    throw new Error(detail || `Error al consultar datos (${response.status}) en ruta: ${targetPath}`);
  }

  const data = await response.json();
  return new MongoSnapshot(key, data);
}

async function set(refObj, value) {
  const targetPath = refObj instanceof MongoReference ? refObj.path : normalizePath(refObj);
  const response = await fetch(MONGO_API_URL, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    credentials: 'same-origin',
    body: JSON.stringify({
      action: value === null || value === undefined ? 'delete' : 'set',
      path: targetPath,
      value: value === undefined ? null : value
    })
  });

  if (!response.ok) {
    let detail = '';
    try {
      const errJson = await response.json();
      detail = errJson.message || errJson.error || '';
    } catch (e) {}
    throw new Error(detail || `Error al guardar datos (${response.status}) en ruta: ${targetPath}`);
  }

  notifyListeners(targetPath);
  return await response.json();
}

async function remove(refObj) {
  return await set(refObj, null);
}

async function update(refObj, partialValues) {
  const targetPath = refObj instanceof MongoReference ? refObj.path : normalizePath(refObj);
  const response = await fetch(MONGO_API_URL, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    credentials: 'same-origin',
    body: JSON.stringify({
      action: 'update',
      path: targetPath,
      value: partialValues
    })
  });

  if (!response.ok) {
    let detail = '';
    try {
      const errJson = await response.json();
      detail = errJson.message || errJson.error || '';
    } catch (e) {}
    throw new Error(detail || `Error al actualizar datos (${response.status}) en ruta: ${targetPath}`);
  }

  notifyListeners(targetPath);
  return await response.json();
}

function generatePushId() {
  const chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
  let id = '-Mgo' + Date.now().toString(36);
  while (id.length < 20) {
    id += chars.charAt(Math.floor(Math.random() * chars.length));
  }
  return id;
}

function push(refObj, value) {
  const basePath = refObj instanceof MongoReference ? refObj.path : normalizePath(refObj);

  if (value === undefined) {
    const generatedKey = generatePushId();
    return new MongoReference(database, `${basePath}/${generatedKey}`);
  }

  return (async () => {
    const response = await fetch(MONGO_API_URL, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({
        action: 'push',
        path: basePath,
        value: value
      })
    });

    if (!response.ok) {
      throw new Error(`Error al insertar en MongoDB (${response.status}) en ruta: ${basePath}`);
    }

    const res = await response.json();
    const key = res.key || res.name || generatePushId();
    notifyListeners(basePath);
    return new MongoReference(database, `${basePath}/${key}`);
  })();
}

function onValue(refObj, callback, errorCallback) {
  const targetPath = refObj instanceof MongoReference ? refObj.path : normalizePath(refObj);

  const poll = async () => {
    try {
      const snap = await get(refObj);
      callback(snap);
    } catch (err) {
      if (typeof errorCallback === 'function') errorCallback(err);
      else console.error('Error en onValue (MongoDB):', err);
    }
  };

  poll();
  const intervalId = setInterval(poll, 6000);

  if (!activeListeners.has(targetPath)) {
    activeListeners.set(targetPath, new Set());
  }
  activeListeners.get(targetPath).add(poll);

  return () => {
    clearInterval(intervalId);
    if (activeListeners.has(targetPath)) {
      activeListeners.get(targetPath).delete(poll);
    }
  };
}

function notifyListeners(mutatedPath) {
  for (const [listenedPath, callbacks] of activeListeners.entries()) {
    if (
      mutatedPath === listenedPath ||
      mutatedPath.startsWith(listenedPath + '/') ||
      listenedPath.startsWith(mutatedPath + '/')
    ) {
      callbacks.forEach(fn => fn());
    }
  }
}

async function runTransaction(refObj, transactionUpdate) {
  const currentSnap = await get(refObj);
  const currentVal = currentSnap.val();
  const updatedVal = transactionUpdate(currentVal);

  if (updatedVal === undefined) {
    return { committed: false, snapshot: currentSnap };
  }

  await set(refObj, updatedVal);
  const newSnap = new MongoSnapshot(refObj.key, updatedVal);
  return { committed: true, snapshot: newSnap };
}

console.log('DEBUG: Arquitectura Híbrida activa -> Relacional (users/tickets/ticket_items) en MySQL | No Relacional (publicaciones/ratings/solicitudes/chats) en MongoDB Atlas');

export {
  auth,
  onAuthStateChanged,
  signInWithEmailAndPassword,
  createUserWithEmailAndPassword,
  signOut,
  database,
  ref,
  set,
  remove,
  get,
  child,
  push,
  update,
  onValue,
  runTransaction
};
