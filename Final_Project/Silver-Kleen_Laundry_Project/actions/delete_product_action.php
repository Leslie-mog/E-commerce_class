<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Draft of the transaction that removes basket rows and then the service.
 *
 * Independently developed:
 * - A service that appears in past orders is kept so order history stays correct.
 * - Otherwise it is taken out of every basket and its image is deleted.
 */
// Deletion rule: services that appear in past orders are kept so order history stays accurate.
// Otherwise the service is removed from every basket, then deleted along with its image.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/service_form.php';
require_admin();

$back = 'views/admin/catalog.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) respond(false, 'Invalid deletion request. Refresh the page and try again.', $back);
$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$productId) respond(false, 'Invalid service.', $back);

try {
    $db = db();
    $check = $db->prepare('SELECT COUNT(*) FROM sk_orderdetails WHERE product_id=?');
    $check->bind_param('i', $productId); $check->execute();
    $count = (int)$check->get_result()->fetch_row()[0];
    if ($count > 0) respond(false, 'This service is part of ' . $count . ' past order' . ($count === 1 ? '' : 's') . ', so it is kept for the records. Edit it instead.', $back, 409);

    $find = $db->prepare('SELECT product_image FROM sk_products WHERE product_id=?');
    $find->bind_param('i', $productId); $find->execute();
    $row = $find->get_result()->fetch_assoc();
    if (!$row) respond(false, 'That service was already deleted.', $back, 404);

    $db->begin_transaction();
    $cart = $db->prepare('DELETE FROM sk_cart WHERE p_id=?'); $cart->bind_param('i', $productId); $cart->execute();
    $stmt = $db->prepare('DELETE FROM sk_products WHERE product_id=?'); $stmt->bind_param('i', $productId); $stmt->execute();
    $db->commit();
    delete_service_image($row['product_image']);
} catch (Throwable $e) {
    if (isset($db)) { try { $db->rollback(); } catch (Throwable $ignored) {} }
    error_log('Silver Kleen delete service: ' . $e->getMessage());
    respond(false, 'The service could not be deleted right now.', $back, 503);
}
respond(true, 'Service deleted and removed from any baskets.', $back);
