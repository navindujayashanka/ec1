// Floating AI shopping chat widget
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', () => {
    const fab = document.getElementById('aiFab');
    const panel = document.getElementById('aiPanel');
    const closeBtn = document.getElementById('aiClose');
    const form = document.getElementById('aiForm');
    const input = document.getElementById('aiInput');
    const msgs = document.getElementById('aiMessages');

    if (!fab || !panel || !form || !input || !msgs) return;

    fab.addEventListener('click', () => {
      panel.classList.toggle('open');
      if (panel.classList.contains('open')) input.focus();
    });
    closeBtn?.addEventListener('click', () => panel.classList.remove('open'));

    function appendMsg(role, html) {
      const div = document.createElement('div');
      div.className = `ai-msg ${role}`;
      div.innerHTML = html;
      msgs.appendChild(div);
      msgs.scrollTop = msgs.scrollHeight;
      return div;
    }

    async function sendQuery(text) {
      const clean = text.trim();
      if (!clean) return;
      appendMsg('user', NM.esc(clean));
      input.value = '';

      const typing = appendMsg('bot', '<div class="typing-dots"><span></span><span></span><span></span></div>');

      try {
        const fd = new FormData();
        fd.append('message', clean);
        const res = await fetch(NM.api('assistant.php'), { method: 'POST', body: fd });
        const data = await res.json();
        typing.remove();

        if (!data.ok) {
          appendMsg('bot', 'Sorry, I hit a snag. Please try again in a second!');
          return;
        }

        let html = `<div>${NM.esc(data.reply).replace(/\n/g, '<br>')}</div>`;

        if (data.order) {
          const o = data.order;
          html += `<a href="${NM.url('track.php?t=' + encodeURIComponent(o.tracking_number))}" class="ai-card-mini" style="flex-direction:column;gap:4px;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <strong style="color:var(--accent-cyan);">${NM.esc(o.tracking_number)}</strong>
              <span class="pill pill-amber">${NM.esc(o.status_label)}</span>
            </div>
            <div style="font-size:.78rem;color:var(--text-muted);">Total: ${NM.money(o.total_amount)} · Tap for live timeline</div>
          </a>`;
        }

        if (Array.isArray(data.orders_list) && data.orders_list.length) {
          html += data.orders_list.map((o) => `
            <a href="${NM.url('track.php?t=' + encodeURIComponent(o.tracking_number))}" class="ai-card-mini" style="flex-direction:column;gap:3px;">
              <div style="display:flex;justify-content:space-between;align-items:center;">
                <strong style="font-size:.82rem;color:var(--accent-cyan);">${NM.esc(o.order_number)}</strong>
                <span class="pill pill-cyan" style="font-size:.66rem;">${NM.esc(o.status_label)}</span>
              </div>
              <div style="font-size:.75rem;color:var(--text-muted);">${NM.esc(o.tracking_number)} · ${NM.money(o.total_amount)}</div>
            </a>
          `).join('');
        }

        if (Array.isArray(data.offers) && data.offers.length) {
          html += data.offers.map((of) => `
            <a href="${NM.url(of.link_url)}" class="ai-card-mini" style="flex-direction:column;gap:3px;">
              <strong style="font-size:.83rem;">${NM.esc(of.title)}</strong>
              <div style="font-size:.75rem;color:var(--accent-amber);">${NM.esc(of.discount_text)}${of.coupon_code ? ' · Code: ' + NM.esc(of.coupon_code) : ''}</div>
            </a>
          `).join('');
        }

        if (Array.isArray(data.actions) && data.actions.length) {
          html += `<div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;">
            ${data.actions.map((a) => `<a href="${NM.url(a.url)}" class="btn btn-primary btn-sm" style="font-size:.76rem;padding:6px 10px;">${NM.esc(a.label)}</a>`).join('')}
          </div>`;
        }

        if (Array.isArray(data.products) && data.products.length) {
          html += data.products.map((p) => `
            <a href="${NM.url('product.php?id=' + p.id)}" class="ai-card-mini">
              <img src="${NM.esc(p.image_url)}" alt="${NM.esc(p.title)}">
              <div style="flex:1;min-width:0;">
                <div style="font-weight:700;font-size:.82rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${NM.esc(p.title)}</div>
                <div style="color:var(--accent-cyan);font-weight:700;font-size:.8rem;">${NM.money(p.price)}</div>
              </div>
            </a>
          `).join('');
        }

        if (data.powered_by) {
          html += `<div style="font-size:.66rem;color:var(--text-subtle);margin-top:6px;">via ${NM.esc(data.powered_by)}</div>`;
        }

        appendMsg('bot', html);
      } catch (e) {
        typing.remove();
        appendMsg('bot', 'Could not reach the assistant right now.');
      }
    }

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      sendQuery(input.value);
    });

    panel.querySelectorAll('.ai-chip').forEach((chip) => {
      chip.addEventListener('click', () => sendQuery(chip.dataset.q || chip.textContent));
    });
  });
})();
