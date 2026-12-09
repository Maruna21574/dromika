<div class="container page">
  <nav class="breadcrumbs"><a href="/">Domov</a> <?= icon('chevron-right') ?><span>Rýchla objednávka</span></nav>
  <section class="qo-hero">
    <span class="kicker">Rýchla objednávka</span>
    <h1>Napíšte, čo potrebujete. <em>Zvyšok urobíme my.</em></h1>
    <p>Začnite písať názov, značku alebo EAN a vyberte produkt zo zoznamu. Pridajte ďalšie a celý zoznam objednáte jedným klikom. Nemusíte prechádzať obchod produkt po produkte.</p>
  </section>

  <form class="qo" id="qo" method="post" action="/rychla-objednavka/pridat"><?= csrf_field() ?>
    <div class="qo-main">
      <div class="qo-search">
        <?= icon('search', 22) ?>
        <input type="search" id="qo-q" placeholder="Napr. Jar, zubná pasta, aviváž Lenor, 8700216835480…" autocomplete="off" aria-label="Hľadať produkt">
        <div class="qo-res" id="qo-res" hidden></div>
      </div>
      <div class="qo-list" id="qo-list"></div>
      <div class="qo-empty" id="qo-empty">
        <?= icon('package', 34) ?>
        <b>Váš zoznam je zatiaľ prázdny</b>
        <span>Vyhľadajte prvý produkt vyššie. Zoznam sa uloží do tohto zariadenia, môžete sa k nemu kedykoľvek vrátiť.</span>
        <div class="qo-tips"><button type="button" data-try="Jar">Jar</button><button type="button" data-try="Lenor">Lenor</button><button type="button" data-try="zubná pasta">zubná pasta</button><button type="button" data-try="šampón">šampón</button><button type="button" data-try="Pampers">Pampers</button></div>
      </div>
    </div>
    <aside class="qo-side">
      <h2>Súhrn zoznamu</h2>
      <div class="row"><span>Položiek</span><b id="qo-n">0</b></div>
      <div class="row"><span>Kusov spolu</span><b id="qo-pcs">0</b></div>
      <div class="row tot"><span>Spolu s DPH</span><b id="qo-sum">0,00 €</b></div>
      <p class="muted small" id="qo-ship">Doprava zadarmo od <?= money(setting('free_shipping_from')) ?>.</p>
      <button class="btn btn--lg btn--block" type="submit" id="qo-go" disabled><?= icon('cart', 18) ?> Pridať všetko do košíka</button>
      <button class="btn btn--ghost btn--block" type="button" id="qo-clear" hidden>Vyprázdniť zoznam</button>
      <ul class="qo-pts"><li><?= icon('check', 16) ?> Skladové zásoby overíme pri pridaní</li><li><?= icon('check', 16) ?> Za nákup získate body</li><li><?= icon('check', 16) ?> Platba online alebo dobierkou</li></ul>
    </aside>
  </form>
