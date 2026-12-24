// UI animations: scroll reveal, 3D card tilt, button ripple, fly to cart, countdown, slider
(function () {
  'use strict';

  // Scroll Reveal
  const revealObserver = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          revealObserver.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.08 }
  );

  window.nmObserveReveals = function (root = document) {
    root.querySelectorAll('.reveal:not(.is-visible)').forEach((el) => revealObserver.observe(el));
  };

  // 3D Product Tilt
  window.nmBindTilt = function (root = document) {
    if (window.matchMedia('(pointer: coarse)').matches) return;
    root.querySelectorAll('.tilt-card').forEach((card) => {
      if (card.dataset.tiltBound) return;
      card.dataset.tiltBound = '1';
      card.addEventListener('mousemove', (e) => {
        const r = card.getBoundingClientRect();
        const x = (e.clientX - r.left) / r.width - 0.5;
        const y = (e.clientY - r.top) / r.height - 0.5;
        card.style.transform = `perspective(900px) rotateY(${x * 6}deg) rotateX(${-y * 6}deg) translateY(-5px)`;
      });
      card.addEventListener('mouseleave', () => {
        card.style.transform = '';
      });
    });
  };

  // Button Ripple Effect
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.btn-ripple');
    if (!btn) return;
    const rect = btn.getBoundingClientRect();
    const circle = document.createElement('span');
    const size = Math.max(rect.width, rect.height);
    circle.className = 'ripple-circle';
    circle.style.width = circle.style.height = `${size}px`;
    circle.style.left = `${e.clientX - rect.left - size / 2}px`;
    circle.style.top = `${e.clientY - rect.top - size / 2}px`;
    btn.appendChild(circle);
    setTimeout(() => circle.remove(), 650);
  });

  // Flying Image Bezier Curve to Cart Icon
  window.nmFlyToCart = function (imgSrc, sourceEl) {
    const cartBtn = document.getElementById('openCartDrawer');
    if (!cartBtn || !sourceEl) return;

    const startRect = sourceEl.getBoundingClientRect();
    const endRect = cartBtn.getBoundingClientRect();

    const fly = document.createElement('img');
    fly.src = imgSrc;
    fly.className = 'flying-cart-img';
    fly.style.width = '72px';
    fly.style.height = '72px';
    fly.style.left = `${startRect.left + startRect.width / 2 - 36}px`;
    fly.style.top = `${startRect.top}px`;
    document.body.appendChild(fly);

    const sx = startRect.left + startRect.width / 2 - 36;
    const sy = startRect.top;
    const ex = endRect.left + endRect.width / 2 - 14;
    const ey = endRect.top + endRect.height / 2 - 14;
    const cx = (sx + ex) / 2;
    const cy = Math.min(sy, ey) - 140;

    const duration = 680;
    const t0 = performance.now();

    function frame(now) {
      const p = Math.min(1, (now - t0) / duration);
      const ease = 1 - Math.pow(1 - p, 3);
      const inv = 1 - ease;
      const x = inv * inv * sx + 2 * inv * ease * cx + ease * ease * ex;
      const y = inv * inv * sy + 2 * inv * ease * cy + ease * ease * ey;
      const scale = 1 - 0.72 * ease;

      fly.style.left = `${x}px`;
      fly.style.top = `${y}px`;
      fly.style.transform = `scale(${scale}) rotate(${ease * 22}deg)`;
      fly.style.opacity = p > 0.85 ? String(1 - (p - 0.85) / 0.15) : '1';

      if (p < 1) {
        requestAnimationFrame(frame);
      } else {
        fly.remove();
        const badge = document.getElementById('cartBadge');
        if (badge) {
          badge.classList.remove('anim-badge-bounce');
          void badge.offsetWidth;
          badge.classList.add('anim-badge-bounce');
        }
      }
    }
    requestAnimationFrame(frame);
  };

  // Animated KPI Count-up Numbers
  window.nmCountUp = function () {
    document.querySelectorAll('[data-count-to]').forEach((el) => {
      const target = parseFloat(el.dataset.countTo || '0');
      const prefix = el.dataset.prefix || '';
      const suffix = el.dataset.suffix || '';
      const decimals = parseInt(el.dataset.decimals || '0', 10);
      const dur = 1000;
      const start = performance.now();

      function tick(now) {
        const p = Math.min(1, (now - start) / dur);
        const eased = 1 - Math.pow(1 - p, 3);
        const val = target * eased;
        el.textContent = prefix + val.toLocaleString(undefined, {
          minimumFractionDigits: decimals,
          maximumFractionDigits: decimals,
        }) + suffix;
        if (p < 1) requestAnimationFrame(tick);
      }
      requestAnimationFrame(tick);
    });
  };

  // Countdown Timer (Top Bar + Flash Deals Section)
  function startTimers() {
    const timers = document.querySelectorAll('[data-hours]');
    if (!timers.length) return;
    const endKey = 'nm_flash_end_ts';
    let endTs = parseInt(localStorage.getItem(endKey) || '0', 10);
    if (!endTs || endTs < Date.now() + 60000) {
      endTs = Date.now() + 14 * 3600 * 1000 + 27 * 60 * 1000;
      localStorage.setItem(endKey, String(endTs));
    }

    function update() {
      let diff = Math.max(0, Math.floor((endTs - Date.now()) / 1000));
      const h = Math.floor(diff / 3600);
      diff %= 3600;
      const m = Math.floor(diff / 60);
      const s = diff % 60;
      timers.forEach((t) => {
        const hEl = t.querySelector('[data-unit="h"]');
        const mEl = t.querySelector('[data-unit="m"]');
        const sEl = t.querySelector('[data-unit="s"]');
        if (hEl) hEl.textContent = String(h).padStart(2, '0');
        if (mEl) mEl.textContent = String(m).padStart(2, '0');
        if (sEl) sEl.textContent = String(s).padStart(2, '0');
      });
    }
    update();
    setInterval(update, 1000);
  }

  // Hero Carousel
  function initHeroCarousel() {
    const carousel = document.getElementById('heroCarousel');
    if (!carousel) return;
    const slides = Array.from(carousel.querySelectorAll('.hero-slide'));
    const dots = Array.from(carousel.querySelectorAll('.hero-dot'));
    if (slides.length < 2) return;

    let idx = 0;
    let timer = null;

    function go(next) {
      idx = (next + slides.length) % slides.length;
      slides.forEach((s, i) => s.classList.toggle('active', i === idx));
      dots.forEach((d, i) => d.classList.toggle('active', i === idx));
    }

    function restart() {
      clearInterval(timer);
      timer = setInterval(() => go(idx + 1), 5500);
    }

    carousel.querySelector('.hero-arrow.prev')?.addEventListener('click', () => { go(idx - 1); restart(); });
    carousel.querySelector('.hero-arrow.next')?.addEventListener('click', () => { go(idx + 1); restart(); });
    dots.forEach((d, i) => d.addEventListener('click', () => { go(i); restart(); }));

    // Swipe support
    let startX = 0;
    carousel.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; }, { passive: true });
    carousel.addEventListener('touchend', (e) => {
      const dx = e.changedTouches[0].clientX - startX;
      if (Math.abs(dx) > 45) {
        go(dx < 0 ? idx + 1 : idx - 1);
        restart();
      }
    }, { passive: true });

    restart();
  }

  // Sticky Navbar Shadow
  window.addEventListener('scroll', () => {
    const nav = document.getElementById('mainNavbar');
    if (nav) nav.classList.toggle('scrolled', window.scrollY > 18);
  }, { passive: true });

  document.addEventListener('DOMContentLoaded', () => {
    window.nmObserveReveals();
    window.nmBindTilt();
    window.nmCountUp();
    startTimers();
    initHeroCarousel();
  });
})();
