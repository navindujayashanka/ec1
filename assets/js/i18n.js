// Simple client-side English / Sinhala (i18n) switcher saved in localStorage
(function () {
  const dict = {
    si: {
      'Track Order': 'ඇණවුම සොයන්න',
      'Flash Deals': 'විශේෂ දීමනා',
      'Sign In': 'පිවිසෙන්න',
      'Your Cart': 'ඔබේ කරත්තය',
      'View Cart': 'කරත්තය බලන්න',
      'Checkout': 'ගෙවීම් කරන්න',
      'Subtotal': 'උප එකතුව',
      'Shop by Category': 'වර්ග අනුව සොයන්න',
      'Picked For You': 'ඔබ සඳහා තෝරාගත්',
      'Special Offers & Seasonal Deals': 'විශේෂ දීමනා සහ උත්සව වට්ටම්',
      'View All': 'සියල්ල බලන්න',
      'See All Deals': 'සියලු දීමනා බලන්න',
      'Add to Cart': 'කරත්තයට එක් කරන්න',
      'Load More Picks': 'තවත් බලන්න',
      'Ask AI': 'AI අසන්න',
      'Home': 'මුල් පිටුව',
      'All Products': 'සියලු භාණ්ඩ',
      'My Account': 'මගේ ගිණුම',
      'Sign Out': 'ඉවත් වන්න',
      'Register': 'ලියාපදිංචි වන්න',
      'Customer Care': 'පාරිභෝගික සේවා',
      'Explore Store': 'වෙළඳසැල',
      'Safe Payments': 'ආරක්ෂිත ගෙවීම්',
      'Search products...': 'භාණ්ඩ, වෙළඳ නාම සොයන්න...',
    },
  };

  function getLang() {
    try { return localStorage.getItem('nm_lang') || 'en'; } catch (e) { return 'en'; }
  }

  function applyLang(lang) {
    document.documentElement.setAttribute('data-lang', lang);
    const btn = document.getElementById('langToggle');
    if (btn) btn.textContent = lang === 'si' ? 'EN' : 'සිං';

    const searchInput = document.getElementById('smartSearchInput');
    if (searchInput) {
      if (!searchInput.dataset.origPlaceholder) {
        searchInput.dataset.origPlaceholder = searchInput.placeholder;
      }
      searchInput.placeholder = lang === 'si'
        ? dict.si['Search products...']
        : searchInput.dataset.origPlaceholder;
    }

    // Translate matching short text nodes safely
    const selectors = 'a, button, h2, h3, h4, .section-title, .drawer-head h3';
    document.querySelectorAll(selectors).forEach((el) => {
      if (el.children.length > 1) return;
      const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
      let node;
      while ((node = walker.nextNode())) {
        const raw = node.nodeValue.trim();
        if (!raw) continue;
        if (!node._origText) node._origText = raw;
        if (lang === 'si' && dict.si[node._origText]) {
          node.nodeValue = node.nodeValue.replace(raw, dict.si[node._origText]);
        } else if (lang === 'en' && node._origText) {
          node.nodeValue = node.nodeValue.replace(raw, node._origText);
        }
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    applyLang(getLang());
    document.getElementById('langToggle')?.addEventListener('click', () => {
      const next = getLang() === 'si' ? 'en' : 'si';
      try { localStorage.setItem('nm_lang', next); } catch (e) {}
      applyLang(next);
      if (window.showToast) {
        showToast(next === 'si' ? 'භාෂාව: සිංහල' : 'Language: English', 'info', 1800);
      }
    });
  });
})();
