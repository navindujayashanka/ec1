<?php
// Single product card used on home, category, wishlist, and load more
$imgUrl = product_image_url($p['primary_image'] ?? null);
$disc   = discount_percent($p['price'], $p['compare_price'] ?? 0);
$inWish = in_array((int)$p['id'], $wishSet ?? ($navWishIds ?? []), true);
$sold   = (int)($p['sold_count'] ?? 0);
$stock  = max(1, (int)($p['stock'] ?? 1));
$claimedPct = min(96, max(28, (int)round(($sold / ($sold + $stock)) * 100)));
?>
<article class="product-card tilt-card reveal">
  <div class="product-thumb">
    <a href="<?= e(url('product.php?id=' . (int)$p['id'])) ?>">
      <img src="<?= e($imgUrl) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
    </a>

    <div class="card-badges">
      <?php if (!empty($p['is_flash_sale'])): ?>
        <span class="pill pill-rose"><i class="fa-solid fa-bolt"></i> FLASH</span>
      <?php endif; ?>
      <?php if ($disc > 0): ?>
        <span class="pill pill-amber">-<?= $disc ?>%</span>
      <?php endif; ?>
      <?php if ((int)$p['stock'] > 0 && (int)$p['stock'] <= 10): ?>
        <span class="pill pill-cyan"><i class="fa-solid fa-fire"></i> Only <?= (int)$p['stock'] ?> left</span>
      <?php endif; ?>
    </div>

    <button type="button"
            class="wish-btn <?= $inWish ? 'active' : '' ?>"
            data-wish-id="<?= (int)$p['id'] ?>"
            aria-label="Toggle Wishlist">
      <i class="<?= $inWish ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
    </button>
  </div>

  <div class="product-body">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;flex-wrap:wrap;">
      <div class="product-cat"><?= e($p['category_name'] ?? 'Store') ?></div>
      <?php if (!empty($p['seller_id'])): ?>
        <a href="<?= e(url('seller_store.php?id=' . (int)$p['seller_id'])) ?>" style="font-size:0.68rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:110px;" title="Visit seller store">
          <i class="fa-solid fa-store" style="color:var(--accent-amber);"></i> <?= e($p['store_name'] ?? $p['seller_name'] ?? 'Seller') ?>
        </a>
      <?php endif; ?>
    </div>
    <a href="<?= e(url('product.php?id=' . (int)$p['id'])) ?>" class="product-title"><?= e($p['title']) ?></a>

    <div class="product-rating">
      <?= render_stars((float)($p['rating_avg'] ?? 4.5)) ?>
      <span>(<?= (int)($p['rating_count'] ?? 0) ?>) · <?= $sold ?> sold</span>
    </div>

    <div class="price-row">
      <span class="price-now"><?= money($p['price']) ?></span>
      <?php if ($disc > 0): ?>
        <span class="price-old"><?= money($p['compare_price']) ?></span>
      <?php endif; ?>
    </div>

    <?php if (!empty($p['is_flash_sale'])): ?>
      <div class="stock-bar-wrap">
        <div class="stock-bar-label">
          <span><i class="fa-solid fa-fire" style="color:var(--accent-rose);"></i> <?= $claimedPct ?>% claimed</span>
          <span><?= (int)$p['stock'] ?> left</span>
        </div>
        <div class="stock-bar">
          <div class="stock-bar-fill" style="width:<?= $claimedPct ?>%;"></div>
        </div>
      </div>
    <?php endif; ?>

    <button type="button"
            class="btn btn-primary btn-sm btn-block btn-ripple add-to-cart-btn"
            data-product-id="<?= (int)$p['id'] ?>"
            data-product-img="<?= e($imgUrl) ?>"
            style="margin-top:8px;">
      <i class="fa-solid fa-cart-plus"></i> Add to Cart
    </button>
  </div>
</article>
