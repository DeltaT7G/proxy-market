<?php
/**
 * test_cart_operations.php - Test Suite 3: Shopping Cart Operations (R4)
 *
 * Validates:
 * 1. Initial cart state (empty cart, zero totals).
 * 2. Adding products with quantity and line subtotals.
 * 3. Adding services (strict enforcement of max quantity 1).
 * 4. Quantity clamping against available inventory stock.
 * 5. Prevention of adding/updating items when out of stock or at maximum stock.
 * 6. Dynamic calculations of subtotal, taxes (0%), and grand total.
 * 7. Removing items via quantity=0 and explicit deletion.
 * 8. Complete cart clearing.
 * 9. Cross-validation against cart.js UMD module via Node.js runtime.
 */

require_once __DIR__ . '/TestHelper.php';

/**
 * High-fidelity PHP implementation of ProxyCart mirroring cart.js state machine.
 */
class ProxyCartSimulator {
    private array $cart = [];

    public function getCart(): array {
        return $this->cart;
    }

    public function addToCart(array $item, int $qty = 1): array {
        $id = (string)($item['id'] ?? '');
        if (empty($id)) {
            return ['success' => false, 'message' => 'Datos del artículo inválidos.', 'cart' => $this->cart];
        }

        $tipo = strtolower(trim($item['tipo'] ?? 'producto'));
        $isProducto = ($tipo === 'producto');
        $availableStock = isset($item['stock']) ? max(0, (int)$item['stock']) : PHP_INT_MAX;
        $requestedQty = max(1, $qty);

        $existingIndex = -1;
        foreach ($this->cart as $idx => $cartItem) {
            if ((string)$cartItem['id'] === $id) {
                $existingIndex = $idx;
                break;
            }
        }

        if ($isProducto) {
            if ($availableStock <= 0) {
                return [
                    'success' => false,
                    'message' => "El producto '{$item['titulo']}' se encuentra agotado.",
                    'cart'    => $this->cart
                ];
            }

            if ($existingIndex > -1) {
                $currentQty = (int)$this->cart[$existingIndex]['cantidad'];
                if ($currentQty >= $availableStock) {
                    return [
                        'success' => false,
                        'message' => "Ya tienes el stock máximo disponible ({$availableStock} unidades) en tu carrito.",
                        'cart'    => $this->cart
                    ];
                }
                $newTotalQty = min($currentQty + $requestedQty, $availableStock);
                $this->cart[$existingIndex]['cantidad'] = $newTotalQty;
                $this->cart[$existingIndex]['stock'] = $availableStock;
            } else {
                $finalQty = min($requestedQty, $availableStock);
                $this->cart[] = [
                    'id'           => $id,
                    'titulo'       => $item['titulo'] ?? 'Producto',
                    'tipo'         => 'producto',
                    'precio'       => max(0.0, (float)($item['precio'] ?? 0.0)),
                    'cantidad'     => $finalQty,
                    'stock'        => $availableStock,
                    'imagen'       => $item['imagen'] ?? 'service_placeholder.png',
                    'uidProveedor' => $item['uidProveedor'] ?? ''
                ];
            }
        } else {
            // Servicio: Max quantity is strictly 1
            if ($existingIndex > -1) {
                $this->cart[$existingIndex]['cantidad'] = 1;
                return [
                    'success' => true,
                    'message' => "El servicio '{$item['titulo']}' ya se encuentra en tu carrito.",
                    'cart'    => $this->cart
                ];
            } else {
                $this->cart[] = [
                    'id'           => $id,
                    'titulo'       => $item['titulo'] ?? 'Servicio',
                    'tipo'         => 'servicio',
                    'precio'       => max(0.0, (float)($item['precio'] ?? 0.0)),
                    'cantidad'     => 1,
                    'stock'        => 1,
                    'imagen'       => $item['imagen'] ?? 'service_placeholder.png',
                    'uidProveedor' => $item['uidProveedor'] ?? ''
                ];
            }
        }

        return [
            'success' => true,
            'message' => "'{$item['titulo']}' añadido al carrito correctamente.",
            'cart'    => $this->cart
        ];
    }

