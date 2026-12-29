/* Dromika – storefront JS (vanilla, bez závislostí) */
(() => {
  'use strict';

  // tabuľky na mobile ako karty: popisky z hlavičky
  document.querySelectorAll('table.tbl').forEach(t => {
    const heads = [...t.querySelectorAll('thead th')].map(th => th.textContent.trim());
    if (!heads.length) return;
    t.classList.add('is-stack');
    t.querySelectorAll('tbody tr').forEach(tr => {
      if (tr.querySelector('td[colspan]')) { tr.classList.add('is-sum'); return; }
      [...tr.children].forEach((td, i) => {
        if (!td.childNodes.length) return;
        const v = document.createElement('div'); v.className = 'td-v';
        v.append(...td.childNodes); td.append(v);
        // názov položky je nadpis karty, popisok nepotrebuje
        const title = (i === 0 || (i === 1 && !heads[0])) && /^(Produkt|Kategória|Odmena|Predmet)/.test(heads[i]);
        if (title) td.classList.add('td-title'); else if (heads[i]) td.dataset.label = heads[i];
        if (i === 0 && !heads[0] && v.querySelector('img')) tr.classList.add('has-img');
      });
    });
  });
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const csrf = () => (window.DR && window.DR.csrf) || '';

  // ---------- toast ----------
  function toast(msg, type = 'ok', link) {
    const box = $('#toasts'); if (!box) return;
    const t = document.createElement('div');
    t.className = 'toast' + (type === 'error' ? ' toast--error' : '');
    t.innerHTML = (type === 'error' ? '' : '<i class="toast-ic"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></i>') + '<span></span>' + (link ? '<a href="' + link.href + '">' + link.text + '</a>' : '');
    t.querySelector('span').textContent = msg;
    box.appendChild(t);
    setTimeout(() => { t.style.opacity = '0'; t.style.transition = 'opacity .3s'; setTimeout(() => t.remove(), 300); }, 4200);
  }

  async function post(url, data) {
    const fd = data instanceof FormData ? data : new URLSearchParams(data);
    const r = await fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf() }, credentials: 'same-origin' });
    let j = {}; try { j = await r.json(); } catch (e) {}
    return { ok: r.ok, data: j };
  }

  // ---------- mobilné menu / zásuvky ----------
  const bg = $('#drawer-bg');
  function closeDrawers() { $$('.drawer.open').forEach(d => d.classList.remove('open')); bg && bg.classList.remove('open'); document.body.style.overflow = ''; }
  $$('[data-open]').forEach(b => b.addEventListener('click', () => { const d = $(b.dataset.open); d && d.classList.add('open'); bg && bg.classList.add('open'); document.body.style.overflow = 'hidden'; }));
  $$('[data-close]').forEach(b => b.addEventListener('click', closeDrawers));
  bg && bg.addEventListener('click', closeDrawers);
  document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeDrawers(); closeFilters(); } });

  // ---------- pridanie do košíka (AJAX) ----------
  function setCount(n) {
    const c = $('#cart-count'); if (!c) return;
    c.textContent = n; c.hidden = !n;
    c.animate([{ transform: 'scale(1.5)' }, { transform: 'scale(1)' }], { duration: 250 });
  }
  document.addEventListener('submit', async e => {
    const f = e.target.closest('form[data-add]'); if (!f) return;
    e.preventDefault();
    const btn = f.querySelector('button[type=submit]'); btn && (btn.disabled = true);
    try {
      const { ok, data } = await post(f.action, new FormData(f));
      if (ok && data.ok) {
        setCount(data.cart.count);
        toast(data.warn || 'Produkt bol pridaný do košíka.', 'ok', { href: '/kosik', text: 'Zobraziť košík' });
        if (btn && btn.classList.contains('add')) { btn.classList.add('ok'); setTimeout(() => btn.classList.remove('ok'), 1200); }
      } else toast((data && data.error) || 'Produkt sa nepodarilo pridať.', 'error');
    } catch (err) { f.submit(); return; }
    btn && (btn.disabled = false);
  });

  // ---------- množstvo na detaile produktu ----------
  $$('.qty').forEach(q => {
    const inp = $('input', q);
    $$('[data-qty]', q).forEach(b => b.addEventListener('click', () => {
      const max = parseInt(inp.max || '99', 10); inp.value = Math.min(max, Math.max(1, (parseInt(inp.value, 10) || 1) + parseInt(b.dataset.qty, 10)));
    }));
  });
  // množstvo v košíku
  $$('.qty-sm').forEach(q => {
    const inp = $('input', q);
    $$('[data-step]', q).forEach(b => b.addEventListener('click', () => {
      const max = parseInt(inp.max || '99', 10); inp.value = Math.min(max, Math.max(0, (parseInt(inp.value, 10) || 0) + parseInt(b.dataset.step, 10)));
      $('#cart-form').submit();
    }));
    inp.addEventListener('change', () => $('#cart-form').submit());
  });

  // ---------- varianty: zobraziť viac ----------
  $$('[data-more-list]').forEach(l => { const b = $('[data-more-btn]', l); b && b.addEventListener('click', () => { const o = l.classList.toggle('open'); b.textContent = o ? b.dataset.open : b.dataset.closed; }); });

  // ---------- galéria ----------
  $$('.pd-thumbs button').forEach(b => b.addEventListener('click', () => {
    $('#main-img').src = b.dataset.img; $$('.pd-thumbs button').forEach(x => x.classList.remove('on')); b.classList.add('on');
  }));
  $$('.thumbs button').forEach(b => b.addEventListener('click', () => {
    $('#main-img').src = b.dataset.img; $$('.thumbs button').forEach(x => x.classList.remove('active')); b.classList.add('active');
  }));

  // ---------- vyhľadávanie – našepkávač ----------
  $$('[data-suggest]').forEach(si => {
    const form = si.closest('form'), sb = $('.suggest', form);
    if (!sb) return;
    let timer, ctl;
    si.addEventListener('input', () => {
      clearTimeout(timer);
      const v = si.value.trim();
      if (v.length < 2) { sb.classList.remove('open'); return; }
      timer = setTimeout(async () => {
        ctl && ctl.abort(); ctl = new AbortController();
        try {
          const r = await fetch('/api/suggest?q=' + encodeURIComponent(v), { signal: ctl.signal });
          const j = await r.json();
          if (!j.items.length) { sb.innerHTML = '<div style="padding:16px;color:#5d6b86">Nič sme nenašli.</div>'; sb.classList.add('open'); return; }
          sb.innerHTML = j.items.map(i => '<a href="' + i.url + '"><img src="' + i.img + '" alt=""><span class="n">' + esc(i.name) + '<small>' + esc(i.brand) + '</small></span><span class="p">' + esc(i.price) + '</span></a>').join('') + '<a class="all" href="/hladat?q=' + encodeURIComponent(v) + '">Zobraziť všetky výsledky</a>';
          sb.classList.add('open');
        } catch (e) {}
      }, 180);
    });
    document.addEventListener('click', e => { if (!form.contains(e.target)) sb.classList.remove('open'); });
  });
  function esc(s) { const d = document.createElement('div'); d.textContent = s || ''; return d.innerHTML; }

  // ---------- filtre (AJAX bez reloadu) ----------
  const filters = $('#filters'), fbg = $('#filters-bg'), results = $('#results');
  function openFilters() { filters && filters.classList.add('open'); fbg && fbg.classList.add('open'); }
  function closeFilters() { filters && filters.classList.remove('open'); fbg && fbg.classList.remove('open'); }
  document.addEventListener('click', e => {
    if (e.target.closest('[data-open-filters]')) openFilters();
    if (e.target.closest('[data-close-filters]')) closeFilters();
  });
  fbg && fbg.addEventListener('click', closeFilters);

  async function loadResults(url, push = true) {
    if (!results) return location.assign(url);
    results.classList.add('loading');
    try {
      const r = await fetch(url, { headers: { 'X-Requested-With': 'fetch' } });
      if (!r.ok) throw 0;
      results.innerHTML = await r.text();
      if (push) history.pushState({ url }, '', url);
      results.classList.remove('loading');
      const top = results.getBoundingClientRect().top + window.scrollY - 110;
      if (window.scrollY > top) window.scrollTo({ top, behavior: 'smooth' });
    } catch (e) { location.assign(url); }
  }
  function formUrl(form) {
    const p = new URLSearchParams();
    new FormData(form).forEach((v, k) => { if (v !== '') p.append(k, v); });
    const s = p.toString(); return form.getAttribute('action') + (s ? '?' + s : '');
  }
  const ff = $('#filter-form');
  if (ff) {
    // rýchly výber ceny (druhé kliknutie ho zruší)
    const pills = $$('[data-price]', ff), lo = ff.elements.min, hi = ff.elements.max;
    const mark = () => pills.forEach(b => b.classList.toggle('on', b.dataset.price === lo.value + ':' + hi.value));
    pills.forEach(b => b.addEventListener('click', () => {
      [lo.value, hi.value] = b.classList.contains('on') ? ['', ''] : b.dataset.price.split(':');
      mark(); lo.dispatchEvent(new Event('change', { bubbles: true }));
    }));
    [lo, hi].forEach(i => i.addEventListener('input', mark));
    // posuvník ceny (dva jazdce); pri zadaní čísla sa posuvník prispôsobí, pri posune sa vyplnia polia
    const rg = $('.f-range', ff);
    if (rg) {
      const ra = $('.fr-a', rg), rb = $('.fr-b', rg), fill = $('.fr-fill', rg), L = +rg.dataset.lo, H = +rg.dataset.hi;
      // nelineárna stupnica: väčšina produktov je lacná, takže spodná časť posuvníka je jemnejšia
      const price = t => Math.round(L + (H - L) * Math.pow(t / 1000, 2));
      const pos = v => Math.round(1000 * Math.sqrt(Math.max(0, Math.min(1, (v - L) / (H - L)))));
      const paint = () => {
        const a = Math.min(+ra.value, +rb.value), b = Math.max(+ra.value, +rb.value);
        fill.style.left = (a / 10) + '%'; fill.style.right = (100 - b / 10) + '%';
        ra.style.zIndex = +ra.value > 900 ? 3 : 2;
        const vl = $('.fr-lo', rg.parentNode), vh = $('.fr-hi', rg.parentNode);
        if (vl) { vl.textContent = (a <= 0 ? L : price(a)) + ' €'; vh.textContent = (b >= 1000 ? H : price(b)) + ' €'; }
      };
      const fromSlider = () => {
        const a = Math.min(+ra.value, +rb.value), b = Math.max(+ra.value, +rb.value);
        lo.value = a <= 0 ? '' : price(a); hi.value = b >= 1000 ? '' : price(b); mark(); paint();
      };
      const fromInputs = () => { ra.value = lo.value === '' ? 0 : pos(+lo.value); rb.value = hi.value === '' ? 1000 : pos(+hi.value); paint(); };
      [ra, rb].forEach(r => r.addEventListener('input', fromSlider));
      [lo, hi].forEach(i => i.addEventListener('input', fromInputs));
      pills.forEach(b => b.addEventListener('click', fromInputs));
      fromInputs();
    }
    // hľadanie v zozname značiek
    const bs = $('.f-search', ff);
    if (bs) {
      bs.addEventListener('input', () => { const v = bs.value.trim().toLowerCase(); $$('.f-brands .f-opt', ff).forEach(l => { l.style.display = l.textContent.toLowerCase().includes(v) ? '' : 'none'; }); });
      bs.addEventListener('change', e => e.stopPropagation());
      bs.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
    }
  }
  if (ff && results) {
    let t;
    ff.addEventListener('change', () => { clearTimeout(t); t = setTimeout(() => loadResults(formUrl(ff)), 120); });
    ff.addEventListener('submit', e => { e.preventDefault(); closeFilters(); loadResults(formUrl(ff)); });
    results.addEventListener('click', e => { const a = e.target.closest('.pager a'); if (!a) return; e.preventDefault(); loadResults(a.href); });
    window.addEventListener('popstate', () => loadResults(location.href, false));
  }
  if (results) results.addEventListener('change', e => { if (e.target.id === 'sort-select') location.assign(e.target.value); });

  // ---------- pokladňa ----------
  const co = $('#checkout-form');
  if (co) {
    const sum = $('#summary'), pick = $('#pickup-box'), ca = $('#create-account'), pw = $('#pw-box');
    const recalc = async () => {
      const fd = new FormData(); ['shipping', 'payment', 'reward'].forEach(n => { const el = co.querySelector('[name=' + n + ']:checked'); fd.append(n, el ? el.value : ''); });
      fd.append('_csrf', csrf());
      const { ok, data } = await post('/pokladna/prepocet', fd);
      if (ok && data.html) sum.innerHTML = data.html;
      toggleShip();
    };
    const toggleShip = () => {
      const ship = co.querySelector('[name=shipping]:checked'), isP = ship && ship.value === 'packeta';
      pick && (pick.hidden = !isP);
      const t = $('#addr-title'); if (t) t.textContent = isP ? 'Fakturačná adresa' : 'Adresa doručenia';
    };
    // Zásielkovňa – widget na výber výdajného miesta (potrebuje API kľúč v administrácii)
    const ppBtn = $('#pp-pick'), ppIn = $('#pickup_point'), ppManual = $('#pickup_manual');
    const ppSet = txt => {
      ppIn.value = txt; $('#pp-title').textContent = txt || 'Výdajné miesto Zásielkovne';
      $('#pp-sub').textContent = txt ? 'Zvolené výdajné miesto' : 'Vyberte si výdajné miesto alebo Z-BOX na mape';
      $('#pp-box').classList.toggle('has', !!txt); $('#pp-box').classList.remove('bad');
      ppBtn && (ppBtn.textContent = txt ? 'Zmeniť' : 'Vybrať na mape');
    };
    ppManual && ppManual.addEventListener('input', () => ppSet(ppManual.value.trim()));
    if (ppBtn) ppBtn.addEventListener('click', () => {
      const open = () => window.Packeta.Widget.pick(window.PACKETA_KEY, p => {
        if (!p) return;
        const pid = p.carrierId ? p.carrierId + ':' + (p.carrierPickupPointId || '') : p.id, tail = ' (ID ' + pid + ')';
        ppSet(('Zásielkovňa: ' + p.name + ', ' + [p.street, p.zip, p.city].filter(Boolean).join(', ')).slice(0, 200 - tail.length) + tail);
        const z = $('#zip'), c = $('#city'), st = $('#street');
        if (z && !z.value && p.zip) z.value = p.zip;
        if (c && !c.value && p.city) c.value = p.city;
        if (st && !st.value && p.street) st.value = p.street;
      }, { country: 'sk', language: 'sk', view: 'modal', valueFormat: '"Packeta",id,carrierId,carrierPickupPointId,name,city,street,zip' });
      if (window.Packeta) return open();
      const sc = document.createElement('script'); sc.src = 'https://widget.packeta.com/v6/www/js/library.js'; sc.onload = open; document.head.appendChild(sc);
    });
    $$('input[name=shipping], input[name=payment], input[name=reward]', co).forEach(i => i.addEventListener('change', recalc));
    $$('input[name=payment]', co).forEach(i => i.addEventListener('change', () => { if (i.value === 'invoice') co.querySelector('.co-firm').open = true; }));
    // Apple Pay ponúkame len tam, kde ho prehliadač vie (inak by zákazník skončil bez tlačidla)
    const apple = co.querySelector('[data-pay=applepay]');
    if (apple && !window.ApplePaySession) {
      apple.hidden = true;
      if (apple.querySelector('input').checked) co.querySelector('[name=payment][value=stripe]').checked = true;
    }
    ca && ca.addEventListener('change', () => { pw.hidden = !ca.checked; });
    co.addEventListener('submit', () => { const b = $('#pay-btn'); setTimeout(() => { b.disabled = true; b.style.opacity = .6; }, 0); });
    toggleShip(); recalc();
  }

  // ---------- slider (odporúčané produkty) ----------
  $$('[data-slider]').forEach(sl => {
    const box = sl.closest('section') || sl.parentElement, prev = $('[data-sl-prev]', box), next = $('[data-sl-next]', box);
    const step = () => (sl.querySelector('.sl-item') || { offsetWidth: 260 }).offsetWidth + 20;
    const upd = () => { prev && (prev.disabled = sl.scrollLeft < 4); next && (next.disabled = sl.scrollLeft + sl.clientWidth >= sl.scrollWidth - 4); };
    prev && prev.addEventListener('click', () => sl.scrollBy({ left: -step() * 2 }));
    next && next.addEventListener('click', () => sl.scrollBy({ left: step() * 2 }));
    sl.addEventListener('scroll', upd, { passive: true }); upd();
  });

  // ---------- cookies ----------
  const ck = $('#cookie');
  if (ck && !localStorage.getItem('dr_cookie')) {
    ck.classList.add('show');
    if (getComputedStyle(ck).display === 'none') ck.classList.remove('show'); // skrytá lišta nesmie odsúvať plávajúce tlačidlá
  }
  $('#cookie-ok') && $('#cookie-ok').addEventListener('click', () => { localStorage.setItem('dr_cookie', '1'); ck.classList.remove('show'); });
})();

