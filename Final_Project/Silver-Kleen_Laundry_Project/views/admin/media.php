<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial upload form and tile list.
 *
 * Independently developed:
 * - Tabs for every placement, homepage video, and the server size limit shown to staff.
 * - Copy that tells the admin where each image will appear on the site.
 */
// Admin: images for every page/section of the site, plus the homepage video.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../core/upload_limits.php';
require_once __DIR__ . '/../../classes/SiteMediaClass.php';
require_admin();

$place = SiteMediaClass::validPlacement((string)($_GET['place'] ?? '')) ? $_GET['place'] : 'home';
[$placeLabel, $placeHint] = SiteMediaClass::PLACEMENTS[$place];
$images = []; $video = null; $counts = array_fill_keys(array_keys(SiteMediaClass::PLACEMENTS), 0); $mediaError = null;
try {
    $model = new SiteMediaClass();
    $images = $model->images($place);
    $video = $place === 'home' ? $model->video() : null;
    $counts = $model->counts();
} catch (Throwable $e) {
    error_log('Silver Kleen admin media: ' . $e->getMessage());
    $mediaError = 'Site images could not be loaded. Check the database connection.';
}
$limit = server_upload_limit();
$fileUrl = fn(string $file) => e(base_url('images/hero/' . basename($file)));
$manage = e(base_url('actions/manage_hero_media_action.php'));
$upload = e(base_url('actions/upload_hero_action.php'));

