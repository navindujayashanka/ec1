<?php
// Mobile-Friendly Delivery Rider Dashboard

require_once __DIR__ . '/../includes/auth.php';
$rider = require_role('rider', 'rider/login.php');
$pdo = db();

$stmt = $pdo->prepare('SELECT * FROM orders WHERE rider_id = ? ORDER BY FIELD(status, "out_for_delivery","picked_up","confirmed","packed","pending","delivered","failed"), id DESC');
$stmt->execute([$rider['id']]);
$deliveries = $stmt->fetchAll();

$activeCount = count(array_filter($deliveries, fn($d) => in_array($d['status'], ['pending', 'confirmed', 'packed', 'picked_up', 'out_for_delivery'], true)));
$deliveredCount = count(array_filter($deliveries, fn($d) => $d['status'] === 'delivered'));
$codCollected = array_sum(array_map(fn($d) => ($d['payment_method'] === 'cod' && $d['cod_collected']) ? (float)$d['total_amount'] : 0, $deliveries));

$pageTitle = 'Rider Dashboard — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container" style="padding:26px 20px 60px;">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
    <div>
      <span class="pill pill-cyan"><i class="fa-solid fa-motorcycle"></i> COURIER MODE</span>
      <h1 style="margin:6px 0 0;"><?= e($rider['name']) ?></h1>
    </div>
    <a href="<?= e(url('logout.php')) ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
  </div>

  <div class="kpi-grid">
    <div class="kpi-card">
      <div class="kpi-icon" style="background:rgba(6,182,212,.16);color:#22d3ee;"><i class="fa-solid fa-route"></i></div>
      <div class="kpi-value" data-count-to="<?= $activeCount ?>">0</div>
      <div class="kpi-label">Active Assigned Deliveries</div>
    </div>
    <div class="kpi-card">
      <div class="kpi-icon" style="background:rgba(16,185,129,.16);color:#34d399;"><i class="fa-solid fa-circle-check"></i></div>
      <div class="kpi-value" data-count-to="<?= $deliveredCount ?>">0</div>
      <div class="kpi-label">Completed Deliveries</div>
    </div>
    <div class="kpi-card">
      <div class="kpi-icon" style="background:rgba(245,158,11,.16);color:#fbbf24;"><i class="fa-solid fa-money-bill-wave"></i></div>
      <div class="kpi-value" data-prefix="Rs. " data-count-to="<?= (int)$codCollected ?>">0</div>
      <div class="kpi-label">COD Cash Collected</div>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:18px;">
    <?php if (empty($deliveries)): ?>
      <div class="card">No deliveries assigned yet. Admin will assign orders shortly.</div>
    <?php endif; ?>
    <?php foreach ($deliveries as $d): $sm = get_status_meta($d['status']); ?>
      <div class="card" id="orderCard-<?= (int)$d['id'] ?>">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
          <strong style="color:var(--accent-cyan);"><?= e($d['tracking_number']) ?></strong>
          <span class="pill pill-<?= e($sm['badge']) ?>" id="statusBadge-<?= (int)$d['id'] ?>"><?= e($sm['label']) ?></span>
        </div>
        <h3 style="margin:0 0 6px;"><?= e($d['recipient_name']) ?></h3>
        <p style="margin:0 0 8px;color:var(--text-muted);font-size:.88rem;">
          <i class="fa-solid fa-location-dot" style="color:var(--accent-rose);"></i> <?= e($d['shipping_address']) ?>, <?= e($d['city']) ?>
        </p>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;font-size:.86rem;">
          <a href="tel:<?= e($d['phone']) ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-phone"></i> <?= e($d['phone']) ?></a>
          <strong><?= strtoupper(e($d['payment_method'])) ?>: <?= money($d['total_amount']) ?></strong>
        </div>

        <input type="text" class="form-control" id="loc-<?= (int)$d['id'] ?>" placeholder="Hub / location (e.g. Gulberg Zone)" style="margin-bottom:8px;padding:8px 12px;font-size:.84rem;">
        <input type="text" class="form-control" id="note-<?= (int)$d['id'] ?>" placeholder="Optional delivery note..." style="margin-bottom:10px;padding:8px 12px;font-size:.84rem;">

        <?php if ($d['payment_method'] === 'cod' && !$d['cod_collected']): ?>
          <label style="display:flex;align-items:center;gap:8px;font-size:.82rem;margin-bottom:10px;color:#fbbf24;cursor:pointer;">
            <input type="checkbox" id="cod-<?= (int)$d['id'] ?>" value="1"> Mark COD Cash Collected (<?= money($d['total_amount']) ?>)
          </label>
        <?php endif; ?>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
          <button type="button" class="btn btn-outline btn-sm" onclick="updateDelivery(<?= (int)$d['id'] ?>,'picked_up')">Picked Up</button>
          <button type="button" class="btn btn-primary btn-sm" onclick="updateDelivery(<?= (int)$d['id'] ?>,'out_for_delivery')">Out for Delivery</button>
          <button type="button" class="btn btn-success btn-sm" onclick="updateDelivery(<?= (int)$d['id'] ?>,'delivered')">Delivered ✓</button>
          <button type="button" class="btn btn-danger btn-sm" onclick="updateDelivery(<?= (int)$d['id'] ?>,'failed')">Failed</button>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</main>

<script>
  async function updateDelivery(orderId, status) {
    const fd = new FormData();
    fd.append('order_id', orderId);
    fd.append('status', status);
    fd.append('location', document.getElementById('loc-' + orderId)?.value || 'Delivery Zone');
    fd.append('note', document.getElementById('note-' + orderId)?.value || '');
    fd.append('cod_collected', document.getElementById('cod-' + orderId)?.checked ? '1' : '0');
    fd.append('csrf_token', NM.csrf);

    const res = await fetch(NM.api('rider_update.php'), { method: 'POST', body: fd });
    const data = await res.json();
    if (data.ok) {
      const b = document.getElementById('statusBadge-' + orderId);
      if (b) {
        b.textContent = data.label;
        b.className = `pill pill-${data.badge}`;
      }
      showToast(data.message, 'success');
    } else {
      showToast(data.error || 'Update failed', 'error');
    }
  }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
