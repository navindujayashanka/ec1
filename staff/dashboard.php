<?php
// Staff dashboard - manage orders, riders, products (edit + photo), claims, and offers
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ensure_schema.php';
$staff = require_role(['staff', 'admin'], 'staff/login.php');
$pdo = db();
ensure_extended_schema($pdo);

$tab = $_GET['tab'] ?? 'orders';
$q = trim($_GET['q'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $act = $_POST['action'] ?? '';

    if ($act === 'update_order') {
        $oid = (int)($_POST['order_id'] ?? 0);
        $riderId = $_POST['rider_id'] !== '' ? (int)$_POST['rider_id'] : null;
        $status = trim($_POST['status'] ?? '');
        $allowed = ['pending','confirmed','packed','picked_up','out_for_delivery','delivered','failed','cancelled'];

        if ($oid > 0 && in_array($status, $allowed, true)) {
            $pdo->prepare('UPDATE orders SET rider_id = ?, status = ? WHERE id = ?')->execute([$riderId, $status, $oid]);
            log_order_tracking($oid, $status, 'Staff Support Desk', 'Order updated to ' . get_status_meta($status)['label'] . ' by staff.', (int)$staff['id']);
            flash('success', 'Order updated!');
        }
        redirect('staff/dashboard.php?tab=orders');
    }

    if ($act === 'update_claim') {
        $cid = (int)($_POST['claim_id'] ?? 0);
        $status = trim($_POST['status'] ?? '');
        $note = trim($_POST['note'] ?? '');
        $allowed = ['submitted','under_review','approved','processing','completed','rejected'];

        if ($cid > 0 && in_array($status, $allowed, true)) {
            $cMeta = get_claim_status_meta($status);
            $finalNote = $note !== '' ? $note : 'Updated to ' . $cMeta['label'] . ' by staff.';
            $pdo->prepare('UPDATE after_sales_claims SET status = ?, resolution_note = ? WHERE id = ?')->execute([$status, $finalNote, $cid]);
            $pdo->prepare('INSERT INTO claim_tracking_logs (claim_id, status, note, updated_by) VALUES (?, ?, ?, ?)')->execute([$cid, $status, $finalNote, (int)$staff['id']]);
            flash('success', 'Claim timeline updated!');
        }
        redirect('staff/dashboard.php?tab=claims');
    }

    if ($act === 'toggle_offer') {
        $pdo->prepare('UPDATE offers SET is_active = 1 - is_active WHERE id = ?')->execute([(int)$_POST['offer_id']]);
        flash('info', 'Offer status changed.');
        redirect('staff/dashboard.php?tab=offers');
    }
}

$riders = $pdo->query("SELECT id, name FROM users WHERE role = 'rider' AND status = 'active' ORDER BY name ASC")->fetchAll();

// Orders with search
if ($tab === 'orders' && $q !== '') {
    $like = '%' . $q . '%';
    $oStmt = $pdo->prepare('SELECT * FROM orders WHERE order_number LIKE ? OR tracking_number LIKE ? OR recipient_name LIKE ? OR city LIKE ? ORDER BY id DESC LIMIT 40');
    $oStmt->execute([$like, $like, $like, $like]);
    $orders = $oStmt->fetchAll();
} else {
    $orders = $pdo->query('SELECT * FROM orders ORDER BY id DESC LIMIT 40')->fetchAll();
}

// Products with search
if ($tab === 'products' && $q !== '') {
    $like = '%' . $q . '%';
    $pStmt = $pdo->prepare(
        "SELECT p.*, c.name AS category_name, u.store_name,
                (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS primary_image
         FROM products p JOIN categories c ON c.id = p.category_id JOIN users u ON u.id = p.seller_id
         WHERE p.title LIKE ? OR p.brand LIKE ? OR c.name LIKE ? OR u.store_name LIKE ?
         ORDER BY p.id DESC"
    );
    $pStmt->execute([$like, $like, $like, $like]);
    $products = $pStmt->fetchAll();
} else {
    $products = $pdo->query(
        "SELECT p.*, c.name AS category_name, u.store_name,
                (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS primary_image
         FROM products p JOIN categories c ON c.id = p.category_id JOIN users u ON u.id = p.seller_id
         ORDER BY p.id DESC"
    )->fetchAll();
}

// Claims with search
if ($tab === 'claims' && $q !== '') {
    $like = '%' . $q . '%';
    $cStmt = $pdo->prepare(
        'SELECT c.*, o.order_number, u.name AS customer_name
         FROM after_sales_claims c JOIN orders o ON o.id = c.order_id JOIN users u ON u.id = c.user_id
         WHERE c.claim_number LIKE ? OR o.order_number LIKE ? OR c.reason LIKE ? OR u.name LIKE ?
         ORDER BY c.id DESC'
    );
    $cStmt->execute([$like, $like, $like, $like]);
    $claims = $cStmt->fetchAll();
} else {
    $claims = $pdo->query(
        'SELECT c.*, o.order_number, u.name AS customer_name
         FROM after_sales_claims c JOIN orders o ON o.id = c.order_id JOIN users u ON u.id = c.user_id
         ORDER BY c.id DESC'
    )->fetchAll();
}

$offers = $pdo->query('SELECT * FROM offers ORDER BY id DESC')->fetchAll();
$openOrders = count(array_filter($orders, fn($o) => !in_array($o['status'], ['delivered', 'cancelled'], true)));
$openClaims = count(array_filter($claims, fn($c) => !in_array($c['status'], ['completed', 'rejected'], true)));

$pageTitle = 'Staff Desk - ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>
<main class="container">
  <div class="dash-layout">
    <aside class="dash-sidebar">
      <div style="margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid var(--border);">
        <span class="pill pill-indigo" style="margin-bottom:6px;"><i class="fa-solid fa-headset"></i> STAFF</span>
        <strong style="display:block;"><?= e($staff['name']) ?></strong>
      </div>
      <nav class="dash-nav">
        <a href="?tab=orders" class="<?= $tab === 'orders' ? 'active' : '' ?>"><i class="fa-solid fa-box"></i> Orders (<?= $openOrders ?>)</a>
        <a href="?tab=products" class="<?= $tab === 'products' ? 'active' : '' ?>"><i class="fa-solid fa-boxes-stacked"></i> Products (<?= count($products) ?>)</a>
        <a href="?tab=claims" class="<?= $tab === 'claims' ? 'active' : '' ?>"><i class="fa-solid fa-rotate-left"></i> Refunds &amp; Claims (<?= $openClaims ?>)</a>
        <a href="?tab=offers" class="<?= $tab === 'offers' ? 'active' : '' ?>"><i class="fa-solid fa-gifts"></i> Offers (<?= count($offers) ?>)</a>
        <a href="<?= e(url('logout.php')) ?>" style="color:#f87171;"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
      </nav>
    </aside>

    <section>
      <div class="kpi-grid">
        <div class="kpi-card">
          <div class="kpi-value" style="color:var(--accent-cyan);"><?= $openOrders ?></div>
          <div class="kpi-label">Active Orders</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-value" style="color:var(--accent-rose);"><?= count($products) ?></div>
          <div class="kpi-label">Store Products</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-value" style="color:var(--accent-amber);"><?= $openClaims ?></div>
          <div class="kpi-label">Open Claims</div>
        </div>
      </div>

      <?php if ($tab === 'products'): ?>
        <div class="card table-wrap">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
            <h3 style="margin:0;">All Products (Full Edit + Photo)</h3>
            <form method="get" style="display:flex;gap:8px;">
              <input type="hidden" name="tab" value="products">
              <input type="text" name="q" class="form-control" placeholder="Search title, seller, category..." value="<?= e($q) ?>" style="padding:6px 10px;font-size:.84rem;">
              <button type="submit" class="btn btn-outline btn-sm">Search</button>
            </form>
          </div>
          <table class="data-table">
            <thead><tr><th>Product</th><th>Seller</th><th>Price</th><th>Stock</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($products as $p): ?>
                <tr>
                  <td>
                    <div style="display:flex;align-items:center;gap:10px;">
                      <img src="<?= e(product_image_url($p['primary_image'])) ?>" alt="" style="width:42px;height:42px;border-radius:8px;object-fit:cover;">
                      <div><strong><?= e(mb_strimwidth($p['title'], 0, 32, '…')) ?></strong><div style="font-size:.75rem;color:var(--text-muted);"><?= e($p['category_name']) ?></div></div>
                    </div>
                  </td>
                  <td><a href="<?= e(url('seller_store.php?id=' . (int)$p['seller_id'])) ?>" style="color:var(--accent-cyan);"><?= e($p['store_name']) ?></a></td>
                  <td><?= money($p['price']) ?></td>
                  <td><?= (int)$p['stock'] ?></td>
                  <td><a href="<?= e(url('edit_product.php?id=' . (int)$p['id'])) ?>" class="btn btn-primary btn-sm">Edit</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

      <?php elseif ($tab === 'orders'): ?>
        <div class="card table-wrap">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
            <h3 style="margin:0;">Manage Orders &amp; Delivery Riders</h3>
            <form method="get" style="display:flex;gap:8px;">
              <input type="hidden" name="tab" value="orders">
              <input type="text" name="q" class="form-control" placeholder="Search order, track, customer..." value="<?= e($q) ?>" style="padding:6px 10px;font-size:.84rem;">
              <button type="submit" class="btn btn-outline btn-sm">Search</button>
            </form>
          </div>
          <table class="data-table">
            <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Rider &amp; Status</th></tr></thead>
            <tbody>
              <?php foreach ($orders as $o): ?>
                <tr>
                  <td>
                    <strong><?= e($o['order_number']) ?></strong>
                    <div style="font-size:.75rem;"><a href="<?= e(url('track.php?t=' . urlencode($o['tracking_number']))) ?>" style="color:var(--accent-cyan);"><?= e($o['tracking_number']) ?></a></div>
                  </td>
                  <td><?= e($o['recipient_name']) ?><div style="font-size:.75rem;color:var(--text-muted);"><?= e($o['city']) ?></div></td>
                  <td><strong><?= money($o['total_amount']) ?></strong></td>
                  <td>
                    <form method="post" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="update_order">
                      <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                      <select name="rider_id" class="form-control" style="width:155px;padding:6px 8px;font-size:.82rem;">
                        <option value="">-- No Rider --</option>
                        <?php foreach ($riders as $r): ?>
                          <option value="<?= (int)$r['id'] ?>" <?= (int)$o['rider_id'] === (int)$r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option>
                        <?php endforeach; ?>
                      </select>
                      <select name="status" class="form-control" style="width:150px;padding:6px 8px;font-size:.82rem;">
                        <?php foreach (['pending','confirmed','packed','picked_up','out_for_delivery','delivered','failed','cancelled'] as $st): ?>
                          <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= e(get_status_meta($st)['label']) ?></option>
                        <?php endforeach; ?>
                      </select>
                      <button type="submit" class="btn btn-primary btn-sm">Save</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

      <?php elseif ($tab === 'claims'): ?>
        <div class="card table-wrap">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
            <h3 style="margin:0;">Refunds &amp; Warranty Claims</h3>
            <form method="get" style="display:flex;gap:8px;">
              <input type="hidden" name="tab" value="claims">
              <input type="text" name="q" class="form-control" placeholder="Search claim, order, reason..." value="<?= e($q) ?>" style="padding:6px 10px;font-size:.84rem;">
              <button type="submit" class="btn btn-outline btn-sm">Search</button>
            </form>
          </div>
          <table class="data-table">
            <thead><tr><th>Claim</th><th>Reason</th><th>Status</th><th>Update</th></tr></thead>
            <tbody>
              <?php foreach ($claims as $cl): $cm = get_claim_status_meta($cl['status']); ?>
                <tr>
                  <td><strong><?= e($cl['claim_number']) ?></strong><div style="font-size:.75rem;color:var(--text-muted);"><?= e($cl['order_number']) ?> · <?= e($cl['customer_name']) ?></div></td>
                  <td><span class="pill pill-<?= $cl['type'] === 'refund' ? 'amber' : 'indigo' ?>"><?= strtoupper(e($cl['type'])) ?></span> <?= e($cl['reason']) ?></td>
                  <td><span class="pill pill-<?= e($cm['badge']) ?>"><?= e($cm['label']) ?></span></td>
                  <td>
                    <form method="post" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="update_claim">
                      <input type="hidden" name="claim_id" value="<?= (int)$cl['id'] ?>">
                      <select name="status" class="form-control" style="width:150px;padding:6px 8px;font-size:.8rem;">
                        <?php foreach (['submitted','under_review','approved','processing','completed','rejected'] as $st): ?>
                          <option value="<?= $st ?>" <?= $cl['status'] === $st ? 'selected' : '' ?>><?= e(get_claim_status_meta($st)['label']) ?></option>
                        <?php endforeach; ?>
                      </select>
                      <input type="text" name="note" class="form-control" placeholder="Note..." style="width:140px;padding:6px 8px;font-size:.8rem;">
                      <button type="submit" class="btn btn-primary btn-sm">Update</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

      <?php else: ?>
        <div class="card table-wrap">
          <h3 style="margin-top:0;">Live Offers (Quick Show/Hide)</h3>
          <table class="data-table">
            <thead><tr><th>Offer</th><th>Discount</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($offers as $of): ?>
                <tr>
                  <td><strong><?= e($of['title']) ?></strong></td>
                  <td><?= e($of['discount_text']) ?></td>
                  <td><span class="pill pill-<?= $of['is_active'] ? 'green' : 'slate' ?>"><?= $of['is_active'] ? 'Visible' : 'Hidden' ?></span></td>
                  <td>
                    <form method="post">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="toggle_offer">
                      <input type="hidden" name="offer_id" value="<?= (int)$of['id'] ?>">
                      <button type="submit" class="btn btn-outline btn-sm"><?= $of['is_active'] ? 'Hide' : 'Show' ?></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
