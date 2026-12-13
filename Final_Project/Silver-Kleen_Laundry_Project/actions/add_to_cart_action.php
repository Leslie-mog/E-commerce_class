<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial quantity bounds and JSON count returned for the basket badge.
 *
 * Independently developed:
 * - Guests can add services. Sign-in is required only at checkout, and the basket is kept.
 * - Rejects a service that is no longer in the catalog.
 */
// Guests may fill a basket; it is merged into their account when they sign in.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) respond(false, 'Your basket could not be updated. Please refresh the page and try again.', 'views/all_products.php');
$id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$qty = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => CartClass::MAX_QTY]]);
if (!$id || !$qty) respond(false, 'Choose a valid service and quantity (1 to 99).', 'views/all_products.php');

try {
    $cart = new CartController();
    if (!$cart->add($id, cart_owner(), $qty)) respond(false, 'That service is no longer available.', 'views/all_products.php', 404);
    $count = $cart->count(cart_owner());
} catch (Throwable $e) {
    error_log('Silver Kleen add to cart: ' . $e->getMessage());
    respond(false, 'Your basket could not be updated right now.', 'views/all_products.php', 503);
}
respond(true, 'Added to your basket.', 'views/cart.php', 200, ['count' => $count]);
