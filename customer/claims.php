<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ensure_schema.php';
$user = require_role(['customer', 'admin', 'seller', 'rider'], 'customer/login.php');
$pdo = db();
ensure_extended_schema($pdo);

$preType = ($_GET['type'] ?? '') === 'warranty' ? 'warranty' : 'refund';
$preOrder = (int)($_GET['order_id'] ?? 0);

// Handle Claim Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $type = ($_POST['type'] ?? 'refund') === 'warranty' ? 'warranty' : 'refund';
    $reason = trim((string)($_POST['reason'] ?? ''));
    $desc = trim((string)($_POST['description'] ?? ''));

    $oStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
    $oStmt->execute([$orderId, $user['id']]);
    $ord = $oStmt->fetch();

    if ($ord && $reason !== '' && $desc !== '') {
        $evidence = handle_image_upload($_FILES['evidence_image'] ?? [], 'deliveries');
        $prefix = $type === 'warranty' ? 'W' : 'R';
        $claimNo = 'CLM-' . date('Y') . '-' . $prefix . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $refAmt = $type === 'refund' ? (float)$ord['total_amount'] : 0.0;

        $pdo->prepare(
            'INSERT INTO after_sales_claims (claim_number, order_id, user_id, type, reason, description, refund_amount, evidence_image, status, resolution_note)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, "submitted", "Claim received and queued for review.")'
        )->execute([$claimNo, $orderId, $user['id'], $type, $reason, $desc, $refAmt, $evidence]);
        $cid = (int)$pdo->lastInsertId();

        $pdo->prepare('INSERT INTO claim_tracking_logs (claim_id, status, note, updated_by) VALUES (?, "submitted", ?, ?)')
            ->execute([$cid, ucfirst($type) . " claim {$claimNo} submitted by customer.", (int)$user['id']]);

        add_notification((int)$user['id'], ucfirst($type) . ' Claim Submitted', "Tracking ID: {$claimNo} for order {$ord['order_number']}.", 'info', "customer/claims.php?c={$claimNo}");
        flash('success', ucfirst($type) . " claim {$claimNo} submitted! Track its live progress below.");
        redirect('customer/claims.php?c=' . urlencode($claimNo));
    } else {
        flash('error', 'Please select a valid order and fill out reason & details.');
    }
}

$myOrdersStmt = $pdo->prepare('SELECT id, order_number, tracking_number, total_amount, status FROM orders WHERE user_id = ? ORDER BY id DESC');
$myOrdersStmt->execute([$user['id']]);
$myOrders = $myOrdersStmt->fetchAll();

$claimsStmt = $pdo->prepare(
    'SELECT c.*, o.order_number, o.tracking_number
     FROM after_sales_claims c JOIN orders o ON o.id = c.order_id
     WHERE c.user_id = ? ORDER BY c.id DESC'
);
$claimsStmt->execute([$user['id']]);
$claims = $claimsStmt->fetchAll();

$selectedClaim = null;
$claimLogs = [];
if (!empty($_GET['c'])) {
    foreach ($claims as $cl) {
        if ($cl['claim_number'] === $_GET['c']) {
            $selectedClaim = $cl;
            break;
        }
    }
} elseif (!empty($claims)) {
    $selectedClaim = $claims[0];
}

if ($selectedClaim) {
    $lStmt = $pdo->prepare('SELECT l.*, u.name AS actor_name FROM claim_tracking_logs l LEFT JOIN users u ON u.id = l.updated_by WHERE l.claim_id = ? ORDER BY l.created_at DESC, l.id DESC');
    $lStmt->execute([$selectedClaim['id']]);
    $claimLogs = $lStmt->fetchAll();
}

$steps = [
    1 => ['label' => 'Submitted',       'icon' => 'fa-paper-plane'],
    2 => ['label' => 'Under Review',    'icon' => 'fa-magnifying-glass'],
    3 => ['label' => 'Approved',        'icon' => 'fa-thumbs-up'],
    4 => ['label' => 'Processing',      'icon' => 'fa-gears'],
    5 => ['label' => 'Completed',       'icon' => 'fa-circle-check'],
];