</div>
<script>
(() => {
  const $ = s => document.querySelector(s), KEY = 'dr_quick';
  const q = $('#qo-q'), res = $('#qo-res'), list = $('#qo-list'), empty = $('#qo-empty'), go = $('#qo-go'), clr = $('#qo-clear');
  const FREE = <?= (float)setting('free_shipping_from') ?>;
  const eur = n => new Intl.NumberFormat('sk-SK', { style: 'currency', currency: 'EUR' }).format(n);
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  let items = []; try { items = JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) {}
  const save = () => localStorage.setItem(KEY, JSON.stringify(items));
  const render = () => {
    list.innerHTML = items.map(i => `<div class="qo-row${i.stock <= 0 ? ' na' : ''}" data-id="${i.id}">
      <img src="${esc(i.img)}" alt="" loading="lazy"><div class="nm"><b>${esc(i.name)}</b><small>${esc(i.brand || '')}${i.stock <= 0 ? ' · vypredané' : ''}</small></div>
      <div class="stp"><button type="button" data-d="-1" aria-label="Menej">−</button><input type="number" min="1" max="99" name="qty[${i.id}]" value="${i.qty}" aria-label="Počet"><button type="button" data-d="1" aria-label="Viac">+</button></div>
      <div class="pr">${eur(i.price * i.qty)}</div><button type="button" class="rm" data-rm aria-label="Odstrániť">×</button></div>`).join('');
    const ok = items.filter(i => i.stock > 0);
    const pcs = ok.reduce((a, i) => a + i.qty, 0), sum = ok.reduce((a, i) => a + i.qty * i.price, 0);
    $('#qo-n').textContent = ok.length; $('#qo-pcs').textContent = pcs; $('#qo-sum').textContent = eur(sum);
    $('#qo-ship').textContent = sum >= FREE ? 'Máte dopravu zadarmo.' : (sum > 0 ? 'Do dopravy zadarmo chýba ' + eur(FREE - sum) + '.' : 'Doprava zadarmo od ' + eur(FREE) + '.');
    empty.hidden = items.length > 0; go.disabled = !ok.length; clr.hidden = !items.length; save();
  };
  const add = p => {
    const ex = items.find(i => i.id === p.id);
    if (ex) ex.qty = Math.min(99, ex.qty + 1); else items.unshift({ id: p.id, name: p.name, brand: p.brand, price: p.price, img: p.img, stock: p.stock, qty: 1 });
    q.value = ''; res.hidden = true; render(); q.focus();
  };
  let t, ctl, last = [];
  q.addEventListener('input', () => {
    clearTimeout(t); const v = q.value.trim();
    if (v.length < 2) { res.hidden = true; return; }
    t = setTimeout(async () => {
      ctl && ctl.abort(); ctl = new AbortController();
      try {
        const r = await (await fetch('/api/rychle-hladat?q=' + encodeURIComponent(v), { signal: ctl.signal })).json(); last = r.items;
        res.innerHTML = last.length ? last.map((p, k) => `<button type="button" data-k="${k}" ${p.stock <= 0 ? 'class="na"' : ''}><img src="${esc(p.img)}" alt=""><span><b>${esc(p.name)}</b><small>${esc(p.brand || '')}${p.stock <= 0 ? ' · vypredané' : ''}</small></span><em>${eur(p.price)}</em><i>+</i></button>`).join('') : '<div class="none">Nič sme nenašli. <button type="button" data-request="${esc(v)}">Napíšte nám, čo hľadáte</button></div>';
        res.hidden = false;
      } catch (e) {}
    }, 180);
  });
  q.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); const b = res.querySelector('button:not(.na)'); b && b.click(); } if (e.key === 'Escape') res.hidden = true; });
  res.addEventListener('click', e => { const b = e.target.closest('button[data-k]'); if (b) add(last[+b.dataset.k]); });
  document.addEventListener('click', e => { if (!e.target.closest('.qo-search')) res.hidden = true; });
  list.addEventListener('click', e => {
    const row = e.target.closest('.qo-row'); if (!row) return; const it = items.find(i => i.id == row.dataset.id);
    if (e.target.closest('[data-rm]')) items = items.filter(i => i !== it);
    const d = e.target.closest('[data-d]'); if (d) it.qty = Math.max(1, Math.min(99, it.qty + +d.dataset.d));
    render();
  });
  list.addEventListener('change', e => { const row = e.target.closest('.qo-row'); if (!row || e.target.type !== 'number') return; const it = items.find(i => i.id == row.dataset.id); it.qty = Math.max(1, Math.min(99, parseInt(e.target.value) || 1)); render(); });
  clr.addEventListener('click', () => { items = []; render(); });
  document.querySelectorAll('[data-try]').forEach(b => b.addEventListener('click', () => { q.value = b.dataset.try; q.dispatchEvent(new Event('input')); q.focus(); }));
  $('#qo').addEventListener('submit', () => { localStorage.removeItem(KEY); });
  render();
})();
</script>
