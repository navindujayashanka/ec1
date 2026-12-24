<?php
// Admin Sri Lanka Locations & Saved Customer Addresses Manager
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ensure_schema.php';
require_once __DIR__ . '/../includes/sri_lanka_locations.php';
require_role('admin', 'admin/login.php');
$pdo = db();
ensure_extended_schema($pdo);
$slData = sri_lanka_locations();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'add_addr') {
        $pdo->prepare(
            'INSERT INTO addresses (user_id, label, recipient_name, phone, street_address, province, district, city, postal_code)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            (int)$_POST['user_id'],
            trim($_POST['label'] ?? 'Home'),
            trim($_POST['recipient_name'] ?? ''),
            trim($_POST['phone'] ?? ''),
            trim($_POST['street_address'] ?? ''),
            trim($_POST['province'] ?? ''),
            trim($_POST['district'] ?? ''),
            trim($_POST['city'] ?? ''),
            trim($_POST['postal_code'] ?? ''),
        ]);
        flash('success', 'Customer Sri Lankan address saved!');
    } elseif ($act === 'del_addr') {
        $pdo->prepare('DELETE FROM addresses WHERE id = ?')->execute([(int)$_POST['address_id']]);
        flash('info', 'Address removed.');
    }
    redirect('admin/locations.php');
}

$filterProv = trim($_GET['province'] ?? '');
$where = [];
$params = [];
if ($filterProv !== '') {
    $where[] = 'a.province = ?';
    $params[] = $filterProv;
}
$sql = 'SELECT a.*, u.name AS user_name, u.email AS user_email
        FROM addresses a JOIN users u ON u.id = a.user_id'
        . (!empty($where) ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY a.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$addresses = $stmt->fetchAll();

$customers = $pdo->query('SELECT id, name, email FROM users ORDER BY name ASC')->fetchAll();

$totalDistricts = 0;
$totalCities = 0;
foreach ($slData as $p => $dists) {
    $totalDistricts += count($dists);
    foreach ($dists as $d => $cities) {
        $totalCities += count($cities);
    }
}

$pageTitle = 'Sri Lanka Locations & Addresses - Admin';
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
        <a href="locations.php" class="active"><i class="fa-solid fa-map-location-dot"></i> SL Addresses</a>
        <a href="users.php"><i class="fa-solid fa-users"></i> Users &amp; Sellers</a>
        <a href="riders.php"><i class="fa-solid fa-motorcycle"></i> Delivery Riders</a>
        <a href="coupons.php"><i class="fa-solid fa-ticket"></i> Coupons</a>
        <a href="payments.php"><i class="fa-solid fa-money-check-dollar"></i> Payments &amp; Slips</a>
      </nav>
    </aside>

    <section style="display:flex;flex-direction:column;gap:20px;">
      <div class="kpi-grid">
        <div class="kpi-card">
          <div class="kpi-value" style="color:var(--accent-cyan);"><?= count($slData) ?></div>
          <div class="kpi-label">Sri Lankan Provinces</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-value" style="color:var(--accent-amber);"><?= $totalDistricts ?></div>
          <div class="kpi-label">Districts Covered</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-value" style="color:var(--accent-rose);"><?= $totalCities ?></div>
          <div class="kpi-label">Cities &amp; Towns Ready</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-value" style="color:#34d399;"><?= count($addresses) ?></div>
          <div class="kpi-label">Saved Addresses</div>
        </div>
      </div>

      <div class="card">
        <h3 style="margin-top:0;"><i class="fa-solid fa-plus-circle" style="color:var(--accent-cyan);"></i> Save New Customer Address</h3>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add_addr">
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Customer</label>
              <select name="user_id" class="form-control" required>
                <?php foreach ($customers as $c): ?>
                  <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?> (<?= e($c['email']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group"><label class="form-label">Label</label><input type="text" name="label" class="form-control" value="Home"></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Recipient Name</label><input type="text" name="recipient_name" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" placeholder="07X-XXXXXXX" required></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Province</label><select name="province" id="admProvince" class="form-control" required></select></div>
            <div class="form-group"><label class="form-label">District</label><select name="district" id="admDistrict" class="form-control" required></select></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">City / Town</label><select name="city" id="admCity" class="form-control" required></select></div>
            <div class="form-group"><label class="form-label">Street Address</label><input type="text" name="street_address" class="form-control" required></div>
          </div>
          <div class="form-group"><label class="form-label">Postal Code</label><input type="text" name="postal_code" class="form-control" placeholder="e.g. 10250" style="max-width:220px;"></div>
          <button type="submit" class="btn btn-primary">Save Address</button>
        </form>
      </div>

      <div class="card table-wrap">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
          <h3 style="margin:0;">All Saved Addresses</h3>
          <form method="get" style="display:flex;gap:8px;">
            <select name="province" class="form-control" style="padding:6px 10px;font-size:.84rem;">
              <option value="">All Provinces</option>
              <?php foreach (array_keys($slData) as $p): ?>
                <option value="<?= e($p) ?>" <?= $filterProv === $p ? 'selected' : '' ?>><?= e($p) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline btn-sm">Filter</button>
          </form>
        </div>
        <table class="data-table">
          <thead><tr><th>Customer</th><th>Recipient</th><th>Province / District</th><th>City &amp; Street</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($addresses as $a): ?>
              <tr>
                <td><strong><?= e($a['user_name']) ?></strong><div style="font-size:.74rem;color:var(--text-muted);"><?= e($a['label']) ?></div></td>
                <td><?= e($a['recipient_name']) ?><div style="font-size:.74rem;color:var(--text-muted);"><?= e($a['phone']) ?></div></td>
                <td><span class="pill pill-cyan"><?= e($a['province'] ?: 'N/A') ?></span> <div style="font-size:.75rem;margin-top:3px;"><?= e($a['district'] ?: '-') ?></div></td>
                <td><strong><?= e($a['city']) ?></strong><div style="font-size:.76rem;color:var(--text-muted);"><?= e($a['street_address']) ?></div></td>
                <td>
                  <form method="post" onsubmit="return confirm('Delete this address?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="del_addr">
                    <input type="hidden" name="address_id" value="<?= (int)$a['id'] ?>">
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
<script>window.SL_LOCATIONS = <?= json_encode($slData, JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= e(url('assets/js/sl_locations.js')) ?>"></script>
<script>
  initSLLocations({ provinceId: 'admProvince', districtId: 'admDistrict', cityId: 'admCity', defaultProvince: 'Western', defaultDistrict: 'Colombo', defaultCity: 'Colombo 01 (Fort)' });
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
