<?php
// Category, Search & Filter Page
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Explore Products - ' . APP_NAME;
require_once __DIR__ . '/includes/header.php';

$pdo = db();
$categories = $pdo->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();

$slug   = trim($_GET['slug'] ?? '');
$q      = trim($_GET['q'] ?? '');
$flash  = !empty($_GET['flash']);
$minP   = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (float)$_GET['min_price'] : null;
$maxP   = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float)$_GET['max_price'] : null;
$sort   = $_GET['sort'] ?? 'popular';

$where = ["p.status = 'active'"];
$params = [];

if ($slug !== '') {
    $where[] = 'c.slug = ?';
    $params[] = $slug;
}
if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(p.title LIKE ? OR p.brand LIKE ? OR p.tags LIKE ? OR c.name LIKE ?)';
    array_push($params, $like, $like, $like, $like);
    log_activity('search', null, null, $q);
}
if ($flash) {
    $where[] = 'p.is_flash_sale = 1';
}
if ($minP !== null) {
    $where[] = 'p.price >= ?';
    $params[] = $minP;
}
if ($maxP !== null) {
    $where[] = 'p.price <= ?';
    $params[] = $maxP;
}

$orderBy = match ($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'rating'     => 'p.rating_avg DESC',
    'newest'     => 'p.created_at DESC',
    default      => 'p.sold_count DESC, p.views_count DESC',
};

$sql = "SELECT p.*, c.name AS category_name, u.store_name, u.name AS seller_name,
               (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS primary_image
        FROM products p
        JOIN categories c ON c.id = p.category_id
        JOIN users u ON u.id = p.seller_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY {$orderBy}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
$wishSet = $navWishIds;
?>

<main class="container" style="padding-top:20px;">
  <div class="dash-layout">
    <aside class="dash-sidebar">
      <h3 style="margin-top:0;"><i class="fa-solid fa-sliders" style="color:var(--accent-cyan);"></i> Filters</h3>
      <form method="get">
        <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
        <div class="form-group">
          <label class="form-label">Category</label>
          <select name="slug" class="form-control">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= e($cat['slug']) ?>" <?= $slug === $cat['slug'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Min Price (Rs.)</label>
          <input type="number" name="min_price" class="form-control" value="<?= e($_GET['min_price'] ?? '') ?>" placeholder="0">
        </div>
        <div class="form-group">
          <label class="form-label">Max Price (Rs.)</label>
          <input type="number" name="max_price" class="form-control" value="<?= e($_GET['max_price'] ?? '') ?>" placeholder="100000">
        </div>
        <div class="form-group">
          <label class="form-label">Sort By</label>
          <select name="sort" class="form-control">
            <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Most Popular</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
            <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Top Rated</option>
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
          </select>
        </div>
        <label style="display:flex;align-items:center;gap:8px;margin-bottom:16px;font-size:0.88rem;cursor:pointer;">
          <input type="checkbox" name="flash" value="1" <?= $flash ? 'checked' : '' ?>> Flash Deals Only
        </label>
        <button type="submit" class="btn btn-primary btn-block">Apply Filters</button>
        <a href="<?= e(url('category.php')) ?>" class="btn btn-ghost btn-block btn-sm" style="margin-top:6px;">Reset</a>
      </form>
    </aside>

    <section>
      <div class="section-header">
        <div>
          <h1 class="section-title">
            <?= $flash ? '⚡ Flash Deals' : ($q !== '' ? 'Results for "' . e($q) . '"' : ($slug !== '' ? e(ucwords(str_replace('-', ' ', $slug))) : 'All Products')) ?>
          </h1>
          <span style="color:var(--text-muted);font-size:0.86rem;"><?= count($products) ?> products found</span>
        </div>
      </div>

      <?php if (empty($products)): ?>
        <div class="card" style="text-align:center;padding:60px 20px;">
          <i class="fa-solid fa-box-open" style="font-size:2.6rem;color:var(--text-subtle);margin-bottom:12px;"></i>
          <h3>No matching products found</h3>
          <p style="color:var(--text-muted);">Try clearing filters or searching with a broader keyword.</p>
          <a href="<?= e(url('category.php')) ?>" class="btn btn-primary">Browse All Products</a>
        </div>
      <?php else: ?>
        <div class="product-grid">
          <?php foreach ($products as $p): ?>
            <?php include __DIR__ . '/includes/product_card.php'; ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
