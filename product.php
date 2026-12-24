<?php
// Product details page with image gallery, reviews, and related picks
require_once __DIR__ . '/includes/auth.php';

$pdo = db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug, u.store_name, u.name AS seller_name
     FROM products p
     JOIN categories c ON c.id = p.category_id
     JOIN users u ON u.id = p.seller_id
     WHERE p.id = ? AND p.status = 'active'
     LIMIT 1"
);
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    flash('error', 'Product not found.');
    redirect('index.php');
}

// Handle Review Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'review') {
    if (!csrf_verify()) {
        flash('error', 'Invalid security token.');
        redirect('product.php?id=' . $id);
    }
    $u = require_role(['customer', 'seller', 'rider', 'admin'], 'customer/login.php');
    $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $comment = trim($_POST['comment'] ?? '');
    if ($comment !== '') {
        $pdo->prepare('INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)')->execute([$id, $u['id'], $rating, $comment]);
        $agg = $pdo->prepare('SELECT AVG(rating) AS avg_r, COUNT(*) AS cnt FROM reviews WHERE product_id = ?');
        $agg->execute([$id]);
        $rStats = $agg->fetch();
        $pdo->prepare('UPDATE products SET rating_avg = ?, rating_count = ? WHERE id = ?')
            ->execute([round((float)$rStats['avg_r'], 2), (int)$rStats['cnt'], $id]);
        flash('success', 'Thank you for your review!');
        redirect('product.php?id=' . $id . '#reviews');
    }
}

// Increment views & log smart recommendation activity
$pdo->prepare('UPDATE products SET views_count = views_count + 1 WHERE id = ?')->execute([$id]);
log_activity('view', $id, (int)$product['category_id']);

// Images
$imgStmt = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC');
$imgStmt->execute([$id]);
$images = $imgStmt->fetchAll();
$mainImg = product_image_url($images[0]['image_path'] ?? null);

// Reviews
$revStmt = $pdo->prepare(
    'SELECT r.*, u.name AS reviewer_name, u.avatar
     FROM reviews r JOIN users u ON u.id = r.user_id
     WHERE r.product_id = ? ORDER BY r.created_at DESC'
);
$revStmt->execute([$id]);
$reviews = $revStmt->fetchAll();

