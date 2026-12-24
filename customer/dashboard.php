<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ensure_schema.php';
require_once __DIR__ . '/../includes/sri_lanka_locations.php';
$user = require_role(['customer', 'admin', 'seller', 'rider'], 'customer/login.php');
$pdo = db();
ensure_extended_schema($pdo);
$slData = sri_lanka_locations();
$tab = $_GET['tab'] ?? 'overview';

// Handle profile update & address add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if ($name !== '') {
            $pdo->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?')->execute([$name, $phone, $user['id']]);
            flash('success', 'Profile updated!');
        }
        redirect('customer/dashboard.php?tab=profile');
    } elseif ($act === 'add_address') {
        $pdo->prepare(
            'INSERT INTO addresses (user_id, label, recipient_name, phone, street_address, province, district, city, postal_code)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $user['id'],
            trim($_POST['label'] ?? 'Home'),
            trim($_POST['recipient_name'] ?? $user['name']),
            trim($_POST['phone'] ?? ''),
            trim($_POST['street_address'] ?? ''),
            trim($_POST['province'] ?? ''),
            trim($_POST['district'] ?? ''),
            trim($_POST['city'] ?? ''),
            trim($_POST['postal_code'] ?? ''),
        ]);
        flash('success', 'Sri Lankan address saved!');
        redirect('customer/dashboard.php?tab=addresses');
    } elseif ($act === 'del_address') {
        $pdo->prepare('DELETE FROM addresses WHERE id = ? AND user_id = ?')->execute([(int)$_POST['address_id'], $user['id']]);
        flash('info', 'Address removed.');
        redirect('customer/dashboard.php?tab=addresses');
    }
}

$ordersStmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 20');
$ordersStmt->execute([$user['id']]);
$orders = $ordersStmt->fetchAll();

