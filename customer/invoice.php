<?php
// Printable / Downloadable Order Invoice

require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['customer', 'seller', 'rider', 'admin'], 'customer/login.php');
$id = (int)($_GET['id'] ?? 0);

$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order || ($user['role'] === 'customer' && (int)$order['user_id'] !== (int)$user['id'])) {
    flash('error', 'Invoice not found.');
    redirect('customer/dashboard.php?tab=orders');
}

$iStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$iStmt->execute([$id]);
$items = $iStmt->fetchAll();

$pageTitle = 'Invoice ' . $order['order_number'];
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container" style="padding:36px 20px 60px;">
  <div class="card" style="max-width:780px;margin:0 auto;padding:34px;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:16px;margin-bottom:26px;">
      <div>
        <div class="brand"><span class="brand-mark"><i class="fa-solid fa-bag-shopping"></i></span><span class="brand-text">Nova<span>Mart</span></span></div>
        <div style="color:var(--text-muted);font-size:0.84rem;margin-top:8px;">Tax Invoice · Official Marketplace Receipt</div>
      </div>
      <div style="text-align:right;">
        <strong style="font-size:1.15rem;"><?= e($order['order_number']) ?></strong>
        <div style="font-size:0.84rem;color:var(--text-muted);">Tracking: <?= e($order['tracking_number']) ?></div>
        <div style="font-size:0.84rem;color:var(--text-muted);">Date: <?= date('M d, Y h:i A', strtotime($order['created_at'])) ?></div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px;padding:16px;background:var(--surface-2);border-radius:12px;">
      <div>
        <div style="font-size:0.75rem;color:var(--text-subtle);font-weight:700;">BILL &amp; SHIP TO</div>
        <strong><?= e($order['recipient_name']) ?></strong>
        <div style="font-size:0.86rem;color:var(--text-muted);"><?= e($order['shipping_address']) ?>, <?= e($order['city']) ?></div>
        <div style="font-size:0.86rem;color:var(--text-muted);"><?= e($order['phone']) ?></div>
      </div>
      <div style="text-align:right;">
        <div style="font-size:0.75rem;color:var(--text-subtle);font-weight:700;">PAYMENT</div>
        <strong><?= strtoupper(e($order['payment_method'])) ?> — <?= ucfirst(e($order['payment_status'])) ?></strong>
        <div style="font-size:0.86rem;color:var(--text-muted);">Delivery: <?= ucfirst(e($order['delivery_method'])) ?></div>
      </div>
    </div>

    <table class="data-table" style="margin-bottom:22px;">
      <thead><tr><th>Item</th><th>Price</th><th>Qty</th><th style="text-align:right;">Line Total</th></tr></thead>
      <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td><?= e($it['title_snapshot']) ?></td>
            <td><?= money($it['price']) ?></td>
            <td><?= (int)$it['quantity'] ?></td>
            <td style="text-align:right;"><strong><?= money($it['line_total']) ?></strong></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div style="max-width:280px;margin-left:auto;display:flex;flex-direction:column;gap:6px;font-size:0.92rem;">
      <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-muted);">Subtotal</span><span><?= money($order['subtotal']) ?></span></div>
      <div style="display:flex;justify-content:space-between;color:#34d399;"><span>Discount</span><span>− <?= money($order['discount_amount']) ?></span></div>
      <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-muted);">Shipping</span><span><?= money($order['shipping_fee']) ?></span></div>
      <hr style="border-color:var(--border);width:100%;">
      <div style="display:flex;justify-content:space-between;font-size:1.25rem;font-weight:800;"><span>Total</span><span style="color:var(--accent-cyan);"><?= money($order['total_amount']) ?></span></div>
    </div>

    <div class="no-print" style="margin-top:28px;display:flex;gap:12px;justify-content:flex-end;">
      <a href="<?= e(url('customer/dashboard.php?tab=orders')) ?>" class="btn btn-outline">Back to Orders</a>
      <button type="button" onclick="window.print()" class="btn btn-primary"><i class="fa-solid fa-print"></i> Print / Save PDF</button>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
