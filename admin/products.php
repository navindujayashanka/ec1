<?php
// Admin Products & Flash Sale Toggle

require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'admin/login.php');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $pid = (int)($_POST['product_id'] ?? 0);
    $act = $_POST['action'] ?? '';
    if ($act === 'toggle_flash') {
        $pdo->prepare('UPDATE products SET is_flash_sale = 1 - is_flash_sale WHERE id = ?')->execute([$pid]);
        flash('success', 'Flash deal status updated.');
    } elseif ($act === 'delete') {
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$pid]);
        flash('info', 'Product removed.');
    }
    redirect('admin/products.php');
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $like = '%' . $q . '%';
    $st = $pdo->prepare(
        "SELECT p.*, c.name AS category_name, u.store_name,
                (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS primary_image
         FROM products p JOIN categories c ON c.id = p.category_id JOIN users u ON u.id = p.seller_id
         WHERE p.title LIKE ? OR p.brand LIKE ? OR c.name LIKE ? OR u.store_name LIKE ?
         ORDER BY p.id DESC"
    );
    $st->execute([$like, $like, $like, $like]);
    $products = $st->fetchAll();
} else {
    $products = $pdo->query(
        "SELECT p.*, c.name AS category_name, u.store_name,
                (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS primary_image
         FROM products p JOIN categories c ON c.id = p.category_id JOIN users u ON u.id = p.seller_id
         ORDER BY p.id DESC"
    )->fetchAll();
}

$pageTitle = 'Products & Flash Sales - Admin';
require_once __DIR__ . '/../includes/header.php';
?>
<main class="container">
  <div class="dash-layout">
    <aside class="dash-sidebar">
      <nav class="dash-nav">
        <a href="dashboard.php"><i class="fa-solid fa-gauge-high"></i> Command Center</a>
        <a href="orders.php"><i class="fa-solid fa-truck-ramp-box"></i> Orders &amp; Riders</a>
        <a href="products.php" class="active"><i class="fa-solid fa-boxes-stacked"></i> Products &amp; Flash</a>
        <a href="offers.php"><i class="fa-solid fa-gifts"></i> Offers &amp; Banners</a>
        <a href="claims.php"><i class="fa-solid fa-rotate-left"></i> Refunds &amp; Claims</a>
        <a href="locations.php"><i class="fa-solid fa-map-location-dot"></i> SL Addresses</a>
        <a href="users.php"><i class="fa-solid fa-users"></i> Users &amp; Sellers</a>
        <a href="riders.php"><i class="fa-solid fa-motorcycle"></i> Delivery Riders</a>
        <a href="coupons.php"><i class="fa-solid fa-ticket"></i> Coupons</a>
        <a href="payments.php"><i class="fa-solid fa-money-check-dollar"></i> Payments &amp; Slips</a>
      </nav>
    </aside>
    <section class="card table-wrap">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
        <h2 style="margin:0;">All Products (<?= count($products) ?>)</h2>
        <form method="get" style="display:flex;gap:8px;">
          <input type="text" name="q" class="form-control" placeholder="Search title, seller, category..." value="<?= e($q) ?>" style="padding:7px 12px;font-size:.84rem;min-width:210px;">
          <button type="submit" class="btn btn-outline btn-sm">Search</button>
        </form>
      </div>
      <table class="data-table">
        <thead><tr><th>Product</th><th>Seller</th><th>Price</th><th>Stock</th><th>Flash Sale</th><th>Action</th></tr></thead>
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
              <td>
                <form method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle_flash">
                  <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                  <button type="submit" class="btn btn-sm <?= $p['is_flash_sale'] ? 'btn-deal' : 'btn-outline' ?>">
                    <?= $p['is_flash_sale'] ? 'Active' : 'Enable' ?>
                  </button>
                </form>
              </td>
              <td style="display:flex;gap:6px;">
                <a href="<?= e(url('edit_product.php?id=' . (int)$p['id'])) ?>" class="btn btn-outline btn-sm">Edit</a>
                <form method="post" onsubmit="return confirm('Remove this product?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