$wishStmt = $pdo->prepare(
    "SELECT p.*, c.name AS category_name,
            (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS primary_image
     FROM wishlists w
     JOIN products p ON p.id = w.product_id
     JOIN categories c ON c.id = p.category_id
     WHERE w.user_id = ?
     ORDER BY w.id DESC"
);
$wishStmt->execute([$user['id']]);
$wishlist = $wishStmt->fetchAll();

$addrStmt = $pdo->prepare('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC');
$addrStmt->execute([$user['id']]);
$addresses = $addrStmt->fetchAll();

$notifStmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 8');
$notifStmt->execute([$user['id']]);
$notifs = $notifStmt->fetchAll();

$pageTitle = 'My Account — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
$wishSet = array_map(fn($x) => (int)$x['id'], $wishlist);
?>

<main class="container">
  <div class="dash-layout">
    <aside class="dash-sidebar">
      <div style="text-align:center;margin-bottom:18px;padding-bottom:16px;border-bottom:1px solid var(--border);">
        <?php if (!empty($user['avatar'])): ?>
          <img src="<?= e($user['avatar']) ?>" alt="" style="width:68px;height:68px;border-radius:50%;object-fit:cover;margin:0 auto 10px;border:2px solid var(--accent-cyan);">
        <?php else: ?>
          <div class="cat-icon" style="margin:0 auto 10px;width:64px;height:64px;border-radius:50%;"><i class="fa-solid fa-user"></i></div>
        <?php endif; ?>
        <strong style="display:block;"><?= e($user['name']) ?></strong>
        <span style="font-size:0.78rem;color:var(--text-muted);"><?= e($user['email']) ?></span>
      </div>
      <nav class="dash-nav">
        <a href="?tab=overview" class="<?= $tab === 'overview' ? 'active' : '' ?>"><i class="fa-solid fa-chart-pie"></i> Overview</a>
        <a href="?tab=orders" class="<?= $tab === 'orders' ? 'active' : '' ?>"><i class="fa-solid fa-box"></i> My Orders (<?= count($orders) ?>)</a>
        <a href="<?= e(url('customer/claims.php')) ?>"><i class="fa-solid fa-shield-heart"></i> Refunds &amp; Warranty</a>
        <a href="?tab=wishlist" class="<?= $tab === 'wishlist' ? 'active' : '' ?>"><i class="fa-solid fa-heart"></i> Wishlist (<?= count($wishlist) ?>)</a>
        <a href="?tab=addresses" class="<?= $tab === 'addresses' ? 'active' : '' ?>"><i class="fa-solid fa-location-dot"></i> Saved Addresses</a>
        <a href="?tab=profile" class="<?= $tab === 'profile' ? 'active' : '' ?>"><i class="fa-solid fa-user-gear"></i> Profile Settings</a>
        <a href="<?= e(url('logout.php')) ?>" style="color:#f87171;"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
      </nav>
    </aside>

    <section>
      <?php if ($tab === 'overview'):
        $totalSpent = array_sum(array_map(fn($o) => (float)$o['total_amount'], $orders));
      ?>
        <div class="kpi-grid">
          <div class="kpi-card">
            <div class="kpi-icon" style="background:rgba(6,182,212,.16);color:#22d3ee;"><i class="fa-solid fa-bag-shopping"></i></div>
            <div class="kpi-value" data-count-to="<?= count($orders) ?>">0</div>
            <div class="kpi-label">Total Orders</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-icon" style="background:rgba(236,72,153,.16);color:#f472b6;"><i class="fa-solid fa-heart"></i></div>
            <div class="kpi-value" data-count-to="<?= count($wishlist) ?>">0</div>
            <div class="kpi-label">Wishlist Items</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-icon" style="background:rgba(16,185,129,.16);color:#34d399;"><i class="fa-solid fa-wallet"></i></div>
            <div class="kpi-value" data-prefix="Rs. " data-count-to="<?= (int)$totalSpent ?>">0</div>
            <div class="kpi-label">Total Spent</div>
          </div>
        </div>

        <div class="card" style="margin-bottom:20px;">
          <h3 style="margin-top:0;"><i class="fa-solid fa-bell" style="color:var(--accent-amber);"></i> Recent Notifications</h3>
          <?php if (empty($notifs)): ?>
            <p style="color:var(--text-muted);">You're all caught up!</p>
          <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:10px;">
              <?php foreach ($notifs as $n): ?>
                <div style="padding:12px;border-radius:12px;background:var(--surface-2);border:1px solid var(--border);display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                  <div>
                    <strong><?= e($n['title']) ?></strong>
                    <div style="font-size:0.84rem;color:var(--text-muted);"><?= e($n['message']) ?></div>
                  </div>
                  <span style="font-size:0.75rem;color:var(--text-subtle);"><?= time_ago($n['created_at']) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if ($tab === 'overview' || $tab === 'orders'): ?>
        <div class="card table-wrap">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <h3 style="margin:0;">Order History</h3>
            <a href="<?= e(url('customer/orders.php')) ?>" class="btn btn-outline btn-sm">Full View</a>
          </div>
          <?php if (empty($orders)): ?>
            <p style="color:var(--text-muted);">You haven't placed any orders yet.</p>
          <?php else: ?>
            <table class="data-table">
              <thead><tr><th>Order</th><th>Tracking</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($orders as $o): $sm = get_status_meta($o['status']); ?>
                  <tr>
                    <td><strong><?= e($o['order_number']) ?></strong><div style="font-size:.76rem;color:var(--text-subtle);"><?= date('M d, Y', strtotime($o['created_at'])) ?></div></td>
                    <td><code><?= e($o['tracking_number']) ?></code></td>
                    <td><strong><?= money($o['total_amount']) ?></strong></td>
                    <td><span class="pill pill-<?= e($sm['badge']) ?>"><?= e($sm['label']) ?></span></td>
                    <td style="display:flex;gap:6px;">
                      <a href="<?= e(url('customer/track.php?t=' . urlencode($o['tracking_number']))) ?>" class="btn btn-outline btn-sm">Track</a>
                      <a href="<?= e(url('customer/invoice.php?id=' . (int)$o['id'])) ?>" class="btn btn-ghost btn-sm">Invoice</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if ($tab === 'wishlist'): ?>
        <h2 style="margin-top:0;">My Wishlist</h2>
        <?php if (empty($wishlist)): ?>
          <div class="card" style="text-align:center;padding:48px;">Your wishlist is empty. Click the heart icon on any product to save it!</div>
        <?php else: ?>
          <div class="product-grid">
            <?php foreach ($wishlist as $p): ?>
              <?php include __DIR__ . '/../includes/product_card.php'; ?>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>

      <?php if ($tab === 'addresses'): ?>
        <div class="card" style="margin-bottom:20px;">
          <h3 style="margin-top:0;"><i class="fa-solid fa-map-location-dot" style="color:var(--accent-cyan);"></i> Add Sri Lankan Address</h3>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_address">
            <div class="form-row">
              <div class="form-group"><label class="form-label">Label</label><input type="text" name="label" class="form-control" value="Home" required></div>
              <div class="form-group"><label class="form-label">Recipient</label><input type="text" name="recipient_name" class="form-control" value="<?= e($user['name']) ?>" required></div>
            </div>
            <div class="form-row">
              <div class="form-group"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" placeholder="07X-XXXXXXX" value="<?= e($user['phone'] ?? '') ?>" required></div>
              <div class="form-group"><label class="form-label">Postal Code</label><input type="text" name="postal_code" class="form-control" placeholder="e.g. 00300"></div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Province (All 9)</label>
                <select name="province" id="dashProvince" class="form-control" required></select>
              </div>
              <div class="form-group">
                <label class="form-label">District (All 25)</label>
                <select name="district" id="dashDistrict" class="form-control" required></select>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">City / Town</label>
                <select name="city" id="dashCity" class="form-control" required></select>
              </div>
              <div class="form-group"><label class="form-label">Street Address / House No.</label><input type="text" name="street_address" class="form-control" placeholder="No. 42, Galle Road" required></div>
            </div>
            <button type="submit" class="btn btn-primary">Save Address</button>
          </form>
        </div>
        <script>window.SL_LOCATIONS = <?= json_encode($slData, JSON_UNESCAPED_UNICODE) ?>;</script>
        <script src="<?= e(url('assets/js/sl_locations.js')) ?>"></script>
        <script>
          initSLLocations({ provinceId: 'dashProvince', districtId: 'dashDistrict', cityId: 'dashCity', defaultProvince: 'Western', defaultDistrict: 'Colombo', defaultCity: 'Colombo 03 (Kollupitiya)' });
        </script>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px;">
          <?php foreach ($addresses as $a): ?>
            <div class="card">
              <span class="pill pill-cyan" style="margin-bottom:8px;"><?= e($a['label']) ?></span>
              <strong style="display:block;"><?= e($a['recipient_name']) ?></strong>
              <p style="margin:4px 0;color:var(--text-muted);font-size:0.86rem;">
                <?= e($a['street_address']) ?>, <?= e($a['city']) ?>
                <?php if (!empty($a['district'])): ?><br><small><?= e($a['district']) ?> District, <?= e($a['province'] ?? '') ?> Province</small><?php endif; ?>
              </p>
              <div style="font-size:0.82rem;color:var(--text-subtle);margin-bottom:10px;"><?= e($a['phone']) ?> <?= !empty($a['postal_code']) ? '· ' . e($a['postal_code']) : '' ?></div>
              <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="del_address">
                <input type="hidden" name="address_id" value="<?= (int)$a['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($tab === 'profile'): ?>
        <div class="card" style="max-width:540px;">
          <h3 style="margin-top:0;">Profile Settings</h3>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">
            <div class="form-group"><label class="form-label">Full Name</label><input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required></div>
            <div class="form-group"><label class="form-label">Email</label><input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled></div>
            <div class="form-group"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= e($user['phone'] ?? '') ?>"></div>
            <button type="submit" class="btn btn-primary">Save Changes</button>
          </form>
        </div>
      <?php endif; ?>
    </section>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
