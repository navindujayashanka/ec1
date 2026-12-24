<?php
// Admin Promotional & Seasonal Offers Manager

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ensure_schema.php';
require_role('admin', 'admin/login.php');
$pdo = db();
ensure_extended_schema($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'create' || $act === 'update') {
        $title    = trim((string)($_POST['title'] ?? ''));
        $badge    = trim((string)($_POST['badge'] ?? 'SPECIAL OFFER'));
        $subtitle = trim((string)($_POST['subtitle'] ?? ''));
        $coupon   = strtoupper(trim((string)($_POST['coupon_code'] ?? '')));
        $discount = trim((string)($_POST['discount_text'] ?? 'UP TO 50% OFF'));
        $grad     = trim((string)($_POST['theme_gradient'] ?? 'linear-gradient(135deg, #ec4899 0%, #f59e0b 100%)'));
        $icon     = trim((string)($_POST['icon'] ?? 'fa-gift'));
        $link     = trim((string)($_POST['link_url'] ?? 'category.php?flash=1'));

        if ($title !== '') {
            if ($act === 'create') {
                $pdo->prepare('INSERT INTO offers (title, badge, subtitle, coupon_code, discount_text, theme_gradient, icon, link_url, is_active, is_demo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 0)')
                    ->execute([$title, $badge, $subtitle, $coupon ?: null, $discount, $grad, $icon, $link]);
                flash('success', "Offer \"{$title}\" added!");
            } else {
                $oid = (int)($_POST['offer_id'] ?? 0);
                $pdo->prepare('UPDATE offers SET title=?, badge=?, subtitle=?, coupon_code=?, discount_text=?, theme_gradient=?, icon=?, link_url=? WHERE id=?')
                    ->execute([$title, $badge, $subtitle, $coupon ?: null, $discount, $grad, $icon, $link, $oid]);
                flash('success', "Offer \"{$title}\" updated!");
            }
        }
    } elseif ($act === 'toggle') {
        $pdo->prepare('UPDATE offers SET is_active = 1 - is_active WHERE id = ?')->execute([(int)$_POST['offer_id']]);
        flash('info', 'Offer visibility toggled.');
    } elseif ($act === 'delete') {
        $pdo->prepare('DELETE FROM offers WHERE id = ?')->execute([(int)$_POST['offer_id']]);
        flash('info', 'Offer removed.');
    }
    redirect('admin/offers.php');
}

