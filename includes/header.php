<?php
// Main site header, top flash bar, search box, and slide-out cart drawer
require_once __DIR__ . '/auth.php';

$pageTitle = $pageTitle ?? APP_NAME . ' — ' . APP_TAGLINE;
$activeUser = current_user();
$navCartCount = cart_count();
$navWishIds = wishlist_ids();
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <meta name="app-base" content="<?= e(APP_BASE_PATH) ?>">
  <meta name="user-logged-in" content="<?= $activeUser ? '1' : '0' ?>">

  <!-- Fonts & Icons -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">

  <!-- Core Styles -->
  <link rel="stylesheet" href="<?= e(url('assets/css/animations.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">

  <script>
    // Apply saved theme immediately to avoid flash
    (function () {
      try {
        const saved = localStorage.getItem('nm_theme');
        if (saved === 'light' || saved === 'dark') {
          document.documentElement.setAttribute('data-theme', saved);
        }
      } catch (e) {}
    })();
  </script>
</head>
<body>

<!-- Top Flash Sale Announcement Bar -->
<div class="top-bar">
  <div class="container top-bar-inner">
    <div class="flash-pill">
      <span class="live-dot"></span>
      <span><strong style="color:#f472b6;">MEGA FLASH SALE</strong> — Up to 50% OFF ends in</span>
      <span class="timer-boxes" id="topFlashTimer" data-hours="14">
        <span class="timer-box" data-unit="h">14</span>:
        <span class="timer-box" data-unit="m">00</span>:
        <span class="timer-box" data-unit="s">00</span>
      </span>
    </div>
    <div class="top-bar-links">
      <a href="<?= e(url('track.php')) ?>"><i class="fa-solid fa-location-crosshairs"></i> Track Order</a>
      <a href="<?= e(url('index.php#flash-deals')) ?>"><i class="fa-solid fa-bolt" style="color:#f59e0b;"></i> Flash Deals</a>
      <span style="opacity:.65;">Free Shipping over <?= money(FREE_SHIPPING_THRESHOLD) ?></span>
    </div>
  </div>
</div>

<!-- Sticky Glassmorphism Navbar -->
<header class="navbar" id="mainNavbar">
  <div class="container nav-inner">
    <button type="button" class="icon-btn mobile-menu-btn" id="openMobileMenu" aria-label="Open menu">
      <i class="fa-solid fa-bars"></i>
    </button>

    <a href="<?= e(url('index.php')) ?>" class="brand">
      <span class="brand-mark"><i class="fa-solid fa-bag-shopping"></i></span>
      <span class="brand-text">Nova<span>Mart</span></span>
    </a>

    <!-- Smart Auto-Suggest Search Bar -->
    <div class="search-wrap" id="searchWrap">
      <form class="search-form" action="<?= e(url('category.php')) ?>" method="get" autocomplete="off">
        <input type="text" name="q" id="smartSearchInput" placeholder="Search phones, earbuds, sneakers, brands..." value="<?= e($_GET['q'] ?? '') ?>">
        <button type="submit" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
      </form>
      <div class="search-dropdown" id="searchDropdown"></div>
    </div>

    <!-- Navigation Actions -->
    <div class="nav-actions">
      <!-- Language Switcher (English / Sinhala) -->
      <button type="button" class="icon-btn" id="langToggle" title="Switch Language (English / සිංහල)" style="font-size:0.75rem;font-weight:700;width:auto;padding:0 10px;">
        සිං
      </button>

      <!-- Dark / Light Theme Toggle -->
      <button type="button" class="icon-btn" id="themeToggle" title="Toggle Dark/Light Theme" aria-label="Toggle Theme">
        <i class="fa-solid fa-sun" id="themeIcon"></i>
      </button>

      <!-- Track Order shortcut -->
      <a href="<?= e(url('track.php')) ?>" class="icon-btn" title="Track Order">
        <i class="fa-solid fa-truck-fast"></i>
      </a>

      <!-- Wishlist -->
      <a href="<?= e($activeUser ? url('customer/dashboard.php?tab=wishlist') : url('customer/login.php')) ?>" class="icon-btn" title="Wishlist">
        <i class="fa-regular fa-heart"></i>
        <?php if (count($navWishIds) > 0): ?>
          <span class="badge-count" id="wishBadge"><?= count($navWishIds) ?></span>
        <?php endif; ?>
      </a>

      <!-- Cart Drawer Button -->
      <button type="button" class="icon-btn" id="openCartDrawer" title="Shopping Cart" aria-label="Open Cart">
        <i class="fa-solid fa-cart-shopping"></i>
        <span class="badge-count" id="cartBadge" style="<?= $navCartCount > 0 ? '' : 'display:none;' ?>"><?= $navCartCount ?></span>
      </button>

      <!-- Customer Auth Only (Staff portals are discreetly in footer) -->
      <?php if ($activeUser): ?>
        <a href="<?= e(url(role_dashboard_path($activeUser['role']))) ?>" class="btn btn-outline btn-sm">
          <?php if (!empty($activeUser['avatar'])): ?>
            <img src="<?= e($activeUser['avatar']) ?>" alt="" style="width:22px;height:22px;border-radius:50%;object-fit:cover;">
          <?php else: ?>
            <i class="fa-solid fa-circle-user" style="color:var(--accent-cyan);"></i>
          <?php endif; ?>
          <span><?= e(explode(' ', $activeUser['name'])[0]) ?></span>
        </a>
        <a href="<?= e(url('logout.php')) ?>" class="icon-btn" title="Logout">
          <i class="fa-solid fa-right-from-bracket"></i>
        </a>
      <?php else: ?>
        <a href="<?= e(url('customer/login.php')) ?>" class="btn btn-primary btn-sm btn-ripple">
          <i class="fa-regular fa-user"></i> Sign In
        </a>
      <?php endif; ?>
    </div>
  </div>
