/**
 * Utilidades para el sistema de notificaciones de Proxy
 */
import { database, ref, push, onValue, update, child, get } from './firebase-config.js?v=2';

// Sonido de campana (URL pública de un sonido corto y limpio)
const BELL_SOUND_URL = 'https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3';
const audio = new Audio(BELL_SOUND_URL);

/**
 * Envía una notificación a un usuario específico
 */
export async function enviarNotificacion(uid, tipo, mensaje, link = "#") {
    if (!uid) return;
    const notifRef = ref(database, `notificaciones/${uid}`);
    await push(notifRef, {
        tipo,
        mensaje,
        link,
        leido: false,
        timestamp: new Date().toISOString()
    });
}

/**
 * Escucha notificaciones en tiempo real para el usuario actual
 */
export function escucharNotificaciones(uid, callback) {
    if (!uid) return;
    const notifRef = ref(database, `notificaciones/${uid}`);
    
    // Usamos onValue para escuchar cambios
    onValue(notifRef, (snapshot) => {
        if (snapshot.exists()) {
            const data = snapshot.val();
            const notifs = Object.keys(data).map(key => ({
                id: key,
                ...data[key]
            })).reverse();
            
            // Contar no leídas
            const unreadCount = notifs.filter(n => !n.leido).length;
            
            // Si hay una nueva notificación (comparando con el estado anterior si fuera necesario, 
            // pero para simplificar, si el último timestamp es muy reciente reproducimos sonido)
            const latest = notifs[0];
            if (latest && !latest.leido) {
                const now = new Date();
                const diff = (now - new Date(latest.timestamp)) / 1000;
                if (diff < 5) { // Si ocurrió en los últimos 5 segundos
                    audio.play().catch(e => console.log("Audio play blocked by browser"));
                }
            }
            
            callback(notifs, unreadCount);
        } else {
            callback([], 0);
        }
    });
}

/**
 * Marca una notificación como leída
 */
export async function marcarLeida(uid, notifId) {
    if (!uid || !notifId) return;
    const notifRef = ref(database, `notificaciones/${uid}/${notifId}`);
    await update(notifRef, { leido: true });
}