$editOffer = null;
if (!empty($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM offers WHERE id = ? LIMIT 1');
    $st->execute([(int)$_GET['edit']]);
    $editOffer = $st->fetch() ?: null;
}

$offers = $pdo->query('SELECT * FROM offers ORDER BY id DESC')->fetchAll();
$pageTitle = 'Promotional Offers — Admin';
require_once __DIR__ . '/../includes/header.php';
?>
<main class="container">
  <div class="dash-layout">
    <aside class="dash-sidebar">
      <nav class="dash-nav">
        <a href="dashboard.php"><i class="fa-solid fa-gauge-high"></i> Command Center</a>
        <a href="orders.php"><i class="fa-solid fa-truck-ramp-box"></i> Orders &amp; Riders</a>
        <a href="products.php"><i class="fa-solid fa-boxes-stacked"></i> Products &amp; Flash</a>
        <a href="offers.php" class="active"><i class="fa-solid fa-gifts"></i> Offers &amp; Banners</a>
        <a href="claims.php"><i class="fa-solid fa-rotate-left"></i> Refunds &amp; Claims</a>
        <a href="users.php"><i class="fa-solid fa-users"></i> Users &amp; Sellers</a>
        <a href="riders.php"><i class="fa-solid fa-motorcycle"></i> Delivery Riders</a>
        <a href="coupons.php"><i class="fa-solid fa-ticket"></i> Coupons</a>
        <a href="payments.php"><i class="fa-solid fa-money-check-dollar"></i> Payments &amp; Slips</a>
      </nav>
    </aside>

    <section style="display:flex;flex-direction:column;gap:20px;">
      <div class="card">
        <h3 style="margin-top:0;"><i class="fa-solid fa-gifts" style="color:var(--accent-rose);"></i> <?= $editOffer ? 'Edit Promotional Offer' : 'Create New Offer (Christmas, Seasonal, Flash)' ?></h3>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="<?= $editOffer ? 'update' : 'create' ?>">
          <?php if ($editOffer): ?><input type="hidden" name="offer_id" value="<?= (int)$editOffer['id'] ?>"><?php endif; ?>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Offer Title</label><input type="text" name="title" class="form-control" value="<?= e($editOffer['title'] ?? '') ?>" placeholder="🎄 Christmas Mega Sale" required></div>
            <div class="form-group"><label class="form-label">Badge Label</label><input type="text" name="badge" class="form-control" value="<?= e($editOffer['badge'] ?? 'HOLIDAY SPECIAL') ?>"></div>
          </div>
          <div class="form-group"><label class="form-label">Subtitle</label><input type="text" name="subtitle" class="form-control" value="<?= e($editOffer['subtitle'] ?? '') ?>" placeholder="Save up to 55% on gifts & electronics!" required></div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Discount Text</label><input type="text" name="discount_text" class="form-control" value="<?= e($editOffer['discount_text'] ?? 'UP TO 50% OFF') ?>"></div>
            <div class="form-group"><label class="form-label">Coupon Code (optional)</label><input type="text" name="coupon_code" class="form-control" value="<?= e($editOffer['coupon_code'] ?? '') ?>" placeholder="NOVA10"></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">FontAwesome Icon</label><input type="text" name="icon" class="form-control" value="<?= e($editOffer['icon'] ?? 'fa-gift') ?>"></div>
            <div class="form-group"><label class="form-label">Link URL</label><input type="text" name="link_url" class="form-control" value="<?= e($editOffer['link_url'] ?? 'category.php?flash=1') ?>"></div>
          </div>
          <div class="form-group">
            <label class="form-label">Card Theme Gradient</label>
            <select name="theme_gradient" class="form-control">
              <?php
              $presets = [
                  'linear-gradient(135deg, #b91c1c 0%, #065f46 100%)' => '🎄 Christmas Red & Emerald',
                  'linear-gradient(135deg, #06b6d4 0%, #6366f1 100%)' => '💎 Electric Cyan & Indigo',
                  'linear-gradient(135deg, #ec4899 0%, #f59e0b 100%)' => '🔥 Hot Rose & Amber',
                  'linear-gradient(135deg, #4f46e5 0%, #ec4899 100%)' => '🎮 Gamer Violet & Pink',
              ];
              $curGrad = $editOffer['theme_gradient'] ?? '';
              foreach ($presets as $val => $label):
              ?>
                <option value="<?= e($val) ?>" <?= $curGrad === $val ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary"><?= $editOffer ? 'Save Changes' : 'Publish Offer' ?></button>
            <?php if ($editOffer): ?><a href="offers.php" class="btn btn-outline">Cancel</a><?php endif; ?>
          </div>
        </form>
      </div>

      <div class="card table-wrap">
        <h3 style="margin-top:0;">Active &amp; Saved Offers (<?= count($offers) ?>)</h3>
        <table class="data-table">
          <thead><tr><th>Offer</th><th>Discount</th><th>Coupon</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach ($offers as $of): ?>
              <tr>
                <td>
                  <strong><?= e($of['title']) ?></strong>
                  <div style="font-size:.76rem;color:var(--text-muted);"><?= e($of['subtitle']) ?></div>
                </td>
                <td><span class="pill pill-amber"><?= e($of['discount_text']) ?></span></td>
                <td><?= $of['coupon_code'] ? '<code>' . e($of['coupon_code']) . '</code>' : '—' ?></td>
                <td><span class="pill pill-<?= $of['is_active'] ? 'green' : 'slate' ?>"><?= $of['is_active'] ? 'Active' : 'Hidden' ?></span></td>
                <td style="display:flex;gap:6px;">
                  <a href="?edit=<?= (int)$of['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                  <form method="post" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="offer_id" value="<?= (int)$of['id'] ?>">
                    <button type="submit" class="btn btn-outline btn-sm"><?= $of['is_active'] ? 'Hide' : 'Show' ?></button>
                  </form>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Delete this offer?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="offer_id" value="<?= (int)$of['id'] ?>">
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
