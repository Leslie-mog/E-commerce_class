<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial allow-list for delete, move up, and move down.
 *
 * Independently developed:
 * - Reorder and delete apply to the site images the admin placed on each page.
 * - The reply returns to the same placement tab.
 */
require_once __DIR__.'/../core/core.php';
require_once __DIR__.'/../classes/SiteMediaClass.php';
require_admin();

$respond = function (bool $ok, string $message, int $status = 200): never {
    if (is_ajax_request()) ajax_json($ok, $message, [], $status);
    flash($ok ? 'success' : 'error', $message);
    redirect('views/admin/media.php' . (isset($_POST['placement']) && SiteMediaClass::validPlacement((string)$_POST['placement']) ? '?place=' . $_POST['placement'] : ''));
};
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) $respond(false, 'Invalid request.', 400);
$id = filter_input(INPUT_POST, 'media_id', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
$op = (string)($_POST['op'] ?? '');
if (!$id || !in_array($op, ['delete','up','down'], true)) $respond(false, 'Invalid request.', 400);

try {
    $media = new SiteMediaClass();
    if ($op === 'delete') {
        $media->delete($id) ? $respond(true, 'Media removed.') : $respond(false, 'That item no longer exists.', 404);
    }
    $media->move($id, $op === 'up' ? -1 : 1);
    $respond(true, 'Order updated.');
} catch (Throwable $e) {
    error_log('Silver Kleen hero manage: '.$e->getMessage());
    $respond(false, 'The change could not be saved.', 500);
}
