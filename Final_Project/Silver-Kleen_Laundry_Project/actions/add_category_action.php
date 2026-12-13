<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial duplicate-name check and prepared insert.
 *
 * Independently developed:
 * - Category names follow the same label rules as the rest of the shop, with an example such as Shoe Care.
 * - Duplicate names are rejected so the filter pills stay distinct.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/db_class.php';
require_admin();

$back = 'views/admin/catalog.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) respond(false, 'Invalid category submission. Refresh the page and try again.', $back);
$name = clean_text((string)($_POST['cat_name'] ?? ''), 100);
if (!valid_label($name)) respond(false, 'Category names need 2 to 100 characters and must include letters (e.g. "Shoe Care").', $back);

try {
    $db = db();
    $check = $db->prepare('SELECT 1 FROM sk_categories WHERE LOWER(cat_name)=LOWER(?) LIMIT 1');
    $check->bind_param('s', $name); $check->execute();
    if ($check->get_result()->fetch_row()) respond(false, 'A category called "' . $name . '" already exists.', $back, 409);
    $stmt = $db->prepare('INSERT INTO sk_categories (cat_name) VALUES (?)');
    $stmt->bind_param('s', $name); $stmt->execute();
} catch (Throwable $e) {
    error_log('Silver Kleen category create: ' . $e->getMessage());
    respond(false, 'The category could not be saved. Check the database connection.', $back, 503);
}
respond(true, 'Category "' . $name . '" added.', $back);
