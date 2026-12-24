<?php
// Public Seller Store page - shows a seller's profile and all their products with search
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ensure_schema.php';
$pdo = db();
ensure_extended_schema($pdo);

$sellerId = (int)($_GET['id'] ?? 0);
$q = trim($_GET['q'] ?? '');
$catSlug = trim($_GET['slug'] ?? '');
$sort = $_GET['sort'] ?? 'popular';

$sStmt = $pdo->prepare("SELECT id, name, store_name, avatar, created_at FROM users WHERE id = ? AND role IN ('seller','admin') AND status = 'active' LIMIT 1");
$sStmt->execute([$sellerId]);
$seller = $sStmt->fetch();

if (!$seller) {
    flash('error', 'Seller store not found.');
    redirect('index.php');
}

$displayName = $seller['store_name'] ?: $seller['name'];

$where = ["p.status = 'active'", 'p.seller_id = ?'];
$params = [$sellerId];

if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(p.title LIKE ? OR p.brand LIKE ? OR p.tags LIKE ? OR c.name LIKE ?)';
    array_push($params, $like, $like, $like, $like);
}
if ($catSlug !== '') {
    $where[] = 'c.slug = ?';
    $params[] = $catSlug;
}

$orderBy = match ($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'rating'     => 'p.rating_avg DESC',
    'newest'     => 'p.created_at DESC',
    default      => 'p.sold_count DESC, p.id DESC',
};

$stmt = $pdo->prepare(
    "SELECT p.*, c.name AS category_name, u.store_name, u.name AS seller_name,
            (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS primary_image
     FROM products p
     JOIN categories c ON c.id = p.category_id
     JOIN users u ON u.id = p.seller_id
     WHERE " . implode(' AND ', $where) . "
     ORDER BY {$orderBy}"
);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Categories this seller actually has
$catStmt = $pdo->prepare(
    "SELECT DISTINCT c.name, c.slug
     FROM products p JOIN categories c ON c.id = p.category_id
     WHERE p.seller_id = ? AND p.status = 'active'
     ORDER BY c.name ASC"
);
$catStmt->execute([$sellerId]);
$sellerCats = $catStmt->fetchAll();

$totalCountStmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE seller_id = ? AND status = 'active'");
$totalCountStmt->execute([$sellerId]);
$totalStoreItems = (int)$totalCountStmt->fetchColumn();

$pageTitle = $displayName . ' - ' . APP_NAME;
require_once __DIR__ . '/includes/header.php';
$wishSet = $navWishIds;
?>

<main class="container" style="padding:26px 20px 60px;">
  <!-- Store Banner -->
  <div class="card" style="display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap;margin-bottom:22px;">
    <div style="display:flex;align-items:center;gap:14px;">
      <?php if (!empty($seller['avatar'])): ?>
        <img src="<?= e($seller['avatar']) ?>" alt="" style="width:64px;height:64px;border-radius:16px;object-fit:cover;border:1px solid var(--border-strong);">
      <?php else: ?>
        <div class="cat-icon" style="width:64px;height:64px;border-radius:16px;background:linear-gradient(135deg,#f59e0b,#ec4899);">
          <i class="fa-solid fa-store"></i>
        </div>
      <?php endif; ?>
      <div>
        <span class="pill pill-amber" style="margin-bottom:4px;"><i class="fa-solid fa-circle-check"></i> Verified Store</span>
        <h1 style="margin:0;font-size:1.5rem;"><?= e($displayName) ?></h1>
        <div style="font-size:0.84rem;color:var(--text-muted);"><?= $totalStoreItems ?> products · Joined <?= date('M Y', strtotime($seller['created_at'])) ?></div>
      </div>
    </div>

    <!-- Search Inside This Seller's Store -->
    <form method="get" style="display:flex;gap:8px;flex-wrap:wrap;flex:1;max-width:500px;justify-content:flex-end;">
      <input type="hidden" name="id" value="<?= $sellerId ?>">
      <input type="text" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Search in <?= e($displayName) ?>..." style="flex:1;min-width:170px;">
      <select name="slug" class="form-control" style="width:140px;">
        <option value="">All Categories</option>
        <?php foreach ($sellerCats as $sc): ?>
          <option value="<?= e($sc['slug']) ?>" <?= $catSlug === $sc['slug'] ? 'selected' : '' ?>><?= e($sc['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="sort" class="form-control" style="width:130px;">
        <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Popular</option>
        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Low Price</option>
        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>High Price</option>
        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
      </select>
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
    </form>
  </div>

  <?php if (empty($products)): ?>
    <div class="card" style="text-align:center;padding:50px 20px;">
      <i class="fa-solid fa-box-open" style="font-size:2.4rem;color:var(--text-subtle);margin-bottom:10px;"></i>
      <h3>No products found in this store</h3>
      <p style="color:var(--text-muted);">Try clearing your search or category filter.</p>
      <a href="<?= e(url('seller_store.php?id=' . $sellerId)) ?>" class="btn btn-outline btn-sm">Show All Store Items</a>
    </div>
  <?php else: ?>
    <div style="margin-bottom:12px;font-size:.86rem;color:var(--text-muted);">
      Showing <strong><?= count($products) ?></strong> items from <strong><?= e($displayName) ?></strong>
      <?php if ($q !== ''): ?> for "<?= e($q) ?>"<?php endif; ?>
    </div>
    <div class="product-grid">
      <?php foreach ($products as $p): ?>
        <?php include __DIR__ . '/includes/product_card.php'; ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
