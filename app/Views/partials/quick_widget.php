<?php $qpath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); if (str_starts_with($qpath, '/rychla-objednavka') || str_starts_with($qpath, '/pokladna') || str_starts_with($qpath, '/platba')) return; ?>
<button class="qw-fab" id="qw-fab" type="button" aria-haspopup="dialog" aria-controls="qw-panel" aria-expanded="false">
  <?= icon('edit', 20) ?><span>Rýchla objednávka</span><b id="qw-badge" hidden>0</b>
</button>
<section class="qw" id="qw-panel" role="dialog" aria-label="Rýchla objednávka" hidden>
  <header><div><b>Rýchla objednávka</b><span>Napíšte, čo potrebujete, a objednajte zoznam naraz.</span></div><button type="button" id="qw-x" aria-label="Zavrieť"><?= icon('close', 20) ?></button></header>
  <form method="post" action="/rychla-objednavka/pridat" id="qw-form"><?= csrf_field() ?>
    <div class="qw-search"><?= icon('search', 18) ?><input type="search" id="qw-q" placeholder="Napr. Jar, zubná pasta, Lenor…" autocomplete="off" aria-label="Hľadať produkt"><div class="qw-res" id="qw-res" hidden></div></div>
    <div class="qw-list" id="qw-list"></div>
    <div class="qw-empty" id="qw-empty">Začnite písať a vyberte produkt zo zoznamu. Pridajte ďalšie a objednáte všetko naraz.</div>
    <footer>
      <div class="qw-sum"><span><b id="qw-pcs">0</b> ks</span><b id="qw-sum">0,00 €</b></div>
      <button class="btn btn--block" type="submit" id="qw-go" disabled><?= icon('cart', 18) ?> Pridať do košíka</button>
      <a class="qw-more" href="/rychla-objednavka">Otvoriť na celú stránku</a>
    </footer>
  </form>
</section>
<script>
(() => {
  const $ = s => document.querySelector(s), KEY = 'dr_quick';
  const fab = $('#qw-fab'), panel = $('#qw-panel'), q = $('#qw-q'), res = $('#qw-res'), list = $('#qw-list'), empty = $('#qw-empty'), go = $('#qw-go'), badge = $('#qw-badge');
  const eur = n => new Intl.NumberFormat('sk-SK', { style: 'currency', currency: 'EUR' }).format(n);
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  let items = []; try { items = JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) {}
  const save = () => localStorage.setItem(KEY, JSON.stringify(items));
  if (document.getElementById('pd-bar')) fab.classList.add('up');
  const render = () => {
    list.innerHTML = items.map(i => `<div class="qw-row${i.stock <= 0 ? ' na' : ''}" data-id="${i.id}"><img src="${esc(i.img)}" alt="" loading="lazy"><div class="nm"><b>${esc(i.name)}</b><small>${eur(i.price)}${i.stock <= 0 ? ' · vypredané' : ''}</small></div>
      <div class="stp"><button type="button" data-d="-1" aria-label="Menej">−</button><input type="number" min="1" max="99" name="qty[${i.id}]" value="${i.qty}" aria-label="Počet"><button type="button" data-d="1" aria-label="Viac">+</button></div><button type="button" class="rm" data-rm aria-label="Odstrániť">×</button></div>`).join('');
    const ok = items.filter(i => i.stock > 0), pcs = ok.reduce((a, i) => a + i.qty, 0), sum = ok.reduce((a, i) => a + i.qty * i.price, 0);
    $('#qw-pcs').textContent = pcs; $('#qw-sum').textContent = eur(sum); go.disabled = !ok.length; empty.hidden = items.length > 0;
    badge.hidden = !items.length; badge.textContent = items.length; save();
  };
  const open = v => { panel.hidden = !v; fab.setAttribute('aria-expanded', v); fab.classList.toggle('on', v); if (v) setTimeout(() => q.focus(), 50); };
  fab.addEventListener('click', () => open(panel.hidden)); $('#qw-x').addEventListener('click', () => open(false));
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && !panel.hidden) open(false); });
  const add = p => { const ex = items.find(i => i.id === p.id); if (ex) ex.qty = Math.min(99, ex.qty + 1); else items.unshift({ id: p.id, name: p.name, price: p.price, img: p.img, stock: p.stock, qty: 1 }); q.value = ''; res.hidden = true; render(); q.focus(); };
  let t, ctl, last = [];
  q.addEventListener('input', () => {
    clearTimeout(t); const v = q.value.trim(); if (v.length < 2) { res.hidden = true; return; }
    t = setTimeout(async () => {
      ctl && ctl.abort(); ctl = new AbortController();
      try { const r = await (await fetch('/api/rychle-hladat?q=' + encodeURIComponent(v), { signal: ctl.signal })).json(); last = r.items;
        res.innerHTML = last.length ? last.slice(0, 6).map((p, k) => `<button type="button" data-k="${k}" ${p.stock <= 0 ? 'class="na"' : ''}><img src="${esc(p.img)}" alt=""><span><b>${esc(p.name)}</b><small>${eur(p.price)}${p.stock <= 0 ? ' · vypredané' : ''}</small></span><i>+</i></button>`).join('') : `<div class="none">Nič sme nenašli. <button type="button" data-request="${esc(v)}">Napíšte nám, čo hľadáte</button></div>`;
        res.hidden = false; } catch (e) {}
    }, 180);
  });
  q.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); const b = res.querySelector('button[data-k]:not(.na)'); b && b.click(); } });
  res.addEventListener('click', e => { const b = e.target.closest('button[data-k]'); if (b) add(last[+b.dataset.k]); else if (e.target.closest('[data-request]')) open(false); });
  list.addEventListener('click', e => { const row = e.target.closest('.qw-row'); if (!row) return; const it = items.find(i => i.id == row.dataset.id);
    if (e.target.closest('[data-rm]')) items = items.filter(i => i !== it); const d = e.target.closest('[data-d]'); if (d) it.qty = Math.max(1, Math.min(99, it.qty + +d.dataset.d)); render(); });
  list.addEventListener('change', e => { const row = e.target.closest('.qw-row'); if (!row || e.target.type !== 'number') return; const it = items.find(i => i.id == row.dataset.id); it.qty = Math.max(1, Math.min(99, parseInt(e.target.value) || 1)); render(); });
  $('#qw-form').addEventListener('submit', () => localStorage.removeItem(KEY));
  render();
  if (location.hash === '#rychla-objednavka') open(true);
})();
</script>
