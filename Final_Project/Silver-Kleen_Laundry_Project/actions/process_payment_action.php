<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Draft of the Paystack verify request and the checks for success, amount in pesewas, currency, and a reference used only once.
 *
 * Independently developed:
 * - Pay at Counter creates the order immediately with its own status. Paystack is accepted only after the server confirms it.
 * - Order code, invoice, basket clear, and the success or failure pages for this shop.
 */
// Creates the order once payment is settled: either "Pay at Counter" (POST from the review page)
// or a Paystack payment that is verified server-side with the secret key before anything is saved.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/payment_config.php';
require_once __DIR__ . '/../classes/OrderClass.php';
require_once __DIR__ . '/../classes/CartClass.php';
require_login();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'POST' && !verify_csrf()) respond(false, 'Your session expired. Please confirm your booking again.', 'views/payment.php');
if (!in_array($method, ['GET', 'POST'], true)) redirect('views/payment.php');

$checkout = $_SESSION['checkout'] ?? null;
$items = $_SESSION['checkout_items'] ?? [];
$total = (float)($_SESSION['checkout_total'] ?? 0);
if (!$checkout || !$items) respond(false, 'Your booking session has expired. Please check out again.', 'views/cart.php');

$paymentRef = 'COUNTER-' . strtoupper(bin2hex(random_bytes(5)));
$paymentMethod = 'Pay at Counter';
$status = 'Awaiting Drop-off (Pay at Counter)';

if ($checkout['method'] === 'paystack') {
    $ref = trim((string)($_GET['ref'] ?? ''));
    $secret = paystack_secret_key();
    if (!preg_match('/^[A-Za-z0-9_.=-]{6,100}$/', $ref) || $secret === '' || !function_exists('curl_init')) redirect('views/payment_failed.php');

    $ch = curl_init('https://api.paystack.co/transaction/verify/' . rawurlencode($ref));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $secret, 'Cache-Control: no-cache']]);
    $raw = (string)curl_exec($ch);
    $curlError = curl_error($ch);
    curl_close($ch);
    $response = json_decode($raw, true);
    $data = $response['data'] ?? [];

    // Only accept a successful payment for exactly this basket total, in cedis, that has not been used before.
    $paid = $curlError === '' && ($response['status'] ?? false) === true
        && ($data['status'] ?? '') === 'success'
        && (int)($data['amount'] ?? 0) === (int)round($total * 100)
        && strtoupper($data['currency'] ?? 'GHS') === 'GHS';
    try { if ($paid && (new OrderClass())->referenceUsed($ref)) $paid = false; } catch (Throwable $e) { $paid = false; }
    if (!$paid) { error_log('Silver Kleen Paystack verification failed for ' . $ref); redirect('views/payment_failed.php'); }

    $paymentRef = $ref;
    $paymentMethod = 'Paystack';
    $status = 'Awaiting Drop-off';
}

$order = [
    'customer_id' => (int)$_SESSION['customer_id'], 'invoice_no' => random_int(100000, 999999),
    'order_code' => 'SK-' . strtoupper(bin2hex(random_bytes(4))),
    'dropoff_date' => $checkout['date'], 'dropoff_slot' => $checkout['slot'], 'special_notes' => $checkout['notes'],
    'payment_method' => $paymentMethod, 'payment_ref' => $paymentRef, 'status' => $status, 'total' => $total,
];
try {
    (new OrderClass())->create($order, $items);
    (new CartClass())->clear(cart_owner());
    unset($_SESSION['checkout'], $_SESSION['checkout_items'], $_SESSION['checkout_total']);
    $_SESSION['last_order'] = $order['order_code'];
    redirect('views/payment_success.php');
} catch (Throwable $e) {
    error_log('Silver Kleen order create: ' . $e->getMessage());
    redirect('views/payment_failed.php');
}
