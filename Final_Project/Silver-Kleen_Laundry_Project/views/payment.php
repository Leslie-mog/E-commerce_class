<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Draft of the Paystack popup script using the public key and the saved total.
 *
 * Independently developed:
 * - Review of the booking before money is taken, and Pay at Counter as a full alternative.
 * - Payment page copy and the rule that an expired booking goes back to checkout.
 */
// Checkout step 3: review the booking and pay (Paystack) or confirm Pay at Counter.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/payment_config.php';
require_login();

$checkout = $_SESSION['checkout'] ?? null;
$items = $_SESSION['checkout_items'] ?? [];
$total = (float)($_SESSION['checkout_total'] ?? 0);
if (!$checkout || !$items) respond(false, 'Please choose your drop-off details first.', 'views/checkout.php');
$publicKey = paystack_public_key();

$pageTitle = 'Review and pay';
include __DIR__ . '/layout/header.php';
?>
<?php require_once __DIR__ . '/../classes/SiteMediaClass.php'; $heroImgs = site_images('cart'); ?>
<section class="page-hero page-hero-compact<?= $heroImgs ? ' has-media' : '' ?>">
  <div class="container">
    <div class="page-hero-text"><span class="eyebrow">Payment</span><h1>One step <em>away.</em></h1></div>
    <?php $mediaPlacement = 'cart'; include __DIR__ . '/partials/section_media.php'; ?>
  </div>
</section>

<section class="section section-tight">
  <div class="container checkout-grid">
    <div class="card form-card">
      <h2>Review your booking</h2>
      <dl class="review-grid">
        <div><dt>Drop-off</dt><dd><?= e(date('D j M Y', strtotime($checkout['date']))) ?></dd></div>
        <div><dt>Time slot</dt><dd><?= e($checkout['slot']) ?></dd></div>
        <div><dt>Payment</dt><dd><?= $checkout['method'] === 'counter' ? 'Pay at the counter' : 'Paystack' ?></dd></div>
      </dl>
      <?php if ($checkout['notes'] !== ''): ?>
        <div class="review-note"><span>Care notes</span><p><?= e($checkout['notes']) ?></p></div>
      <?php endif; ?>

      <?php if ($checkout['method'] === 'counter'): ?>
        <form method="post" action="<?= e(base_url('actions/process_payment_action.php')) ?>" data-validate>
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <button class="btn btn-primary btn-block" type="submit">Confirm booking · pay GHS <?= number_format($total, 2) ?> at the counter</button>
        </form>
      <?php elseif ($publicKey === ''): ?>
        <p class="notice">Online payment is not switched on yet. Please <a href="<?= e(base_url('views/checkout.php')) ?>">choose Pay at the counter</a>.</p>
      <?php else: ?>
        <button id="paystack-button" class="btn btn-primary btn-block" type="button">Pay GHS <?= number_format($total, 2) ?> with Paystack</button>
        <noscript><p class="notice">Paystack needs JavaScript. Turn it on, or <a href="<?= e(base_url('views/checkout.php')) ?>">choose Pay at the counter</a>.</p></noscript>
        <?php if (str_starts_with($publicKey, 'pk_test')): ?><p class="small muted">Test mode card: 4084 0840 8408 4081, any future date, CVV 408.</p><?php endif; ?>
      <?php endif; ?>
      <a class="link-arrow" href="<?= e(base_url('views/checkout.php')) ?>">Change drop-off details</a>
    </div>

    <aside class="summary-card">
      <h2>Item summary</h2>
      <?php foreach ($items as $item): ?>
        <div class="summary-row summary-item"><?= service_thumb($item, 'mini-thumb') ?><span><?= (int)$item['qty'] ?> × <?= e($item['product_title']) ?></span><strong>GHS <?= number_format((float)$item['line_total'], 2) ?></strong></div>
      <?php endforeach; ?>
      <div class="summary-row summary-total"><span>Total</span><strong>GHS <?= number_format($total, 2) ?></strong></div>
    </aside>
  </div>
</section>
<?php if ($checkout['method'] === 'paystack' && $publicKey !== ''): ?>
<script src="https://js.paystack.co/v1/inline.js"></script>
<script>
  window.SilverKleenPayment = {
    amount: <?= (int)round($total * 100) ?>,
    email: <?= json_encode($_SESSION['customer_email'] ?? '') ?>,
    publicKey: <?= json_encode($publicKey) ?>,
    callbackUrl: <?= json_encode(base_url('actions/process_payment_action.php')) ?>
  };
</script>
<?php endif; ?>
<?php include __DIR__ . '/layout/footer.php'; ?>
