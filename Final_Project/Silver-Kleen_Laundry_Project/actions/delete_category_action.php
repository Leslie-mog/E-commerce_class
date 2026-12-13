<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial count query and prepared delete.
 *
 * Independently developed:
 * - A category that still has services cannot be deleted. Those services must be moved or removed first.
 * - Message tells the admin how many services are still in the way.
 */
// Deletion rule: a category that still holds services cannot be deleted, so no service is ever orphaned.
// The admin must move those services to another category (or delete them) first.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/db_class.php';
require_admin();

$back = 'views/admin/catalog.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) respond(false, 'Invalid deletion request. Refresh the page and try again.', $back);
$categoryId = filter_input(INPUT_POST, 'cat_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$categoryId) respond(false, 'Invalid category.', $back);

try {
    $db = db();
    $check = $db->prepare('SELECT COUNT(*) FROM sk_products WHERE product_cat=?');
    $check->bind_param('i', $categoryId); $check->execute();
    $count = (int)$check->get_result()->fetch_row()[0];
    if ($count > 0) respond(false, 'This category still has ' . $count . ' service' . ($count === 1 ? '' : 's') . '. Move or delete ' . ($count === 1 ? 'it' : 'them') . ' first.', $back, 409);
    $stmt = $db->prepare('DELETE FROM sk_categories WHERE cat_id=?');
    $stmt->bind_param('i', $categoryId); $stmt->execute();
    if ($stmt->affected_rows < 1) respond(false, 'That category was already deleted.', $back, 404);
} catch (Throwable $e) {
    error_log('Silver Kleen category delete: ' . $e->getMessage());
    respond(false, 'The category could not be deleted right now.', $back, 503);
}
respond(true, 'Category deleted.', $back);
