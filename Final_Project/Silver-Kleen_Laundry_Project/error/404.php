<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Basic 404 status and a result-card layout.
 *
 * Independently developed:
 * - Copy and links back to the home page and the services list.
 * - Same header and footer as the rest of the site.
 */
// Friendly "not found" page (wired up in .htaccess as the 404 and 403 handler).
require_once __DIR__ . '/../core/core.php';
http_response_code(404);
$pageTitle = 'Page not found';
include __DIR__ . '/../views/layout/header.php';
?>
<section class="section">
  <div class="container result-card">
    <div class="result-icon result-icon-error" aria-hidden="true">?</div>
    <span class="eyebrow">Error 404</span>
    <h1>This page has gone <em>to the wash.</em></h1>
    <p>The page you are looking for does not exist or is not available to you.</p>
    <div class="result-actions">
      <a class="btn btn-primary" href="<?= e(base_url('index.php')) ?>">Back to home</a>
      <a class="btn btn-ghost" href="<?= e(base_url('views/all_products.php')) ?>">Browse services</a>
    </div>
  </div>
</section>
<?php include __DIR__ . '/../views/layout/footer.php'; ?>
