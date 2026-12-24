<?php
// Public Order Tracking Page (auto-refreshes every 15 seconds)
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Track Your Order - ' . APP_NAME;
require_once __DIR__ . '/includes/header.php';

$tracking = trim($_GET['t'] ?? '');
$order = null;
$logs = [];

if ($tracking !== '') {
    $pdo = db();
    $stmt = $pdo->prepare(
        "SELECT o.*, u.name AS rider_name, u.phone AS rider_phone, u.vehicle_info AS rider_vehicle
         FROM orders o
         LEFT JOIN users u ON u.id = o.rider_id
         WHERE o.tracking_number = ? OR o.order_number = ?
         LIMIT 1"
    );
    $stmt->execute([$tracking, $tracking]);
    $order = $stmt->fetch();

    if ($order) {
        $lStmt = $pdo->prepare(
            "SELECT l.*, u.name AS actor_name, u.role AS actor_role
             FROM order_tracking_logs l
             LEFT JOIN users u ON u.id = l.updated_by
             WHERE l.order_id = ?
             ORDER BY l.created_at DESC, l.id DESC"
        );
        $lStmt->execute([$order['id']]);
        $logs = $lStmt->fetchAll();
    }
}

$steps = [
    1 => ['label' => 'Order Placed',        'icon' => 'fa-receipt'],
    2 => ['label' => 'Confirmed & Packed',  'icon' => 'fa-box-open'],
    3 => ['label' => 'Picked Up by Rider',  'icon' => 'fa-motorcycle'],
    4 => ['label' => 'Out for Delivery',    'icon' => 'fa-route'],
    5 => ['label' => 'Delivered',           'icon' => 'fa-circle-check'],
];
?>

