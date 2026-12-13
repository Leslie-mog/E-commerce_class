<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Simple failure layout.
 *
 * Independently developed:
 * - Copy that no order was created and the basket is unchanged.
 * - Links to try again or pay at the counter.
 */
// Shown when Paystack could not confirm a payment. Nothing was charged to an order.
require_once __DIR__ . '/../core/core.php';
$pageTitle = 'Payment not confirmed';
include __DIR__ . '/layout/header.php';
?>
<section class="section">
  <div class="container result-card">
    <div class="result-icon result-icon-error" aria-hidden="true">!</div>
    <span class="eyebrow">Payment not confirmed</span>
    <h1>We could not complete <em>that payment.</em></h1>
    <p>No order was created and your basket is unchanged. Please try again, or choose to pay at the counter.</p>
    <div class="result-actions">
      <a class="btn btn-primary" href="<?= e(base_url('views/payment.php')) ?>">Try again</a>
      <a class="btn btn-ghost" href="<?= e(base_url('views/checkout.php')) ?>">Pay at the counter instead</a>
    </div>
  </div>
</section>
<?php include __DIR__ . '/layout/footer.php'; ?>