// Smart "Because You Viewed This" / Similar Products
$relStmt = $pdo->prepare(
    "SELECT p.*, c.name AS category_name,
            (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS primary_image
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.status = 'active' AND p.id <> ?
     ORDER BY (p.category_id = ?) DESC, p.sold_count DESC
     LIMIT 4"
);
$relStmt->execute([$id, $product['category_id']]);
$related = $relStmt->fetchAll();

$disc = discount_percent($product['price'], $product['compare_price']);
$pageTitle = $product['title'] . ' — ' . APP_NAME;
require_once __DIR__ . '/includes/header.php';
$inWish = in_array((int)$product['id'], $navWishIds, true);
?>

<main class="container" style="padding-top:26px;">
  <nav style="font-size:0.85rem;color:var(--text-muted);margin-bottom:18px;">
    <a href="<?= e(url('index.php')) ?>">Home</a> /
    <a href="<?= e(url('category.php?slug=' . $product['category_slug'])) ?>"><?= e($product['category_name']) ?></a> /
    <span style="color:var(--text);"><?= e($product['title']) ?></span>
  </nav>

  <div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:32px;padding:28px;">
    <!-- Gallery -->
    <div>
      <div style="border-radius:18px;overflow:hidden;border:1px solid var(--border);background:var(--surface-2);aspect-ratio:1/1;">
        <img id="mainProductImg" src="<?= e($mainImg) ?>" alt="<?= e($product['title']) ?>" style="width:100%;height:100%;object-fit:cover;">
      </div>
      <?php if (count($images) > 1): ?>
        <div style="display:flex;gap:10px;margin-top:12px;overflow-x:auto;">
          <?php foreach ($images as $im): $u = product_image_url($im['image_path']); ?>
            <img src="<?= e($u) ?>" alt="" onclick="document.getElementById('mainProductImg').src=this.src"
                 style="width:72px;height:72px;border-radius:10px;object-fit:cover;cursor:pointer;border:2px solid var(--border);">
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Details -->
    <div style="display:flex;flex-direction:column;gap:14px;">
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <span class="pill pill-cyan"><?= e($product['category_name']) ?></span>
        <?php if ($product['is_flash_sale']): ?>
          <span class="pill pill-rose"><i class="fa-solid fa-bolt"></i> FLASH DEAL</span>
        <?php endif; ?>
        <?php if ((int)$product['stock'] > 0 && (int)$product['stock'] <= 10): ?>
          <span class="pill pill-amber"><i class="fa-solid fa-triangle-exclamation"></i> Low Stock: Only <?= (int)$product['stock'] ?> left!</span>
        <?php endif; ?>
      </div>

      <h1 style="margin:0;font-size:clamp(1.5rem,3vw,2.1rem);line-height:1.2;"><?= e($product['title']) ?></h1>

      <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;font-size:0.9rem;">
        <span style="color:var(--accent-amber);"><?= render_stars((float)$product['rating_avg']) ?> <strong><?= number_format((float)$product['rating_avg'], 1) ?></strong></span>
        <span style="color:var(--text-muted);"><?= (int)$product['rating_count'] ?> reviews · <?= (int)$product['sold_count'] ?> sold · <?= (int)$product['views_count'] ?> views</span>
      </div>

      <div style="padding:16px;border-radius:14px;background:var(--surface-2);border:1px solid var(--border);display:flex;align-items:baseline;gap:14px;flex-wrap:wrap;">
        <span style="font-size:2rem;font-weight:800;color:var(--accent-cyan);"><?= money($product['price']) ?></span>
        <?php if ($disc > 0): ?>
          <span style="font-size:1.1rem;color:var(--text-subtle);text-decoration:line-through;"><?= money($product['compare_price']) ?></span>
          <span class="pill pill-rose">SAVE <?= $disc ?>%</span>
        <?php endif; ?>
      </div>

      <p style="color:var(--text-muted);margin:0;"><?= nl2br(e($product['description'])) ?></p>

      <div style="font-size:0.86rem;color:var(--text-muted);display:flex;flex-direction:column;gap:6px;">
        <span><i class="fa-solid fa-store" style="color:var(--accent-amber);"></i> Sold by <a href="<?= e(url('seller_store.php?id=' . (int)$product['seller_id'])) ?>" style="color:var(--accent-cyan);font-weight:700;"><?= e($product['store_name'] ?: $product['seller_name']) ?></a></span>
        <?php if (!empty($product['brand'])): ?>
          <span><i class="fa-solid fa-award" style="color:var(--accent-cyan);"></i> Brand: <strong><?= e($product['brand']) ?></strong></span>
        <?php endif; ?>
        <span><i class="fa-solid fa-box" style="color:var(--accent-green);"></i> Availability:
          <strong style="color:<?= $product['stock'] > 0 ? '#34d399' : '#f87171' ?>;">
            <?= $product['stock'] > 0 ? $product['stock'] . ' in stock' : 'Out of stock' ?>
          </strong>
        </span>
      </div>

      <div style="display:flex;gap:12px;align-items:center;margin-top:8px;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;background:var(--surface-2);border:1px solid var(--border);border-radius:12px;overflow:hidden;">
          <button type="button" class="btn btn-ghost" onclick="const i=document.getElementById('detailQty');i.value=Math.max(1,parseInt(i.value)-1);">−</button>
          <input id="detailQty" type="number" min="1" max="<?= max(1, (int)$product['stock']) ?>" value="1"
                 style="width:48px;text-align:center;background:transparent;border:none;outline:none;font-weight:700;">
          <button type="button" class="btn btn-ghost" onclick="const i=document.getElementById('detailQty');i.value=Math.min(<?= max(1, (int)$product['stock']) ?>,parseInt(i.value)+1);">+</button>
        </div>

        <button type="button" class="btn btn-primary btn-lg btn-ripple" style="flex:1;"
                onclick="nmAddToCart(<?= (int)$product['id'] ?>, parseInt(document.getElementById('detailQty').value), this, '<?= e($mainImg) ?>')">
          <i class="fa-solid fa-cart-plus"></i> Add to Cart
        </button>

        <button type="button" class="icon-btn wish-btn <?= $inWish ? 'active' : '' ?>" style="position:static;width:48px;height:48px;border-radius:12px;"
                data-wish-id="<?= (int)$product['id'] ?>" title="Save to Wishlist">
          <i class="<?= $inWish ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
        </button>
      </div>
    </div>
  </div>

  <!-- Frequently Bought Together / Similar Products -->
  <section class="section">
    <div class="section-header">
      <h2 class="section-title"><i class="fa-solid fa-wand-magic-sparkles" style="color:var(--accent-cyan);"></i> Because You Viewed This</h2>
    </div>
    <div class="product-grid">
      <?php foreach ($related as $p): ?>
        <?php include __DIR__ . '/includes/product_card.php'; ?>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Customer Reviews -->
  <section class="section" id="reviews">
    <div class="section-header">
      <h2 class="section-title"><i class="fa-solid fa-star" style="color:var(--accent-amber);"></i> Reviews (<?= count($reviews) ?>)</h2>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:20px;">
      <div class="card">
        <h3 style="margin-top:0;">Write a Review</h3>
        <?php if ($activeUser): ?>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="review">
            <div class="form-group">
              <label class="form-label">Rating</label>
              <select name="rating" class="form-control">
                <option value="5">★★★★★ — Excellent</option>
                <option value="4">★★★★☆ — Very Good</option>
                <option value="3">★★★☆☆ — Good</option>
                <option value="2">★★☆☆☆ — Fair</option>
                <option value="1">★☆☆☆☆ — Poor</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Your Experience</label>
              <textarea name="comment" class="form-control" rows="3" placeholder="Share what you liked about this product..." required></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-ripple">Post Review</button>
          </form>
        <?php else: ?>
          <p style="color:var(--text-muted);">Please sign in to post a verified product review.</p>
          <a href="<?= e(url('customer/login.php')) ?>" class="btn btn-primary btn-sm">Sign In</a>
        <?php endif; ?>
      </div>

      <div style="display:flex;flex-direction:column;gap:12px;">
        <?php if (empty($reviews)): ?>
          <div class="card" style="color:var(--text-muted);">No reviews yet. Be the first to review this product!</div>
        <?php endif; ?>
        <?php foreach ($reviews as $rev): ?>
          <div class="card" style="padding:16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
              <strong><?= e($rev['reviewer_name']) ?></strong>
              <span style="color:var(--text-subtle);font-size:0.78rem;"><?= time_ago($rev['created_at']) ?></span>
            </div>
            <div style="color:var(--accent-amber);font-size:0.84rem;margin-bottom:6px;"><?= render_stars((float)$rev['rating']) ?></div>
            <p style="margin:0;color:var(--text-muted);font-size:0.9rem;"><?= e($rev['comment']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