<main class="container" style="padding:36px 20px 60px;">
  <div class="card" style="max-width:900px;margin:0 auto;padding:30px;">
    <div style="text-align:center;margin-bottom:24px;">
      <span class="pill pill-cyan" style="margin-bottom:10px;"><span class="live-dot"></span> REAL-TIME TRACKING</span>
      <h1 style="margin:0 0 8px;">Track Your Shipment</h1>
      <p style="margin:0;color:var(--text-muted);">Enter your tracking number (try demo: <a href="?t=TRK-2026-NV101" style="color:var(--accent-cyan);font-weight:700;">TRK-2026-NV101</a>)</p>
    </div>

    <form method="get" style="display:flex;gap:10px;max-width:560px;margin:0 auto 28px;">
      <input type="text" name="t" class="form-control" placeholder="e.g. TRK-2026-NV101" value="<?= e($tracking) ?>" required>
      <button type="submit" class="btn btn-primary btn-ripple"><i class="fa-solid fa-magnifying-glass"></i> Track</button>
    </form>

    <?php if ($tracking !== '' && !$order): ?>
      <div class="alert alert-error" style="text-align:center;">
        No shipment found for <strong><?= e($tracking) ?></strong>. Please verify your tracking number.
      </div>
    <?php elseif ($order):
      $meta = get_status_meta($order['status']);
      $curStep = $meta['step'];
    ?>
      <div id="liveTrackContainer" data-tracking="<?= e($order['tracking_number']) ?>">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;padding:16px;background:var(--surface-2);border-radius:14px;border:1px solid var(--border);">
          <div>
            <div style="font-size:0.78rem;color:var(--text-muted);">TRACKING NUMBER</div>
            <strong style="font-size:1.25rem;color:var(--accent-cyan);"><?= e($order['tracking_number']) ?></strong>
          </div>
          <div>
            <div style="font-size:0.78rem;color:var(--text-muted);">CURRENT STATUS</div>
            <span class="pill pill-<?= e($meta['badge']) ?>" id="liveStatusPill" style="font-size:0.86rem;"><?= e($meta['label']) ?></span>
          </div>
          <div>
            <div style="font-size:0.78rem;color:var(--text-muted);">ORDER TOTAL</div>
            <strong><?= money($order['total_amount']) ?> (<?= strtoupper(e($order['payment_method'])) ?>)</strong>
          </div>
        </div>

        <div class="timeline-steps" id="liveTimelineSteps">
          <?php foreach ($steps as $num => $s):
            $cls = $curStep > $num ? 'done' : ($curStep === $num ? 'current' : '');
          ?>
            <div class="timeline-step <?= $cls ?>" data-step="<?= $num ?>">
              <div class="step-circle"><i class="fa-solid <?= $s['icon'] ?>"></i></div>
              <div style="font-weight:700;font-size:0.85rem;"><?= e($s['label']) ?></div>
            </div>
          <?php endforeach; ?>
        </div>

        <?php if (!empty($order['rider_name'])): ?>
          <div style="display:flex;align-items:center;gap:14px;padding:14px 18px;border-radius:14px;background:rgba(6,182,212,.08);border:1px solid var(--border-strong);margin-bottom:24px;flex-wrap:wrap;">
            <div class="cat-icon" style="width:46px;height:46px;"><i class="fa-solid fa-motorcycle"></i></div>
            <div style="flex:1;">
              <strong>Assigned Courier: <?= e($order['rider_name']) ?></strong>
              <div style="font-size:0.84rem;color:var(--text-muted);"><?= e($order['rider_vehicle'] ?: 'NovaMart Express Fleet') ?></div>
            </div>
            <?php if (!empty($order['rider_phone'])): ?>
              <a href="tel:<?= e($order['rider_phone']) ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-phone"></i> <?= e($order['rider_phone']) ?></a>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <h3 style="margin-bottom:14px;">Detailed Activity Log <span style="font-size:0.76rem;color:var(--text-subtle);font-weight:500;">(Auto-updates every 15s)</span></h3>
        <div class="timeline-logs" id="liveTimelineLogs">
          <?php foreach ($logs as $log): $lm = get_status_meta($log['status']); ?>
            <div class="log-entry">
              <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                <strong><?= e($lm['label']) ?> — <span style="color:var(--accent-cyan);"><?= e($log['location']) ?></span></strong>
                <span style="font-size:0.78rem;color:var(--text-subtle);"><?= date('M d, Y h:i A', strtotime($log['created_at'])) ?></span>
              </div>
              <p style="margin:4px 0 0;color:var(--text-muted);font-size:0.88rem;"><?= e($log['note']) ?></p>
              <?php if (!empty($log['actor_name'])): ?>
                <div style="font-size:0.74rem;color:var(--text-subtle);margin-top:4px;">Updated by <?= e($log['actor_name']) ?> (<?= ucfirst(e($log['actor_role'] ?? '')) ?>)</div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <script>
        (function () {
          const wrap = document.getElementById('liveTrackContainer');
          if (!wrap) return;
          const trk = wrap.dataset.tracking;
          setInterval(async () => {
            try {
              const res = await fetch(NM.api(`track.php?t=${encodeURIComponent(trk)}`));
              const data = await res.json();
              if (!data.ok) return;
              const pill = document.getElementById('liveStatusPill');
              if (pill) {
                pill.textContent = data.order.status_label;
                pill.className = `pill pill-${data.order.badge}`;
              }
              document.querySelectorAll('#liveTimelineSteps .timeline-step').forEach((el) => {
                const n = parseInt(el.dataset.step, 10);
                el.classList.remove('done', 'current');
                if (data.order.step > n) el.classList.add('done');
                else if (data.order.step === n) el.classList.add('current');
              });
              const logsEl = document.getElementById('liveTimelineLogs');
              if (logsEl && Array.isArray(data.logs)) {
                logsEl.innerHTML = data.logs.map((l) => `
                  <div class="log-entry">
                    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                      <strong>${NM.esc(l.status.replace(/_/g,' '))} — <span style="color:var(--accent-cyan);">${NM.esc(l.location)}</span></strong>
                      <span style="font-size:.78rem;color:var(--text-subtle);">${NM.esc(l.created_at)}</span>
                    </div>
                    <p style="margin:4px 0 0;color:var(--text-muted);font-size:.88rem;">${NM.esc(l.note)}</p>
                  </div>`).join('');
              }
            } catch (e) {}
          }, 15000);
        })();
      </script>
    <?php endif; ?>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
