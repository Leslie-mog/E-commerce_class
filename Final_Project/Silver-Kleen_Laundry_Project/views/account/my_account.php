<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial progress markup driven by the order step index.
 *
 * Independently developed:
 * - My orders for a customer: garment status, drop-off, and line items.
 * - Admins are sent to the order dashboard instead of this page.
 */
// Customer account: order history with a live progress tracker per order.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/OrderClass.php';
require_login();
if (is_admin()) redirect('views/admin/orders.php');

try { $orders = (new OrderClass())->byCustomer((int)$_SESSION['customer_id']); $loadError = false; }
catch (Throwable $e) { error_log('Silver Kleen account: ' . $e->getMessage()); $orders = []; $loadError = true; }
$firstName = explode(' ', $_SESSION['customer_name'])[0];
$pageTitle = 'My orders';
include __DIR__ . '/../layout/header.php';
?>
<?php require_once __DIR__ . '/../../classes/SiteMediaClass.php'; $heroImgs = site_images('account'); ?>
<section class="page-hero page-hero-compact<?= $heroImgs ? ' has-media' : '' ?>">
  <div class="container">
    <div class="page-hero-text">
      <span class="eyebrow">My account</span><h1>Hello, <em><?= e($firstName) ?>.</em></h1>
      <a class="btn btn-primary hero-cta" href="<?= e(base_url('views/all_products.php')) ?>">Book a new service</a>
    </div>
    <?php $mediaPlacement = 'account'; include __DIR__ . '/../partials/section_media.php'; ?>
  </div>
</section>

<section class="section section-tight">
  <div class="container">
    <h2 class="section-title">My orders</h2>
    <?php if ($loadError): ?>
      <p class="empty-state">Your orders are temporarily unavailable. Please try again in a moment.</p>
    <?php elseif (!$orders): ?>
      <div class="empty-state">
        <h3>No orders yet</h3>
        <p>When you book a service it will appear here with live progress.</p>
        <a class="btn btn-primary" href="<?= e(base_url('views/all_products.php')) ?>">Book a service</a>
      </div>
    <?php endif; ?>

    <?php foreach ($orders as $order): $active = OrderClass::stepIndex($order['order_status']); ?>
      <article class="card order-card">
        <header class="order-head">
          <div>
            <span class="muted small">Order</span>
            <h3><?= e($order['order_code']) ?></h3>
            <span class="muted small">Placed <?= e(date('j M Y', strtotime($order['order_date']))) ?> · Drop-off <?= e(date('D j M', strtotime($order['dropoff_date']))) ?>, <?= e($order['dropoff_slot']) ?></span>
          </div>
          <div class="order-meta">
            <span class="status status-<?= $active ?>"><?= e($order['order_status']) ?></span>
            <strong>GHS <?= number_format((float)$order['total_amount'], 2) ?></strong>
            <span class="muted small"><?= e($order['payment_method']) ?></span>
          </div>
        </header>
        <?php if ($order['items']): ?>
          <ul class="order-items">
            <?php foreach ($order['items'] as $item): ?>
              <li><?= service_thumb($item, 'mini-thumb') ?><span><?= (int)$item['qty'] ?> × <?= e($item['product_title']) ?></span><strong>GHS <?= number_format($item['qty'] * $item['unit_price'], 2) ?></strong></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <ol class="tracker" aria-label="Order progress">
          <?php foreach (OrderClass::STATUSES as $i => $status): ?>
            <li class="<?= $i < $active ? 'is-done' : ($i === $active ? 'is-current' : '') ?>"><span><?= $i < $active ? '✓' : $i + 1 ?></span><?= e($status) ?></li>
          <?php endforeach; ?>
        </ol>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php include __DIR__ . '/../layout/footer.php'; ?>
