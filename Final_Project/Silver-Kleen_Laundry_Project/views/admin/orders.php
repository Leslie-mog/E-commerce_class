<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial stats cards and a filter form.
 *
 * Independently developed:
 * - Staff dashboard: open orders, revenue, status filter, search, and the status control on each order.
 * - Admin-only, using the garment steps from OrderClass.
 */
// Admin: order dashboard with stats, status filter, search and status updates.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/OrderClass.php';
require_admin();

$statusFilter = in_array($_GET['status'] ?? '', OrderClass::STATUSES, true) ? $_GET['status'] : null;
$term = clean_text((string)($_GET['q'] ?? ''), 50);
try {
    $model = new OrderClass();
    $orders = $model->all($statusFilter, $term);
    $stats = $model->stats();
    $loadError = false;
} catch (Throwable $e) {
    error_log('Silver Kleen admin orders: ' . $e->getMessage());
    $orders = []; $stats = ['total' => 0, 'open' => 0, 'revenue' => 0, 'steps' => array_fill_keys(OrderClass::STATUSES, 0)]; $loadError = true;
}
$pageTitle = 'Orders';
$bodyClass = 'page-admin';
include __DIR__ . '/../layout/header.php';
$adminTitle = 'Garment <em>orders.</em>'; $adminTab = 'orders';
include __DIR__ . '/_nav.php';
?>
<section class="section section-tight" data-ajax-admin>
  <div class="container">
    <?php if ($loadError): ?><p class="notice">Orders could not be loaded. Check the database connection in core/db_cred.php.</p><?php endif; ?>
    <div class="stat-grid">
      <div class="stat"><span>Total orders</span><strong><?= (int)$stats['total'] ?></strong></div>
      <div class="stat"><span>In progress</span><strong><?= (int)$stats['open'] ?></strong></div>
      <div class="stat"><span>Ready for collection</span><strong><?= (int)$stats['steps']['Ready for Collection'] ?></strong></div>
      <div class="stat"><span>Order value</span><strong>GHS <?= number_format((float)$stats['revenue'], 2) ?></strong></div>
    </div>

    <form class="admin-filters" method="get" action="<?= e(base_url('views/admin/orders.php')) ?>">
      <div class="pills">
        <a class="pill-link" href="<?= e(base_url('views/admin/orders.php')) ?>"<?= $statusFilter === null ? ' aria-current="true"' : '' ?>>All <small><?= (int)$stats['total'] ?></small></a>
        <?php foreach (OrderClass::STATUSES as $status): ?>
          <a class="pill-link" href="<?= e(base_url('views/admin/orders.php?status=' . rawurlencode($status))) ?>"<?= $statusFilter === $status ? ' aria-current="true"' : '' ?>><?= e($status) ?> <small><?= (int)$stats['steps'][$status] ?></small></a>
        <?php endforeach; ?>
      </div>
      <div class="search-field search-field-sm">
        <?php if ($statusFilter): ?><input type="hidden" name="status" value="<?= e($statusFilter) ?>"><?php endif; ?>
        <label class="sr-only" for="order-q">Search orders</label>
        <input id="order-q" type="search" name="q" maxlength="50" value="<?= e($term) ?>" placeholder="Order code, name or phone">
        <button class="btn btn-primary btn-sm" type="submit">Search</button>
      </div>
    </form>

    <?php if (!$orders && !$loadError): ?>
      <div class="empty-state"><h3>No orders found</h3><p><?= $statusFilter || $term !== '' ? 'Try another status or search.' : 'New bookings will appear here.' ?></p></div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Order</th><th>Customer</th><th>Items</th><th>Drop-off</th><th>Total</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($orders as $order): $current = OrderClass::STATUSES[OrderClass::stepIndex($order['order_status'])]; ?>
              <tr>
                <td data-label="Order"><strong><?= e($order['order_code']) ?></strong><small><?= e(date('j M Y, H:i', strtotime($order['order_date']))) ?></small></td>
                <td data-label="Customer"><?= e($order['customer_name']) ?><small><a href="tel:<?= e($order['customer_contact']) ?>"><?= e($order['customer_contact']) ?></a></small></td>
                <td data-label="Items"><span class="item-stack"><?php foreach ($order['items'] as $item): ?><span><?= service_thumb($item, 'mini-thumb') ?><?= (int)$item['qty'] ?>× <?= e($item['product_title']) ?></span><?php endforeach; ?></span><?php if ($order['special_notes']): ?><small>Note: <?= e($order['special_notes']) ?></small><?php endif; ?></td>
                <td data-label="Drop-off"><?= e(date('D j M', strtotime($order['dropoff_date']))) ?><small><?= e($order['dropoff_slot']) ?></small></td>
                <td data-label="Total">GHS <?= number_format((float)$order['total_amount'], 2) ?><small><?= e($order['payment_method']) ?></small></td>
                <td data-label="Status">
                  <form class="inline-form" method="post" action="<?= e(base_url('actions/update_order_status_action.php')) ?>" data-ajax>
                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                    <input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">
                    <label class="sr-only" for="status-<?= (int)$order['order_id'] ?>">Status for <?= e($order['order_code']) ?></label>
                    <select id="status-<?= (int)$order['order_id'] ?>" name="status" required>
                      <?php foreach (OrderClass::STATUSES as $status): ?><option <?= $status === $current ? 'selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?>
                    </select>
                    <button class="btn btn-ghost btn-sm" type="submit">Save</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/../layout/footer.php'; ?>
