<?php
// Super Admin Command Center Dashboard

require_once __DIR__ . '/../includes/auth.php';
$admin = require_role('admin', 'admin/login.php');
$pdo = db();

$totalSales  = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status <> 'cancelled'")->fetchColumn();
$totalOrders = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalUsers  = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalProds  = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$recentOrders = $pdo->query('SELECT o.*, u.name AS rider_name FROM orders o LEFT JOIN users u ON u.id = o.rider_id ORDER BY o.id DESC LIMIT 6')->fetchAll();

$pageTitle = 'Admin Dashboard — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>
<main class="container">
  <div class="dash-layout">
    <aside class="dash-sidebar">
      <div style="margin-bottom:16px;padding-bottom:14px;border-bottom:1px solid var(--border);">
        <span class="pill pill-rose" style="margin-bottom:6px;"><i class="fa-solid fa-user-shield"></i> SUPER ADMIN</span>
        <strong style="display:block;"><?= e($admin['name']) ?></strong>
      </div>
      <nav class="dash-nav">
        <a href="dashboard.php" class="active"><i class="fa-solid fa-gauge-high"></i> Command Center</a>
        <a href="orders.php"><i class="fa-solid fa-truck-ramp-box"></i> Orders &amp; Riders</a>
        <a href="products.php"><i class="fa-solid fa-boxes-stacked"></i> Products &amp; Flash</a>
        <a href="offers.php"><i class="fa-solid fa-gifts"></i> Offers &amp; Banners</a>
        <a href="claims.php"><i class="fa-solid fa-rotate-left"></i> Refunds &amp; Claims</a>
        <a href="locations.php"><i class="fa-solid fa-map-location-dot"></i> SL Addresses</a>
        <a href="users.php"><i class="fa-solid fa-users"></i> Users &amp; Sellers</a>
        <a href="riders.php"><i class="fa-solid fa-motorcycle"></i> Delivery Riders</a>
        <a href="coupons.php"><i class="fa-solid fa-ticket"></i> Coupons</a>
        <a href="payments.php"><i class="fa-solid fa-money-check-dollar"></i> Payments &amp; Slips</a>
        <a href="<?= e(url('logout.php')) ?>" style="color:#f87171;"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
      </nav>
    </aside>

    <section>
      <div class="kpi-grid">
        <div class="kpi-card">
          <div class="kpi-icon" style="background:rgba(16,185,129,.16);color:#34d399;"><i class="fa-solid fa-sack-dollar"></i></div>
          <div class="kpi-value" data-prefix="Rs. " data-count-to="<?= (int)$totalSales ?>">0</div>
          <div class="kpi-label">Gross Merchandise Volume</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-icon" style="background:rgba(6,182,212,.16);color:#22d3ee;"><i class="fa-solid fa-bag-shopping"></i></div>
          <div class="kpi-value" data-count-to="<?= $totalOrders ?>">0</div>
          <div class="kpi-label">Total Orders</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-icon" style="background:rgba(236,72,153,.16);color:#f472b6;"><i class="fa-solid fa-users"></i></div>
          <div class="kpi-value" data-count-to="<?= $totalUsers ?>">0</div>
          <div class="kpi-label">Registered Accounts</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-icon" style="background:rgba(245,158,11,.16);color:#fbbf24;"><i class="fa-solid fa-cubes"></i></div>
          <div class="kpi-value" data-count-to="<?= $totalProds ?>">0</div>
          <div class="kpi-label">Marketplace Products</div>
        </div>
      </div>

      <div class="card table-wrap">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
          <h3 style="margin:0;">Recent Orders</h3>
          <a href="orders.php" class="btn btn-primary btn-sm">Assign Riders</a>
        </div>
        <table class="data-table">
          <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Rider</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($recentOrders as $o): $sm = get_status_meta($o['status']); ?>
              <tr>
                <td><strong><?= e($o['order_number']) ?></strong><div style="font-size:.75rem;color:var(--text-subtle);"><?= e($o['tracking_number']) ?></div></td>
                <td><?= e($o['recipient_name']) ?> (<?= e($o['city']) ?>)</td>
                <td><strong><?= money($o['total_amount']) ?></strong></td>
                <td><?= $o['rider_name'] ? e($o['rider_name']) : '<span style="color:#fbbf24;">Unassigned</span>' ?></td>
                <td><span class="pill pill-<?= e($sm['badge']) ?>"><?= e($sm['label']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
