<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial loop over basket rows with line totals.
 *
 * Independently developed:
 * - Basket open to guests, with checkout asking them to sign in while keeping the services.
 * - Quantity and remove forms, empty basket, and the banner for this page.
 */
// Basket. Open to guests; checkout asks them to sign in and keeps the basket.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

try {
    $cart = new CartController();
    $items = $cart->items(cart_owner());
    $total = $cart->total(cart_owner());
    $loadError = false;
} catch (Throwable $e) {
    error_log('Silver Kleen cart: ' . $e->getMessage());
    $items = []; $total = 0; $loadError = true;
}
$pageTitle = 'Your basket';
include __DIR__ . '/layout/header.php';
?>
<?php require_once __DIR__ . '/../classes/SiteMediaClass.php'; $heroImgs = site_images('cart'); ?>
<section class="page-hero page-hero-compact<?= $heroImgs ? ' has-media' : '' ?>">
  <div class="container">
    <div class="page-hero-text"><span class="eyebrow">Your basket</span><h1>Ready for <em>fresh.</em></h1></div>
    <?php $mediaPlacement = 'cart'; include __DIR__ . '/partials/section_media.php'; ?>
  </div>
</section>

<section class="section section-tight">
  <div class="container checkout-grid">
    <div class="cart-items" data-cart-items>
      <?php if ($loadError): ?>
        <p class="empty-state">Your basket is temporarily unavailable. Please try again in a moment.</p>
      <?php elseif (!$items): ?>
        <div class="empty-state">
          <h2>Your basket is empty</h2>
          <p>Add a service to begin your booking.</p>
          <a class="btn btn-primary" href="<?= e(base_url('views/all_products.php')) ?>">Browse services</a>
        </div>
      <?php endif; ?>
      <?php foreach ($items as $item): ?>
        <article class="cart-item" data-cart-row>
          <?= service_thumb($item, 'cart-thumb') ?>
          <div class="cart-info">
            <span class="chip"><?= e($item['cat_name']) ?></span>
            <h3><?= e($item['product_title']) ?></h3>
            <span class="muted">GHS <?= number_format((float)$item['product_price'], 2) ?> each</span>
          </div>
          <form class="qty-form" method="post" action="<?= e(base_url('actions/update_cart_action.php')) ?>" data-ajax-cart>
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
            <label for="qty-<?= (int)$item['product_id'] ?>" class="sr-only">Quantity</label>
            <input id="qty-<?= (int)$item['product_id'] ?>" name="qty" type="number" min="1" max="99" step="1" required value="<?= (int)$item['qty'] ?>" inputmode="numeric" data-msg-range="Choose 1 to 99.">
            <button class="btn btn-ghost btn-sm" type="submit">Update</button>
          </form>
          <strong class="line-total" data-line-total data-unit-price="<?= (float)$item['product_price'] ?>">GHS <?= number_format((float)$item['line_total'], 2) ?></strong>
          <form method="post" action="<?= e(base_url('actions/remove_from_cart_action.php')) ?>" data-ajax-cart data-remove>
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
            <button class="icon-btn" type="submit" aria-label="Remove <?= e($item['product_title']) ?>">×</button>
          </form>
        </article>
      <?php endforeach; ?>
    </div>

    <?php if ($items): ?>
      <aside class="summary-card" data-cart-summary>
        <h2>Order summary</h2>
        <div class="summary-row"><span>Subtotal</span><strong data-cart-total>GHS <?= number_format($total, 2) ?></strong></div>
        <div class="summary-row"><span>Service fee</span><strong>Included</strong></div>
        <div class="summary-row summary-total"><span>Total</span><strong data-cart-total>GHS <?= number_format($total, 2) ?></strong></div>
        <a class="btn btn-primary btn-block" href="<?= e(base_url('views/checkout.php')) ?>"><?= is_logged_in() ? 'Continue to checkout' : 'Sign in to check out' ?></a>
        <?php if (!is_logged_in()): ?><p class="small muted center">New here? <a href="<?= e(base_url('views/register.php')) ?>">Create an account</a>. Your basket is kept.</p><?php endif; ?>
        <p class="small muted center">Drop off at Kofi Annan Avenue, North Legon</p>
      </aside>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/layout/footer.php'; ?>
