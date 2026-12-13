<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial card structure with image, price, and an add form.
 *
 * Independently developed:
 * - Anyone can add a service to the basket. Sign-in happens at checkout.
 * - Photo zoom and the tinted initial when a service has no image.
 */
?>
<?php if (!function_exists('e')) { http_response_code(404); exit; } // partial: only usable inside a page ?>
<?php
// One service card. Expects $p (service row with cat_name). Anyone can add to the basket;
// guests are asked to sign in only at checkout, and their basket is kept.
$image = service_image_url($p['product_image'] ?? null);
?>
<article class="service-card" data-category="<?= (int)$p['product_cat'] ?>">
  <div class="service-media tone-<?= (int)$p['product_cat'] % 5 ?>">
    <?php if ($image): ?>
      <button type="button" class="media-zoom" data-zoom="<?= e($image) ?>" data-caption="<?= e($p['product_title']) ?>" aria-label="View a larger photo of <?= e($p['product_title']) ?>">
        <img src="<?= e($image) ?>" alt="<?= e($p['product_title']) ?>" loading="lazy">
      </button>
    <?php else: ?>
      <span class="service-initial" aria-hidden="true"><?= e(mb_substr($p['cat_name'], 0, 1)) ?></span>
    <?php endif; ?>
    <span class="chip"><?= e($p['cat_name']) ?></span>
  </div>
  <div class="service-body">
    <h3><?= e($p['product_title']) ?></h3>
    <p><?= e($p['product_desc'] ?: 'Professional care from our in-house team.') ?></p>
    <div class="service-foot">
      <span class="price"><small>from</small> GHS <?= number_format((float)$p['product_price'], 2) ?></span>
      <form method="post" action="<?= e(base_url('actions/add_to_cart_action.php')) ?>" data-ajax-cart>
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
        <input type="hidden" name="qty" value="1">
        <button class="btn btn-accent btn-sm" type="submit" aria-label="Add <?= e($p['product_title']) ?> to basket">Add <span aria-hidden="true">+</span></button>
      </form>
    </div>
  </div>
</article>
