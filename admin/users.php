<?php
// Admin Users & Sellers Management

require_once __DIR__ . '/../includes/auth.php';
$admin = require_role('admin', 'admin/login.php');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $uid = (int)($_POST['user_id'] ?? 0);
    if ($uid > 0 && $uid !== (int)$admin['id']) {
        $pdo->prepare('UPDATE users SET status = IF(status="active","suspended","active") WHERE id = ?')->execute([$uid]);
        flash('success', 'Account status updated.');
    }
    redirect('admin/users.php');
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $like = '%' . $q . '%';
    $uSt = $pdo->prepare('SELECT * FROM users WHERE name LIKE ? OR email LIKE ? OR store_name LIKE ? OR role LIKE ? ORDER BY FIELD(role,"admin","staff","seller","rider","customer"), id DESC');
    $uSt->execute([$like, $like, $like, $like]);
    $users = $uSt->fetchAll();
} else {
    $users = $pdo->query('SELECT * FROM users ORDER BY FIELD(role,"admin","staff","seller","rider","customer"), id DESC')->fetchAll();
}
$pageTitle = 'Users & Sellers - Admin';
require_once __DIR__ . '/../includes/header.php';
?>
<main class="container">
  <div class="dash-layout">
    <aside class="dash-sidebar">
      <nav class="dash-nav">
        <a href="dashboard.php"><i class="fa-solid fa-gauge-high"></i> Command Center</a>
        <a href="orders.php"><i class="fa-solid fa-truck-ramp-box"></i> Orders &amp; Riders</a>
        <a href="products.php"><i class="fa-solid fa-boxes-stacked"></i> Products &amp; Flash</a>
        <a href="offers.php"><i class="fa-solid fa-gifts"></i> Offers &amp; Banners</a>
        <a href="claims.php"><i class="fa-solid fa-rotate-left"></i> Refunds &amp; Claims</a>
        <a href="locations.php"><i class="fa-solid fa-map-location-dot"></i> SL Addresses</a>
        <a href="users.php" class="active"><i class="fa-solid fa-users"></i> Users &amp; Sellers</a>
        <a href="riders.php"><i class="fa-solid fa-motorcycle"></i> Delivery Riders</a>
        <a href="coupons.php"><i class="fa-solid fa-ticket"></i> Coupons</a>
        <a href="payments.php"><i class="fa-solid fa-money-check-dollar"></i> Payments &amp; Slips</a>
      </nav>
    </aside>
    <section class="card table-wrap">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
        <h2 style="margin:0;">All Accounts (<?= count($users) ?>)</h2>
        <form method="get" style="display:flex;gap:8px;">
          <input type="text" name="q" class="form-control" placeholder="Search name, email, role..." value="<?= e($q) ?>" style="padding:6px 10px;font-size:.84rem;">
          <button type="submit" class="btn btn-outline btn-sm">Search</button>
        </form>
      </div>
      <table class="data-table">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><strong><?= e($u['name']) ?></strong><?= $u['store_name'] ? '<div style="font-size:.75rem;color:var(--text-muted);">' . e($u['store_name']) . '</div>' : '' ?></td>
              <td><?= e($u['email']) ?></td>
              <td><span class="pill pill-cyan"><?= strtoupper(e($u['role'])) ?></span></td>
              <td><span class="pill pill-<?= $u['status'] === 'active' ? 'green' : 'red' ?>"><?= ucfirst(e($u['status'])) ?></span></td>
              <td>
                <?php if ((int)$u['id'] !== (int)$admin['id']): ?>
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                    <button type="submit" class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-danger' : 'btn-success' ?>">
                      <?= $u['status'] === 'active' ? 'Suspend' : 'Activate' ?>
                    </button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
