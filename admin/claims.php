<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ensure_schema.php';
$admin = require_role('admin', 'admin/login.php');
$pdo = db();
ensure_extended_schema($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $cid = (int)($_POST['claim_id'] ?? 0);
    $status = trim((string)($_POST['status'] ?? ''));
    $note = trim((string)($_POST['note'] ?? ''));
    $allowed = ['submitted','under_review','approved','processing','completed','rejected'];

    if ($cid > 0 && in_array($status, $allowed, true)) {
        $chk = $pdo->prepare('SELECT * FROM after_sales_claims WHERE id = ? LIMIT 1');
        $chk->execute([$cid]);
        $claim = $chk->fetch();
        if ($claim) {
            $meta = get_claim_status_meta($status);
            $finalNote = $note !== '' ? $note : "Status updated to {$meta['label']} by Admin.";
            $pdo->prepare('UPDATE after_sales_claims SET status = ?, resolution_note = ? WHERE id = ?')
                ->execute([$status, $finalNote, $cid]);
            $pdo->prepare('INSERT INTO claim_tracking_logs (claim_id, status, note, updated_by) VALUES (?, ?, ?, ?)')
                ->execute([$cid, $status, $finalNote, (int)$admin['id']]);
            add_notification((int)$claim['user_id'], ucfirst($claim['type']) . ' Claim ' . $meta['label'], "{$claim['claim_number']}: {$finalNote}", $status === 'completed' ? 'success' : ($status === 'rejected' ? 'warning' : 'info'), 'customer/claims.php?c=' . $claim['claim_number']);
            flash('success', "Claim {$claim['claim_number']} updated to {$meta['label']}.");
        }
    }
    redirect('admin/claims.php');
}

$claims = $pdo->query(
    'SELECT c.*, o.order_number, o.tracking_number, u.name AS customer_name
     FROM after_sales_claims c
     JOIN orders o ON o.id = c.order_id
     JOIN users u ON u.id = c.user_id
     ORDER BY c.id DESC'
)->fetchAll();

$pageTitle = 'Refunds & Warranty Claims — Admin';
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
        <a href="claims.php" class="active"><i class="fa-solid fa-rotate-left"></i> Refunds &amp; Claims</a>
        <a href="users.php"><i class="fa-solid fa-users"></i> Users &amp; Sellers</a>
        <a href="riders.php"><i class="fa-solid fa-motorcycle"></i> Delivery Riders</a>
        <a href="coupons.php"><i class="fa-solid fa-ticket"></i> Coupons</a>
        <a href="payments.php"><i class="fa-solid fa-money-check-dollar"></i> Payments &amp; Slips</a>
      </nav>
    </aside>

    <section class="card table-wrap">
      <h2 style="margin-top:0;">Refunds &amp; Warranty Claims (<?= count($claims) ?>)</h2>
      <?php if (empty($claims)): ?>
        <p style="color:var(--text-muted);">No claims submitted yet.</p>
      <?php else: ?>
        <table class="data-table">
          <thead><tr><th>Claim / Order</th><th>Type &amp; Reason</th><th>Status</th><th>Update Timeline</th></tr></thead>
          <tbody>
            <?php foreach ($claims as $cl): $cm = get_claim_status_meta($cl['status']); ?>
              <tr>
                <td>
                  <strong><?= e($cl['claim_number']) ?></strong>
                  <div style="font-size:.76rem;color:var(--text-muted);"><?= e($cl['order_number']) ?> · <?= e($cl['customer_name']) ?></div>
                </td>
                <td>
                  <span class="pill pill-<?= $cl['type'] === 'refund' ? 'amber' : 'indigo' ?>"><?= strtoupper(e($cl['type'])) ?></span>
                  <div style="font-weight:600;margin-top:4px;"><?= e($cl['reason']) ?></div>
                  <div style="font-size:.78rem;color:var(--text-muted);"><?= e(mb_strimwidth($cl['description'], 0, 70, '…')) ?></div>
                  <?php if (!empty($cl['evidence_image'])): ?>
                    <a href="<?= e(url('assets/uploads/' . $cl['evidence_image'])) ?>" target="_blank" style="font-size:.76rem;color:var(--accent-cyan);">View Evidence</a>
                  <?php endif; ?>
                </td>
                <td><span class="pill pill-<?= e($cm['badge']) ?>"><?= e($cm['label']) ?></span></td>
                <td>
                  <form method="post" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="claim_id" value="<?= (int)$cl['id'] ?>">
                    <select name="status" class="form-control" style="width:160px;padding:6px 8px;font-size:.8rem;">
                      <?php foreach (['submitted','under_review','approved','processing','completed','rejected'] as $st): ?>
                        <option value="<?= $st ?>" <?= $cl['status'] === $st ? 'selected' : '' ?>><?= e(get_claim_status_meta($st)['label']) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <input type="text" name="note" class="form-control" placeholder="Timeline note..." style="width:170px;padding:6px 8px;font-size:.8rem;">
                    <button type="submit" class="btn btn-primary btn-sm">Update</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
