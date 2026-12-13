<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Simple confirmation layout.
 *
 * Independently developed:
 * - Message that names the order code and points the customer to my orders.
 * - Page is only shown after an order exists, then the code is cleared from the session.
 */
// Checkout step 4: confirmation.
require_once __DIR__ . '/../core/core.php';
require_login();
$orderCode = $_SESSION['last_order'] ?? null;
if (!$orderCode) redirect('views/account/my_account.php');
unset($_SESSION['last_order']);
$pageTitle = 'Booking confirmed';
include __DIR__ . '/layout/header.php';
?>
<section class="section">
  <div class="container result-card">
    <div class="result-icon" aria-hidden="true">✓</div>
    <span class="eyebrow">Booking confirmed</span>
    <h1>Your garments are <em>on the schedule.</em></h1>
    <p>Order <strong><?= e($orderCode) ?></strong> has been created. Bring your items at your chosen time and follow every step from your account.</p>
    <div class="result-actions">
      <a class="btn btn-primary" href="<?= e(base_url('views/account/my_account.php')) ?>">Track my order</a>
      <a class="btn btn-ghost" href="<?= e(base_url('views/all_products.php')) ?>">Browse more services</a>
    </div>
  </div>
</section>
<?php include __DIR__ . '/layout/footer.php'; ?>
