<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial prepared insert and CSRF check for a named tier.
 *
 * Independently developed:
 * - Service tiers kept in the background. The catalog uses the default tier.
 * - Admin-only, with a message back on the catalog page.
 */
// Adds a service tier ("brand"). Kept for completeness; the admin UI uses the default tier.
require_once __DIR__ . '/../core/core.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) respond(false, 'Invalid request.', 'views/admin/catalog.php');
$name = clean_text((string)($_POST['brand_name'] ?? ''), 100);
if (!valid_label($name)) respond(false, 'Enter a service tier name of 2 to 100 characters.', 'views/admin/catalog.php');
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $stmt = $db->prepare('INSERT INTO sk_brands (brand_name) VALUES (?)');
    $stmt->bind_param('s', $name); $stmt->execute();
} catch (Throwable $e) {
    error_log('Silver Kleen add brand: ' . $e->getMessage());
    respond(false, 'The service tier could not be saved.', 'views/admin/catalog.php', 503);
}
respond(true, 'Service tier added.', 'views/admin/catalog.php');
