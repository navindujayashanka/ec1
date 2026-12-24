<?php
// Shared Full Product Editor for Seller (own items), Staff, and Admin (any item)
require_once __DIR__ . '/includes/auth.php';
$user = require_role(['seller', 'staff', 'admin'], 'customer/login.php');
$pdo = db();

$id = (int)($_GET['id'] ?? $_POST['product_id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    flash('error', 'Product not found.');
    redirect(role_dashboard_path($user['role']));
}

// Sellers can only edit their own products
if ($user['role'] === 'seller' && (int)$product['seller_id'] !== (int)$user['id']) {
    flash('error', 'You can only edit your own store products.');
    redirect('seller/products.php');
}

$imgStmt = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, id ASC LIMIT 1');
$imgStmt->execute([$id]);
$primaryImg = $imgStmt->fetch();

$backUrl = match ($user['role']) {
    'admin' => 'admin/products.php',
    'staff' => 'staff/dashboard.php?tab=products',
    default => 'seller/products.php',
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $title = trim($_POST['title'] ?? '');
    $catId = (int)($_POST['category_id'] ?? $product['category_id']);
    $brand = trim($_POST['brand'] ?? '');
    $tags  = trim($_POST['tags'] ?? '');
    $desc  = trim($_POST['description'] ?? '');
    $price = max(1, (float)($_POST['price'] ?? $product['price']));
    $cmp   = ($_POST['compare_price'] ?? '') !== '' ? (float)$_POST['compare_price'] : null;
    $stock = max(0, (int)($_POST['stock'] ?? 0));
    $flash = !empty($_POST['is_flash_sale']) ? 1 : 0;
    $feat  = !empty($_POST['is_featured']) ? 1 : 0;
    $status = in_array($_POST['status'] ?? '', ['active', 'pending', 'hidden'], true) ? $_POST['status'] : $product['status'];

    if ($title !== '' && $desc !== '') {
        $pdo->prepare(
            'UPDATE products
             SET category_id = ?, title = ?, brand = ?, tags = ?, description = ?,
                 price = ?, compare_price = ?, stock = ?, is_flash_sale = ?, is_featured = ?, status = ?
             WHERE id = ?'
        )->execute([$catId, $title, $brand, $tags, $desc, $price, $cmp, $stock, $flash, $feat, $status, $id]);

        // Replace image if a new file was uploaded or a new URL entered
        $uploaded = handle_image_upload($_FILES['product_image'] ?? [], 'products');
        $newUrl = trim($_POST['image_url'] ?? '');
        $finalImg = $uploaded ?: ($newUrl !== '' ? $newUrl : null);

        if ($finalImg) {
            if ($primaryImg) {
                $pdo->prepare('UPDATE product_images SET image_path = ? WHERE id = ?')->execute([$finalImg, $primaryImg['id']]);
            } else {
                $pdo->prepare('INSERT INTO product_images (product_id, image_path, is_primary) VALUES (?, ?, 1)')->execute([$id, $finalImg]);
            }
        }

        flash('success', 'Product updated successfully!');
        redirect($backUrl);
    } else {
        flash('error', 'Title and description are required.');
    }
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();
$pageTitle = 'Edit Product - ' . APP_NAME;
require_once __DIR__ . '/includes/header.php';
?>
<main class="container" style="padding:28px 20px 60px;max-width:860px;">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;flex-wrap:wrap;gap:10px;">
    <h1 class="section-title" style="margin:0;"><i class="fa-solid fa-pen-to-square" style="color:var(--accent-cyan);"></i> Edit Product</h1>
    <a href="<?= e(url($backUrl)) ?>" class="btn btn-outline btn-sm">Back</a>
  </div>

  <div class="card">
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">

      <div style="display:flex;gap:16px;align-items:center;margin-bottom:18px;flex-wrap:wrap;">
        <img src="<?= e(product_image_url($primaryImg['image_path'] ?? null)) ?>" alt="" id="editImgPreview"
             style="width:110px;height:110px;border-radius:14px;object-fit:cover;border:1px solid var(--border-strong);">
        <div style="flex:1;min-width:220px;">
          <label class="form-label">Upload New Photo (optional)</label>
          <input type="file" name="product_image" accept="image/*" class="form-control" style="margin-bottom:8px;">
          <label class="form-label">Or Paste New Image URL</label>
          <input type="url" name="image_url" class="form-control" placeholder="https://..." oninput="if(this.value) document.getElementById('editImgPreview').src=this.value;">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Product Title</label>
          <input type="text" name="title" class="form-control" value="<?= e($product['title']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Category</label>
          <select name="category_id" class="form-control">
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= (int)$product['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Price (Rs.)</label>
          <input type="number" step="0.01" name="price" class="form-control" value="<?= e($product['price']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Compare / Old Price (Rs.)</label>
          <input type="number" step="0.01" name="compare_price" class="form-control" value="<?= e($product['compare_price'] ?? '') ?>">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Stock Quantity</label>
          <input type="number" name="stock" class="form-control" value="<?= (int)$product['stock'] ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Brand</label>
          <input type="text" name="brand" class="form-control" value="<?= e($product['brand'] ?? '') ?>">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Search Tags (comma separated)</label>
          <input type="text" name="tags" class="form-control" value="<?= e($product['tags'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Visibility Status</label>
          <select name="status" class="form-control">
            <option value="active" <?= $product['status'] === 'active' ? 'selected' : '' ?>>Active (Visible)</option>
            <option value="pending" <?= $product['status'] === 'pending' ? 'selected' : '' ?>>Pending Review</option>
            <option value="hidden" <?= $product['status'] === 'hidden' ? 'selected' : '' ?>>Hidden</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control" rows="4" required><?= e($product['description']) ?></textarea>
      </div>

      <div style="display:flex;gap:18px;flex-wrap:wrap;margin-bottom:18px;">
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
          <input type="checkbox" name="is_flash_sale" value="1" <?= $product['is_flash_sale'] ? 'checked' : '' ?>> Flash Deal
        </label>
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
          <input type="checkbox" name="is_featured" value="1" <?= $product['is_featured'] ? 'checked' : '' ?>> Featured Pick
        </label>
      </div>

      <button type="submit" class="btn btn-primary btn-lg">Save Changes</button>
    </form>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
