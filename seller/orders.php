<?php
// Seller Incoming Orders (Confirm & Pack packages for Rider pickup)

require_once __DIR__ . '/../includes/auth.php';
$seller = require_role('seller', 'seller/login.php');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $oid = (int)($_POST['order_id'] ?? 0);
    $chk = $pdo->prepare('SELECT o.id, o.user_id, o.tracking_number FROM orders o JOIN order_items oi ON oi.order_id = o.id WHERE o.id = ? AND oi.seller_id = ? LIMIT 1');
    $chk->execute([$oid, $seller['id']]);
    $ord = $chk->fetch();
    if ($ord) {
        $pdo->prepare('UPDATE orders SET status = "confirmed" WHERE id = ?')->execute([$oid]);
        log_order_tracking($oid, 'confirmed', $seller['store_name'] ?: 'Seller Warehouse', 'Order confirmed, packed and ready for rider pickup.', (int)$seller['id']);
        add_notification((int)$ord['user_id'], 'Order Packed!', "Your order {$ord['tracking_number']} has been confirmed & packed.", 'info', 'customer/track.php?t=' . $ord['tracking_number']);
        flash('success', "Order {$ord['tracking_number']} marked as Confirmed & Packed!");
    }
    redirect('seller/orders.php');
}

$stmt = $pdo->prepare(
    'SELECT o.*,
            SUM(oi.line_total) AS seller_total,
            GROUP_CONCAT(CONCAT(oi.quantity, "x ", oi.title_snapshot) SEPARATOR ", ") AS item_summary
     FROM orders o JOIN order_items oi ON oi.order_id = o.id
     WHERE oi.seller_id = ?
     GROUP BY o.id ORDER BY o.id DESC'
);
$stmt->execute([$seller['id']]);
$orders = $stmt->fetchAll();

$pageTitle = 'Incoming Orders - Seller Center';
require_once __DIR__ . '/../includes/header.php';
?>
<main class="container">
  <div class="dash-layout">
    <aside class="dash-sidebar">
      <nav class="dash-nav">
        <a href="dashboard.php"><i class="fa-solid fa-chart-line"></i> Overview</a>
        <a href="products.php"><i class="fa-solid fa-boxes-stacked"></i> My Products</a>
        <a href="orders.php" class="active"><i class="fa-solid fa-receipt"></i> Incoming Orders</a>
        <a href="<?= e(url('logout.php')) ?>" style="color:#f87171;"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
      </nav>
    </aside>
    <section class="card table-wrap">
      <h2 style="margin-top:0;">Incoming Store Orders (<?= count($orders) ?>)</h2>
      <?php if (empty($orders)): ?>
        <p style="color:var(--text-muted);">No orders for your store yet.</p>
      <?php else: ?>
      <table class="data-table">
        <thead><tr><th>Order</th><th>Items</th><th>Customer &amp; Address</th><th>Your Share</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($orders as $o): $sm = get_status_meta($o['status']); ?>
            <tr>
              <td>
                <strong><?= e($o['order_number']) ?></strong>
                <div style="font-size:.76rem;color:var(--text-subtle);"><?= e($o['tracking_number']) ?></div>
              </td>
              <td style="max-width:220px;font-size:.82rem;"><?= e($o['item_summary']) ?></td>
              <td>
                <strong><?= e($o['recipient_name']) ?></strong>
                <div style="font-size:.76rem;color:var(--text-muted);"><?= e($o['shipping_address']) ?>, <?= e($o['city']) ?></div>
                <a href="tel:<?= e($o['phone']) ?>" style="font-size:.76rem;color:var(--accent-cyan);"><?= e($o['phone']) ?></a>
              </td>
              <td><strong><?= money($o['seller_total']) ?></strong></td>
              <td><span class="pill pill-<?= e($sm['badge']) ?>"><?= e($sm['label']) ?></span></td>
              <td>
                <?php if ($o['status'] === 'pending'): ?>
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                    <button type="submit" class="btn btn-primary btn-sm">Confirm &amp; Pack</button>
                  </form>
                <?php else: ?>
                  <a href="<?= e(url('track.php?t=' . urlencode($o['tracking_number']))) ?>" class="btn btn-outline btn-sm">Track</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
