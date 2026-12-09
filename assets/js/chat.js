/* Dromi – AI poradca (Claude) */
(() => {
  'use strict';
  const KEY = 'dr_chat_v1';
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const md = s => esc(s).replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').replace(/\n{2,}/g, '</p><p>').replace(/\n/g, '<br>')
    .replace(/(^|<br>)\s*[-•]\s+/g, '$1• ');
  const csrf = () => (window.DR && window.DR.csrf) || '';

  const CHIPS = [
    ['🦷', 'Čo je dobré pre zdravé zuby?'],
    ['🧽', 'Čím odstrániť nečistoty a vodný kameň?'],
    ['📦', 'Kde je moja objednávka?'],
    ['🚚', 'Koľko stojí doprava a kedy ju mám zadarmo?'],
    ['✨', 'Poraď mi čokoľvek na jarné upratovanie'],
  ];

  let hist = []; try { hist = JSON.parse(sessionStorage.getItem(KEY) || '[]'); } catch (e) {}
  let busy = false;

  const root = document.createElement('div');
  root.className = 'dc';
  root.innerHTML = `
    <button class="dc-fab" type="button" aria-haspopup="dialog" aria-expanded="false" aria-label="Opýtať sa poradcu Dromi">
      <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20.5l1.5-4.6A8 8 0 1 1 21 12z"/><path d="M9 11h.01M12 11h.01M15 11h.01" stroke-width="2.6"/></svg>
      <i class="dc-dot"></i>
    </button>
    <div class="dc-tip" hidden>Poradím s výberom produktu <b>👋</b><button type="button" aria-label="Zavrieť">×</button></div>
    <section class="dc-panel" role="dialog" aria-label="Poradca Dromi" hidden>
      <header>
        <span class="dc-av">D</span>
        <div><b>Dromi</b><small><i></i> AI poradca · odpovedá hneď</small></div>
        <button type="button" class="dc-reset" title="Nový rozhovor" aria-label="Nový rozhovor"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg></button>
        <button type="button" class="dc-x" aria-label="Zavrieť"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
      </header>
      <div class="dc-log" aria-live="polite"></div>
      <form class="dc-form" autocomplete="off">
        <textarea rows="1" maxlength="1000" placeholder="Napíšte otázku…" aria-label="Vaša správa"></textarea>
        <button type="submit" aria-label="Odoslať"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
      </form>
      <p class="dc-note">AI poradca môže robiť chyby. Pri zdravotných ťažkostiach sa poraďte s lekárom.</p>
    </section>`;
  document.body.appendChild(root);

  const $ = s => root.querySelector(s);
  const fab = $('.dc-fab'), panel = $('.dc-panel'), log = $('.dc-log'), form = $('.dc-form'), ta = form.querySelector('textarea'), tip = $('.dc-tip');

  const scroll = () => { log.scrollTop = log.scrollHeight; };
  const bubble = (role, html, cls = '') => {
    const d = document.createElement('div'); d.className = 'dc-m dc-' + role + ' ' + cls; d.innerHTML = '<p>' + html + '</p>';
    log.appendChild(d); scroll(); return d;
  };
  const cards = list => {
    if (!list || !list.length) return;
    const w = document.createElement('div'); w.className = 'dc-cards';
    w.innerHTML = list.map(p => `
      <article class="dc-card">
        <a href="${esc(p.url)}"><img src="${esc(p.img)}" alt="" loading="lazy"></a>
        <div><small>${esc(p.brand || '')}</small><a href="${esc(p.url)}">${esc(p.name)}</a>
          <div class="dc-price"><b>${esc(p.price)}</b>${p.old ? `<s>${esc(p.old)}</s>` : ''}</div></div>
        <button type="button" data-pid="${p.id}">Do košíka</button>
      </article>`).join('');
    log.appendChild(w); scroll();
  };
  const save = () => { try { sessionStorage.setItem(KEY, JSON.stringify(hist.slice(-30))); } catch (e) {} };

  function welcome() {
    bubble('bot', 'Ahoj, som <strong>Dromi</strong> 👋 Poradím s výberom produktov a pozrieme sa aj na stav vašej objednávky. S čím pomôžem?');
    const c = document.createElement('div'); c.className = 'dc-chips';
    c.innerHTML = CHIPS.map(([i, t]) => `<button type="button" data-q="${esc(t)}"><span>${i}</span>${esc(t)}</button>`).join('');
    log.appendChild(c);
  }
  function render() {
    log.innerHTML = '';
    if (!hist.length) return welcome();
    hist.forEach(m => { bubble(m.role === 'user' ? 'me' : 'bot', m.role === 'user' ? esc(m.content) : md(m.content)); if (m.products) cards(m.products); });
  }

  async function send(text) {
    text = text.trim(); if (!text || busy) return;
    busy = true; form.classList.add('is-busy');
    log.querySelector('.dc-chips')?.remove();
    hist.push({ role: 'user', content: text }); bubble('me', esc(text)); save();
    const t = bubble('bot', '<span class="dc-typing"><i></i><i></i><i></i></span>', 'dc-wait');
    try {
      const r = await fetch('/api/chat', {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf() },
        body: JSON.stringify({ messages: hist.map(m => ({ role: m.role, content: m.content })) }),
      });
      const d = await r.json().catch(() => ({}));
      t.remove();
      if (!d.ok) { bubble('bot', esc(d.error || 'Niečo sa pokazilo, skúste to prosím znova.'), 'dc-err'); hist.pop(); }
      else { bubble('bot', md(d.reply)); cards(d.products); hist.push({ role: 'assistant', content: d.reply, products: d.products }); }
    } catch (e) { t.remove(); bubble('bot', 'Spojenie zlyhalo. Skontrolujte internet a skúste to znova.', 'dc-err'); hist.pop(); }
    save(); busy = false; form.classList.remove('is-busy'); ta.focus();
  }

  function open(v) {
    panel.hidden = !v; root.classList.toggle('is-open', v); fab.setAttribute('aria-expanded', v);
    tip.hidden = true; try { sessionStorage.setItem('dr_chat_tip', '1'); } catch (e) {}
    if (v) { if (!log.children.length) render(); setTimeout(() => { scroll(); ta.focus(); }, 60); }
  }
  fab.addEventListener('click', () => open(panel.hidden));
  $('.dc-x').addEventListener('click', () => open(false));
  $('.dc-reset').addEventListener('click', () => { hist = []; save(); render(); });
  tip.addEventListener('click', e => { if (e.target.closest('button')) { tip.hidden = true; return; } open(true); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && !panel.hidden) open(false); });
  form.addEventListener('submit', e => { e.preventDefault(); const v = ta.value; ta.value = ''; ta.style.height = ''; send(v); });
  ta.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); } });
  ta.addEventListener('input', () => { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight, 110) + 'px'; });
  log.addEventListener('click', async e => {
    const chip = e.target.closest('.dc-chips button');
    if (chip) return send(chip.dataset.q);
    const b = e.target.closest('.dc-card button'); if (!b || b.disabled) return;
    b.disabled = true; const o = b.textContent; b.textContent = '…';
    try {
      const fd = new FormData(); fd.append('product_id', b.dataset.pid); fd.append('_csrf', csrf());
      const r = await fetch('/kosik/pridat', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf() }, credentials: 'same-origin' });
      const d = await r.json();
      if (d.ok) {
        b.textContent = '✓ V košíku'; b.classList.add('ok');
        const c = document.getElementById('cart-count'); if (c && d.cart) { c.textContent = d.cart.count; c.hidden = !d.cart.count; }
      } else { b.textContent = o; b.disabled = false; bubble('bot', esc(d.error || 'Nepodarilo sa pridať do košíka.'), 'dc-err'); }
    } catch (err) { b.textContent = o; b.disabled = false; }
  });

  // jemné pozvanie po pár sekundách (raz za reláciu)
  let seen = false; try { seen = !!sessionStorage.getItem('dr_chat_tip'); } catch (e) {}
  if (!seen) setTimeout(() => { if (panel.hidden) tip.hidden = false; }, 9000);
})();
