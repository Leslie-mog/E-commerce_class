<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial query-string handling for search text, with unknown sort values falling back safely.
 *
 * Independently developed:
 * - Services page layout: search, category pills, sort, and the empty and error states.
 * - Notice when a category in the link does not exist, and adding to the basket from each card.
 */
// Services catalogue with search, category filter and sort. Every input is validated server-side;
// unknown categories or sort options fall back to "all" / "recommended" with a notice.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

$term = clean_text((string)($_GET['q'] ?? ''), 100);
$sort = array_key_exists($_GET['sort'] ?? '', ProductClass::SORTS) ? $_GET['sort'] : 'recommended';
$categoryParam = trim((string)($_GET['category'] ?? ''));
$notice = null;

try {
    $controller = new ProductController();
    $categories = $controller->categories();
    $categoryIds = array_map(fn($c) => (int)$c['cat_id'], $categories);
    $categoryId = null;
    if ($categoryParam !== '') {
        $requested = filter_var($categoryParam, FILTER_VALIDATE_INT);
        if ($requested !== false && in_array($requested, $categoryIds, true)) $categoryId = $requested;
        else $notice = 'That category does not exist, so all services are shown.';
    }
    $products = $controller->filter($term, $categoryId, $sort);
    $loadError = false;
} catch (Throwable $e) {
    error_log('Silver Kleen catalogue: ' . $e->getMessage());
    $categories = []; $products = []; $categoryId = null; $loadError = true;
}
$categoryName = '';
foreach ($categories as $c) if ((int)$c['cat_id'] === $categoryId) $categoryName = $c['cat_name'];

$pageTitle = 'Services & prices';
include __DIR__ . '/layout/header.php';
?>
<?php require_once __DIR__ . '/../classes/SiteMediaClass.php'; $heroImgs = site_images('services'); ?>
<section class="page-hero<?= $heroImgs ? ' has-media' : '' ?>">
  <div class="container">
    <div class="page-hero-text">
      <span class="eyebrow">Silver Kleen services</span>
      <h1>Clean clothes. <em>Clear prices.</em></h1>
      <p>Every price is shown up front. Add what you need, then pick a drop-off time.</p>
    </div>
    <?php $mediaPlacement = 'services'; include __DIR__ . '/partials/section_media.php'; ?>
  </div>
</section>

<section class="section section-tight">
  <div class="container">
    <form class="catalog-filters" method="get" action="<?= e(base_url('views/all_products.php')) ?>" role="search" data-catalog-form novalidate>
      <div class="search-field">
        <label class="sr-only" for="q">Search services</label>
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
        <input id="q" type="search" name="q" value="<?= e($term) ?>" maxlength="100" placeholder="Search shirts, duvets, suits…" autocomplete="off" data-rule="search">
        <button class="btn btn-primary btn-sm" type="submit">Search</button>
      </div>
      <fieldset class="pills">
        <legend class="sr-only">Category</legend>
        <label class="pill"><input type="radio" name="category" value="" <?= $categoryId === null ? 'checked' : '' ?>><span>All</span></label>
        <?php foreach ($categories as $c): ?>
          <label class="pill"><input type="radio" name="category" value="<?= (int)$c['cat_id'] ?>" <?= $categoryId === (int)$c['cat_id'] ? 'checked' : '' ?>><span><?= e($c['cat_name']) ?> <small><?= (int)$c['service_count'] ?></small></span></label>
        <?php endforeach; ?>
      </fieldset>
      <div class="sort-field">
        <label for="sort">Sort by</label>
        <select id="sort" name="sort">
          <?php foreach (['recommended' => 'Recommended', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'name' => 'Name A–Z'] as $value => $label): ?>
            <option value="<?= $value ?>" <?= $sort === $value ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
        <noscript><button class="btn btn-ghost btn-sm" type="submit">Apply</button></noscript>
      </div>
    </form>

    <div class="catalog-results" data-catalog-results aria-live="polite">
      <?php if ($notice): ?><p class="notice"><?= e($notice) ?></p><?php endif; ?>
      <div class="results-bar">
        <strong><?= count($products) ?> service<?= count($products) === 1 ? '' : 's' ?></strong>
        <?php if ($term !== '' || $categoryId !== null): ?>
          <span>
            <?= $term !== '' ? 'matching “' . e($term) . '”' : '' ?>
            <?= $categoryId !== null ? ' in ' . e($categoryName) : '' ?>
          </span>
          <a href="<?= e(base_url('views/all_products.php')) ?>" class="link-arrow">Clear filters</a>
        <?php endif; ?>
      </div>
      <?php if ($loadError): ?>
        <p class="empty-state">Our service list is temporarily unavailable. Please try again in a moment.</p>
      <?php elseif (!$products): ?>
        <div class="empty-state">
          <h2>No services found</h2>
          <p>Try a different word, such as “shirt”, “duvet” or “suit”, or browse all services.</p>
          <a class="btn btn-primary" href="<?= e(base_url('views/all_products.php')) ?>">Show all services</a>
        </div>
      <?php else: ?>
        <div class="service-grid">
          <?php foreach ($products as $p) include __DIR__ . '/partials/service_card.php'; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/layout/footer.php'; ?>
