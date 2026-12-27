/* Automatické dopĺňanie adresy (Mapy.cz Suggest API). Zapne sa, ak je v Admin → Nastavenia vyplnený kľúč Mapy.cz.
   Pracuje s poľami street / city / zip v tom istom formulári (pokladňa, profil). */
(() => {
  const KEY = window.MAPY_KEY;
  if (!KEY) return;

  const css = document.createElement('style');
  css.textContent = `
    .addr-sug{position:absolute;z-index:60;left:0;right:0;top:100%;margin:4px 0 0;padding:6px;list-style:none;background:#fff;border:1px solid #dfe5f0;border-radius:12px;box-shadow:0 12px 30px -10px rgba(11,36,85,.25);max-height:280px;overflow:auto}
    .addr-sug li{padding:9px 12px;border-radius:8px;cursor:pointer;font-size:.92rem;color:#0b2455;line-height:1.3}
    .addr-sug li small{display:block;color:#6b7a99;font-size:.78rem}
    .addr-sug li:hover,.addr-sug li.on{background:#eef3fb}`;
  document.head.appendChild(css);

  const part = (item, ...types) => {
    for (const t of types) {
      const r = (item.regionalStructure || []).find(x => x.type === t);
      if (r && r.name) return r.name;
    }
    return '';
  };

  document.querySelectorAll('input[name="street"]').forEach(street => {
    const form = street.form; if (!form) return;
    const city = form.querySelector('[name="city"]'), zip = form.querySelector('[name="zip"]');
    const wrap = street.parentElement; wrap.style.position = 'relative';
    street.setAttribute('autocomplete', 'off');
    const list = document.createElement('ul'); list.className = 'addr-sug'; list.hidden = true; wrap.appendChild(list);
    let timer = 0, seq = 0, items = [], idx = -1;

    const close = () => { list.hidden = true; idx = -1; };
    const pick = it => {
      const type = it.type || '';
      street.value = type === 'regional.address' || type === 'regional.street' ? it.name : (it.name || street.value);
      const c = part(it, 'regional.municipality', 'regional.municipality_part');
      if (city && c) city.value = c;
      if (zip && it.zip) zip.value = String(it.zip).replace(/^(\d{3})(\d{2})$/, '$1 $2');
      [street, city, zip].forEach(el => el && el.dispatchEvent(new Event('input', { bubbles: true })));
      close();
    };
    const render = () => {
      list.innerHTML = '';
      items.forEach((it, i) => {
        const li = document.createElement('li');
        li.textContent = it.name;
        const sm = document.createElement('small'); sm.textContent = it.location || ''; li.appendChild(sm);
        li.addEventListener('mousedown', e => { e.preventDefault(); pick(it); });
        if (i === idx) li.className = 'on';
        list.appendChild(li);
      });
      list.hidden = !items.length;
    };
    const search = async q => {
      const my = ++seq;
      try {
        const u = new URL('https://api.mapy.com/v1/suggest');
        u.search = new URLSearchParams({ query: q, lang: 'sk', limit: 6, type: 'regional.address', locality: 'sk,cz', apikey: KEY });
        const r = await fetch(u); if (!r.ok) return;
        const j = await r.json(); if (my !== seq) return;
        items = (j.items || []); idx = -1; render();
      } catch (e) { /* ticho – pole funguje aj ručne */ }
    };

    street.addEventListener('input', () => {
      clearTimeout(timer);
      const q = street.value.trim();
      if (q.length < 3) { close(); return; }
      timer = setTimeout(() => search(q), 250);
    });
    street.addEventListener('keydown', e => {
      if (list.hidden) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault(); idx = (idx + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length; render();
      } else if (e.key === 'Enter' && idx >= 0) { e.preventDefault(); pick(items[idx]); }
      else if (e.key === 'Escape') close();
    });
    street.addEventListener('blur', () => setTimeout(close, 150));
  });
})();
