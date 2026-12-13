<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial prepared remove and the updated count and total for the page.
 *
 * Independently developed:
 * - Removal is tied to the current guest or customer basket only.
 * - The basket page stays usable when JavaScript is off.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) respond(false, 'The service could not be removed. Please refresh and try again.', 'views/cart.php');
$id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) respond(false, 'Invalid service.', 'views/cart.php');

try {
    $cart = new CartController();
    $cart->remove($id, cart_owner());
    $data = ['count' => $cart->count(cart_owner()), 'total' => number_format($cart->total(cart_owner()), 2, '.', '')];
} catch (Throwable $e) {
    error_log('Silver Kleen remove from cart: ' . $e->getMessage());
    respond(false, 'The service could not be removed right now.', 'views/cart.php', 503);
}
respond(true, 'Removed from your basket.', 'views/cart.php', 200, $data);
