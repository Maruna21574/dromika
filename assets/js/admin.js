/* Dromika – admin JS */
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

  // rýchla úprava skladu v zozname
  $$('form[data-stock]').forEach(f => f.addEventListener('submit', async e => {
    e.preventDefault();
    const fd = new URLSearchParams({ action: 'stock', stock: $('input', f).value, _csrf: csrf() });
    const b = $('button', f); b.textContent = '…';
    const r = await fetch('/admin/produkty/' + f.dataset.stock + '/akcia', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'fetch' } });
    b.textContent = r.ok ? '✓' : '!'; f.classList.toggle('low', parseInt($('input', f).value, 10) <= 5);
    setTimeout(() => b.textContent = 'OK', 1200);
  }));

  // hromadné mazanie produktov
  const bulk = $('#bulk-del');
  if (bulk) {
    const all = $('#pick-all'), picks = $$('[data-pick]');
    const sync = () => {
      const n = picks.filter(c => c.checked).length;
      $('#pick-n').textContent = n; $('#bulk-btn').disabled = !n;
      all.checked = n === picks.length; all.indeterminate = n > 0 && n < picks.length;
    };
    all.addEventListener('change', () => { picks.forEach(c => c.checked = all.checked); sync(); });
    picks.forEach(c => c.addEventListener('change', sync));
    bulk.addEventListener('submit', e => { if (!confirm('Naozaj vymazať vybrané produkty (' + $('#pick-n').textContent + ')?')) e.preventDefault(); });
    sync();
  }

  // validácia EAN (kontrolná číslica GS1)
  const ean = $('#ean');
  if (ean) {
    const valid = v => {
      if (!/^(\d{8}|\d{12,14})$/.test(v)) return false;
      const d = v.split('').map(Number), c = d.pop(); let s = 0;
      d.reverse().forEach((x, i) => s += x * (i % 2 === 0 ? 3 : 1));
      return (10 - s % 10) % 10 === c;
    };
    const hint = $('#ean-hint'), base = hint.textContent;
    ean.addEventListener('input', () => {
      ean.value = ean.value.replace(/\D/g, '');
      if (!ean.value) { hint.textContent = base; hint.style.color = ''; ean.classList.remove('is-invalid'); return; }
      const ok = valid(ean.value);
      hint.textContent = ok ? '✓ Platný čiarový kód' : 'Neplatný EAN (skontrolujte číslice).';
      hint.style.color = ok ? '#12805c' : '#c8342f'; ean.classList.toggle('is-invalid', !ok);
    });
    // čítačky čiarových kódov končia Enterom – nechceme odoslať formulár predčasne
    ean.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); $('#name').focus(); } });
  }

  // kategórie – formulár úprav
  const cf = $('#cat-form');
  if (cf) {
    const title = $('#cat-form-title'), reset = $('#cat-reset'), del = $('#cat-delete');
    $$('[data-edit-cat]').forEach(b => b.addEventListener('click', () => {
      const d = JSON.parse(b.dataset.editCat);
      cf.id.value = d.id; cf.name.value = d.name; cf.parent_id.value = d.parent_id || ''; cf.sort_order.value = d.sort_order; cf.icon.value = d.icon || ''; cf.is_active.checked = !!+d.is_active;
      title.textContent = 'Upraviť kategóriu'; reset.hidden = false; del.hidden = false; del.id.value = d.id; window.scrollTo({ top: 0, behavior: 'smooth' });
    }));
    reset.addEventListener('click', () => location.reload());
  }

  // odmeny – formulár úprav
  const rf = $('#rw-form');
  if (rf) {
    const type = $('#rw-type'), val = $('#rw-value'), prod = $('#rw-product'), del = $('#rw-del');
    const sync = () => { val.hidden = ['free_shipping', 'free_product'].includes(type.value); prod.hidden = type.value !== 'free_product'; };
    type.addEventListener('change', sync); sync();
    $$('[data-edit-reward]').forEach(b => b.addEventListener('click', () => {
      const d = JSON.parse(b.dataset.editReward);
      rf.id.value = d.id; rf.name.value = d.name; type.value = d.type; rf.value.value = d.value; rf.points_cost.value = d.points_cost; rf.product_id.value = d.product_id || ''; rf.is_active.checked = !!+d.is_active;
      $('#rw-title').textContent = 'Upraviť odmenu'; del.hidden = false; del.id.value = d.id; sync(); window.scrollTo({ top: 0, behavior: 'smooth' });
    }));
  }
})();

// mobilné menu administrácie
document.querySelector('.adm-burger')?.addEventListener('click', e => {
  e.currentTarget.setAttribute('aria-expanded', e.currentTarget.closest('.adm-side').classList.toggle('open'));
});
