<?php
// Seller Product Management (Add / Edit Stock / Delete + Image Upload)

require_once __DIR__ . '/../includes/auth.php';
$seller = require_role('seller', 'seller/login.php');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'create') {
        $title = trim($_POST['title'] ?? '');
        $catId = (int)($_POST['category_id'] ?? 1);
        $price = max(1, (float)($_POST['price'] ?? 0));
        $cmp   = $_POST['compare_price'] !== '' ? (float)$_POST['compare_price'] : null;
        $stock = max(0, (int)($_POST['stock'] ?? 0));
        $brand = trim($_POST['brand'] ?? '');
        $tags  = trim($_POST['tags'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $flash = !empty($_POST['is_flash_sale']) ? 1 : 0;
        $slug  = slugify($title) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);

        if ($title !== '' && $desc !== '') {
            $ins = $pdo->prepare(
                'INSERT INTO products (seller_id, category_id, title, slug, brand, tags, description, price, compare_price, stock, is_flash_sale, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "active")'
            );
            $ins->execute([$seller['id'], $catId, $title, $slug, $brand, $tags, $desc, $price, $cmp, $stock, $flash]);
            $pid = (int)$pdo->lastInsertId();

            $uploaded = handle_image_upload($_FILES['product_image'] ?? [], 'products');
            $imgUrl = trim($_POST['image_url'] ?? '');
            $finalImg = $uploaded ?: ($imgUrl !== '' ? $imgUrl : 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=800&q=80');
            $pdo->prepare('INSERT INTO product_images (product_id, image_path, is_primary) VALUES (?, ?, 1)')->execute([$pid, $finalImg]);

            flash('success', 'Product published to NovaMart!');
            redirect('seller/products.php');
        }
    } elseif ($act === 'stock') {
        $pdo->prepare('UPDATE products SET stock = ?, price = ? WHERE id = ? AND seller_id = ?')
            ->execute([max(0, (int)$_POST['stock']), max(1, (float)$_POST['price']), (int)$_POST['product_id'], $seller['id']]);
        flash('success', 'Product updated.');
        redirect('seller/products.php');
    } elseif ($act === 'delete') {
        $pdo->prepare('DELETE FROM products WHERE id = ? AND seller_id = ?')->execute([(int)$_POST['product_id'], $seller['id']]);
        flash('info', 'Product deleted.');
        redirect('seller/products.php');
    }
}

$q = trim($_GET['q'] ?? '');
$categories = $pdo->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();
if ($q !== '') {
    $like = '%' . $q . '%';
    $pStmt = $pdo->prepare(
        "SELECT p.*, c.name AS category_name,
                (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS primary_image
         FROM products p JOIN categories c ON c.id = p.category_id
         WHERE p.seller_id = ? AND (p.title LIKE ? OR p.brand LIKE ? OR c.name LIKE ?)
         ORDER BY p.id DESC"
    );
    $pStmt->execute([$seller['id'], $like, $like, $like]);
} else {
    $pStmt = $pdo->prepare(
        "SELECT p.*, c.name AS category_name,
                (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS primary_image
         FROM products p JOIN categories c ON c.id = p.category_id
         WHERE p.seller_id = ? ORDER BY p.id DESC"
    );
    $pStmt->execute([$seller['id']]);
}
$products = $pStmt->fetchAll();

$pageTitle = 'My Products — Seller Center';
require_once __DIR__ . '/../includes/header.php';
?>
<main class="container">
  <div class="dash-layout">
    <aside class="dash-sidebar">
      <nav class="dash-nav">
        <a href="dashboard.php"><i class="fa-solid fa-chart-line"></i> Overview</a>
        <a href="products.php" class="active"><i class="fa-solid fa-boxes-stacked"></i> My Products</a>
        <a href="orders.php"><i class="fa-solid fa-receipt"></i> Incoming Orders</a>
        <a href="<?= e(url('logout.php')) ?>" style="color:#f87171;"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
      </nav>
    </aside>

    <section style="display:flex;flex-direction:column;gap:20px;">
      <div class="card">
        <h3 style="margin-top:0;"><i class="fa-solid fa-plus-circle" style="color:var(--accent-cyan);"></i> Add New Product</h3>
        <form method="post" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="create">
          <div class="form-row">
            <div class="form-group"><label class="form-label">Product Title</label><input type="text" name="title" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Category</label>
              <select name="category_id" class="form-control">
                <?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Price (Rs.)</label><input type="number" name="price" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Compare Price (optional)</label><input type="number" name="compare_price" class="form-control"></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Stock</label><input type="number" name="stock" class="form-control" value="10" required></div>
            <div class="form-group"><label class="form-label">Brand</label><input type="text" name="brand" class="form-control"></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Upload Image</label><input type="file" name="product_image" accept="image/*" class="form-control"></div>
            <div class="form-group"><label class="form-label">Or Image URL</label><input type="url" name="image_url" class="form-control" placeholder="https://..."></div>
          </div>
          <div class="form-group"><label class="form-label">Tags (comma separated)</label><input type="text" name="tags" class="form-control" placeholder="phone,5g,fast"></div>
          <div class="form-group"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2" required></textarea></div>
          <label style="display:flex;align-items:center;gap:8px;margin-bottom:14px;font-size:.86rem;"><input type="checkbox" name="is_flash_sale" value="1"> Feature in Flash Deals</label>
          <button type="submit" class="btn btn-primary btn-ripple">Publish Product</button>
        </form>
      </div>

      <div class="card table-wrap">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
          <h3 style="margin:0;">Catalog (<?= count($products) ?>)</h3>
          <form method="get" style="display:flex;gap:8px;">
            <input type="text" name="q" class="form-control" placeholder="Search your products..." value="<?= e($q) ?>" style="padding:6px 10px;font-size:.84rem;">
            <button type="submit" class="btn btn-outline btn-sm">Search</button>
          </form>
        </div>
        <table class="data-table">
          <thead><tr><th>Product</th><th>Price</th><th>Stock</th><th>Sold</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($products as $p): ?>
              <tr>
                <td>
                  <div style="display:flex;align-items:center;gap:10px;">
                    <img src="<?= e(product_image_url($p['primary_image'])) ?>" alt="" style="width:44px;height:44px;border-radius:8px;object-fit:cover;">
                    <div><strong><?= e(mb_strimwidth($p['title'], 0, 34, '…')) ?></strong><div style="font-size:.75rem;color:var(--text-muted);"><?= e($p['category_name']) ?></div></div>
                  </div>
                </td>
                <td colspan="2">
                  <form method="post" style="display:flex;gap:6px;align-items:center;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="stock">
                    <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                    <input type="number" name="price" value="<?= (int)$p['price'] ?>" class="form-control" style="width:92px;padding:5px 8px;">
                    <input type="number" name="stock" value="<?= (int)$p['stock'] ?>" class="form-control" style="width:66px;padding:5px 8px;">
                    <button type="submit" class="btn btn-outline btn-sm">Save</button>
                  </form>
                </td>
                <td><?= (int)$p['sold_count'] ?></td>
                <td style="display:flex;gap:6px;">
                  <a href="<?= e(url('edit_product.php?id=' . (int)$p['id'])) ?>" class="btn btn-outline btn-sm">Edit</a>
                  <form method="post" onsubmit="return confirm('Delete this product?')">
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
      </div>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
