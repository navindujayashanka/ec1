/**
 * NovaMart Core Frontend Logic
 * - Dark/Light Theme Toggle (localStorage)
 * - Toast Notification System
 * - Smart Auto-Suggest Search Bar
 * - Slide-over Cart Drawer & AJAX Add/Update/Remove Cart
 * - AJAX Wishlist Toggle
 * - "Load More" Recommendations with Skeleton Shimmer
 * - Secret Staff Portal Toggle in Footer
 */
(function () {
  'use strict';

  const base = document.querySelector('meta[name="app-base"]')?.content || '';
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

  window.NM = {
    base,
    csrf,
    api(path) {
      return `${base}/api/${path.replace(/^\/+/, '')}`;
    },
    url(path) {
      return `${base}/${path.replace(/^\/+/, '')}`;
    },
    money(v) {
      return 'Rs. ' + Math.round(Number(v || 0)).toLocaleString();
    },
    esc(str) {
      const d = document.createElement('div');
      d.textContent = str ?? '';
      return d.innerHTML;
    },
  };

  // Toast Notification System
  window.showToast = function (message, type = 'info', duration = 3400) {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const icons = {
      success: 'fa-circle-check',
      error: 'fa-circle-exclamation',
      warning: 'fa-triangle-exclamation',
      info: 'fa-circle-info',
    };
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `<i class="fa-solid ${icons[type] || icons.info}" style="margin-top:2px;font-size:1.05rem;"></i><div>${NM.esc(message)}</div>`;
    container.appendChild(toast);

    setTimeout(() => {
      toast.classList.add('leaving');
      setTimeout(() => toast.remove(), 320);
    }, duration);
  };

  // Show PHP session flashes as animated toasts
  if (Array.isArray(window.__INITIAL_FLASHES__)) {
    window.__INITIAL_FLASHES__.forEach((f) => showToast(f.message, f.type || 'info'));
  }

  // Theme Toggle (Dark / Light)
  function initThemeToggle() {
    const btn = document.getElementById('themeToggle');
    const icon = document.getElementById('themeIcon');
    if (!btn || !icon) return;

    function syncIcon() {
      const cur = document.documentElement.getAttribute('data-theme') || 'dark';
      icon.className = cur === 'dark' ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
    }
    syncIcon();

    btn.addEventListener('click', () => {
      const cur = document.documentElement.getAttribute('data-theme') || 'dark';
      const next = cur === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next);
      try { localStorage.setItem('nm_theme', next); } catch (e) {}
      syncIcon();
      showToast(`Switched to ${next} mode`, 'info', 1800);
    });
  }

  // Cart Drawer & AJAX Cart Operations
  function updateCartBadge(count) {
    const badge = document.getElementById('cartBadge');
    if (!badge) return;
    badge.textContent = count;
    badge.style.display = count > 0 ? 'grid' : 'none';
  }

  async function refreshCartDrawer() {
    const body = document.getElementById('cartDrawerBody');
    const subEl = document.getElementById('cartDrawerSubtotal');
    if (!body) return;

    try {
      const res = await fetch(NM.api('cart.php?action=get'));
      const data = await res.json();
      if (!data.ok) return;

      updateCartBadge(data.count);
      if (subEl) subEl.textContent = NM.money(data.subtotal);

      if (!data.items.length) {
        body.innerHTML = `<div style="text-align:center;padding:50px 16px;color:var(--text-muted);">
          <i class="fa-solid fa-bag-shopping" style="font-size:2.4rem;opacity:.35;margin-bottom:12px;"></i>
          <p style="margin:0;">Your cart is empty.</p>
          <a href="${NM.url('index.php#flash-deals')}" class="btn btn-primary btn-sm" style="margin-top:14px;">Explore Deals</a>
        </div>`;
        return;
      }

      body.innerHTML = data.items.map((it) => `
        <div class="cart-mini-item">
          <img src="${NM.esc(it.image_url)}" alt="${NM.esc(it.title)}">
          <div style="flex:1;min-width:0;">
            <a href="${NM.url('product.php?id=' + it.product_id)}" style="font-weight:700;font-size:.86rem;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${NM.esc(it.title)}</a>
            <div style="color:var(--accent-cyan);font-weight:700;font-size:.86rem;margin:3px 0;">${NM.money(it.price)}</div>
            <div style="display:flex;align-items:center;gap:8px;margin-top:6px;">
              <button type="button" class="btn btn-outline btn-sm cart-qty-btn" data-id="${it.id}" data-qty="${it.quantity - 1}" style="padding:2px 9px;">−</button>
              <span style="font-size:.86rem;font-weight:700;">${it.quantity}</span>
              <button type="button" class="btn btn-outline btn-sm cart-qty-btn" data-id="${it.id}" data-qty="${it.quantity + 1}" style="padding:2px 9px;">+</button>
              <button type="button" class="btn btn-ghost btn-sm cart-del-btn" data-id="${it.id}" style="margin-left:auto;color:#f87171;" title="Remove">
                <i class="fa-solid fa-trash"></i>
              </button>
            </div>
          </div>
        </div>
      `).join('');
    } catch (e) {
      body.innerHTML = '<div style="padding:20px;color:#f87171;">Failed to load cart.</div>';
    }
  }

  function openDrawer() {
    document.getElementById('cartDrawer')?.classList.add('open');
    document.getElementById('cartBackdrop')?.classList.add('open');
    refreshCartDrawer();
  }

  function closeDrawer() {
    document.getElementById('cartDrawer')?.classList.remove('open');
    document.getElementById('cartBackdrop')?.classList.remove('open');
  }

  window.nmAddToCart = async function (productId, qty = 1, sourceEl = null, imgSrc = '') {
    try {
      const fd = new FormData();
      fd.append('action', 'add');
      fd.append('product_id', productId);
      fd.append('quantity', qty);
      fd.append('csrf_token', csrf);

      const res = await fetch(NM.api('cart.php'), { method: 'POST', body: fd });
      const data = await res.json();
      if (data.ok) {
        if (imgSrc && sourceEl && window.nmFlyToCart) {
          window.nmFlyToCart(imgSrc, sourceEl);
        }
        updateCartBadge(data.count);
        showToast(data.message || 'Added to cart!', 'success');
      } else {
        showToast(data.error || 'Could not add item', 'error');
      }
    } catch (e) {
      showToast('Network error while adding to cart.', 'error');
    }
  };

  document.addEventListener('click', async (e) => {
    const addBtn = e.target.closest('.add-to-cart-btn');
    if (addBtn) {
      e.preventDefault();
      const pid = addBtn.dataset.productId;
      const qty = parseInt(addBtn.dataset.qty || '1', 10);
      const img = addBtn.dataset.productImg || '';
      await window.nmAddToCart(pid, qty, addBtn, img);
      return;
    }

    const qtyBtn = e.target.closest('.cart-qty-btn');
    if (qtyBtn) {
      const fd = new FormData();
      fd.append('action', 'update');
      fd.append('cart_id', qtyBtn.dataset.id);
      fd.append('quantity', qtyBtn.dataset.qty);
      fd.append('csrf_token', csrf);
      await fetch(NM.api('cart.php'), { method: 'POST', body: fd });
      refreshCartDrawer();
      return;
    }

    const delBtn = e.target.closest('.cart-del-btn');
    if (delBtn) {
      const fd = new FormData();
      fd.append('action', 'remove');
      fd.append('cart_id', delBtn.dataset.id);
      fd.append('csrf_token', csrf);
      await fetch(NM.api('cart.php'), { method: 'POST', body: fd });
      refreshCartDrawer();
      showToast('Item removed from cart', 'info', 2000);
      return;
    }

    const wishBtn = e.target.closest('[data-wish-id]');
    if (wishBtn) {
      e.preventDefault();
      const fd = new FormData();
      fd.append('product_id', wishBtn.dataset.wishId);
      fd.append('csrf_token', csrf);
      try {
        const res = await fetch(NM.api('wishlist.php'), { method: 'POST', body: fd });
        const data = await res.json();
        if (data.auth_required) {
          showToast('Please sign in to save items to your wishlist.', 'warning');
          setTimeout(() => { window.location.href = NM.url('customer/login.php'); }, 900);
          return;
        }
        if (data.ok) {
          wishBtn.classList.toggle('active', data.saved);
          const ic = wishBtn.querySelector('i');
          if (ic) ic.className = data.saved ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
          showToast(data.saved ? 'Saved to wishlist ❤️' : 'Removed from wishlist', 'success', 2200);
        }
      } catch (err) {
        showToast('Could not update wishlist', 'error');
      }
    }
  });

  // Local-in-Browser Daraz-Like Instant Search (0ms Latency + Offers + History)
  function initSmartSearch() {
    const input = document.getElementById('smartSearchInput');
    const dropdown = document.getElementById('searchDropdown');
    if (!input || !dropdown) return;

    const CACHE_KEY = 'nm_local_search_idx_v2';
    const HIST_KEY = 'nm_recent_searches';
    let index = { products: [], offers: [], categories: [], trending: [] };

    // Load cached index immediately for instant startup
    try {
      const cached = JSON.parse(localStorage.getItem(CACHE_KEY) || 'null');
      if (cached && Array.isArray(cached.products)) index = cached;
    } catch (e) {}

    // Refresh local index in background
    fetch(NM.api('search_index.php'))
      .then((r) => r.json())
      .then((data) => {
        if (data && data.ok) {
          index = data;
          try { localStorage.setItem(CACHE_KEY, JSON.stringify(data)); } catch (e) {}
        }
      })
      .catch(() => {});

    function getRecent() {
      try { return JSON.parse(localStorage.getItem(HIST_KEY) || '[]'); } catch (e) { return []; }
    }
    function saveRecent(term) {
      const clean = term.trim();
      if (!clean) return;
      const list = [clean, ...getRecent().filter((x) => x.toLowerCase() !== clean.toLowerCase())].slice(0, 5);
      try { localStorage.setItem(HIST_KEY, JSON.stringify(list)); } catch (e) {}
    }

    function renderLocal(rawQ) {
      const q = rawQ.trim().toLowerCase();
      const terms = q.split(/\s+/).filter(Boolean);
      const recent = getRecent();

      let matchedOffers = index.offers || [];
      let matchedProducts = index.products || [];
      let matchedCats = index.categories || [];

      if (terms.length) {
        matchedOffers = matchedOffers.filter((o) => {
          const hay = `${o.title} ${o.badge} ${o.subtitle} ${o.coupon_code || ''} ${o.discount_text}`.toLowerCase();
          return terms.every((t) => hay.includes(t));
        });
        matchedProducts = matchedProducts.filter((p) => {
          const hay = `${p.title} ${p.brand || ''} ${p.tags || ''} ${p.category_name || ''}`.toLowerCase();
          return terms.every((t) => hay.includes(t));
        });
        matchedCats = matchedCats.filter((c) => c.name.toLowerCase().includes(q));
      }

      let html = '';

      // Instant Offer Banners (Christmas, Seasonal, Flash)
      if (matchedOffers.length) {
        html += `<div style="padding:10px 14px;border-bottom:1px solid var(--border);background:linear-gradient(90deg,rgba(236,72,153,.12),rgba(6,182,212,.08));">
          <div style="font-size:.68rem;font-weight:800;color:var(--accent-rose);letter-spacing:.05em;margin-bottom:6px;">🎉 MATCHING PROMOTIONAL OFFERS</div>
          <div style="display:flex;flex-direction:column;gap:6px;">
            ${matchedOffers.slice(0, 3).map((o) => `
              <a href="${NM.url(o.link_url)}" style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:7px 10px;border-radius:10px;background:var(--surface-2);border:1px solid var(--border);">
                <div style="min-width:0;">
                  <strong style="font-size:.82rem;">${NM.esc(o.title)}</strong>
                  <div style="font-size:.72rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${NM.esc(o.discount_text)}${o.coupon_code ? ' · Code: ' + NM.esc(o.coupon_code) : ''}</div>
                </div>
                <span class="pill pill-rose" style="font-size:.65rem;">CLAIM</span>
              </a>
            `).join('')}
          </div>
        </div>`;
      }

      // Recent + Trending chips
      const chips = q ? [] : [...new Set([...recent, ...(index.trending || [])])].slice(0, 8);
      if (chips.length) {
        html += `<div class="search-trending">
          <span style="width:100%;font-size:.7rem;color:var(--text-subtle);font-weight:700;text-transform:uppercase;">${recent.length ? 'Recent & Trending Searches' : 'Trending Searches'}</span>
          ${chips.map((t) => `<span class="trend-chip" data-trend="${NM.esc(t)}"><i class="fa-solid fa-fire" style="color:var(--accent-amber);"></i> ${NM.esc(t)}</span>`).join('')}
        </div>`;
      }

      // Matching categories
      if (q && matchedCats.length) {
        html += `<div class="search-trending">
          ${matchedCats.slice(0, 4).map((c) => `<a href="${NM.url('category.php?slug=' + c.slug)}" class="trend-chip"><i class="fa-solid ${NM.esc(c.icon)}"></i> ${NM.esc(c.name)}</a>`).join('')}
        </div>`;
      }

      // Matching products
      if (matchedProducts.length) {
        html += matchedProducts.slice(0, 7).map((p) => `
          <a class="search-item" href="${NM.url('product.php?id=' + p.id)}">
            <img src="${NM.esc(p.image_url)}" alt="${NM.esc(p.title)}">
            <div style="flex:1;min-width:0;">
              <div style="font-weight:700;font-size:.87rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${NM.esc(p.title)}</div>
              <div style="font-size:.75rem;color:var(--text-muted);display:flex;gap:6px;align-items:center;">
                <span>${NM.esc(p.brand || p.category_name || '')}</span>
                ${p.discount > 0 ? `<span class="pill pill-amber" style="padding:1px 6px;font-size:.66rem;">-${p.discount}%</span>` : ''}
                ${p.is_flash_sale == 1 ? `<span class="pill pill-rose" style="padding:1px 6px;font-size:.66rem;">FLASH</span>` : ''}
              </div>
            </div>
            <strong style="color:var(--accent-cyan);font-size:.86rem;">${NM.money(p.price)}</strong>
          </a>
        `).join('');
      } else if (q) {
        html += `<div style="padding:20px;text-align:center;color:var(--text-muted);font-size:.88rem;">No local matches for "${NM.esc(rawQ)}". Press Enter to run a full catalog search.</div>`;
      }

      html += `<div style="padding:6px 14px;font-size:.68rem;color:var(--text-subtle);background:var(--surface-2);display:flex;justify-content:flex-end;">
        <span>${matchedProducts.length} items</span>
      </div>`;

      dropdown.innerHTML = html;
      dropdown.classList.add('open');
    }

    input.addEventListener('focus', () => renderLocal(input.value));
    input.addEventListener('input', () => renderLocal(input.value));
    input.closest('form')?.addEventListener('submit', () => saveRecent(input.value));

    dropdown.addEventListener('click', (e) => {
      const chip = e.target.closest('[data-trend]');
      if (chip) {
        input.value = chip.dataset.trend;
        saveRecent(input.value);
        renderLocal(input.value);
      }
    });

    document.addEventListener('click', (e) => {
      if (!e.target.closest('#searchWrap')) {
        dropdown.classList.remove('open');
      }
    });
  }

  // Load More Recommendations (Infinite-style AJAX)
  function initLoadMore() {
    const btn = document.getElementById('loadMoreBtn');
    const grid = document.getElementById('pickedForYouGrid');
    if (!btn || !grid) return;

    btn.addEventListener('click', async () => {
      const offset = parseInt(btn.dataset.offset || '8', 10);
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Loading...';

      // Insert skeleton placeholders
      const skels = [];
      for (let i = 0; i < 4; i++) {
        const s = document.createElement('div');
        s.className = 'product-card';
        s.innerHTML = '<div class="skeleton" style="height:220px;"></div><div style="padding:14px;"><div class="skeleton" style="height:16px;margin-bottom:8px;"></div><div class="skeleton" style="height:16px;width:65%;"></div></div>';
        grid.appendChild(s);
        skels.push(s);
      }

      try {
        const res = await fetch(NM.api(`recommendations.php?offset=${offset}&limit=6`));
        const data = await res.json();
        skels.forEach((s) => s.remove());

        if (data.ok && data.html) {
          grid.insertAdjacentHTML('beforeend', data.html);
          window.nmObserveReveals(grid);
          window.nmBindTilt(grid);
          btn.dataset.offset = String(offset + data.count);
        }
        if (!data.has_more) {
          btn.style.display = 'none';
        } else {
          btn.disabled = false;
          btn.innerHTML = '<i class="fa-solid fa-plus"></i> Load More Picks';
        }
      } catch (e) {
        skels.forEach((s) => s.remove());
        btn.disabled = false;
        btn.innerHTML = 'Try Again';
      }
    });
  }

  // Secret Staff Portal Toggle (Footer)
  function initSecretPortals() {
    const wrap = document.getElementById('secretPortals');
    const toggle = document.getElementById('secretPortalToggle');
    if (!wrap || !toggle) return;
    toggle.addEventListener('click', () => {
      wrap.classList.toggle('revealed');
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initThemeToggle();
    initSmartSearch();
    initLoadMore();
    initSecretPortals();

    document.getElementById('openCartDrawer')?.addEventListener('click', openDrawer);
    document.getElementById('closeCartDrawer')?.addEventListener('click', closeDrawer);
    document.getElementById('cartBackdrop')?.addEventListener('click', closeDrawer);

    // Mobile side menu drawer
    const mOpen = document.getElementById('openMobileMenu');
    const mClose = document.getElementById('closeMobileMenu');
    const mBack = document.getElementById('mobileMenuBackdrop');
    const mDrawer = document.getElementById('mobileMenuDrawer');
    function closeMobile() {
      mDrawer?.classList.remove('open');
      mBack?.classList.remove('open');
    }
    mOpen?.addEventListener('click', () => {
      mDrawer?.classList.add('open');
      mBack?.classList.add('open');
    });
    mClose?.addEventListener('click', closeMobile);
    mBack?.addEventListener('click', closeMobile);
  });
})();