    public function updateQuantity(string $itemId, int $newQty): array {
        $index = -1;
        foreach ($this->cart as $idx => $it) {
            if ((string)$it['id'] === (string)$itemId) {
                $index = $idx;
                break;
            }
        }

        if ($index === -1) {
            return ['success' => false, 'message' => 'Artículo no encontrado en el carrito.', 'cart' => $this->cart];
        }

        if ($newQty <= 0) {
            return $this->removeFromCart($itemId);
        }

        $item = &$this->cart[$index];
        $isProducto = (strtolower($item['tipo'] ?? 'producto') === 'producto');

        if (!$isProducto) {
            $item['cantidad'] = 1;
        } else {
            $maxStock = isset($item['stock']) ? max(0, (int)$item['stock']) : PHP_INT_MAX;
            $item['cantidad'] = min($newQty, $maxStock);
            if ($item['cantidad'] <= 0) {
                return $this->removeFromCart($itemId);
            }
        }

        return ['success' => true, 'cart' => $this->cart];
    }

    public function removeFromCart(string $itemId): array {
        $this->cart = array_values(array_filter($this->cart, function ($it) use ($itemId) {
            return (string)$it['id'] !== (string)$itemId;
        }));
        return ['success' => true, 'cart' => $this->cart];
    }

    public function clearCart(): array {
        $this->cart = [];
        return ['success' => true, 'cart' => []];
    }

    public function getCartTotals(): array {
        $subtotal = 0.0;
        $itemCount = 0;

        foreach ($this->cart as $item) {
            $price = max(0.0, (float)($item['precio'] ?? 0.0));
            $qty = (int)($item['cantidad'] ?? 1);
            $subtotal += ($price * $qty);
            $itemCount += $qty;
        }

        $taxes = 0.00;
        $total = $subtotal + $taxes;

        return [
            'subtotal'      => round($subtotal, 2),
            'taxes'         => 0.00,
            'total'         => round($total, 2),
            'itemCount'     => $itemCount,
            'distinctCount' => count($this->cart)
        ];
    }
}

