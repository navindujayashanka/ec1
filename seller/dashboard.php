<?php
// Seller Dashboard Overview

require_once __DIR__ . '/../includes/auth.php';
$seller = require_role('seller', 'seller/login.php');
$pdo = db();

$prodCount = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE seller_id = " . (int)$seller['id'])->fetchColumn();
$revStmt = $pdo->prepare('SELECT COALESCE(SUM(oi.line_total),0) AS rev, COUNT(DISTINCT oi.order_id) AS ords FROM order_items oi WHERE oi.seller_id = ?');
$revStmt->execute([$seller['id']]);
$stats = $revStmt->fetch();

$lowStmt = $pdo->prepare('SELECT id, title, stock, price FROM products WHERE seller_id = ? AND stock <= 10 ORDER BY stock ASC');
$lowStmt->execute([$seller['id']]);
$lowStock = $lowStmt->fetchAll();

$pageTitle = 'Seller Dashboard — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>
<main class="container">
  <div class="dash-layout">
    <aside class="dash-sidebar">
      <div style="margin-bottom:16px;padding-bottom:14px;border-bottom:1px solid var(--border);">
        <span class="pill pill-amber" style="margin-bottom:6px;"><i class="fa-solid fa-store"></i> SELLER</span>
        <strong style="display:block;"><?= e($seller['store_name'] ?: $seller['name']) ?></strong>
      </div>
      <nav class="dash-nav">
        <a href="dashboard.php" class="active"><i class="fa-solid fa-chart-line"></i> Overview</a>
        <a href="products.php"><i class="fa-solid fa-boxes-stacked"></i> My Products</a>
        <a href="orders.php"><i class="fa-solid fa-receipt"></i> Incoming Orders</a>
        <a href="<?= e(url('logout.php')) ?>" style="color:#f87171;"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
      </nav>
    </aside>

    <section>
      <div class="kpi-grid">
        <div class="kpi-card">
          <div class="kpi-icon" style="background:rgba(16,185,129,.16);color:#34d399;"><i class="fa-solid fa-coins"></i></div>
          <div class="kpi-value" data-prefix="Rs. " data-count-to="<?= (int)$stats['rev'] ?>">0</div>
          <div class="kpi-label">Total Store Revenue</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-icon" style="background:rgba(6,182,212,.16);color:#22d3ee;"><i class="fa-solid fa-receipt"></i></div>
          <div class="kpi-value" data-count-to="<?= (int)$stats['ords'] ?>">0</div>
          <div class="kpi-label">Orders Received</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-icon" style="background:rgba(245,158,11,.16);color:#fbbf24;"><i class="fa-solid fa-box"></i></div>
          <div class="kpi-value" data-count-to="<?= $prodCount ?>">0</div>
          <div class="kpi-label">Active Products</div>
        </div>
      </div>

      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
          <h3 style="margin:0;"><i class="fa-solid fa-triangle-exclamation" style="color:var(--accent-amber);"></i> Low Stock Alerts</h3>
          <a href="products.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Manage Products</a>
        </div>
        <?php if (empty($lowStock)): ?>
          <p style="color:var(--text-muted);">All products have healthy stock levels.</p>
        <?php else: ?>
          <table class="data-table">
            <thead><tr><th>Product</th><th>Price</th><th>Stock Left</th></tr></thead>
            <tbody>
              <?php foreach ($lowStock as $ls): ?>
                <tr>
                  <td><?= e($ls['title']) ?></td>
                  <td><?= money($ls['price']) ?></td>
                  <td><span class="pill pill-rose"><?= (int)$ls['stock'] ?> left</span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
