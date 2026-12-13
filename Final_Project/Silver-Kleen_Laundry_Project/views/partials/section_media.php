<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Simple slideshow markup.
 *
 * Independently developed:
 * - Each section names its own placement, and the page keeps its default look when no photo has been uploaded.
 * - Used by the homepage, services, basket, checkout, and account banners.
 */
?>
<?php if (!function_exists('e')) { http_response_code(404); exit; } // partial: only usable inside a page ?>
<?php
// Admin-managed images for one page section. Set $mediaPlacement (and optionally $mediaClass) first.
// Prints nothing when no images were uploaded, so the page keeps its default design.
require_once __DIR__ . '/../../classes/SiteMediaClass.php';
$sectionImages = site_images($mediaPlacement);
if ($sectionImages): ?>
  <figure class="section-media <?= e($mediaClass ?? '') ?>" data-slideshow>
    <?php foreach ($sectionImages as $i => $image): ?>
      <img class="hero-slide<?= $i === 0 ? ' is-active' : '' ?>" src="<?= e($image['url']) ?>" alt="<?= e($image['alt']) ?>" <?= $i === 0 ? '' : 'loading="lazy"' ?>>
    <?php endforeach; ?>
  </figure>
<?php endif; unset($mediaClass); ?>
