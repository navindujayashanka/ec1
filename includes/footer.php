<?php
// Site footer with hidden staff portal buttons and AI chat box
?>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-col">
        <a href="<?= e(url('index.php')) ?>" class="brand" style="margin-bottom:12px;display:inline-flex;">
          <span class="brand-mark"><i class="fa-solid fa-bag-shopping"></i></span>
          <span class="brand-text">Nova<span>Mart</span></span>
        </a>
        <p style="color:var(--text-muted);font-size:0.88rem;max-width:300px;margin:8px 0 16px;">
          Simple online shop with live order traking, easy returns and fast delivery all over Sri Lanka.
        </p>
        <div style="display:flex;gap:10px;">
          <span class="pill pill-cyan"><i class="fa-solid fa-shield-halved"></i> Buyer Protection</span>
          <span class="pill pill-amber"><i class="fa-solid fa-bolt"></i> Express Delivery</span>
        </div>
      </div>

      <div class="footer-col">
        <h4>Customer Care</h4>
        <ul>
          <li><a href="<?= e(url('track.php')) ?>">Track Your Order</a></li>
          <li><a href="<?= e(url('customer/orders.php')) ?>">Order History</a></li>
          <li><a href="<?= e(url('customer/cart.php')) ?>">Shopping Cart</a></li>
          <li><a href="<?= e(url('customer/dashboard.php?tab=wishlist')) ?>">Saved Wishlist</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Explore Store</h4>
        <ul>
          <li><a href="<?= e(url('category.php?slug=electronics')) ?>">Electronics &amp; Phones</a></li>
          <li><a href="<?= e(url('category.php?slug=fashion')) ?>">Fashion &amp; Sneakers</a></li>
          <li><a href="<?= e(url('category.php?slug=gaming')) ?>">Gaming Gear</a></li>
          <li><a href="<?= e(url('category.php?flash=1')) ?>">Mega Flash Deals</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Safe Payments</h4>
        <p style="color:var(--text-muted);font-size:0.85rem;margin-top:0;">Cash on Delivery, Visa/Mastercard Checkout, and Verified Bank Transfer Slip Uploads.</p>
        <div style="display:flex;gap:10px;font-size:1.5rem;color:var(--text-muted);">
          <i class="fa-brands fa-cc-visa"></i>
          <i class="fa-brands fa-cc-mastercard"></i>
          <i class="fa-solid fa-money-bill-wave"></i>
          <i class="fa-solid fa-building-columns"></i>
        </div>
      </div>
    </div>

    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</span>

      <!-- Hidden portal links (only show on lock icon hover/click) -->
      <div class="secret-portals" id="secretPortals" title="Authorized Portal Access">
        <div class="secret-links">
          <a href="<?= e(url('seller/login.php')) ?>" class="secret-btn"><i class="fa-solid fa-store" style="color:var(--accent-amber);"></i> Seller</a>
          <a href="<?= e(url('rider/login.php')) ?>" class="secret-btn"><i class="fa-solid fa-motorcycle" style="color:var(--accent-cyan);"></i> Delivery</a>
          <a href="<?= e(url('staff/login.php')) ?>" class="secret-btn"><i class="fa-solid fa-headset" style="color:#a5b4fc;"></i> Staff</a>
          <a href="<?= e(url('admin/login.php')) ?>" class="secret-btn"><i class="fa-solid fa-user-shield" style="color:var(--accent-rose);"></i> Admin</a>
          <a href="<?= e(url('developer.php')) ?>" class="secret-btn"><i class="fa-solid fa-terminal" style="color:#34d399;"></i> Dev</a>
        </div>
        <button type="button" class="secret-toggle" id="secretPortalToggle" aria-label="Staff Portal Access" title="Staff Access">
          <i class="fa-solid fa-lock" style="font-size:0.75rem;"></i>
        </button>
      </div>
    </div>
  </div>
</footer>

<!-- Floating AI Bot Button (clean bot icon only) -->
<button type="button" class="ai-fab" id="aiFab" aria-label="Open Nova AI Bot" title="Nova AI" style="width:52px;height:52px;padding:0;justify-content:center;border-radius:50%;">
  <i class="fa-solid fa-robot" style="font-size:1.25rem;"></i>
</button>

<section class="ai-panel" id="aiPanel" aria-label="Nova AI Chat">
  <div class="ai-head">
    <div style="display:flex;align-items:center;gap:10px;">
      <div style="width:36px;height:36px;border-radius:10px;background:rgba(255,255,255,.2);display:grid;place-items:center;">
        <i class="fa-solid fa-robot"></i>
      </div>
      <div>
        <strong style="display:block;font-size:0.95rem;">Nova AI</strong>
        <span style="font-size:0.72rem;opacity:0.9;">Store Assistant</span>
      </div>
    </div>
    <button type="button" id="aiClose" style="background:rgba(255,255,255,.18);border:none;color:#fff;width:30px;height:30px;border-radius:8px;cursor:pointer;">
      <i class="fa-solid fa-xmark"></i>
    </button>
  </div>
  <div class="ai-messages" id="aiMessages">
    <div class="ai-msg bot">
      Hi! I'm <strong>Nova AI</strong>. Ask me for deals, products (like <em>"phone under 50000"</em>), or tap a quick button below!
    </div>
  </div>
  <div class="ai-quick-chips">
    <button type="button" class="trend-chip ai-chip" data-q="Select my order">📦 My orders</button>
    <button type="button" class="trend-chip ai-chip" data-q="My order is delayed">⏰ Delayed order</button>
    <button type="button" class="trend-chip ai-chip" data-q="I want a refund">💸 Refund</button>
    <button type="button" class="trend-chip ai-chip" data-q="Warranty claim">🛡️ Warranty</button>
    <button type="button" class="trend-chip ai-chip" data-q="Christmas offers">🎄 Offers</button>
    <button type="button" class="trend-chip ai-chip" data-q="Show me flash deals">⚡ Flash deals</button>
  </div>
  <form class="ai-input-bar" id="aiForm">
    <input type="text" id="aiInput" placeholder="Ask Nova AI..." autocomplete="off">
    <button type="submit" class="btn btn-primary btn-sm" style="border-radius:999px;padding:0 14px;">
      <i class="fa-solid fa-paper-plane"></i>
    </button>
  </form>
</section>

<!-- Scripts -->
<script src="<?= e(url('assets/js/i18n.js')) ?>"></script>
<script src="<?= e(url('assets/js/animations.js')) ?>"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<script src="<?= e(url('assets/js/assistant.js')) ?>"></script>
</body>
</html>