</header>

<!-- Collapsible Mobile Side Menu -->
<div class="drawer-backdrop" id="mobileMenuBackdrop"></div>
<aside class="mobile-drawer" id="mobileMenuDrawer" aria-label="Mobile Menu">
  <div class="drawer-head">
    <strong style="font-size:1.05rem;">Menu</strong>
    <button type="button" class="icon-btn" id="closeMobileMenu" aria-label="Close menu">
      <i class="fa-solid fa-xmark"></i>
    </button>
  </div>
  <nav class="mobile-nav-list">
    <a href="<?= e(url('index.php')) ?>"><i class="fa-solid fa-house"></i> Home</a>
    <a href="<?= e(url('category.php')) ?>"><i class="fa-solid fa-grid-2"></i> All Products</a>
    <a href="<?= e(url('category.php?flash=1')) ?>"><i class="fa-solid fa-bolt"></i> Flash Deals</a>
    <a href="<?= e(url('track.php')) ?>"><i class="fa-solid fa-truck-fast"></i> Track Order</a>
    <a href="<?= e(url('customer/cart.php')) ?>"><i class="fa-solid fa-cart-shopping"></i> My Cart (<?= $navCartCount ?>)</a>
    <?php if ($activeUser): ?>
      <a href="<?= e(url(role_dashboard_path($activeUser['role']))) ?>"><i class="fa-solid fa-user"></i> My Account</a>
      <a href="<?= e(url('customer/claims.php')) ?>"><i class="fa-solid fa-rotate-left"></i> Refunds &amp; Warranty</a>
      <a href="<?= e(url('logout.php')) ?>" style="color:#f87171;"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
    <?php else: ?>
      <a href="<?= e(url('customer/login.php')) ?>"><i class="fa-solid fa-right-to-bracket"></i> Sign In</a>
      <a href="<?= e(url('customer/register.php')) ?>"><i class="fa-solid fa-user-plus"></i> Register</a>
    <?php endif; ?>
    <hr style="border-color:var(--border);margin:8px 0;">
    <a href="<?= e(url('category.php?slug=electronics')) ?>"><i class="fa-solid fa-mobile-screen"></i> Electronics</a>
    <a href="<?= e(url('category.php?slug=fashion')) ?>"><i class="fa-solid fa-shirt"></i> Fashion</a>
    <a href="<?= e(url('category.php?slug=home-living')) ?>"><i class="fa-solid fa-couch"></i> Home &amp; Living</a>
    <a href="<?= e(url('category.php?slug=gaming')) ?>"><i class="fa-solid fa-gamepad"></i> Gaming</a>
    <a href="<?= e(url('category.php?slug=beauty-care')) ?>"><i class="fa-solid fa-spa"></i> Beauty &amp; Care</a>
    <a href="<?= e(url('category.php?slug=sports-fitness')) ?>"><i class="fa-solid fa-dumbbell"></i> Sports &amp; Fitness</a>
  </nav>
</aside>

<!-- Slide-Over Cart Drawer -->
<div class="drawer-backdrop" id="cartBackdrop"></div>
<aside class="drawer" id="cartDrawer" aria-label="Shopping Cart Drawer">
  <div class="drawer-head">
    <h3 style="margin:0;display:flex;align-items:center;gap:10px;">
      <i class="fa-solid fa-cart-shopping" style="color:var(--accent-cyan);"></i> Your Cart
    </h3>
    <button type="button" class="icon-btn" id="closeCartDrawer" aria-label="Close Cart">
      <i class="fa-solid fa-xmark"></i>
    </button>
  </div>
  <div class="drawer-body" id="cartDrawerBody">
    <div style="text-align:center;color:var(--text-muted);padding:40px 10px;">Loading cart...</div>
  </div>
  <div class="drawer-foot">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
      <span style="color:var(--text-muted);">Subtotal</span>
      <strong style="font-size:1.2rem;" id="cartDrawerSubtotal"><?= money(0) ?></strong>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
      <a href="<?= e(url('customer/cart.php')) ?>" class="btn btn-outline">View Cart</a>
      <a href="<?= e(url('customer/checkout.php')) ?>" class="btn btn-primary btn-ripple">Checkout</a>
    </div>
  </div>
</aside>

<!-- Toast Notification Container -->
<div class="toast-container" id="toastContainer"></div>

<?php if (!empty($flashes)): ?>
  <script>
    window.__INITIAL_FLASHES__ = <?= json_encode($flashes, JSON_UNESCAPED_UNICODE) ?>;
  </script>
<?php endif; ?>