/* ---------- hero carousel + sticky header ---------- */
(() => {
  const hero = document.querySelector('[data-hero]');
  if (hero) {
    const slides = [...hero.querySelectorAll('.slide')], dots = [...hero.querySelectorAll('.dots button')];
    let i = 0, t;
    const go = n => {
      i = (n + slides.length) % slides.length;
      slides.forEach((s, k) => s.classList.toggle('is-active', k === i));
      dots.forEach((d, k) => { d.classList.remove('on'); void d.offsetWidth; d.classList.toggle('on', k === i); });
      hero.dataset.theme = slides[i].dataset.theme;
      clearTimeout(t); t = setTimeout(() => go(i + 1), 6500);
    };
    hero.querySelector('[data-next]').addEventListener('click', () => go(i + 1));
    hero.querySelector('[data-prev]').addEventListener('click', () => go(i - 1));
    dots.forEach((d, k) => d.addEventListener('click', () => go(k)));
    hero.addEventListener('mouseenter', () => clearTimeout(t));
    hero.addEventListener('mouseleave', () => { clearTimeout(t); t = setTimeout(() => go(i + 1), 3000); });
    go(0);
  }
  const h = document.getElementById('header');
  if (h) { const f = () => h.classList.toggle('scrolled', window.scrollY > 8); f(); window.addEventListener('scroll', f, { passive: true }); }
})();

