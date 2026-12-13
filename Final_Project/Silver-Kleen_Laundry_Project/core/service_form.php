<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial suggestions for MIME-type image checks and random file names before anything is saved to disk.
 *
 * Independently developed:
 * - Service fields used by the catalog: name, description, category, and a price in cedis up to 10,000.
 * - Rule that a category must still exist before a service can be saved against it.
 */
// Shared validation and image handling for the admin "add service" and "edit service" forms.
require_once __DIR__ . '/db_class.php';

const SERVICE_PRICE_MAX = 10000;          // GHS
const SERVICE_IMAGE_MAX = 5 * 1048576;    // 5 MB
const SERVICE_IMAGE_DIR = __DIR__ . '/../images/products';

/** Reads and validates the service fields. Returns [data, errors]. */
function service_input(): array {
    $title = clean_text((string)($_POST['product_title'] ?? ''), 200);
    $description = clean_text((string)($_POST['product_desc'] ?? ''), 1000);
    $category = filter_input(INPUT_POST, 'product_cat', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $priceRaw = trim((string)($_POST['product_price'] ?? ''));
    $price = preg_match('/^\d{1,5}(\.\d{1,2})?$/', $priceRaw) ? (float)$priceRaw : false;

    $errors = [];
    if (!valid_label($title, 3, 200)) $errors[] = 'Enter a service name of at least 3 characters, including letters.';
    if ($price === false || $price <= 0 || $price > SERVICE_PRICE_MAX) $errors[] = 'Enter a price between 0.01 and ' . number_format(SERVICE_PRICE_MAX) . ' GHS, with at most 2 decimal places.';
    if (!$category) $errors[] = 'Choose a category.';
    elseif (!category_exists($category)) $errors[] = 'That category no longer exists. Refresh the page.';
    if (mb_strlen($description) > 1000) $errors[] = 'Keep the description under 1000 characters.';

    return [compact('title', 'description', 'category', 'price'), $errors];
}

function category_exists(int $id): bool {
    $stmt = db()->prepare('SELECT 1 FROM sk_categories WHERE cat_id=?');
    $stmt->bind_param('i', $id); $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

/**
 * Validates the optional image upload. Returns [file array|null, error|null].
 * Nothing is written to disk until store_service_image() is called.
 */
function service_image_check(): array {
    $file = $_FILES['product_image'] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($file['error'] !== UPLOAD_ERR_OK) return [null, 'The image upload failed. Use a JPG, PNG or WebP under 5 MB.'];
    if ($file['size'] < 1 || $file['size'] > SERVICE_IMAGE_MAX) return [null, 'The image must be smaller than 5 MB.'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($types[$mime])) return [null, 'The file is not a JPG, PNG or WebP image.'];
    $file['ext'] = $types[$mime];
    return [$file, null];
}

/** Moves a checked upload into images/products and returns its new file name (or null on failure). */
function store_service_image(array $file): ?string {
    if (!is_dir(SERVICE_IMAGE_DIR)) @mkdir(SERVICE_IMAGE_DIR, 0775, true);
    $name = 'service-' . bin2hex(random_bytes(8)) . '.' . $file['ext'];
    return move_uploaded_file($file['tmp_name'], SERVICE_IMAGE_DIR . '/' . $name) ? $name : null;
}

function delete_service_image(?string $name): void {
    if ($name) @unlink(SERVICE_IMAGE_DIR . '/' . basename($name));
}