function run_test_cart_operations(): array {
    TestHelper::startSuite(
        'Suite 3: Shopping Cart Operations',
        'Validates cart state rules, product/service distinctions, stock clamping, and dynamic totals.'
    );

    try {
        $cart = new ProxyCartSimulator();

        // ---------------------------------------------------------------------
        // 1. Initial Cart State
        // ---------------------------------------------------------------------
        $initialItems = $cart->getCart();
        TestHelper::assertEquals(0, count($initialItems), 'Initial cart is completely empty');

        $initialTotals = $cart->getCartTotals();
        TestHelper::assertEquals(0.00, $initialTotals['subtotal'], 'Initial subtotal is $0.00');
        TestHelper::assertEquals(0.00, $initialTotals['total'], 'Initial grand total is $0.00');
        TestHelper::assertEquals(0, $initialTotals['itemCount'], 'Initial total item count is 0');

        // ---------------------------------------------------------------------
        // 2. Adding a Product with Quantity and Line Subtotal
        // ---------------------------------------------------------------------
        $resAddProd = $cart->addToCart([
            'id'     => 'prod_taladro_20v',
            'titulo' => 'Taladro Percutor 20V Profesional',
            'tipo'   => 'producto',
            'precio' => 899.50,
            'stock'  => 5
        ], 2);

        TestHelper::assertTrue($resAddProd['success'], "Product 'Taladro Percutor' added to cart with quantity 2");

        $itemsAfterAdd1 = $cart->getCart();
        TestHelper::assertEquals(1, count($itemsAfterAdd1), 'Cart contains exactly 1 distinct item');
        TestHelper::assertEquals(2, $itemsAfterAdd1[0]['cantidad'], 'Product quantity in cart is 2');

        $lineSubtotal1 = round($itemsAfterAdd1[0]['precio'] * $itemsAfterAdd1[0]['cantidad'], 2);
        TestHelper::assertEquals(1799.00, $lineSubtotal1, 'Line subtotal calculation: 2 × $899.50 = $1799.00');

        // ---------------------------------------------------------------------
        // 3. Adding a Service (Strict Enforcement of Max Quantity 1)
        // ---------------------------------------------------------------------
        $resAddServ = $cart->addToCart([
            'id'     => 'serv_instalacion_elec',
            'titulo' => 'Servicio de Instalación Eléctrica',
            'tipo'   => 'servicio',
            'precio' => 450.00,
            'stock'  => 1
        ], 4); // Attempting to request 4 units of a service

        TestHelper::assertTrue($resAddServ['success'], 'Service added to cart');

        $itemsAfterAdd2 = $cart->getCart();
        TestHelper::assertEquals(2, count($itemsAfterAdd2), 'Cart contains 2 distinct items (1 product, 1 service)');

        $serviceItem = null;
        foreach ($itemsAfterAdd2 as $it) {
            if ($it['id'] === 'serv_instalacion_elec') {
                $serviceItem = $it;
                break;
            }
        }

        TestHelper::assertNotNull($serviceItem, 'Service item found in cart');
        TestHelper::assertEquals(1, $serviceItem['cantidad'], 'Service quantity is strictly capped to 1 regardless of requested 4');

        // ---------------------------------------------------------------------
        // 4. Adding Existing Service Again
        // ---------------------------------------------------------------------
        $resAddServAgain = $cart->addToCart([
            'id'     => 'serv_instalacion_elec',
            'titulo' => 'Servicio de Instalación Eléctrica',
            'tipo'   => 'servicio',
            'precio' => 450.00,
            'stock'  => 1
        ], 1);

        TestHelper::assertTrue($resAddServAgain['success'], 'Adding duplicate service returns success with notice');
        TestHelper::assertStringContains('ya se encuentra en tu carrito', $resAddServAgain['message'], 'Notice indicates service is already in cart');

        $itemsAfterDupServ = $cart->getCart();
        $servAfterDup = array_values(array_filter($itemsAfterDupServ, fn($it) => $it['id'] === 'serv_instalacion_elec'))[0];
        TestHelper::assertEquals(1, $servAfterDup['cantidad'], 'Service quantity remains strictly 1 after duplicate addition');

        // ---------------------------------------------------------------------
        // 5. Updating Quantities & Boundary Clamping to Available Stock
        // ---------------------------------------------------------------------
        // Product stock is 5, currently quantity is 2.
        // Update to valid quantity 4
        $resUpdateValid = $cart->updateQuantity('prod_taladro_20v', 4);
        TestHelper::assertTrue($resUpdateValid['success'], 'Product quantity updated to valid value 4');

        $prodItem = array_values(array_filter($cart->getCart(), fn($it) => $it['id'] === 'prod_taladro_20v'))[0];
        TestHelper::assertEquals(4, $prodItem['cantidad'], 'Product quantity is now 4');

        // Attempt update to 12 (exceeds stock 5) -> must clamp to available stock 5
        $resUpdateOver = $cart->updateQuantity('prod_taladro_20v', 12);
        TestHelper::assertTrue($resUpdateOver['success'], 'Update request processed with boundary clamping');

        $prodClamped = array_values(array_filter($cart->getCart(), fn($it) => $it['id'] === 'prod_taladro_20v'))[0];
        TestHelper::assertEquals(5, $prodClamped['cantidad'], 'Product quantity is clamped to maximum stock 5');

        // Attempt update of service to 5 -> must stay 1
        $cart->updateQuantity('serv_instalacion_elec', 5);
        $servCapped = array_values(array_filter($cart->getCart(), fn($it) => $it['id'] === 'serv_instalacion_elec'))[0];
        TestHelper::assertEquals(1, $servCapped['cantidad'], 'Service update to quantity 5 remains capped at 1');

        // ---------------------------------------------------------------------
        // 6. Preventing Adding / Updating Beyond Available Stock
        // ---------------------------------------------------------------------
        // Out of stock product (stock = 0)
        $resAddZeroStock = $cart->addToCart([
            'id'     => 'prod_soldadora_agotada',
            'titulo' => 'Soldadora Inverter 160A',
            'tipo'   => 'producto',
            'precio' => 1800.00,
            'stock'  => 0
        ], 1);

        TestHelper::assertFalse($resAddZeroStock['success'], 'Adding out-of-stock product is rejected (success: false)');
        TestHelper::assertStringContains('agotado', $resAddZeroStock['message'], "Rejection message includes 'agotado'");

        // Already at maximum stock (5 of 5)
        $resAddOverMax = $cart->addToCart([
            'id'     => 'prod_taladro_20v',
            'titulo' => 'Taladro Percutor 20V Profesional',
            'tipo'   => 'producto',
            'precio' => 899.50,
            'stock'  => 5
        ], 1);

        TestHelper::assertFalse($resAddOverMax['success'], 'Adding more units when already at maximum stock is rejected');
        TestHelper::assertStringContains('stock máximo disponible', $resAddOverMax['message'], "Rejection message cites 'stock máximo disponible'");

        // ---------------------------------------------------------------------
        // 7. Dynamic Calculations of Subtotal, Taxes (0%), and Grand Total
        // ---------------------------------------------------------------------
        // Current cart:
        // - Taladro: 5 × 899.50 = 4497.50
        // - Instalación: 1 × 450.00 = 450.00
        // Expected subtotal: 4947.50, taxes: 0.00, total: 4947.50, items: 6, distinct: 2
        $totals = $cart->getCartTotals();
        TestHelper::assertEquals(4947.50, $totals['subtotal'], 'Dynamic subtotal matches: 5 × 899.50 + 1 × 450.00 = $4947.50');
        TestHelper::assertEquals(0.00, $totals['taxes'], 'Taxes calculated at 0.00');
        TestHelper::assertEquals(4947.50, $totals['total'], 'Grand total matches subtotal ($4947.50)');
        TestHelper::assertEquals(6, $totals['itemCount'], 'Item count matches total units (5 products + 1 service = 6)');
        TestHelper::assertEquals(2, $totals['distinctCount'], 'Distinct item count is 2');

        // ---------------------------------------------------------------------
        // 8. Item Removal: Via Quantity = 0 and Explicit Deletion
        // ---------------------------------------------------------------------
        // Setting quantity to 0 removes product
        $resZeroQty = $cart->updateQuantity('prod_taladro_20v', 0);
        TestHelper::assertTrue($resZeroQty['success'], 'Updating quantity to 0 removes the item');

        $itemsAfterZero = $cart->getCart();
        TestHelper::assertEquals(1, count($itemsAfterZero), 'Cart has 1 item after product removal');
        TestHelper::assertEquals('serv_instalacion_elec', $itemsAfterZero[0]['id'], 'Remaining item is the service');

        $totalsAfterZero = $cart->getCartTotals();
        TestHelper::assertEquals(450.00, $totalsAfterZero['total'], 'Total recalculated dynamically to $450.00');
        TestHelper::assertEquals(1, $totalsAfterZero['itemCount'], 'Item count recalculated to 1');

        // Add another item and test explicit removeFromCart
        $cart->addToCart([
            'id'     => 'prod_cinta_aislante',
            'titulo' => 'Cinta Aislante 3M',
            'tipo'   => 'producto',
            'precio' => 35.00,
            'stock'  => 20
        ], 3);

        $resRemove = $cart->removeFromCart('serv_instalacion_elec');
        TestHelper::assertTrue($resRemove['success'], "Explicit removeFromCart('serv_instalacion_elec') succeeds");

        $itemsAfterRemove = $cart->getCart();
        TestHelper::assertEquals(1, count($itemsAfterRemove), 'Cart contains only newly added tape');
        TestHelper::assertEquals('prod_cinta_aislante', $itemsAfterRemove[0]['id'], 'Remaining item is tape');

        // ---------------------------------------------------------------------
        // 9. Complete Cart Clearing
        // ---------------------------------------------------------------------
        $resClear = $cart->clearCart();
        TestHelper::assertTrue($resClear['success'], 'clearCart() executes successfully');

        $clearedItems = $cart->getCart();
        TestHelper::assertEquals(0, count($clearedItems), 'Cart is completely empty after clearCart()');

        $clearedTotals = $cart->getCartTotals();
        TestHelper::assertEquals(0.00, $clearedTotals['total'], 'Total after clearCart() is $0.00');
        TestHelper::assertEquals(0, $clearedTotals['itemCount'], 'Item count after clearCart() is 0');

        // ---------------------------------------------------------------------
        // 10. Node.js Cross-Validation of cart.js Source Module
        // ---------------------------------------------------------------------
        $cartJsPath = str_replace('\\', '/', dirname(__DIR__) . '/cart.js');
        $jsCode = <<<JS
const storage = {};
global.localStorage = {
    getItem: (k) => storage[k] || null,
    setItem: (k, v) => { storage[k] = String(v); },
    removeItem: (k) => { delete storage[k]; }
};
const cart = require('{$cartJsPath}');

// 1. Initial
if (cart.getCart().length !== 0) process.exit(10);

// 2. Add product
const res1 = cart.addToCart({ id: 'n_p1', titulo: 'Taladro', tipo: 'producto', precio: 500, stock: 3 }, 2);
if (!res1.success || cart.getCart()[0].cantidad !== 2) process.exit(11);

// 3. Add service (max 1)
const res2 = cart.addToCart({ id: 'n_s1', titulo: 'Servicio', tipo: 'servicio', precio: 200, stock: 1 }, 5);
if (!res2.success || cart.getCart()[1].cantidad !== 1) process.exit(12);

// 4. Clamping
cart.updateQuantity('n_p1', 10);
if (cart.getCart()[0].cantidad !== 3) process.exit(13);

// 5. Totals
const totals = cart.getCartTotals();
if (totals.total !== 1700 || totals.itemCount !== 4) process.exit(14);

// 6. Clear
cart.clearCart();
if (cart.getCart().length !== 0) process.exit(15);

// 7. Sanitize negative price
const resNeg = cart.addToCart({ id: 'n_neg', titulo: 'Negativo', tipo: 'producto', precio: -150, stock: 5 }, 1);
if (!resNeg.success || cart.getCart()[0].precio !== 0) process.exit(16);
cart.clearCart();

console.log('NODE_JS_CART_VALIDATED');
JS;

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w']
        ];
        $nodeProc = proc_open('node', $descriptors, $pipes, dirname(__DIR__));
        $nodeOutput = '';
        if (is_resource($nodeProc)) {
            fwrite($pipes[0], $jsCode);
            fclose($pipes[0]);
            $nodeOutput = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($nodeProc);
        }

        $nodePassed = str_contains($nodeOutput, 'NODE_JS_CART_VALIDATED');
        TestHelper::assertTrue($nodePassed, "Source 'cart.js' module independently executed and verified via Node.js runtime");

    } catch (Exception $e) {
        TestHelper::assertCondition(false, 'Unexpected error in Cart Operations suite: ' . $e->getMessage());
    }

    return TestHelper::endSuite();
}

// Allow direct execution of this file
if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    run_test_cart_operations();
    exit(TestHelper::printSummaryTable());
}
