/* Portál do písmena „o“ – úvod homepage. Skroll / klik zoomuje do písmena o v logu a cez jeho otvor sa odkryje web. */
(() => {
  const root = document.documentElement, el = document.getElementById('portal');
  if (!el || !root.classList.contains('portal-on')) return;
  const cam = document.getElementById('portal-cam'), hole = document.getElementById('portal-hole'), ui = document.getElementById('portal-ui');
  const NS = { x: 76, y: 76, w: 653, h: 196 };               // viewBox loga
  const L = { x: NS.x + NS.w / 2, y: NS.y + NS.h / 2 };      // stred loga
  const bb = hole.getBBox(), C = { x: bb.x + bb.width / 2, y: bb.y + bb.height / 2 }, rIn = Math.min(bb.width, bb.height) / 2;
  const mob = matchMedia('(max-width:700px), (pointer:coarse)').matches;
  let W = innerWidth, H = innerHeight, k = 1, S = 50, target = 0, cur = 0, auto = null, done = false, last = 0;

  const size = () => {
    W = innerWidth; H = innerHeight;
    k = Math.min(W * (W < 700 ? 0.86 : 0.62), 980) / NS.w;
    S = Math.hypot(W, H) / 2 / (rIn * k) * 1.12;
    if (mob) {
      el.classList.add('portal-lite');
      cam.setAttribute('transform', `translate(${W / 2} ${H / 2}) scale(${k}) translate(${-L.x} ${-L.y})`);
      svgEl.style.transformOrigin = `${W / 2 + (C.x - L.x) * k}px ${H / 2 + (C.y - L.y) * k}px`;
    }
  };
  const ease = t => 1 - Math.pow(1 - t, 3);
  const svgEl = document.getElementById('portal-svg');
  const fill = document.getElementById('portal-fill');
  const draw = p => {
    if (p > 0.001) { el.classList.add('portal-zoom'); fill.style.display = 'none'; }   // pri zoome stíchnu animácie a otvorí sa „o“
    if (mob) {                                                // lite: len GPU transform, bez masky
      const f = Math.min(1, Math.max(0, (p - 0.25) / 0.45));
      svgEl.style.transform = `scale(${Math.pow(16, p).toFixed(4)})`;
      el.style.opacity = 1 - f * f * (3 - 2 * f);
      ui.style.opacity = Math.max(0, 1 - p * 5); ui.style.pointerEvents = p > 0.05 ? 'none' : '';
      return;
    }
    const s = Math.pow(S, p), q = ease(Math.min(1, p * 1.05));
    const vx = L.x + (C.x - L.x) * q, vy = L.y + (C.y - L.y) * q;
    cam.setAttribute('transform', `translate(${W / 2} ${H / 2}) scale(${k * s}) translate(${-vx} ${-vy})`);
    ui.style.opacity = Math.max(0, 1 - p * 5);
    if (mob) { const f = Math.min(1, Math.max(0, (p - 0.3) / 0.4)); el.style.opacity = 1 - f * f * (3 - 2 * f); }
    ui.style.pointerEvents = p > 0.05 ? 'none' : '';
  };
  const finish = () => {
    if (done) return; done = true;
    try { sessionStorage.setItem('dr_portal', '1'); } catch (e) {}
    el.classList.add('portal-out');
    setTimeout(() => { root.classList.remove('portal-on', 'portal-lock'); el.remove(); scrollTo(0, 0); }, 450);
  };
  const tick = t => {
    if (done) return;
    const dt = Math.min(48, t - (last || t)); last = t;
    cur += (target - cur) * Math.min(1, dt / 90);
    if (Math.abs(target - cur) < 0.0004) cur = target;
    draw(cur);
    if (cur >= (mob ? 0.72 : 0.985)) { finish(); return; }
    requestAnimationFrame(tick);
  };
  const go = () => {                                         // automatický vstup
    cancelAnimationFrame(auto);
    const from = target, t0 = performance.now(), dur = (mob ? 1300 : 2200) * (1 - from) + 400;
    const step = now => { const u = Math.min(1, (now - t0) / dur); target = from + (1 - from) * (u < .5 ? 2 * u * u : 1 - Math.pow(-2 * u + 2, 2) / 2); if (u < 1) auto = requestAnimationFrame(step); };
    auto = requestAnimationFrame(step);
  };
  const add = d => { cancelAnimationFrame(auto); target = Math.max(0, Math.min(1, target + d)); };

  addEventListener('wheel', e => { if (done) return; e.preventDefault(); add(e.deltaY / 1400); }, { passive: false });
  let ty = null;
  addEventListener('touchstart', e => { ty = e.touches[0].clientY; }, { passive: true });
  addEventListener('touchmove', e => { if (done || ty === null) return; e.preventDefault(); const y = e.touches[0].clientY; if (mob) { if (ty - y > 14) { ty = null; go(); } return; } add((ty - y) / 420); ty = y; }, { passive: false });
  addEventListener('keydown', e => {
    if (done) return;
    if (e.key === 'Escape') return finish();
    if (['ArrowDown', 'PageDown', ' ', 'Enter'].includes(e.key)) { e.preventDefault(); e.key === 'Enter' || e.key === ' ' ? go() : add(0.12); }
    else if (['ArrowUp', 'PageUp'].includes(e.key)) { e.preventDefault(); add(-0.12); }
  });
  document.getElementById('portal-go').addEventListener('click', go);
  document.getElementById('portal-skip').addEventListener('click', finish);
  addEventListener('resize', () => { size(); draw(cur); });

  if (mob) { const h = el.querySelector('.portal-hint'); if (h) h.textContent = 'alebo potiahnite prstom nahor'; }
  size(); draw(cur); requestAnimationFrame(tick);
  document.getElementById('portal-go').focus({ preventScroll: true });
})();
