/**
 * assets/js/firebase-config.js - Adaptador de Arquitectura Híbrida (MySQL + MongoDB Atlas)
 */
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
} from '../../firebase-config.js';