$pageTitle = 'Site images';
$bodyClass = 'page-admin';
include __DIR__ . '/../layout/header.php';
$adminTitle = 'Site <em>images.</em>'; $adminTab = 'media';
include __DIR__ . '/_nav.php';
?>
<section class="section section-tight" data-ajax-admin>
  <div class="container">
    <?php if ($mediaError): ?><p class="notice"><?= e($mediaError) ?></p><?php endif; ?>

    <nav class="place-tabs" aria-label="Where the images appear">
      <?php foreach (SiteMediaClass::PLACEMENTS as $key => [$label]): ?>
        <a class="pill-link" href="<?= e(base_url('views/admin/media.php?place=' . $key)) ?>"<?= $key === $place ? ' aria-current="true"' : '' ?>><?= e($label) ?> <small><?= (int)$counts[$key] ?></small></a>
      <?php endforeach; ?>
    </nav>

    <div class="place-intro">
      <h2><?= e($placeLabel) ?></h2>
      <p class="muted"><?= e($placeHint) ?> With several images they crossfade; with none, the page keeps its built-in design.
        Uploads up to <strong><?= $limit ? human_bytes($limit) : 'unknown' ?></strong> are accepted by this server.</p>
    </div>

    <div class="admin-grid <?= $place === 'home' ? 'admin-grid-2' : 'admin-grid-1' ?>">
      <form class="card form-card" method="post" action="<?= $upload ?>" enctype="multipart/form-data" data-validate data-ajax>
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="kind" value="image">
        <input type="hidden" name="placement" value="<?= e($place) ?>">
        <h2>Add images</h2>
        <div class="field">
          <label for="media-images">Images (JPG, PNG or WebP, up to 8 MB each)</label>
          <input id="media-images" name="hero_images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required data-max-bytes="8388608" data-preview data-msg-required="Choose at least one image.">
        </div>
        <div class="field">
          <label for="media-alt">Short description <span class="optional">(for screen readers)</span></label>
          <input id="media-alt" name="alt_text" maxlength="150" placeholder="e.g. Freshly pressed suits on hangers">
        </div>
        <p class="small muted">Tip: landscape photos at least 2000 px wide look sharpest.</p>
        <button class="btn btn-primary btn-block" type="submit">Upload to <?= e($placeLabel) ?></button>
      </form>

      <?php if ($place === 'home'): ?>
        <form class="card form-card" method="post" action="<?= $upload ?>" enctype="multipart/form-data" data-validate data-ajax>
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <input type="hidden" name="kind" value="video">
          <input type="hidden" name="placement" value="home">
          <h2><?= $video ? 'Replace the hero video' : 'Add a hero video' ?></h2>
          <div class="field">
            <label for="media-video">Video (MP4 or WebM, up to 60 MB)</label>
            <input id="media-video" name="hero_video" type="file" accept="video/mp4,video/webm" required data-max-bytes="62914560" data-msg-required="Choose a video file.">
          </div>
          <div class="field">
            <label for="media-poster">Poster image <span class="optional">(optional, shown while loading)</span></label>
            <input id="media-poster" name="hero_poster" type="file" accept="image/jpeg,image/png,image/webp" data-max-bytes="8388608" data-preview>
          </div>
          <div class="field">
            <label for="media-video-alt">Short description</label>
            <input id="media-video-alt" name="alt_text" maxlength="150" placeholder="e.g. Our team pressing garments">
          </div>
          <p class="small muted">Keep it short (10–20 seconds) and under 15 MB so it loads fast on mobile data.</p>
          <button class="btn btn-primary btn-block" type="submit">Upload video</button>
        </form>
      <?php endif; ?>
    </div>

    <?php if ($place === 'home'): ?>
      <h2 class="section-title">Hero video</h2>
      <?php if ($video): ?>
        <div class="media-tile media-tile-video">
          <video src="<?= $fileUrl($video['file_name']) ?>" <?= $video['poster_name'] ? 'poster="' . $fileUrl($video['poster_name']) . '"' : '' ?> muted loop playsinline controls preload="metadata"></video>
          <div class="media-tile-bar">
            <span><?= e($video['alt_text'] ?: 'Hero video') ?></span>
            <form method="post" action="<?= $manage ?>" data-ajax data-confirm="Remove the hero video?">
              <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
              <input type="hidden" name="media_id" value="<?= (int)$video['media_id'] ?>">
              <input type="hidden" name="placement" value="home">
              <input type="hidden" name="op" value="delete">
              <button class="btn btn-danger btn-sm" type="submit">Remove</button>
            </form>
          </div>
        </div>
      <?php else: ?>
        <p class="muted">No video yet. The homepage uses images only.</p>
      <?php endif; ?>
    <?php endif; ?>

    <h2 class="section-title">Current images <small><?= count($images) ?></small></h2>
    <?php if (!$images): ?><p class="muted">No images here yet.</p><?php endif; ?>
    <div class="media-grid">
      <?php foreach ($images as $index => $image): ?>
        <div class="media-tile">
          <img src="<?= $fileUrl($image['file_name']) ?>" alt="<?= e($image['alt_text']) ?>" loading="lazy">
          <span class="media-position"><?= $index + 1 ?></span>
          <div class="media-tile-bar">
            <?php foreach (['up' => '←', 'down' => '→'] as $op => $arrow):
              if (($op === 'up' && $index === 0) || ($op === 'down' && $index === count($images) - 1)) continue; ?>
              <form method="post" action="<?= $manage ?>" data-ajax>
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="media_id" value="<?= (int)$image['media_id'] ?>">
                <input type="hidden" name="placement" value="<?= e($place) ?>">
                <input type="hidden" name="op" value="<?= $op ?>">
                <button class="btn btn-ghost btn-sm" type="submit" aria-label="Move <?= $op === 'up' ? 'earlier' : 'later' ?>"><?= $arrow ?></button>
              </form>
            <?php endforeach; ?>
            <form method="post" action="<?= $manage ?>" data-ajax data-confirm="Remove this image?">
              <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
              <input type="hidden" name="media_id" value="<?= (int)$image['media_id'] ?>">
              <input type="hidden" name="placement" value="<?= e($place) ?>">
              <input type="hidden" name="op" value="delete">
              <button class="btn btn-danger btn-sm" type="submit">Remove</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/../layout/footer.php'; ?>
