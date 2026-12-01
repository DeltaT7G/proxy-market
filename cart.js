/**
 * cart.js - Reactive Shopping Cart Manager for Proxy Marketplace
 * Backed by localStorage ('proxy_cart')
 *
 * Implements R4 specifications:
 * - getCart()
 * - addToCart(item, qty)
 * - updateQuantity(itemId, newQty)
 * - removeFromCart(itemId)
 * - clearCart()
 * - getCartTotals()
 * - updateCartBadge()
 * - Stock capping for products, max 1 for services
 * - Dispatches 'proxy_cart_updated' custom event
 */

(function (root, factory) {
    if (typeof define === 'function' && define.amd) {
        define([], factory);
    } else if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        const exports = factory();
        root.ProxyCart = exports;
        // Expose top-level functions on window for convenient inline script usage
        root.getCart = exports.getCart;
        root.addToCart = exports.addToCart;
        root.updateQuantity = exports.updateQuantity;
        root.removeFromCart = exports.removeFromCart;
        root.clearCart = exports.clearCart;
        root.getCartTotals = exports.getCartTotals;
        root.updateCartBadge = exports.updateCartBadge;
    }
}(typeof self !== 'undefined' ? self : this, function () {
    const STORAGE_KEY = 'proxy_cart';

    /**
     * Retrieve the current cart array safely from localStorage.
     * @returns {Array} Array of CartItem objects
     */
    function getCart() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (!raw) return [];
            const parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed : [];
        } catch (err) {
            console.error('[ProxyCart] Error reading cart from localStorage:', err);
            return [];
        }
    }

    /**
     * Persist cart array to localStorage and notify listeners.
     * @param {Array} cart
     */
    function saveCart(cart) {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(cart));
        } catch (err) {
            console.error('[ProxyCart] Error saving cart to localStorage:', err);
        }
        notifyCartChange(cart);
    }

    /**
     * Dispatch custom event and update badges.
     * @param {Array} cart
     */
    function notifyCartChange(cart) {
        if (typeof window !== 'undefined') {
            window.dispatchEvent(new CustomEvent('proxy_cart_updated', {
                detail: { cart: cart || getCart() }
            }));
            updateCartBadge();
        }
    }

    /**
     * Add an item to the cart or increase its quantity.
     * Enforces stock boundaries for products and max quantity 1 for services.
     *
     * @param {Object} item - { id, titulo, tipo, precio, stock, imagen, uidProveedor }
     * @param {number} qty - Desired quantity to add (default 1)
     * @returns {Object} { success: boolean, message: string, cart: Array }
     */
    function addToCart(item, qty = 1) {
        if (!item || !item.id) {
            return { success: false, message: 'Datos del artículo inválidos.', cart: getCart() };
        }

        const cart = getCart();
        const existingIndex = cart.findIndex(it => String(it.id) === String(item.id));
        const tipo = (item.tipo || 'producto').toLowerCase();
        const isProducto = (tipo === 'producto');

        // Parse numerical stock limit
        let availableStock = Infinity;
        if (item.stock !== undefined && item.stock !== null && item.stock !== '') {
            availableStock = parseInt(item.stock, 10);
            if (isNaN(availableStock) || availableStock < 0) availableStock = 0;
        }

        let requestedQty = parseInt(qty, 10);
        if (isNaN(requestedQty) || requestedQty < 1) requestedQty = 1;

        if (isProducto) {
            if (availableStock <= 0) {
                return {
                    success: false,
                    message: `El producto "${item.titulo || 'Artículo'}" se encuentra agotado.`,
                    cart
                };
            }

            if (existingIndex > -1) {
                const currentQty = parseInt(cart[existingIndex].cantidad, 10) || 1;
                if (currentQty >= availableStock) {
                    return {
                        success: false,
                        message: `Ya tienes el stock máximo disponible (${availableStock} unidades) en tu carrito.`,
                        cart
                    };
                }
                const newTotalQty = Math.min(currentQty + requestedQty, availableStock);
                cart[existingIndex].cantidad = newTotalQty;
                cart[existingIndex].stock = availableStock;
                // Update properties in case price or title changed
                if (item.precio !== undefined) cart[existingIndex].precio = Math.max(0, parseFloat(item.precio) || 0);
                if (item.titulo) cart[existingIndex].titulo = item.titulo;
                if (item.imagen) cart[existingIndex].imagen = item.imagen;
            } else {
                const finalQty = Math.min(requestedQty, availableStock);
                cart.push({
                    id: String(item.id),
                    titulo: item.titulo || 'Producto',
                    tipo: 'producto',
                    precio: Math.max(0, parseFloat(item.precio) || 0),
                    cantidad: finalQty,
                    stock: availableStock,
                    imagen: item.imagen || 'service_placeholder.png',
                    uidProveedor: item.uidProveedor || ''
                });
            }
        } else {
            // Servicio: Max quantity is always 1
            if (existingIndex > -1) {
                cart[existingIndex].cantidad = 1;
                saveCart(cart);
                return {
                    success: true,
                    message: `El servicio "${item.titulo || 'Servicio'}" ya se encuentra en tu carrito.`,
                    cart
                };
            } else {
                cart.push({
                    id: String(item.id),
                    titulo: item.titulo || 'Servicio',
                    tipo: 'servicio',
                    precio: Math.max(0, parseFloat(item.precio) || 0),
                    cantidad: 1,
                    stock: 1,
                    imagen: item.imagen || 'service_placeholder.png',
                    uidProveedor: item.uidProveedor || ''
                });
            }
        }

        saveCart(cart);
        return {
            success: true,
            message: `"${item.titulo || 'Artículo'}" añadido al carrito correctamente.`,
            cart
        };
    }

    /**
     * Update quantity of an item in the cart.
     * If newQty <= 0, the item is removed.
     * Enforces stock limits for products and 1 for services.
     *
     * @param {string|number} itemId
     * @param {number} newQty
     * @returns {Object} { success: boolean, cart: Array }
     */
    function updateQuantity(itemId, newQty) {
        let cart = getCart();
        const index = cart.findIndex(it => String(it.id) === String(itemId));
        if (index === -1) {
            return { success: false, message: 'Artículo no encontrado en el carrito.', cart };
        }

        const parsedQty = parseInt(newQty, 10);
        if (isNaN(parsedQty) || parsedQty <= 0) {
            return removeFromCart(itemId);
        }

        const item = cart[index];
        const isProducto = (item.tipo || 'producto').toLowerCase() === 'producto';

        if (!isProducto) {
            // Services always capped at 1
            item.cantidad = 1;
        } else {
            let maxStock = (item.stock !== undefined && item.stock !== null) ? parseInt(item.stock, 10) : Infinity;
            if (isNaN(maxStock) || maxStock < 0) maxStock = 0;
            item.cantidad = Math.min(parsedQty, maxStock);
            if (item.cantidad <= 0) {
                return removeFromCart(itemId);
            }
        }

        saveCart(cart);
        return { success: true, cart };
    }

    /**
     * Remove an item from the cart.
     * @param {string|number} itemId
     * @returns {Object} { success: boolean, cart: Array }
     */
    function removeFromCart(itemId) {
        let cart = getCart();
        cart = cart.filter(it => String(it.id) !== String(itemId));
        saveCart(cart);
        return { success: true, cart };
    }

    /**
     * Clear all items from the cart.
     */
    function clearCart() {
        try {
            localStorage.removeItem(STORAGE_KEY);
        } catch (err) {
            console.error('[ProxyCart] Error clearing localStorage:', err);
        }
        notifyCartChange([]);
        return { success: true, cart: [] };
    }

    /**
     * Compute cart totals: subtotal, taxes (0%), total, and counts.
     * @returns {Object} { subtotal, taxes, total, itemCount, distinctCount }
     */
    function getCartTotals() {
        const cart = getCart();
        let subtotal = 0;
        let itemCount = 0;

        for (const item of cart) {
            const price = Math.max(0, parseFloat(item.precio) || 0);
            const qty = parseInt(item.cantidad, 10) || 1;
            subtotal += price * qty;
            itemCount += qty;
        }

        const taxes = 0.00;
        const total = subtotal + taxes;

        return {
            subtotal: Math.round(subtotal * 100) / 100,
            taxes: 0.00,
            total: Math.round(total * 100) / 100,
            itemCount,
            distinctCount: cart.length
        };
    }

    /**
     * Update all DOM elements with id="cartBadge" or class="cart-badge-count".
     */
    function updateCartBadge() {
        if (typeof document === 'undefined') return;

        const totals = getCartTotals();
        const count = totals.itemCount;

        const badgeElements = document.querySelectorAll('#cartBadge, .cart-badge-count');
        badgeElements.forEach(badge => {
            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : String(count);
                badge.classList.remove('hidden');
                badge.style.display = 'flex';
            } else {
                badge.textContent = '0';
                badge.classList.add('hidden');
                badge.style.display = 'none';
            }
        });
    }

    // Auto-listen to window storage events (cross-tab synchronization)
    if (typeof window !== 'undefined' && typeof window.addEventListener === 'function') {
        window.addEventListener('storage', (event) => {
            if (event.key === STORAGE_KEY) {
                updateCartBadge();
            }
        });

        window.addEventListener('proxy_cart_updated', () => {
            updateCartBadge();
        });

        if (typeof document !== 'undefined') {
            if (document.readyState === 'loading' && typeof document.addEventListener === 'function') {
                document.addEventListener('DOMContentLoaded', updateCartBadge);
            } else {
                updateCartBadge();
            }
        }
    }

    return {
        getCart,
        addToCart,
        updateQuantity,
        removeFromCart,
        clearCart,
        getCartTotals,
        updateCartBadge
    };
}));
