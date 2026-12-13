<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial suggestions for session cookie flags, CSRF tokens, output escaping, and the shared text validators.
 * - Draft of the base URL and redirect helpers.
 *
 * Independently developed:
 * - Guest versus signed-in basket ownership, so people on the same network do not share a basket.
 * - Sign-in door, admin gate, and the rule that return URLs must stay inside this project.
 * - Ghana phone check, service-name rules, and thumbnail fallback used across the shop.
 */
// Database constants are needed by every action that opens its own mysqli connection.
require_once __DIR__ . '/db_cred.php';

// Harden the session cookie before the session starts: not readable by JavaScript,
// not sent on cross-site POSTs, and only over HTTPS when the site is served over HTTPS.
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

function get_ip(): string {
    foreach (['HTTP_CF_CONNECTING_IP','HTTP_X_FORWARDED_FOR','REMOTE_ADDR'] as $key) {
        if (!empty($_SERVER[$key])) return trim(explode(',', $_SERVER[$key])[0]);
    }
    return '0.0.0.0';
}

// None of our forms send array fields, so tampered inputs like ?q[]=x become empty strings
// instead of triggering "Array to string" warnings or type errors deeper in the code.
foreach ([&$_GET, &$_POST] as &$input) {
    foreach ($input as $key => $value) if (is_array($value)) $input[$key] = '';
}
unset($input);

/**
 * Identifies whose basket a request belongs to.
 * Signed-in customers own "u<customer id>"; guests get a random per-session token ("g<hex>").
 * Keying by IP address (the old approach) mixed baskets for everyone behind the same network.
 */
function cart_owner(): string {
    if (is_logged_in()) return 'u' . (int)$_SESSION['customer_id'];
    if (empty($_SESSION['guest_cart'])) $_SESSION['guest_cart'] = bin2hex(random_bytes(16));
    return 'g' . $_SESSION['guest_cart'];
}

function project_base_url(): string {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $projectName = basename(dirname(__DIR__));
    $marker = '/' . $projectName;
    $position = strpos($scriptName, $marker);
    if ($position !== false) {
        return rtrim(substr($scriptName, 0, $position + strlen($marker)), '/');
    }

    $directory = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    return $directory === '' ? '/' : $directory;
}

function base_url(string $path = ''): string {
    if ($path !== '' && preg_match('#^https?://|^//#i', $path)) return $path;
    $path = str_replace('\\', '/', $path);
    while (str_starts_with($path, '../')) $path = substr($path, 3);
    $path = ltrim($path, '/');
    $base = rtrim(project_base_url(), '/');
    return $base === '' ? '/' . $path : $base . ($path === '' ? '/' : '/' . $path);
}

function redirect(string $url): never {
    $path = str_replace('\\', '/', $url);
    while (str_starts_with($path, '../')) $path = substr($path, 3);

    if (preg_match('#^https?://|^//#i', $path)) {
        $target = $path;
    } elseif ($path === '' || $path === 'index.php' || $path === './') {
        $target = base_url('');
    } elseif (str_starts_with($path, 'views/') || str_starts_with($path, 'actions/') || str_starts_with($path, 'css/') || str_starts_with($path, 'js/') || str_starts_with($path, 'images/')) {
        $target = base_url($path);
    } elseif (preg_match('/\.(php)(\?|#|$)/i', $path)) {
        $target = base_url('views/' . ltrim($path, '/'));
    } else {
        $target = base_url($path);
    }
    header('Location: ' . $target);
    exit;
}
function is_logged_in(): bool { return isset($_SESSION['customer_id']); }
function is_admin(): bool { return is_logged_in() && (int)$_SESSION['user_role'] === 1; }
/** Sends visitors to the single sign-in door, remembering where they were heading. */
function require_login(string $message = 'Please sign in to continue.'): void {
    if (is_logged_in()) return;
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? base_url('');
    flash('error', $message);
    redirect('views/login.php');
}
function require_admin(): void {
    if (is_admin()) return;
    if (is_ajax_request()) ajax_json(false, 'Your admin session has ended. Please sign in again.', [], 401);
    if (is_logged_in()) { flash('error', 'That page is for Silver Kleen staff only.'); redirect('index.php'); }
    require_login('Please sign in with an admin account.');
}

/** Only allow redirects back into this project (blocks open-redirect tricks). */
function safe_return_path(?string $path): ?string {
    if (!$path || !str_starts_with($path, '/') || str_starts_with($path, '//')) return null;
    $base = rtrim(project_base_url(), '/') . '/';
    return str_starts_with($path, $base) ? $path : null;
}

