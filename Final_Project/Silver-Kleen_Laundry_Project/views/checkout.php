<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial sticky values so a failed submit keeps the date, slot, and notes.
 *
 * Independently developed:
 * - Drop-off form for this shop: Monday to Saturday, the time slots, care notes, and Paystack or pay at the counter.
 * - Sign-in required here, with the basket total beside the form.
 */
// Checkout step 2: drop-off date, time slot, notes and payment method.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/booking.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_login('Please sign in or create an account to check out. Your basket is saved.');

try {
    $cart = new CartController();
    $items = $cart->items(cart_owner());
    $total = $cart->total(cart_owner());
} catch (Throwable $e) {
    error_log('Silver Kleen checkout: ' . $e->getMessage());
    respond(false, 'Checkout is temporarily unavailable. Please try again shortly.', 'views/cart.php');
}
if (!$items) respond(false, 'Your basket is empty. Add a service first.', 'views/all_products.php');

$saved = $_SESSION['checkout'] ?? [];
$value = fn(string $key, string $default = '') => e($_SESSION['old_input'][$key] ?? $saved[$key] ?? $default);
$pageTitle = 'Choose a drop-off slot';
include __DIR__ . '/layout/header.php';
?>
<?php require_once __DIR__ . '/../classes/SiteMediaClass.php'; $heroImgs = site_images('cart'); ?>
<section class="page-hero page-hero-compact<?= $heroImgs ? ' has-media' : '' ?>">
  <div class="container">
    <div class="page-hero-text"><span class="eyebrow">Drop-off details</span><h1>Choose your <em>slot.</em></h1></div>
    <?php $mediaPlacement = 'cart'; include __DIR__ . '/partials/section_media.php'; ?>
  </div>
</section>

<section class="section section-tight">
  <div class="container checkout-grid">
    <form class="card form-card" method="post" action="<?= e(base_url('actions/checkout_action.php')) ?>" data-validate>
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <h2>When will you visit?</h2>
      <div class="form-row">
        <div class="field">
          <label for="dropoff_date">Drop-off date</label>
          <input id="dropoff_date" type="date" name="dropoff_date" required min="<?= booking_min_date() ?>" max="<?= booking_max_date() ?>" value="<?= $value('date') ?>" data-closed-days="0" data-msg-required="Choose a drop-off date.">
          <small class="field-hint">Monday to Saturday, up to <?= BOOKING_DAYS_AHEAD ?> days ahead.</small>
        </div>
        <div class="field">
          <label for="dropoff_slot">Time slot</label>
          <select id="dropoff_slot" name="dropoff_slot" required data-msg-required="Choose a time slot.">
            <option value="">Select a time</option>
            <?php foreach (BOOKING_SLOTS as $slot): ?>
              <option <?= $value('slot') === e($slot) ? 'selected' : '' ?>><?= e($slot) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="field">
        <label for="special_notes">Care notes <span class="optional">(optional)</span></label>
        <textarea id="special_notes" name="special_notes" rows="4" maxlength="<?= BOOKING_NOTES_MAX ?>" placeholder="Delicate fabrics, stains to look at, folding preferences…" data-counter><?= $value('notes') ?></textarea>
      </div>

      <h2>How would you like to pay?</h2>
      <div class="choice-list" role="radiogroup" aria-label="Payment method">
        <?php $method = $value('method', 'paystack'); ?>
        <label class="choice"><input type="radio" name="payment_method" value="paystack" required <?= $method !== 'counter' ? 'checked' : '' ?>><span><strong>Pay online with Paystack</strong><small>Mobile Money, Visa or Mastercard</small></span></label>
        <label class="choice"><input type="radio" name="payment_method" value="counter" <?= $method === 'counter' ? 'checked' : '' ?>><span><strong>Pay at the counter</strong><small>Settle up when you drop off</small></span></label>
      </div>
      <button class="btn btn-primary btn-block" type="submit">Continue to payment</button>
    </form>

    <aside class="summary-card">
      <h2>Your items</h2>
      <?php foreach ($items as $item): ?>
        <div class="summary-row summary-item"><?= service_thumb($item, 'mini-thumb') ?><span><?= (int)$item['qty'] ?> × <?= e($item['product_title']) ?></span><strong>GHS <?= number_format((float)$item['line_total'], 2) ?></strong></div>
      <?php endforeach; ?>
      <div class="summary-row summary-total"><span>Total</span><strong>GHS <?= number_format($total, 2) ?></strong></div>
      <a class="link-arrow" href="<?= e(base_url('views/cart.php')) ?>">Edit basket</a>
    </aside>
  </div>
</section>
<?php include __DIR__ . '/layout/footer.php'; ?>
