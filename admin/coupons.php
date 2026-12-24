<?php
// Admin Coupons Manager - create, edit every field, search, pause, or delete
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'admin/login.php');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'create' || $act === 'update') {
        $code    = strtoupper(trim($_POST['code'] ?? ''));
        $type    = ($_POST['discount_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
        $val     = max(0.01, (float)($_POST['discount_value'] ?? 10));
        $min     = max(0, (float)($_POST['min_order'] ?? 0));
        $maxUses = max(1, (int)($_POST['max_uses'] ?? 100));
        $expires = trim($_POST['expires_at'] ?? '');
        $expSql  = $expires !== '' ? date('Y-m-d 23:59:59', strtotime($expires)) : null;
        $active  = !empty($_POST['is_active']) ? 1 : 0;

        if ($code !== '') {
            try {
                if ($act === 'create') {
                    $pdo->prepare('INSERT INTO coupons (code, discount_type, discount_value, min_order, max_uses, expires_at, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)')
                        ->execute([$code, $type, $val, $min, $maxUses, $expSql, $active]);
                    flash('success', "Coupon {$code} created!");
                } else {
                    $cid = (int)($_POST['coupon_id'] ?? 0);
                    $used = max(0, (int)($_POST['used_count'] ?? 0));
                    $pdo->prepare('UPDATE coupons SET code=?, discount_type=?, discount_value=?, min_order=?, max_uses=?, used_count=?, expires_at=?, is_active=? WHERE id=?')
                        ->execute([$code, $type, $val, $min, $maxUses, $used, $expSql, $active, $cid]);
                    flash('success', "Coupon {$code} updated!");
                }
            } catch (Throwable $e) {
                flash('error', 'Coupon code already exists.');
            }
        }
    } elseif ($act === 'toggle') {
        $pdo->prepare('UPDATE coupons SET is_active = 1 - is_active WHERE id = ?')->execute([(int)$_POST['coupon_id']]);
    } elseif ($act === 'delete') {
        $pdo->prepare('DELETE FROM coupons WHERE id = ?')->execute([(int)$_POST['coupon_id']]);
        flash('info', 'Coupon deleted.');
    }
    redirect('admin/coupons.php');
}

$editCoupon = null;
if (!empty($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM coupons WHERE id = ? LIMIT 1');
    $st->execute([(int)$_GET['edit']]);
    $editCoupon = $st->fetch() ?: null;
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $stmt = $pdo->prepare('SELECT * FROM coupons WHERE code LIKE ? ORDER BY id DESC');
    $stmt->execute(['%' . $q . '%']);
    $coupons = $stmt->fetchAll();
} else {
    $coupons = $pdo->query('SELECT * FROM coupons ORDER BY id DESC')->fetchAll();
}

$pageTitle = 'Coupons - Admin';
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
        <a href="users.php"><i class="fa-solid fa-users"></i> Users &amp; Sellers</a>
        <a href="riders.php"><i class="fa-solid fa-motorcycle"></i> Delivery Riders</a>
        <a href="coupons.php" class="active"><i class="fa-solid fa-ticket"></i> Coupons</a>
        <a href="payments.php"><i class="fa-solid fa-money-check-dollar"></i> Payments &amp; Slips</a>
      </nav>
    </aside>

    <section style="display:flex;flex-direction:column;gap:20px;">
      <div class="card">
        <h3 style="margin-top:0;"><?= $editCoupon ? 'Edit Coupon: ' . e($editCoupon['code']) : 'Create Promo Coupon' ?></h3>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="<?= $editCoupon ? 'update' : 'create' ?>">
          <?php if ($editCoupon): ?><input type="hidden" name="coupon_id" value="<?= (int)$editCoupon['id'] ?>"><?php endif; ?>

          <div class="form-row">
            <div class="form-group"><label class="form-label">Coupon Code</label><input type="text" name="code" class="form-control" value="<?= e($editCoupon['code'] ?? '') ?>" placeholder="SAVE20" required></div>
            <div class="form-group"><label class="form-label">Discount Type</label>
              <select name="discount_type" class="form-control">
                <option value="percent" <?= ($editCoupon['discount_type'] ?? '') === 'percent' ? 'selected' : '' ?>>Percent (%)</option>
                <option value="fixed" <?= ($editCoupon['discount_type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Fixed (Rs.)</option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group"><label class="form-label">Discount Value</label><input type="number" step="0.01" name="discount_value" class="form-control" value="<?= e($editCoupon['discount_value'] ?? '') ?>" required></div>
            <div class="form-group"><label class="form-label">Min Order Amount (Rs.)</label><input type="number" step="0.01" name="min_order" class="form-control" value="<?= e($editCoupon['min_order'] ?? '1000') ?>"></div>
          </div>

          <div class="form-row">
            <div class="form-group"><label class="form-label">Max Uses</label><input type="number" name="max_uses" class="form-control" value="<?= e($editCoupon['max_uses'] ?? '100') ?>"></div>
            <div class="form-group"><label class="form-label">Expiry Date</label><input type="date" name="expires_at" class="form-control" value="<?= !empty($editCoupon['expires_at']) ? e(date('Y-m-d', strtotime($editCoupon['expires_at']))) : '' ?>"></div>
          </div>

          <?php if ($editCoupon): ?>
            <div class="form-group" style="max-width:220px;"><label class="form-label">Used Count</label><input type="number" name="used_count" class="form-control" value="<?= (int)$editCoupon['used_count'] ?>"></div>
          <?php endif; ?>

          <label style="display:flex;align-items:center;gap:8px;margin-bottom:14px;cursor:pointer;">
            <input type="checkbox" name="is_active" value="1" <?= !$editCoupon || $editCoupon['is_active'] ? 'checked' : '' ?>> Active (Can be used at checkout)
          </label>

          <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary"><?= $editCoupon ? 'Save Coupon Changes' : 'Create Coupon' ?></button>
            <?php if ($editCoupon): ?><a href="coupons.php" class="btn btn-outline">Cancel</a><?php endif; ?>
          </div>
        </form>
      </div>

      <div class="card table-wrap">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
          <h3 style="margin:0;">All Coupons (<?= count($coupons) ?>)</h3>
          <form method="get" style="display:flex;gap:8px;">
            <input type="text" name="q" class="form-control" placeholder="Search coupon code..." value="<?= e($q) ?>" style="padding:6px 10px;font-size:.84rem;">
            <button type="submit" class="btn btn-outline btn-sm">Search</button>
          </form>
        </div>
        <table class="data-table">
          <thead><tr><th>Code</th><th>Discount</th><th>Min Order</th><th>Usage</th><th>Expires</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach ($coupons as $c): ?>
              <tr>
                <td><strong style="color:var(--accent-cyan);"><?= e($c['code']) ?></strong></td>
                <td><?= $c['discount_type'] === 'percent' ? e($c['discount_value']) . '%' : money($c['discount_value']) ?></td>
                <td><?= money($c['min_order']) ?></td>
                <td><?= (int)$c['used_count'] ?> / <?= (int)$c['max_uses'] ?></td>
                <td style="font-size:.8rem;color:var(--text-muted);"><?= $c['expires_at'] ? date('M d, Y', strtotime($c['expires_at'])) : 'Never' ?></td>
                <td style="display:flex;gap:6px;flex-wrap:wrap;">
                  <a href="?edit=<?= (int)$c['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                  <form method="post" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="coupon_id" value="<?= (int)$c['id'] ?>">
                    <button type="submit" class="btn btn-sm <?= $c['is_active'] ? 'btn-success' : 'btn-outline' ?>"><?= $c['is_active'] ? 'Active' : 'Paused' ?></button>
                  </form>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Delete coupon?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="coupon_id" value="<?= (int)$c['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
