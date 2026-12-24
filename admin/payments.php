<?php
// Admin Payments & Bank Transfer Slip Verification

require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'admin/login.php');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $payId = (int)($_POST['payment_id'] ?? 0);
    $newStatus = $_POST['status'] === 'paid' ? 'paid' : 'failed';
    $p = $pdo->prepare('SELECT order_id FROM payments WHERE id = ?');
    $p->execute([$payId]);
    $oid = (int)$p->fetchColumn();
    if ($oid > 0) {
        $pdo->prepare('UPDATE payments SET status = ? WHERE id = ?')->execute([$newStatus, $payId]);
        $pdo->prepare('UPDATE orders SET payment_status = ? WHERE id = ?')->execute([$newStatus, $oid]);
        flash('success', "Payment marked as {$newStatus}.");
    }
    redirect('admin/payments.php');
}

$payments = $pdo->query(
    'SELECT p.*, o.order_number, o.tracking_number, u.name AS customer_name
     FROM payments p JOIN orders o ON o.id = p.order_id JOIN users u ON u.id = p.user_id
     ORDER BY p.id DESC'
)->fetchAll();

$pageTitle = 'Payments & Slips — Admin';
require_once __DIR__ . '/../includes/header.php';
?>
<main class="container">
  <div class="dash-layout">
    <aside class="dash-sidebar">
      <nav class="dash-nav">
        <a href="dashboard.php"><i class="fa-solid fa-gauge-high"></i> Command Center</a>
        <a href="orders.php"><i class="fa-solid fa-truck-ramp-box"></i> Orders &amp; Riders</a>
        <a href="products.php"><i class="fa-solid fa-boxes-stacked"></i> Products &amp; Flash</a>
        <a href="users.php"><i class="fa-solid fa-users"></i> Users &amp; Sellers</a>
        <a href="riders.php"><i class="fa-solid fa-motorcycle"></i> Delivery Riders</a>
        <a href="coupons.php"><i class="fa-solid fa-ticket"></i> Coupons</a>
        <a href="payments.php" class="active"><i class="fa-solid fa-money-check-dollar"></i> Payments &amp; Slips</a>
      </nav>
    </aside>
    <section class="card table-wrap">
      <h2 style="margin-top:0;">Payments Ledger</h2>
      <table class="data-table">
        <thead><tr><th>Order</th><th>Customer</th><th>Method / Ref</th><th>Amount</th><th>Slip</th><th>Status / Action</th></tr></thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td><strong><?= e($p['order_number']) ?></strong></td>
              <td><?= e($p['customer_name']) ?></td>
              <td>
                <span class="pill pill-cyan"><?= strtoupper(e($p['method'])) ?></span>
                <div style="font-size:.76rem;color:var(--text-muted);"><?= e($p['transaction_ref']) ?> <?= $p['card_last4'] ? '· •••• ' . e($p['card_last4']) : '' ?></div>
              </td>
              <td><strong><?= money($p['amount']) ?></strong></td>
              <td>
                <?php if (!empty($p['proof_image'])): ?>
                  <a href="<?= e(url('assets/uploads/' . $p['proof_image'])) ?>" target="_blank" class="btn btn-outline btn-sm">View Slip</a>
                <?php else: ?>—<?php endif; ?>
              </td>
              <td>
                <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                  <span class="pill pill-<?= $p['status'] === 'paid' ? 'green' : ($p['status'] === 'verifying' ? 'amber' : ($p['status'] === 'failed' ? 'red' : 'slate')) ?>"><?= ucfirst(e($p['status'])) ?></span>
                  <?php if ($p['status'] === 'verifying' || $p['status'] === 'pending'): ?>
                    <form method="post" style="display:inline;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                      <button type="submit" name="status" value="paid" class="btn btn-success btn-sm">Verify</button>
                      <button type="submit" name="status" value="failed" class="btn btn-danger btn-sm">Reject</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
