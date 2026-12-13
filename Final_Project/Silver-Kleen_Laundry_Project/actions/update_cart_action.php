<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial bounds check and the JSON total sent back to the basket page.
 *
 * Independently developed:
 * - Quantity is a whole number from 1 to 99, matching the cap on the basket.
 * - Failure still returns the customer to the basket with a clear message.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) respond(false, 'Your basket could not be updated. Please refresh and try again.', 'views/cart.php');
$id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$qty = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => CartClass::MAX_QTY]]);
if (!$id) respond(false, 'Invalid service.', 'views/cart.php');
if (!$qty) respond(false, 'Quantity must be a whole number from 1 to 99.', 'views/cart.php');

try {
    $cart = new CartController();
    $cart->update($id, cart_owner(), $qty);
    $data = ['count' => $cart->count(cart_owner()), 'total' => number_format($cart->total(cart_owner()), 2, '.', '')];
} catch (Throwable $e) {
    error_log('Silver Kleen update cart: ' . $e->getMessage());
    respond(false, 'Your basket could not be updated right now.', 'views/cart.php', 503);
}
respond(true, 'Quantity updated.', 'views/cart.php', 200, $data);
