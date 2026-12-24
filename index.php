<?php
// Home page - hero slider, offers, flash deals, and picked for you items
$pageTitle = 'NovaMart - Flash Deals, Smart Shopping & Live Tracking';
require_once __DIR__ . '/includes/header.php';

$pdo = db();
require_once __DIR__ . '/includes/ensure_schema.php';
ensure_extended_schema($pdo);

// Load active offers (can be edited or deleted in Admin -> Offers)
$activeOffers = $pdo->query('SELECT * FROM offers WHERE is_active = 1 ORDER BY id DESC LIMIT 4')->fetchAll();

// Load store categories
$categories = $pdo->query('SELECT * FROM categories ORDER BY id ASC')->fetchAll();

// Flash deals sorted by best sellers
$flashDeals = $pdo->query(
    "SELECT p.*, c.name AS category_name, u.store_name, u.name AS seller_name,
            (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS primary_image
     FROM products p
     JOIN categories c ON c.id = p.category_id
     JOIN users u ON u.id = p.seller_id
     WHERE p.status = 'active' AND p.is_flash_sale = 1
     ORDER BY p.sold_count DESC
     LIMIT 8"
)->fetchAll();

// Picked For You: simple smart ranking that mixes what you looked at,
// popular flash deals, and top-rated items from all categories.
$userId = $activeUser['id'] ?? null;
$token = guest_token();

if ($userId) {
    $cStmt = $pdo->prepare('SELECT category_id FROM user_activity WHERE user_id = ? AND category_id IS NOT NULL GROUP BY category_id ORDER BY COUNT(*) DESC LIMIT 3');
    $cStmt->execute([$userId]);
} else {
    $cStmt = $pdo->prepare('SELECT category_id FROM user_activity WHERE session_token = ? AND category_id IS NOT NULL GROUP BY category_id ORDER BY COUNT(*) DESC LIMIT 3');
    $cStmt->execute([$token]);
}
$myFavCats = array_map('intval', $cStmt->fetchAll(PDO::FETCH_COLUMN));

// Build a clean score so users always see a fresh mix of relevant items
$scoreSql = '(p.is_featured * 15) + (p.is_flash_sale * 10) + (p.rating_avg * 6) + (p.sold_count / 10)';
if (!empty($myFavCats)) {
    $catIds = implode(',', $myFavCats);
    $scoreSql = "(CASE WHEN p.category_id IN ({$catIds}) THEN 35 ELSE 0 END) + {$scoreSql}";
}

$picked = $pdo->query(
    "SELECT p.*, c.name AS category_name, u.store_name, u.name AS seller_name,
            (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS primary_image
     FROM products p
     JOIN categories c ON c.id = p.category_id
     JOIN users u ON u.id = p.seller_id
     WHERE p.status = 'active'
     ORDER BY {$scoreSql} DESC, p.views_count DESC
     LIMIT 12"
)->fetchAll();

$totalActive = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active'")->fetchColumn();
$wishSet = $navWishIds;
?>

<main class="container">
  <!-- Hero Carousel + Promo Side Cards -->
  <section class="hero-section">
    <div class="hero-grid">
      <div class="hero-carousel" id="heroCarousel">
        <div class="hero-slide active">
          <img class="hero-slide-bg" src="https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?auto=format&fit=crop&w=1400&q=80" alt="Mega Flash Sale">
          <div class="hero-slide-overlay"></div>
          <div class="hero-content">
            <span class="hero-badge"><span class="live-dot"></span> Mega Deal Drop</span>
            <h1>Cool Tech &amp; Style at <span style="color:#22d3ee;">50% Off</span></h1>
            <p>Shop flash deals, good sellers, live rider traking, and quick picks made for you.</p>
            <div style="display:flex;gap:12px;flex-wrap:wrap;">
              <a href="#flash-deals" class="btn btn-deal btn-lg btn-ripple"><i class="fa-solid fa-bolt"></i> Shop Flash Deals</a>
              <a href="<?= e(url('track.php')) ?>" class="btn btn-outline btn-lg"><i class="fa-solid fa-location-crosshairs"></i> Track Order</a>
            </div>
          </div>
        </div>

        <div class="hero-slide">
          <img class="hero-slide-bg" src="https://images.unsplash.com/photo-1550745165-9bc0b252726f?auto=format&fit=crop&w=1400&q=80" alt="Gaming Upgrade">
          <div class="hero-slide-overlay"></div>
          <div class="hero-content">
            <span class="hero-badge" style="border-color:rgba(236,72,153,.5);color:#f9a8d4;background:rgba(236,72,153,.18);"><i class="fa-solid fa-gamepad"></i> Esports Week</span>
            <h1>Upgrade Your Setup With <span style="color:#ec4899;">RGB Power</span></h1>
            <p>Hot-swap mechanical keyboards, 7.1 surround headsets, and ultra-light wireless esports mice shipped express.</p>
            <a href="<?= e(url('category.php?slug=gaming')) ?>" class="btn btn-primary btn-lg btn-ripple"><i class="fa-solid fa-arrow-right"></i> Explore Gaming</a>
          </div>
        </div>

        <div class="hero-slide">
          <img class="hero-slide-bg" src="https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=1400&q=80" alt="Fashion Trends">
          <div class="hero-slide-overlay"></div>
          <div class="hero-content">
            <span class="hero-badge" style="border-color:rgba(245,158,11,.5);color:#fde68a;background:rgba(245,158,11,.18);"><i class="fa-solid fa-tag"></i> Code: WELCOME15</span>
            <h1>Streetwear, Sneakers &amp; <span style="color:#f59e0b;">Extra 15% Off</span></h1>
            <p>New drops from Zainab Style Studio and StrideLab. Free shipping on orders over <?= money(FREE_SHIPPING_THRESHOLD) ?>.</p>
            <a href="<?= e(url('category.php?slug=fashion')) ?>" class="btn btn-primary btn-lg btn-ripple">Shop Fashion</a>
          </div>
        </div>

        <button type="button" class="hero-arrow prev" aria-label="Previous slide"><i class="fa-solid fa-chevron-left"></i></button>
        <button type="button" class="hero-arrow next" aria-label="Next slide"><i class="fa-solid fa-chevron-right"></i></button>
        <div class="hero-dots">
          <button type="button" class="hero-dot active" aria-label="Slide 1"></button>
          <button type="button" class="hero-dot" aria-label="Slide 2"></button>
          <button type="button" class="hero-dot" aria-label="Slide 3"></button>
        </div>
      </div>

      <div class="hero-side">
        <a href="<?= e(url('category.php?flash=1')) ?>" class="promo-card rose">
          <div>
            <span class="pill pill-rose" style="margin-bottom:10px;"><i class="fa-solid fa-fire"></i> HOT COUPON</span>
            <h3 style="margin:0 0 6px;font-size:1.25rem;">FLASH500</h3>
            <p style="margin:0;color:var(--text-muted);font-size:0.86rem;">Flat Rs. 500 off orders above Rs. 3,000 today.</p>
          </div>
          <span style="color:var(--accent-rose);font-weight:700;font-size:0.86rem;margin-top:16px;">Claim Deal <i class="fa-solid fa-arrow-right"></i></span>
        </a>

        <a href="<?= e(url('track.php?t=TRK-2026-NV101')) ?>" class="promo-card cyan">
          <div>
            <span class="pill pill-cyan" style="margin-bottom:10px;"><i class="fa-solid fa-motorcycle"></i> LIVE TRACKING</span>
            <h3 style="margin:0 0 6px;font-size:1.25rem;">Doorstep Timeline</h3>
            <p style="margin:0;color:var(--text-muted);font-size:0.86rem;">Watch every step from warehouse pack to rider handoff.</p>
          </div>
          <span style="color:var(--accent-cyan);font-weight:700;font-size:0.86rem;margin-top:16px;">Try Live Demo <i class="fa-solid fa-arrow-right"></i></span>
        </a>
      </div>
    </div>
  </section>

  <!-- Seasonal & Promotional Offers (Editable/Removable in Admin Panel) -->
  <?php if (!empty($activeOffers)): ?>
  <section class="section" id="seasonal-offers" style="padding-bottom:10px;">
    <div class="section-header">
      <h2 class="section-title"><i class="fa-solid fa-gifts" style="color:var(--accent-rose);"></i> Special Offers &amp; Seasonal Deals</h2>
      <span class="pill pill-rose"><i class="fa-solid fa-sparkles"></i> LIVE PROMOTIONS</span>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(265px,1fr));gap:16px;">
      <?php foreach ($activeOffers as $of): ?>
        <a href="<?= e(url($of['link_url'])) ?>" class="reveal" style="display:flex;flex-direction:column;justify-content:space-between;padding:22px;border-radius:18px;background:<?= e($of['theme_gradient']) ?>;color:#fff;box-shadow:var(--shadow-md);border:1px solid rgba(255,255,255,.18);position:relative;overflow:hidden;transition:transform .25s ease;"
           onmouseover="this.style.transform='translateY(-5px) scale(1.01)'" onmouseout="this.style.transform=''">
          <div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
              <span style="font-size:.7rem;font-weight:800;letter-spacing:.06em;padding:4px 10px;border-radius:999px;background:rgba(0,0,0,.28);"><?= e($of['badge']) ?></span>
              <i class="fa-solid <?= e($of['icon']) ?>" style="font-size:1.35rem;opacity:.9;"></i>
            </div>
            <h3 style="margin:0 0 6px;font-size:1.2rem;"><?= e($of['title']) ?></h3>
            <p style="margin:0 0 14px;font-size:.84rem;opacity:.9;"><?= e($of['subtitle']) ?></p>
          </div>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
            <strong style="font-size:.95rem;background:rgba(255,255,255,.2);padding:4px 10px;border-radius:8px;"><?= e($of['discount_text']) ?></strong>
            <?php if (!empty($of['coupon_code'])): ?>
              <span style="font-size:.78rem;font-family:monospace;background:rgba(0,0,0,.35);padding:4px 8px;border-radius:6px;">Code: <?= e($of['coupon_code']) ?></span>
            <?php endif; ?>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- Quick Category Icon Strip -->
  <section class="section">
    <div class="section-header">
      <h2 class="section-title"><i class="fa-solid fa-grid-2" style="color:var(--accent-cyan);"></i> Shop by Category</h2>
      <a href="<?= e(url('category.php')) ?>" class="btn btn-outline btn-sm">View All</a>
    </div>
    <div class="cat-strip">
      <?php foreach ($categories as $cat): ?>
        <a href="<?= e(url('category.php?slug=' . $cat['slug'])) ?>" class="cat-card reveal">
          <div class="cat-icon" style="background:linear-gradient(135deg, <?= e($cat['accent_color']) ?>, #0f172a);">
            <i class="fa-solid <?= e($cat['icon']) ?>"></i>
          </div>
          <span><?= e($cat['name']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Flash Deals Section -->
  <section class="section" id="flash-deals">
    <div class="section-header">
      <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
        <h2 class="section-title"><i class="fa-solid fa-bolt" style="color:var(--accent-amber);"></i> Flash Deals</h2>
        <span class="timer-boxes" data-hours="14">
          <span class="timer-box" data-unit="h">14</span>:
          <span class="timer-box" data-unit="m">00</span>:
          <span class="timer-box" data-unit="s">00</span>
        </span>
      </div>
      <a href="<?= e(url('category.php?flash=1')) ?>" class="btn btn-deal btn-sm">See All Deals <i class="fa-solid fa-arrow-right"></i></a>
    </div>

    <div class="product-grid">
      <?php foreach ($flashDeals as $p): ?>
        <?php include __DIR__ . '/includes/product_card.php'; ?>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Smart Picked For You Section -->
  <section class="section" id="picked-for-you">
    <div class="section-header">
      <div>
        <h2 class="section-title"><i class="fa-solid fa-wand-magic-sparkles" style="color:var(--accent-rose);"></i> Picked For You</h2>
        <p style="margin:4px 0 0;color:var(--text-muted);font-size:0.88rem;">
          Sorted from what you looked at, searched &amp; what people are buying most.
        </p>
      </div>
      <span class="pill pill-cyan"><i class="fa-solid fa-brain"></i> Smart Ranking Active</span>
    </div>

    <div class="product-grid" id="pickedForYouGrid">
      <?php foreach ($picked as $p): ?>
        <?php include __DIR__ . '/includes/product_card.php'; ?>
      <?php endforeach; ?>
    </div>

    <?php if (count($picked) < $totalActive): ?>
      <div style="text-align:center;margin-top:28px;">
        <button type="button" class="btn btn-outline btn-lg btn-ripple" id="loadMoreBtn" data-offset="<?= count($picked) ?>">
          <i class="fa-solid fa-plus"></i> Load More Picks
        </button>
      </div>
    <?php endif; ?>
  </section>

  <!-- Value Props Strip -->
  <section class="section">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;">
      <div class="card reveal" style="display:flex;gap:14px;align-items:center;">
        <div class="cat-icon" style="width:46px;height:46px;flex-shrink:0;"><i class="fa-solid fa-truck-fast"></i></div>
        <div><strong>Express Dispatch</strong><div style="font-size:.82rem;color:var(--text-muted);">Live rider updates &amp; SMS/web alerts</div></div>
      </div>
      <div class="card reveal" style="display:flex;gap:14px;align-items:center;">
        <div class="cat-icon" style="width:46px;height:46px;flex-shrink:0;background:linear-gradient(135deg,#ec4899,#f59e0b);"><i class="fa-solid fa-shield-halved"></i></div>
        <div><strong>Verified Sellers</strong><div style="font-size:.82rem;color:var(--text-muted);">100% genuine products guaranteed</div></div>
      </div>
      <div class="card reveal" style="display:flex;gap:14px;align-items:center;">
        <div class="cat-icon" style="width:46px;height:46px;flex-shrink:0;background:linear-gradient(135deg,#10b981,#06b6d4);"><i class="fa-solid fa-rotate-left"></i></div>
        <div><strong>Easy 14-Day Returns</strong><div style="font-size:.82rem;color:var(--text-muted);">Hassle-free refunds &amp; replacements</div></div>
      </div>
      <div class="card reveal" style="display:flex;gap:14px;align-items:center;">
        <div class="cat-icon" style="width:46px;height:46px;flex-shrink:0;background:linear-gradient(135deg,#6366f1,#ec4899);"><i class="fa-solid fa-robot"></i></div>
        <div><strong>Gemini AI Assistant</strong><div style="font-size:.82rem;color:var(--text-muted);">Ask for deals or track orders in chat</div></div>
      </div>
    </div>
  </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
