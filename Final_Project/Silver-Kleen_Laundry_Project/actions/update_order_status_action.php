<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial id check and call into updateStatus.
 *
 * Independently developed:
 * - Status must be one of the garment steps, not a free-typed value.
 * - Admin-only, and the confirmation names the new status.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/OrderClass.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) respond(false, 'Invalid status update. Refresh the page and try again.', 'views/admin/orders.php');
$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$status = (string)($_POST['status'] ?? '');
if (!$orderId) respond(false, 'Invalid order.', 'views/admin/orders.php');
if (!in_array($status, OrderClass::STATUSES, true)) respond(false, 'Choose a valid order status.', 'views/admin/orders.php');

try {
    if (!(new OrderClass())->updateStatus($orderId, $status)) respond(false, 'That order no longer exists.', 'views/admin/orders.php', 404);
} catch (Throwable $e) {
    error_log('Silver Kleen order status: ' . $e->getMessage());
    respond(false, 'The status could not be saved right now.', 'views/admin/orders.php', 503);
}
respond(true, 'Order status changed to "' . $status . '".', 'views/admin/orders.php');
