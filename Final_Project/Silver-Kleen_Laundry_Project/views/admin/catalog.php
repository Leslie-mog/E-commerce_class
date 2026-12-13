<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial form markup for add, rename, edit, and delete.
 *
 * Independently developed:
 * - How categories and services are managed, including the warnings when delete is blocked.
 * - Catalog page structure inside the admin tabs.
 */
// Admin: categories and services (create, rename, edit, delete).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../core/service_form.php';
require_once __DIR__ . '/../../controllers/ProductController.php';
require_admin();

try {
    $controller = new ProductController();
    $products = $controller->all();
    $categories = $controller->categories();
    $loadError = false;
} catch (Throwable $e) {
    error_log('Silver Kleen admin catalog: ' . $e->getMessage());
    $products = []; $categories = []; $loadError = true;
}
$pageTitle = 'Catalog';
$bodyClass = 'page-admin';
include __DIR__ . '/../layout/header.php';
$adminTitle = 'Manage <em>catalog.</em>'; $adminTab = 'catalog';
include __DIR__ . '/_nav.php';

/** Prints the <option> list for a category select. */
$categoryOptions = function (?int $selected) use ($categories): void {
    foreach ($categories as $c) {
        echo '<option value="' . (int)$c['cat_id'] . '"' . ((int)$c['cat_id'] === $selected ? ' selected' : '') . '>' . e($c['cat_name']) . '</option>';
    }
};
?>
<section class="section section-tight" data-ajax-admin>
  <div class="container">
    <?php if ($loadError): ?><p class="notice">The catalog could not be loaded. Check the database connection in core/db_cred.php and that database/silverkleen.sql was imported.</p><?php endif; ?>

    <div class="admin-grid">
      <form class="card form-card" method="post" action="<?= e(base_url('actions/add_category_action.php')) ?>" data-validate data-ajax>
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <h2>Add a category</h2>
        <div class="field">
          <label for="new-cat">Category name</label>
          <input id="new-cat" name="cat_name" required minlength="2" maxlength="100" placeholder="e.g. Shoe Care" data-rule="label" data-msg-required="Enter a category name.">
        </div>
        <button class="btn btn-primary btn-block" type="submit">Add category</button>
      </form>

      <form class="card form-card admin-span-2" method="post" action="<?= e(base_url('actions/add_product_action.php')) ?>" enctype="multipart/form-data" data-validate data-ajax>
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <h2>Add a service</h2>
        <div class="form-row">
          <div class="field">
            <label for="new-title">Service name</label>
            <input id="new-title" name="product_title" required minlength="3" maxlength="200" data-rule="label" data-msg-required="Enter a service name.">
          </div>
          <div class="field">
            <label for="new-price">Price (GHS)</label>
            <input id="new-price" name="product_price" type="number" required min="0.01" max="<?= SERVICE_PRICE_MAX ?>" step="0.01" inputmode="decimal" data-msg-required="Enter a price.">
          </div>
        </div>
        <div class="form-row">
          <div class="field">
            <label for="new-cat-select">Category</label>
            <select id="new-cat-select" name="product_cat" required data-msg-required="Choose a category."><option value="">Select category</option><?php $categoryOptions(null); ?></select>
          </div>
          <div class="field">
            <label for="new-image">Image <span class="optional">(optional, max 5 MB)</span></label>
            <input id="new-image" name="product_image" type="file" accept="image/jpeg,image/png,image/webp" data-max-bytes="<?= SERVICE_IMAGE_MAX ?>" data-preview>
          </div>
        </div>
        <div class="field">
          <label for="new-desc">Description <span class="optional">(optional)</span></label>
          <textarea id="new-desc" name="product_desc" rows="2" maxlength="1000" data-counter></textarea>
        </div>
        <button class="btn btn-primary btn-block" type="submit">Add service</button>
      </form>
    </div>

    <h2 class="section-title">Categories <small><?= count($categories) ?></small></h2>
    <p class="muted small">A category can only be deleted once it has no services, so nothing is ever left without a category.</p>
    <div class="card list-card">
      <?php foreach ($categories as $c): ?>
        <div class="list-row">
          <form class="inline-form grow" method="post" action="<?= e(base_url('actions/update_category_action.php')) ?>" data-validate data-ajax>
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="cat_id" value="<?= (int)$c['cat_id'] ?>">
            <label class="sr-only" for="cat-<?= (int)$c['cat_id'] ?>">Category name</label>
            <input id="cat-<?= (int)$c['cat_id'] ?>" name="cat_name" value="<?= e($c['cat_name']) ?>" required minlength="2" maxlength="100" data-rule="label">
            <span class="muted small nowrap"><?= (int)$c['service_count'] ?> service<?= (int)$c['service_count'] === 1 ? '' : 's' ?></span>
            <button class="btn btn-ghost btn-sm" type="submit">Rename</button>
          </form>
          <form method="post" action="<?= e(base_url('actions/delete_category_action.php')) ?>" data-ajax data-confirm="Delete the category “<?= e($c['cat_name']) ?>”?">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="cat_id" value="<?= (int)$c['cat_id'] ?>">
            <button class="btn btn-danger btn-sm" type="submit" <?= (int)$c['service_count'] > 0 ? 'title="Move or delete its services first"' : '' ?>>Delete</button>
          </form>
        </div>
      <?php endforeach; ?>
      <?php if (!$categories && !$loadError): ?><p class="muted">No categories yet. Add one above.</p><?php endif; ?>
    </div>

    <h2 class="section-title">Services <small><?= count($products) ?></small></h2>
    <p class="muted small">Services that appear in past orders cannot be deleted (to keep order history accurate), but they can always be edited.</p>
    <div class="admin-service-grid">
      <?php foreach ($products as $p):
        $image = service_image_url($p['product_image'] ?? null); ?>
        <article class="card admin-service">
          <div class="service-media tone-<?= (int)$p['product_cat'] % 5 ?>" id="media-<?= (int)$p['product_id'] ?>">
            <?php if ($image): ?><img src="<?= e($image) ?>" alt="" loading="lazy"><?php else: ?><span class="service-initial"><?= e(mb_substr($p['cat_name'], 0, 1)) ?></span><?php endif; ?>
            <span class="chip"><?= e($p['cat_name']) ?></span>
          </div>
          <form method="post" action="<?= e(base_url('actions/update_product_action.php')) ?>" enctype="multipart/form-data" data-validate data-ajax>
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
            <?php $id = (int)$p['product_id']; ?>
            <div class="field"><label for="t-<?= $id ?>">Service name</label><input id="t-<?= $id ?>" name="product_title" value="<?= e($p['product_title']) ?>" required minlength="3" maxlength="200" data-rule="label"></div>
            <div class="form-row">
              <div class="field"><label for="p-<?= $id ?>">Price (GHS)</label><input id="p-<?= $id ?>" name="product_price" type="number" required min="0.01" max="<?= SERVICE_PRICE_MAX ?>" step="0.01" value="<?= e(number_format((float)$p['product_price'], 2, '.', '')) ?>"></div>
              <div class="field"><label for="c-<?= $id ?>">Category</label><select id="c-<?= $id ?>" name="product_cat" required><?php $categoryOptions((int)$p['product_cat']); ?></select></div>
            </div>
            <div class="field"><label for="d-<?= $id ?>">Description</label><textarea id="d-<?= $id ?>" name="product_desc" rows="2" maxlength="1000"><?= e($p['product_desc'] ?? '') ?></textarea></div>
            <div class="field"><label for="i-<?= $id ?>">Replace image</label><input id="i-<?= $id ?>" name="product_image" type="file" accept="image/jpeg,image/png,image/webp" data-max-bytes="<?= SERVICE_IMAGE_MAX ?>" data-preview-target="#media-<?= $id ?>"></div>
            <?php if ($image): ?><label class="check"><input type="checkbox" name="remove_image" value="1"> Remove the current photo</label><?php endif; ?>
            <button class="btn btn-primary btn-sm" type="submit">Save changes</button>
          </form>
          <form method="post" action="<?= e(base_url('actions/delete_product_action.php')) ?>" data-ajax data-confirm="Delete “<?= e($p['product_title']) ?>”? It will also be removed from customers’ baskets.">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
            <button class="btn btn-danger btn-sm" type="submit">Delete service</button>
          </form>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/../layout/footer.php'; ?>
