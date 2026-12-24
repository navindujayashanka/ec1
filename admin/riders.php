<?php
// Admin Delivery Riders Overview & Add New Rider

require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'admin/login.php');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $vehicle = trim($_POST['vehicle_info'] ?? '');
    $pass = password_hash($_POST['password'] ?: 'password', PASSWORD_BCRYPT);
    if ($name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        try {
            $pdo->prepare('INSERT INTO users (name, email, phone, vehicle_info, password, role, status) VALUES (?, ?, ?, ?, ?, "rider", "active")')
                ->execute([$name, $email, $phone, $vehicle, $pass]);
            flash('success', 'New rider account added!');
        } catch (Throwable $e) {
            flash('error', 'Email already exists.');
        }
    }
    redirect('admin/riders.php');
}

$riders = $pdo->query(
    "SELECT u.*,
            (SELECT COUNT(*) FROM orders o WHERE o.rider_id = u.id) AS total_assigned,
            (SELECT COUNT(*) FROM orders o WHERE o.rider_id = u.id AND o.status = 'delivered') AS total_delivered
     FROM users u WHERE u.role = 'rider' ORDER BY u.id DESC"
)->fetchAll();

$pageTitle = 'Delivery Riders — Admin';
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
        <a href="riders.php" class="active"><i class="fa-solid fa-motorcycle"></i> Delivery Riders</a>
        <a href="coupons.php"><i class="fa-solid fa-ticket"></i> Coupons</a>
        <a href="payments.php"><i class="fa-solid fa-money-check-dollar"></i> Payments &amp; Slips</a>
      </nav>
    </aside>
    <section style="display:flex;flex-direction:column;gap:20px;">
      <div class="card">
        <h3 style="margin-top:0;">Add Delivery Rider</h3>
        <form method="post" class="form-row">
          <?= csrf_field() ?>
          <input type="text" name="name" class="form-control" placeholder="Full Name" required>
          <input type="email" name="email" class="form-control" placeholder="Email" required>
          <input type="text" name="phone" class="form-control" placeholder="Phone (03XX-...)" required>
          <input type="text" name="vehicle_info" class="form-control" placeholder="Vehicle (Honda CD-70...)">
          <input type="password" name="password" class="form-control" placeholder="Password (default: password)">
          <button type="submit" class="btn btn-primary">Add Rider</button>
        </form>
      </div>
      <div class="card table-wrap">
        <h3 style="margin-top:0;">Active Fleet (<?= count($riders) ?>)</h3>
        <table class="data-table">
          <thead><tr><th>Rider</th><th>Phone</th><th>Vehicle</th><th>Assigned</th><th>Delivered</th></tr></thead>
          <tbody>
            <?php foreach ($riders as $r): ?>
              <tr>
                <td><strong><?= e($r['name']) ?></strong><div style="font-size:.76rem;color:var(--text-muted);"><?= e($r['email']) ?></div></td>
                <td><?= e($r['phone']) ?></td>
                <td><?= e($r['vehicle_info'] ?: 'Standard Bike') ?></td>
                <td><?= (int)$r['total_assigned'] ?></td>
                <td><span class="pill pill-green"><?= (int)$r['total_delivered'] ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
