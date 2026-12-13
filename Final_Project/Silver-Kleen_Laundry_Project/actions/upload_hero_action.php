<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial MIME checks, random stored names, and the empty-POST case when a file is larger than post_max_size.
 *
 * Independently developed:
 * - Images can go to any placement. Video is homepage hero only, and one video replaces the previous one.
 * - A bad file in a batch saves nothing, and the message names the section the images were added to.
 */
require_once __DIR__.'/../core/core.php';
require_once __DIR__.'/../core/upload_limits.php';
require_once __DIR__.'/../classes/SiteMediaClass.php';
require_admin();

const HERO_IMAGE_MAX = 8 * 1048576;   // 8 MB per image
const HERO_VIDEO_MAX = 60 * 1048576;  // 60 MB video

function hero_fail(string $message, int $status = 400): never {
    if (is_ajax_request()) ajax_json(false, $message, [], $status);
    flash('error', $message);
    redirect($GLOBALS['back'] ?? 'views/admin/media.php');
}

// When a file is larger than post_max_size PHP silently empties $_POST, which looks like a CSRF failure.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    hero_fail('That upload is larger than this server allows ('.human_bytes(server_upload_limit()).'). Use a smaller file or raise upload_max_filesize and post_max_size.', 413);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) hero_fail('Invalid upload. Refresh the page and try again.');

$imageTypes = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
$videoTypes = ['video/mp4'=>'mp4', 'video/webm'=>'webm'];
$alt = clean_text((string)($_POST['alt_text'] ?? ''), 150);
$placement = (string)($_POST['placement'] ?? 'home');
if (!SiteMediaClass::validPlacement($placement)) hero_fail('Choose where the image should appear.');
$back = 'views/admin/media.php?place=' . $placement;

if (!is_dir(SiteMediaClass::DIR)) @mkdir(SiteMediaClass::DIR, 0775, true);
if (!is_dir(SiteMediaClass::DIR) || !is_writable(SiteMediaClass::DIR)) hero_fail('The images/hero folder is missing or not writable by PHP.', 500);

function hero_upload_error(array $file): ?string {
    return match ($file['error']) {
        UPLOAD_ERR_OK => null,
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => '"'.$file['name'].'" is larger than this server allows ('.human_bytes(server_upload_limit()).').',
        UPLOAD_ERR_NO_FILE => 'Choose a file to upload.',
        default => 'The upload of "'.$file['name'].'" failed (PHP error '.$file['error'].').',
    };
}

/** Validates one file and returns its safe extension; fails the request otherwise. */
function hero_check(array $file, array $types, int $maxBytes): string {
    if ($error = hero_upload_error($file)) hero_fail($error);
    if ($file['size'] < 1 || $file['size'] > $maxBytes) hero_fail('"'.$file['name'].'" must be smaller than '.human_bytes($maxBytes).'.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($types[$mime])) hero_fail('"'.$file['name'].'" is not a supported file type.');
    return $types[$mime];
}

/** Moves an already-checked file into images/hero and returns the stored name. */
function hero_move(array $file, string $extension, string $prefix): string {
    $name = $prefix.'-'.bin2hex(random_bytes(8)).'.'.$extension;
    if (!move_uploaded_file($file['tmp_name'], SiteMediaClass::DIR.'/'.$name)) hero_fail('"'.$file['name'].'" could not be saved into images/hero.', 500);
    return $name;
}

try {
    $media = new SiteMediaClass();
    $kind = ($_POST['kind'] ?? 'image') === 'video' ? 'video' : 'image';

    if ($kind === 'video' && $placement !== 'home') hero_fail('Videos can only be used in the homepage hero.');
    if ($kind === 'video') {
        $video = $_FILES['hero_video'] ?? null;
        if (!$video) hero_fail('Choose an MP4 or WebM video.');
        $videoExt = hero_check($video, $videoTypes, HERO_VIDEO_MAX);
        $poster = !empty($_FILES['hero_poster']['name']) ? $_FILES['hero_poster'] : null;
        $posterExt = $poster ? hero_check($poster, $imageTypes, HERO_IMAGE_MAX) : null;
        $videoName = hero_move($video, $videoExt, 'video');
        $posterName = $poster ? hero_move($poster, $posterExt, 'poster') : null;
        $old = $media->video();
        $media->add('video', $videoName, $posterName, $alt);
        if ($old) $media->delete((int)$old['media_id']); // one hero video at a time
        $message = 'Hero video uploaded.';
    } else {
        $files = $_FILES['hero_images'] ?? null;
        if (!$files || !is_array($files['name'])) hero_fail('Choose one or more images.');
        $checked = [];
        // Check every file first so a bad file in the batch saves nothing.
        foreach (array_keys($files['name']) as $i) {
            if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
            $file = ['name'=>$files['name'][$i], 'tmp_name'=>$files['tmp_name'][$i], 'error'=>$files['error'][$i], 'size'=>$files['size'][$i]];
            $checked[] = [$file, hero_check($file, $imageTypes, HERO_IMAGE_MAX)];
        }
        if (!$checked) hero_fail('Choose one or more images.');
        foreach ($checked as [$file, $extension]) $media->add('image', hero_move($file, $extension, 'hero'), null, $alt, $placement);
        $count = count($checked);
        $label = SiteMediaClass::PLACEMENTS[$placement][0];
        $message = ($count === 1 ? 'Image' : $count.' images').' added to '.$label.'.';
    }
} catch (Throwable $e) {
    error_log('Silver Kleen hero upload: '.$e->getMessage());
    hero_fail('The upload could not be saved to the database.', 500);
}

if (is_ajax_request()) ajax_json(true, $message);
flash('success', $message);
redirect($GLOBALS['back'] ?? 'views/admin/media.php');
