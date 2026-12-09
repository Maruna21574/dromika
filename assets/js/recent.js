(() => {
  const K = 'dr_recent', box = document.getElementById('recent'); if (!box) return;
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  let list = []; try { list = JSON.parse(localStorage.getItem(K) || '[]'); } catch (e) {}
  let cur = null; try { cur = box.dataset.cur ? JSON.parse(box.dataset.cur) : null; } catch (e) {}
  if (cur) { list = [cur, ...list.filter(p => p.slug !== cur.slug)].slice(0, 12); try { localStorage.setItem(K, JSON.stringify(list)); } catch (e) {} list = list.slice(1); }
  const draw = () => {
    list = list.slice(0, 8); box.hidden = list.length < (cur ? 1 : 1);
    document.getElementById('recent-row').innerHTML = list.map(p => `<a class="rc" href="/produkt/${encodeURIComponent(p.slug)}"><img src="${esc(p.img)}" alt="" loading="lazy"><small>${esc(p.brand || '')}</small><span>${esc(p.name)}</span><b>${esc(p.price)}</b></a>`).join('');
  };
  document.getElementById('recent-clear').addEventListener('click', () => { list = []; try { localStorage.removeItem(K); } catch (e) {} draw(); });
  draw();
})();
