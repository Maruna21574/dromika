/* Dromika – nákupný zoznam (localStorage) + zdieľanie produktu */
(() => {
  'use strict';
  const KEY = 'dr_wish', $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const get = () => { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) { return []; } };
  const set = a => { try { localStorage.setItem(KEY, JSON.stringify(a)); } catch (e) {} paint(); };
  const toast = msg => { const b = $('#toasts'); if (!b) return; const t = document.createElement('div'); t.className = 'toast'; t.textContent = msg; b.appendChild(t); setTimeout(() => t.remove(), 3200); };
  function paint() {
    const l = get();
    $$('[data-wish]').forEach(b => { const on = l.includes(+b.dataset.wish); b.classList.toggle('on', on); b.setAttribute('aria-pressed', on); b.setAttribute('aria-label', on ? 'Odobrať z nákupného zoznamu' : 'Pridať do nákupného zoznamu'); });
    // textContent meniť len pri zmene – inak by MutationObserver nižšie spúšťal paint() donekonečna
    $$('[data-wish-count]').forEach(c => { if (c.textContent !== String(l.length)) c.textContent = l.length; c.hidden = !l.length; });
  }
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-wish]');
    if (b) { e.preventDefault(); const id = +b.dataset.wish; let l = get(); if (l.includes(id)) { l = l.filter(x => x !== id); toast('Odobrané z nákupného zoznamu'); if ($('#wl-grid')) { b.closest('.pcard')?.remove(); } } else { l.unshift(id); toast('Pridané do nákupného zoznamu ♥'); } set(l); if ($('#wl-grid')) emptyCheck(); return; }
    const sb = e.target.closest('#share-btn');
    if (sb) {
      const url = location.origin + location.pathname, title = document.title;
      if (navigator.share && matchMedia('(max-width: 900px)').matches) { navigator.share({ title, url }).catch(() => {}); return; }
      const m = $('#share-menu'); m.hidden = !m.hidden; return;
    }
    if (e.target.closest('#share-copy')) { const url = location.origin + location.pathname; (navigator.clipboard ? navigator.clipboard.writeText(url) : Promise.reject()).then(() => toast('Odkaz bol skopírovaný'), () => prompt('Skopírujte odkaz:', url)); $('#share-menu').hidden = true; return; }
    if (!e.target.closest('.share-w')) { const m = $('#share-menu'); if (m) m.hidden = true; }
  });
  function emptyCheck() { const n = $$('#wl-grid .pcard').length; $('#wl-empty').hidden = n > 0; $('#wl-clear').hidden = n === 0; }
  async function renderPage() {
    const g = $('#wl-grid'); if (!g) return; const l = get();
    if (!l.length) { emptyCheck(); return; }
    g.innerHTML = await (await fetch('/api/zoznam?ids=' + l.join(','))).text();
    const present = $$('[data-wish]', g).map(b => +b.dataset.wish); if (present.length !== l.length) set(l.filter(i => present.includes(i)));
    paint(); emptyCheck();
    $('#wl-clear').onclick = () => { set([]); g.innerHTML = ''; emptyCheck(); };
  }
  paint(); renderPage();
  new MutationObserver(paint).observe(document.body, { childList: true, subtree: true });
})();