/** Sticky form values: keep what the user typed (never passwords) after a failed submission. */
function remember_input(array $fields): void {
    $_SESSION['old_input'] = array_intersect_key($_POST, array_flip($fields));
}
function old(string $field, string $default = ''): string {
    return htmlspecialchars((string)($_SESSION['old_input'][$field] ?? $default), ENT_QUOTES, 'UTF-8');
}
function forget_input(): void { unset($_SESSION['old_input']); }

/** Short HTML-safe output helper for views. */
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function flash(string $key, ?string $value = null): ?string {
    if ($value !== null) { $_SESSION[$key] = $value; return $value; }
    $value = $_SESSION[$key] ?? null; unset($_SESSION[$key]); return $value;
}
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verify_csrf(): bool { return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']); }

function is_ajax_request(): bool {
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
        || (strtolower($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json');
}

function ajax_json(bool $success, string $message, array $data = [], int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['success'=>$success,'message'=>$message,'data'=>$data], JSON_UNESCAPED_SLASHES);
    exit;
}

// Centralised server-side validators keep form handling safe even when JavaScript is disabled.
function clean_text(string $value, int $maxLength = 255): string {
    $value = trim(preg_replace('/\s+/u', ' ', strip_tags($value)) ?? '');
    return mb_substr($value, 0, $maxLength);
}

function valid_person_name(string $name): bool {
    return $name !== ''
        && mb_strlen($name) <= 100
        && preg_match('/^[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ .\'-]*[A-Za-zÀ-ÖØ-öø-ÿ.]$/u', $name) === 1;
}

function valid_email(string $email): bool {
    return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false && strlen($email) <= 100;
}

function valid_password(string $password): bool {
    return strlen($password) >= 8 && strlen($password) <= 72
        && preg_match('/[A-Z]/', $password) === 1
        && preg_match('/[a-z]/', $password) === 1
        && preg_match('/\d/', $password) === 1;
}

function valid_phone(string $phone): bool {
    // Ghanaian numbers: 0XX XXX XXXX or +233 XX XXX XXXX (spaces/dashes allowed).
    $digits = preg_replace('/[\s-]/', '', $phone);
    return preg_match('/^(\+233|0)[2-5][0-9]{8}$/', $digits) === 1;
}

/** Names for categories/services: letters, numbers and simple punctuation only. */
function valid_label(string $value, int $min = 2, int $max = 100): bool {
    $length = mb_strlen($value);
    return $length >= $min && $length <= $max
        && preg_match("/^[\p{L}0-9][\p{L}0-9 &'(),.\/+-]*$/u", $value) === 1
        && preg_match('/\p{L}/u', $value) === 1;
}

/** Escapes % and _ so user search text is matched literally in SQL LIKE clauses. */
function like_pattern(string $term): string {
    return '%' . addcslashes($term, '%_\\') . '%';
}

/**
 * Finishes an action: JSON for AJAX requests, otherwise a flash message plus redirect.
 * Every form therefore works the same with JavaScript on or off.
 */
function respond(bool $success, string $message, string $redirectTo, int $status = 200, array $data = []): never {
    if (is_ajax_request()) ajax_json($success, $message, $data, $success ? 200 : ($status === 200 ? 400 : $status));
    flash($success ? 'success' : 'error', $message);
    redirect($redirectTo);
}

/** Public URL of a service photo, or null when none was uploaded (or the file is missing). */
function service_image_url(?string $fileName): ?string {
    if (!$fileName) return null;
    $name = basename($fileName);
    return is_file(__DIR__ . '/../images/products/' . $name) ? base_url('images/products/' . $name) : null;
}

/** Small square thumbnail: the service photo, or a tinted initial as a fallback. */
function service_thumb(array $item, string $class = 'thumb'): string {
    $url = service_image_url($item['product_image'] ?? null);
    $tone = 'tone-' . ((int)($item['product_cat'] ?? 0) % 5);
    if ($url) return '<img class="' . e($class) . '" src="' . e($url) . '" alt="" loading="lazy">';
    $initial = mb_substr((string)($item['cat_name'] ?? $item['product_title'] ?? '?'), 0, 1);
    return '<span class="' . e($class) . ' ' . $tone . '" aria-hidden="true">' . e($initial) . '</span>';
}
