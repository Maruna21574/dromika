addEventListener('load', () => setTimeout(() => {
  const W = document.documentElement.clientWidth, out = [];
  document.querySelectorAll('body *').forEach(el => {
    const r = el.getBoundingClientRect(); if (!r.width || !r.height || r.right <= W + 1) return;
    if (r.left < 0 && r.right < W) return;
    let p = el.parentElement, clipped = false;
    while (p && p !== document.documentElement) { const cs = getComputedStyle(p); if (cs.overflowX !== 'visible' || cs.position === 'fixed') { const pr = p.getBoundingClientRect(); if (pr.right <= W + 1) { clipped = true; break; } } p = p.parentElement; }
    if (clipped || getComputedStyle(el).position === 'fixed') return;
    out.push((typeof el.className === 'string' && el.className ? '.' + el.className.split(' ')[0] : el.tagName) + ' ' + Math.round(r.left) + '..' + Math.round(r.right));
  });
  const pre = document.createElement('pre'); pre.id = 'ovf';
  pre.style.cssText = 'position:fixed;z-index:99999;top:0;left:0;margin:0;background:#ff0;color:#000;font:10px/1.2 monospace;padding:3px;max-width:100%;white-space:pre-wrap;opacity:.95';
  pre.textContent = 'W=' + W + ' SW=' + document.documentElement.scrollWidth + ' | ' + [...new Set(out)].slice(0, 12).join(' | '); document.body.appendChild(pre);
}, 1500));
