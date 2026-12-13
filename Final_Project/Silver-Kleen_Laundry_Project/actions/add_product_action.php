<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Draft of the prepared insert and the rollback of a saved image if the database write fails.
 *
 * Independently developed:
 * - New services land in the admin catalog with keywords built from the name and description.
 * - Image is optional. A missing or unwritable images/products folder is reported in plain language.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/service_form.php';
require_admin();

$back = 'views/admin/catalog.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) respond(false, 'Invalid service submission. Refresh the page and try again.', $back);

try {
    [$service, $errors] = service_input();
    [$file, $imageError] = service_image_check();
    if ($imageError) $errors[] = $imageError;
    if ($errors) respond(false, implode(' ', $errors), $back);

    $imageName = $file ? store_service_image($file) : null;
    if ($file && !$imageName) respond(false, 'The image could not be saved. Check that images/products is writable.', $back, 500);

    $db = db();
    $brandId = (int)($db->query('SELECT brand_id FROM sk_brands ORDER BY brand_id LIMIT 1')->fetch_row()[0] ?? 1);
    $keywords = mb_strtolower($service['title'] . ' ' . $service['description']);
    $stmt = $db->prepare('INSERT INTO sk_products (product_cat, product_brand, product_title, product_price, product_desc, product_image, product_keywords) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('iisdsss', $service['category'], $brandId, $service['title'], $service['price'], $service['description'], $imageName, $keywords);
    $stmt->execute();
} catch (Throwable $e) {
    if (!empty($imageName)) delete_service_image($imageName);
    error_log('Silver Kleen add service: ' . $e->getMessage());
    respond(false, 'The service could not be saved right now.', $back, 503);
}
respond(true, 'Service "' . $service['title'] . '" added.', $back);
