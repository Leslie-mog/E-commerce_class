<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial update statement and the check that the service still exists.
 *
 * Independently developed:
 * - Replacing or removing a photo deletes the old file only after the row is saved.
 * - Edit stays on the catalog page and uses the same validation as adding a service.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/service_form.php';
require_admin();

$back = 'views/admin/catalog.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) respond(false, 'Invalid service update. Refresh the page and try again.', $back);
$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$productId) respond(false, 'Invalid service.', $back);

try {
    $db = db();
    $current = $db->prepare('SELECT product_image FROM sk_products WHERE product_id=?');
    $current->bind_param('i', $productId); $current->execute();
    $existing = $current->get_result()->fetch_assoc();
    if (!$existing) respond(false, 'That service no longer exists.', $back, 404);

    [$service, $errors] = service_input();
    [$file, $imageError] = service_image_check();
    if ($imageError) $errors[] = $imageError;
    if ($errors) respond(false, implode(' ', $errors), $back);

    $removeImage = !$file && ($_POST['remove_image'] ?? '') === '1';
    $imageName = $file ? store_service_image($file) : ($removeImage ? null : $existing['product_image']);
    if ($file && !$imageName) respond(false, 'The image could not be saved. Check that images/products is writable.', $back, 500);

    $keywords = mb_strtolower($service['title'] . ' ' . $service['description']);
    $stmt = $db->prepare('UPDATE sk_products SET product_cat=?, product_title=?, product_price=?, product_desc=?, product_image=?, product_keywords=? WHERE product_id=?');
    $stmt->bind_param('isdsssi', $service['category'], $service['title'], $service['price'], $service['description'], $imageName, $keywords, $productId);
    $stmt->execute();
    if ($file || $removeImage) delete_service_image($existing['product_image']); // replaced or removed: delete the old file
} catch (Throwable $e) {
    if (!empty($file) && !empty($imageName)) delete_service_image($imageName);
    error_log('Silver Kleen update service: ' . $e->getMessage());
    respond(false, 'The service could not be updated right now.', $back, 503);
}
respond(true, 'Service "' . $service['title'] . '" updated.', $back);