// varianty produktu: posuvník so šípkami a vycentrovaním aktívnej
document.querySelectorAll('[data-vscroll]').forEach(w => {
  const t = w.querySelector('.vs-track'), pv = w.querySelector('.prev'), nx = w.querySelector('.next');
  const upd = () => { const can = t.scrollWidth > t.clientWidth + 4, p = t.scrollLeft > 4, n = t.scrollLeft + t.clientWidth < t.scrollWidth - 4;
    w.classList.toggle('can-prev', p); w.classList.toggle('can-next', n); pv.hidden = !can || !p; nx.hidden = !can || !n; };
  pv.addEventListener('click', () => t.scrollBy({ left: -t.clientWidth * .8, behavior: 'smooth' }));
  nx.addEventListener('click', () => t.scrollBy({ left: t.clientWidth * .8, behavior: 'smooth' }));
  t.addEventListener('scroll', upd, { passive: true }); window.addEventListener('resize', upd);
  const on = t.querySelector('.on'); if (on) t.scrollLeft = Math.max(0, on.offsetLeft - (t.clientWidth - on.offsetWidth) / 2);
  upd();
});

// varianty: ťahanie myšou
document.querySelectorAll('.vs-track').forEach(t => {
  let down = false, sx = 0, sl = 0, moved = false;
  t.addEventListener('pointerdown', e => { if (e.pointerType !== 'mouse') return; down = true; moved = false; sx = e.clientX; sl = t.scrollLeft; });
  window.addEventListener('pointermove', e => { if (!down) return; const dx = e.clientX - sx; if (Math.abs(dx) > 5) { moved = true; t.classList.add('drag'); } if (moved) t.scrollLeft = sl - dx; });
  window.addEventListener('pointerup', () => { down = false; setTimeout(() => t.classList.remove('drag'), 0); });
  t.addEventListener('click', e => { if (moved) { e.preventDefault(); moved = false; } }, true);
});

