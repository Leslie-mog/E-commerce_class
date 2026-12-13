<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial session snapshot of items and total after validation.
 *
 * Independently developed:
 * - Drop-off date, slot, notes, and payment choice are checked with the shop booking rules.
 * - The payment page charges this snapshot, so later basket edits cannot change the amount.
 */
// Validates the checkout form, snapshots the basket and moves on to the payment review page.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/booking.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) respond(false, 'Your session expired. Please fill in your drop-off details again.', 'views/checkout.php');

$_SESSION['old_input'] = [
    'date' => $_POST['dropoff_date'] ?? '', 'slot' => $_POST['dropoff_slot'] ?? '',
    'notes' => $_POST['special_notes'] ?? '', 'method' => $_POST['payment_method'] ?? '',
];
[$booking, $errors] = booking_input();
if ($errors) respond(false, implode(' ', $errors), 'views/checkout.php');

try {
    $cart = new CartController();
    $items = $cart->items(cart_owner());
    $total = $cart->total(cart_owner());
} catch (Throwable $e) {
    error_log('Silver Kleen checkout action: ' . $e->getMessage());
    respond(false, 'Checkout is temporarily unavailable. Please try again shortly.', 'views/checkout.php', 503);
}
if (!$items) respond(false, 'Your basket is empty. Add a service first.', 'views/all_products.php');

// The payment page charges exactly this snapshot, so later basket edits cannot change the amount paid.
$_SESSION['checkout'] = $booking;
$_SESSION['checkout_items'] = $items;
$_SESSION['checkout_total'] = $total;
forget_input();
redirect('views/payment.php');
