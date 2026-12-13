<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Small tab loop.
 *
 * Independently developed:
 * - Admin sections and their labels: Orders, Catalog, and Site images.
 * - Hero title set by each admin page.
 */
?>
<?php if (!function_exists('e')) { http_response_code(404); exit; } // partial: only usable inside a page ?>
<?php
// Admin section header with tabs. Set $adminTitle (HTML-safe) and $adminTab before including.
$tabs = ['orders' => ['Orders', 'views/admin/orders.php'], 'catalog' => ['Catalog', 'views/admin/catalog.php'], 'media' => ['Site images', 'views/admin/media.php']];
?>
<section class="page-hero page-hero-compact admin-hero">
  <div class="container">
    <span class="eyebrow">Admin dashboard</span>
    <h1><?= $adminTitle ?></h1>
    <nav class="admin-tabs" aria-label="Admin sections">
      <?php foreach ($tabs as $key => [$label, $path]): ?>
        <a href="<?= e(base_url($path)) ?>"<?= $adminTab === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <a href="<?= e(base_url('index.php')) ?>" target="_blank" rel="noopener">View site ↗</a>
    </nav>
  </div>
</section>