$pageTitle = 'Refunds & Warranty Claims — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container" style="padding:30px 20px 60px;">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <h1 class="section-title" style="margin:0;"><i class="fa-solid fa-shield-heart" style="color:var(--accent-cyan);"></i> Refunds &amp; Warranty Claims</h1>
    <a href="<?= e(url('customer/dashboard.php')) ?>" class="btn btn-outline btn-sm">Back to Account</a>
  </div>

  <?php if ($selectedClaim):
    $cm = get_claim_status_meta($selectedClaim['status']);
    $curStep = $cm['step'];
  ?>
    <div class="card anim-fade-up" style="margin-bottom:24px;">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:10px;">
        <div>
          <span class="pill pill-<?= $selectedClaim['type'] === 'refund' ? 'amber' : 'indigo' ?>"><?= strtoupper(e($selectedClaim['type'])) ?></span>
          <strong style="font-size:1.25rem;margin-left:8px;color:var(--accent-cyan);"><?= e($selectedClaim['claim_number']) ?></strong>
          <div style="font-size:.84rem;color:var(--text-muted);margin-top:4px;">Order: <?= e($selectedClaim['order_number']) ?> · Reason: <?= e($selectedClaim['reason']) ?></div>
        </div>
        <span class="pill pill-<?= e($cm['badge']) ?>" style="font-size:.88rem;"><?= e($cm['label']) ?></span>
      </div>

      <div class="timeline-steps">
        <?php foreach ($steps as $n => $s):
          $cls = $curStep > $n ? 'done' : ($curStep === $n ? 'current' : '');
        ?>
          <div class="timeline-step <?= $cls ?>">
            <div class="step-circle"><i class="fa-solid <?= $s['icon'] ?>"></i></div>
            <div style="font-weight:700;font-size:.84rem;"><?= e($s['label']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>

      <h4 style="margin-bottom:12px;">Claim Timeline History</h4>
      <div class="timeline-logs">
        <?php foreach ($claimLogs as $log): $lm = get_claim_status_meta($log['status']); ?>
          <div class="log-entry">
            <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;">
              <strong><?= e($lm['label']) ?></strong>
              <span style="font-size:.76rem;color:var(--text-subtle);"><?= date('M d, Y h:i A', strtotime($log['created_at'])) ?></span>
            </div>
            <p style="margin:4px 0 0;color:var(--text-muted);font-size:.86rem;"><?= e($log['note']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:22px;align-items:start;">
    <div class="card">
      <h3 style="margin-top:0;">Submit New Request</h3>
      <?php if (empty($myOrders)): ?>
        <p style="color:var(--text-muted);">You don't have any orders yet to claim against.</p>
      <?php else: ?>
        <form method="post" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Request Type</label>
              <select name="type" class="form-control">
                <option value="refund" <?= $preType === 'refund' ? 'selected' : '' ?>>💸 Refund Request</option>
                <option value="warranty" <?= $preType === 'warranty' ? 'selected' : '' ?>>🛡️ Warranty Claim</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Select Order</label>
              <select name="order_id" class="form-control" required>
                <?php foreach ($myOrders as $mo): ?>
                  <option value="<?= (int)$mo['id'] ?>" <?= $preOrder === (int)$mo['id'] ? 'selected' : '' ?>>
                    <?= e($mo['order_number']) ?> (<?= money($mo['total_amount']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Reason</label>
            <input type="text" name="reason" class="form-control" placeholder="e.g. Delayed delivery, damaged item, warranty defect" required>
          </div>
          <div class="form-group">
            <label class="form-label">Detailed Description</label>
            <textarea name="description" class="form-control" rows="3" placeholder="Explain the issue clearly..." required></textarea>
          </div>
          <div class="form-group">
            <label class="form-label">Photo Evidence (optional)</label>
            <input type="file" name="evidence_image" accept="image/*" class="form-control">
          </div>
          <button type="submit" class="btn btn-primary btn-block btn-ripple">Submit Request</button>
        </form>
      <?php endif; ?>
    </div>

    <div class="card">
      <h3 style="margin-top:0;">All My Claims (<?= count($claims) ?>)</h3>
      <?php if (empty($claims)): ?>
        <p style="color:var(--text-muted);">No claims filed yet.</p>
      <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:10px;">
          <?php foreach ($claims as $cl): $cm = get_claim_status_meta($cl['status']); ?>
            <a href="?c=<?= urlencode($cl['claim_number']) ?>" class="cart-mini-item" style="flex-direction:column;gap:4px;">
              <div style="display:flex;justify-content:space-between;align-items:center;">
                <strong style="color:var(--accent-cyan);"><?= e($cl['claim_number']) ?></strong>
                <span class="pill pill-<?= e($cm['badge']) ?>"><?= e($cm['label']) ?></span>
              </div>
              <div style="font-size:.84rem;"><?= strtoupper(e($cl['type'])) ?> · <?= e($cl['reason']) ?></div>
              <div style="font-size:.76rem;color:var(--text-subtle);">Order <?= e($cl['order_number']) ?></div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
