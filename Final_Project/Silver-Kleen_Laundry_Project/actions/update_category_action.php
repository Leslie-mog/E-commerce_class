<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial uniqueness check and prepared rename.
 *
 * Independently developed:
 * - Two categories cannot share a name, including a different capitalisation.
 * - Rename stays on the catalog page.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/db_class.php';
require_admin();

$back = 'views/admin/catalog.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) respond(false, 'Invalid category update. Refresh the page and try again.', $back);
$categoryId = filter_input(INPUT_POST, 'cat_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$name = clean_text((string)($_POST['cat_name'] ?? ''), 100);
if (!$categoryId) respond(false, 'Invalid category.', $back);
if (!valid_label($name)) respond(false, 'Category names need 2 to 100 characters and must include letters.', $back);

try {
    $db = db();
    $check = $db->prepare('SELECT 1 FROM sk_categories WHERE LOWER(cat_name)=LOWER(?) AND cat_id<>? LIMIT 1');
    $check->bind_param('si', $name, $categoryId); $check->execute();
    if ($check->get_result()->fetch_row()) respond(false, 'Another category is already called "' . $name . '".', $back, 409);
    $stmt = $db->prepare('UPDATE sk_categories SET cat_name=? WHERE cat_id=?');
    $stmt->bind_param('si', $name, $categoryId); $stmt->execute();
    $exists = $db->prepare('SELECT 1 FROM sk_categories WHERE cat_id=?');
    $exists->bind_param('i', $categoryId); $exists->execute();
    if (!$exists->get_result()->fetch_row()) respond(false, 'That category no longer exists.', $back, 404);
} catch (Throwable $e) {
    error_log('Silver Kleen category update: ' . $e->getMessage());
    respond(false, 'The category could not be updated right now.', $back, 503);
}
respond(true, 'Category renamed to "' . $name . '".', $back);
