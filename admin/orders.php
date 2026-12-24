<?php
// Admin Orders Management — Assign Delivery Riders & Override Statuses

require_once __DIR__ . '/../includes/auth.php';
$admin = require_role('admin', 'admin/login.php');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $oid = (int)($_POST['order_id'] ?? 0);
    $riderId = $_POST['rider_id'] !== '' ? (int)$_POST['rider_id'] : null;
    $status = trim($_POST['status'] ?? '');
    $allowed = ['pending','confirmed','packed','picked_up','out_for_delivery','delivered','failed','cancelled'];

    if ($oid > 0 && in_array($status, $allowed, true)) {
        $pdo->prepare('UPDATE orders SET rider_id = ?, status = ? WHERE id = ?')->execute([$riderId, $status, $oid]);
        $rName = 'Admin Desk';
        if ($riderId) {
            $rn = $pdo->prepare('SELECT name FROM users WHERE id = ?');
            $rn->execute([$riderId]);
            $rName = $rn->fetchColumn() ?: 'Assigned Rider';
        }
        log_order_tracking($oid, $status, 'NovaMart Dispatch HQ', "Status updated to " . get_status_meta($status)['label'] . ($riderId ? " (Rider: {$rName})" : ''), (int)$admin['id']);
        flash('success', 'Order updated & tracking log recorded!');
    }
    redirect('admin/orders.php');
}

$q = trim($_GET['q'] ?? '');
$riders = $pdo->query("SELECT id, name, vehicle_info FROM users WHERE role = 'rider' AND status = 'active' ORDER BY name ASC")->fetchAll();
if ($q !== '') {
    $like = '%' . $q . '%';
    $oSt = $pdo->prepare('SELECT * FROM orders WHERE order_number LIKE ? OR tracking_number LIKE ? OR recipient_name LIKE ? OR city LIKE ? ORDER BY id DESC');
    $oSt->execute([$like, $like, $like, $like]);
    $orders = $oSt->fetchAll();
} else {
    $orders = $pdo->query('SELECT * FROM orders ORDER BY id DESC')->fetchAll();
}

$pageTitle = 'Orders & Rider Dispatch - Admin';
require_once __DIR__ . '/../includes/header.php';
?>
<main class="container">
  <div class="dash-layout">
    <aside class="dash-sidebar">
      <nav class="dash-nav">
        <a href="dashboard.php"><i class="fa-solid fa-gauge-high"></i> Command Center</a>
        <a href="orders.php" class="active"><i class="fa-solid fa-truck-ramp-box"></i> Orders &amp; Riders</a>
        <a href="products.php"><i class="fa-solid fa-boxes-stacked"></i> Products &amp; Flash</a>
        <a href="offers.php"><i class="fa-solid fa-gifts"></i> Offers &amp; Banners</a>
        <a href="claims.php"><i class="fa-solid fa-rotate-left"></i> Refunds &amp; Claims</a>
        <a href="locations.php"><i class="fa-solid fa-map-location-dot"></i> SL Addresses</a>
        <a href="users.php"><i class="fa-solid fa-users"></i> Users &amp; Sellers</a>
        <a href="riders.php"><i class="fa-solid fa-motorcycle"></i> Delivery Riders</a>
        <a href="coupons.php"><i class="fa-solid fa-ticket"></i> Coupons</a>
        <a href="payments.php"><i class="fa-solid fa-money-check-dollar"></i> Payments &amp; Slips</a>
      </nav>
    </aside>
    <section class="card table-wrap">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
        <h2 style="margin:0;">Orders &amp; Rider Assignment (<?= count($orders) ?>)</h2>
        <form method="get" style="display:flex;gap:8px;">
          <input type="text" name="q" class="form-control" placeholder="Search order, track, customer..." value="<?= e($q) ?>" style="padding:6px 10px;font-size:.84rem;">
          <button type="submit" class="btn btn-outline btn-sm">Search</button>
        </form>
      </div>
      <table class="data-table">
        <thead><tr><th>Order / Track</th><th>Customer</th><th>Amount</th><th>Assign Rider &amp; Status</th></tr></thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td>
                <strong><?= e($o['order_number']) ?></strong>
                <div style="font-size:.76rem;"><a href="<?= e(url('track.php?t=' . urlencode($o['tracking_number']))) ?>" style="color:var(--accent-cyan);"><?= e($o['tracking_number']) ?></a></div>
              </td>
              <td><?= e($o['recipient_name']) ?><div style="font-size:.76rem;color:var(--text-muted);"><?= e($o['city']) ?> · <?= e($o['phone']) ?></div></td>
              <td><strong><?= money($o['total_amount']) ?></strong><div style="font-size:.74rem;color:var(--text-muted);"><?= strtoupper(e($o['payment_method'])) ?></div></td>
              <td>
                <form method="post" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                  <select name="rider_id" class="form-control" style="width:170px;padding:6px 8px;font-size:.82rem;">
                    <option value="">-- No Rider --</option>
                    <?php foreach ($riders as $r): ?>
                      <option value="<?= (int)$r['id'] ?>" <?= (int)$o['rider_id'] === (int)$r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <select name="status" class="form-control" style="width:155px;padding:6px 8px;font-size:.82rem;">
                    <?php foreach (['pending','confirmed','packed','picked_up','out_for_delivery','delivered','failed','cancelled'] as $st): ?>
                      <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= e(get_status_meta($st)['label']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn btn-primary btn-sm">Update</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