// pre podniky: kategórie, hľadanie a značky nad jedným zoznamom (bez reloadu)
document.querySelectorAll('[data-seg]').forEach(root => {
  const all = s => [...root.querySelectorAll(s)];
  const tabs = all('[data-sec]'), items = all('.seg-item'), q = root.querySelector('[data-seg-q]'), empty = root.querySelector('[data-seg-empty]');
  const more = root.querySelector('[data-seg-more]'), links = all('[data-cat]');
  const norm = v => v.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  const step = () => window.matchMedia('(max-width: 899px)').matches ? 8 : 12;
  let cur = '', limit = step();
  const apply = () => {
    const text = norm(q.value.trim()), brands = all('.f-brands input:checked').map(i => norm(i.value));
    const hits = items.filter(c => (cur === '' || c.dataset.secs.split(' ').includes(cur))
      && (!text || norm(c.querySelector('.p-name').textContent).includes(text))
      && (!brands.length || brands.includes(norm((c.querySelector('.p-brand') || {}).textContent || ''))));
    const shown = new Set(hits.slice(0, limit));
    items.forEach(c => { c.hidden = !shown.has(c); });
    more.hidden = hits.length <= limit;
    links.forEach(a => { a.hidden = a.dataset.cat !== cur; });
    empty.hidden = hits.length > 0;
  };
  const pick = id => {
    cur = id; limit = step(); tabs.forEach(t => t.classList.toggle('active', t.dataset.sec === id)); apply();
    const top = root.getBoundingClientRect().top + window.scrollY - 160;
    if (window.scrollY > top) window.scrollTo({ top, behavior: 'smooth' });
  };
  tabs.forEach(t => t.addEventListener('click', () => pick(t.dataset.sec)));
  more.addEventListener('click', () => { limit += step(); apply(); });
  const refilter = () => { limit = step(); apply(); };
  q.addEventListener('input', refilter);
  all('.f-brands input').forEach(i => i.addEventListener('change', refilter));
  apply();
});

// detail produktu: záložky (popis / hodnotenia / doprava)
document.querySelectorAll('[data-tabs]').forEach(root => {
  const tabs = [...root.querySelectorAll('[data-tab]')], panels = [...root.querySelectorAll('[data-panel]')];
  const show = id => {
    if (!tabs.some(t => t.dataset.tab === id)) return false;
    tabs.forEach(t => { const on = t.dataset.tab === id; t.classList.toggle('on', on); t.setAttribute('aria-selected', on); });
    panels.forEach(p => p.classList.toggle('on', p.dataset.panel === id));
    return true;
  };
  tabs.forEach(t => t.addEventListener('click', () => show(t.dataset.tab)));
  // odkazy v hornej časti stránky (#popis, #hodnotenia) otvoria príslušnú záložku
  document.addEventListener('click', e => {
    const a = e.target.closest('a[href^="#"]'); if (!a || !show(a.getAttribute('href').slice(1))) return;
    e.preventDefault(); root.scrollIntoView({ behavior: 'smooth' });
  });
  root.classList.add('js');
  if (location.hash && show(location.hash.slice(1))) root.scrollIntoView();
});
