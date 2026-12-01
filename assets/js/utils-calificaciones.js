/**
 * Utilidades para el sistema de calificaciones de Proxy
 */

// Lista de palabras ofensivas (extendible)
const PALABRAS_OFENSIVAS = [
    'pendejo', 'pendeja', 'puto', 'puta', 'perra', 'mierda', 'estupido', 'estupida',
    'idiota', 'cabron', 'cabrona', 'culero', 'culera', 'chinga', 'verga', 'naco',
    'naca', 'pito', 'pene', 'culo', 'coño', 'mamada', 'mamón', 'mamona', 'putazo',
    'putaza', 'tarado', 'tarada', 'pendejada', 'pendejadas',
];

/**
 * Filtra palabras ofensivas en un texto y las reemplaza por asteriscos
 * @param {string} texto 
 * @returns {string} texto filtrado
 */
export function filtrarPalabras(texto) {
    if (!texto) return "";
    let textoFiltrado = texto;
    PALABRAS_OFENSIVAS.forEach(palabra => {
        const regex = new RegExp(palabra, 'gi');
        textoFiltrado = textoFiltrado.replace(regex, (match) => '*'.repeat(match.length));
    });
    return textoFiltrado;
}

/**
 * Genera el HTML de las estrellas según una calificación
 * @param {number} rating - Valor de 0 a 5
 * @returns {string} HTML de iconos de FontAwesome
 */
export function renderStars(rating) {
    let html = '';
    const fullStars = Math.floor(rating);
    const halfStar = rating % 1 >= 0.5;
    const emptyStars = 5 - fullStars - (halfStar ? 1 : 0);

    for (let i = 0; i < fullStars; i++) {
        html += '<i class="fas fa-star text-yellow-400"></i>';
    }
    if (halfStar) {
        html += '<i class="fas fa-star-half-alt text-yellow-400"></i>';
    }
    for (let i = 0; i < emptyStars; i++) {
        html += '<i class="far fa-star text-yellow-400 opacity-50"></i>';
    }
    return html;
}
