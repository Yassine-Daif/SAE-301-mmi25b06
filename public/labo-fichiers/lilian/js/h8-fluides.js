/* Labo Huit mains · vol. 2 — héros (01 titre qui fond, 02 rivière) et bain « ça coule » (03 à 07) */
{
const { $, $$, rnd, pick, clamp, lerp, ease, fit, loop, local, burst, RM, state, anim, SPRING, OUT, Goo, CHOCO, wait, tween } = H8;

/* ===================== 02 · RIVIÈRE DE CHOCOLAT =====================
   Surface en ressorts couplés (une colonne tous les 10 px) + houle ambiante.
   Le pointeur pousse l'eau, un clic fait une gerbe, les gouttes retombent et refont des ronds. */
const River = (() => {
  const el = $('#river'), cv = $('canvas', el), floats = $$('.float', el).map(img => ({ img, f: +img.dataset.f, d: -1, w: 0 }));
  let W = 1, H = 1, N = 0, h = [], v = [], t = 0, acc = 0, drops = [];
  const base = () => H * .34;
  function resize() {
    W = el.clientWidth; H = el.clientHeight;
    const n = Math.max(24, Math.round(W / 10));
    if (n !== N) { N = n; h = new Array(N).fill(0); v = new Array(N).fill(0); }
    floats.forEach(f => f.w = f.img.offsetWidth);
  }
  new ResizeObserver(resize).observe(el); resize();
  const amb = x => RM.matches ? 0 : 5 * Math.sin(x * .011 + t * 1.25) + 3.5 * Math.sin(x * .027 - t * .8);
  function surf(x) { const f = clamp(x / W * (N - 1), 0, N - 1), i = Math.floor(f), j = Math.min(N - 1, i + 1), a = f - i; return base() + h[i] * (1 - a) + h[j] * a + amb(x); }
  function poke(x, dv, wd = 2) { const c = Math.round(clamp(x / W * (N - 1), 0, N - 1)); for (let k = -wd; k <= wd; k++) { const i = c + k; if (i >= 0 && i < N) v[i] += dv * (1 - Math.abs(k) / (wd + 1)); } }
  function splash(x, n = 12, p = 1) {
    poke(x, 10 * p, 3);
    for (let i = 0; i < n; i++) drops.push({ x: x + rnd(-10, 10), y: surf(x) - 2, vx: rnd(-170, 170) * p, vy: -rnd(240, 560) * p, r: rnd(2.5, 7) });
  }
  function impact(x, vy, r) {
    poke(x, Math.min(16, vy * .011 + r * .7), 2);
    if (r > 3.2) for (let k = 0; k < 3; k++) drops.push({ x, y: surf(x) - 2, vx: rnd(-90, 90), vy: -rnd(90, 230), r: r * rnd(.3, .5) });
  }
  function phys() {
    for (let i = 0; i < N; i++) { v[i] += -.028 * h[i] - .04 * v[i]; h[i] += v[i]; }
    const L = new Array(N).fill(0), R = new Array(N).fill(0);
    for (let p = 0; p < 4; p++) {
      for (let i = 0; i < N; i++) {
        if (i > 0) { L[i] = .22 * (h[i] - h[i - 1]); v[i - 1] += L[i]; }
        if (i < N - 1) { R[i] = .22 * (h[i] - h[i + 1]); v[i + 1] += R[i]; }
      }
      for (let i = 0; i < N; i++) { if (i > 0) h[i - 1] += L[i]; if (i < N - 1) h[i + 1] += R[i]; }
    }
  }
  // le pointeur remue la surface (on écoute tout le héros : on arrive souvent par le haut)
  let lp = null;
  $('.hero2').addEventListener('pointermove', e => {
    const r = el.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top, now = performance.now();
    if (lp && x >= 0 && x <= W) {
      const dt = Math.max(8, now - lp.t) / 1000, vy = (y - lp.y) / dt, vx = (x - lp.x) / dt, s = surf(x);
      if (y > s - 46 && y < s + 40) {
        poke(x, clamp(vy * .018, -7, 7) + Math.min(3, Math.abs(vx) * .002), 2);
        if (Math.abs(vy) > 900 && Math.random() < .5) splash(x, 4, .55);
      }
    }
    lp = { x, y, t: now };
  });
  el.addEventListener('click', e => { const p = local(e, el); splash(p.x, 14, 1); });
  floats.forEach(f => f.img.addEventListener('click', e => { e.stopPropagation(); if (f.d < 0) f.d = 0; }));

  loop(el, dt => {
    t += dt; acc += dt;
    let n = 0; while (acc > 1 / 60 && n < 4) { phys(); acc -= 1 / 60; n++; }
    const { ctx } = fit(cv, W, H);
    ctx.clearRect(0, 0, W, H);
    // nappe du fond (chocolat au lait)
    ctx.fillStyle = '#8A4A2B'; ctx.beginPath(); ctx.moveTo(0, H);
    for (let x = 0; x <= W + 8; x += 8) { const i = Math.round(clamp(x / W * (N - 1), 0, N - 1)); ctx.lineTo(x, base() - 13 + h[i] * .45 + (RM.matches ? 0 : 6 * Math.sin(x * .009 - t * 1.05) + 3 * Math.sin(x * .031 + t * .6))); }
    ctx.lineTo(W, H); ctx.fill();
    // nappe principale
    const g = ctx.createLinearGradient(0, base() - 24, 0, H); g.addColorStop(0, '#73391F'); g.addColorStop(.45, '#5E2D1A'); g.addColorStop(1, '#5B2C19');
    ctx.fillStyle = g; ctx.beginPath(); ctx.moveTo(0, H);
    for (let x = 0; x <= W + 6; x += 6) ctx.lineTo(x, surf(x));
    ctx.lineTo(W, H); ctx.fill();
    // reflets qui glissent
    ctx.save(); ctx.lineCap = 'round'; ctx.setLineDash([70, 55, 18, 80]); ctx.lineDashOffset = -t * 34;
    ctx.strokeStyle = 'rgba(255,226,200,.38)'; ctx.lineWidth = 3;
    ctx.beginPath(); for (let x = 0; x <= W; x += 6) { const y = surf(x) + 6; x ? ctx.lineTo(x, y) : ctx.moveTo(x, y); } ctx.stroke();
    ctx.setLineDash([24, 120]); ctx.lineDashOffset = t * 22; ctx.strokeStyle = 'rgba(255,240,225,.22)'; ctx.lineWidth = 2;
    ctx.beginPath(); for (let x = 0; x <= W; x += 6) { const y = surf(x) + 16; x ? ctx.lineTo(x, y) : ctx.moveTo(x, y); } ctx.stroke();
    ctx.restore();
    // gouttes
    drops = drops.filter(d => {
      d.vy += 1300 * dt; d.x += d.vx * dt; d.y += d.vy * dt;
      if (d.vy > 0 && d.y > surf(d.x)) { impact(d.x, d.vy, d.r); return false; }
      return d.x > -20 && d.x < W + 20;
    });
    for (const d of drops) {
      const sp = Math.hypot(d.vx, d.vy), st = 1 + Math.min(.8, sp / 1000);
      ctx.fillStyle = '#5B2C19'; ctx.beginPath(); ctx.ellipse(d.x, d.y, d.r * st, d.r / Math.sqrt(st), Math.atan2(d.vy, d.vx), 0, 7); ctx.fill();
      ctx.fillStyle = 'rgba(255,230,210,.55)'; ctx.beginPath(); ctx.arc(d.x - d.r * .3, d.y - d.r * .35, d.r * .28, 0, 7); ctx.fill();
    }
    // donuts qui flottent, penchés selon la pente ; clic = plongeon
    for (const f of floats) {
      if (!RM.matches) f.f += .011 * dt;
      if (f.f > 1.12) f.f = -.12;
      const x = f.f * W, slope = (surf(x + 14) - surf(x - 14)) / 28;
      let dy = 0;
      if (f.d >= 0) {
        f.d += dt;
        if (f.d < .32) dy = ease.inOut(f.d / .32) * f.w * .62;
        else { if (!f.pop) { f.pop = 1; splash(x, 10, .9); } const u = f.d - .32; dy = f.w * .62 * Math.exp(-u * 5) * Math.cos(u * 11); if (u > 1.4) { f.d = -1; f.pop = 0; } }
      }
      const y = surf(x) - f.w * .5 + dy + Math.sin(t * 2 + f.f * 9) * 2;
      f.img.style.transform = `translate(${x - f.w / 2}px,${y}px) rotate(${Math.atan(slope) * 57 + Math.sin(t * 1.6 + f.f * 7) * 4}deg)`;
    }
  });
  return { surf, impact, splash, el };
})();

/* ===================== 01 · TITRE QUI FOND =====================
   Lettres framboise, nappe de chocolat découpée à la forme des lettres. Les coulures
   descendent dans les jambages ; au pied des lettres une goutte se forme, tombe… dans la rivière. */
(() => {
  const box = $('#melt'), cv = $('canvas', box), hero = $('.hero2'), dcv = $('#heroDrops');
  const TXT = 'La chocolaterie', FONT = s => `600 ${s}px Fraunces, Georgia, serif`;
  let W = 1, H = 1, fs = 100, asc = 80, base = 90, D = 1, mask = null, off = null, sites = [], t = 0, coat = -.2, ready = false, px = -9999, pIn = 0, falling = [];
  function layout() {
    W = box.clientWidth; D = Math.min(2, devicePixelRatio || 1);
    const c = document.createElement('canvas').getContext('2d');
    c.font = FONT(100); const k = c.measureText(TXT).width / 100;
    fs = Math.min(200, (W * .985) / k);
    c.font = FONT(fs); const m = c.measureText(TXT);
    asc = m.actualBoundingBoxAscent; const desc = m.actualBoundingBoxDescent;
    base = Math.ceil(asc + fs * .05); H = Math.ceil(base + Math.max(desc, fs * .05) + fs * .3);
    box.style.height = H + 'px';
    mask = document.createElement('canvas'); mask.width = Math.ceil(W * D); mask.height = Math.ceil(H * D);
    const mc = mask.getContext('2d'); mc.scale(D, D); mc.font = FONT(fs); mc.fillStyle = '#000'; mc.fillText(TXT, 0, base);
    off = document.createElement('canvas'); off.width = mask.width; off.height = mask.height;
    // repérage des jambages : on lit une ligne de pixels juste au-dessus de la ligne de base
    const runs = y => {
      const row = mc.getImageData(0, Math.round(y * D), mask.width, 1).data, out = []; let s = -1;
      for (let x = 0; x <= mask.width; x++) { const on = x < mask.width && row[x * 4 + 3] > 140; if (on && s < 0) s = x; if (!on && s >= 0) { out.push([s / D, x / D]); s = -1; } }
      return out;
    };
    sites = [];
    for (const [a, b] of runs(base - 3)) if (b - a > fs * .045) sites.push({ x: (a + b) / 2, w: Math.min((b - a) * .58, fs * .1), stem: true, L: 0, sp: rnd(5, 11), drop: 0 });
    for (const [a, b] of runs(base - asc * .55)) if (b - a > fs * .05 && !sites.some(s => Math.abs(s.x - (a + b) / 2) < fs * .06)) sites.push({ x: (a + b) / 2 + rnd(-2, 2), w: Math.min((b - a) * .5, fs * .08), stem: false, L: 0, sp: rnd(3, 7), mx: rnd(.3, .75) });
    ready = true;
  }
  const coatY = x => base - asc + asc * coat + (RM.matches ? 0 : 3 * Math.sin(x * .045 + t * 1.7) + 2 * Math.sin(x * .11 - t)) + 12 * Math.exp(-(((x - px) / 70) ** 2)) * pIn;
  document.fonts.ready.then(() => { layout(); new ResizeObserver(() => layout()).observe(box); });
  box.addEventListener('pointermove', e => { px = local(e, box).x; });
  box.addEventListener('pointerenter', () => { pIn = 1; });
  box.addEventListener('pointerleave', () => { pIn = 0; });

  loop(hero, dt => {
    if (!ready) return;
    t += dt;
    coat = Math.min(.44, coat + dt * (RM.matches ? 9 : .42));
    const { ctx } = fit(cv, W, H);
    ctx.clearRect(0, 0, W, H);
    const g = ctx.createLinearGradient(0, base - asc, 0, base); g.addColorStop(0, '#F35496'); g.addColorStop(1, '#EC136D');
    ctx.font = FONT(fs); ctx.fillStyle = g; ctx.fillText(TXT, 0, base);
    // nappe + coulures, rendues hors champ puis découpées aux lettres
    const o = off.getContext('2d'); o.setTransform(D, 0, 0, D, 0, 0); o.globalCompositeOperation = 'source-over'; o.clearRect(0, 0, W, H);
    const cg = o.createLinearGradient(0, base - asc, 0, base); cg.addColorStop(0, '#6E3820'); cg.addColorStop(1, '#3B1A0D');
    o.fillStyle = cg; o.beginPath(); o.moveTo(0, -10);
    for (let x = 0; x <= W + 6; x += 6) o.lineTo(x, coatY(x));
    o.lineTo(W, -10); o.fill();
    for (const s of sites) {
      const y0 = coatY(s.x), max = s.stem ? base - y0 : (base - y0) * (s.mx + .25 * Math.exp(-(((s.x - px) / 80) ** 2)) * pIn);
      const boost = 1 + 5 * Math.exp(-(((s.x - px) / 60) ** 2)) * pIn;
      if (coat > .3) s.L = Math.min(max, s.L + s.sp * boost * dt * (RM.matches ? 0 : 1));
      if (s.L > 1) {
        o.beginPath(); o.roundRect(s.x - s.w / 2, y0 - 4, s.w, s.L + 4, s.w / 2); o.fill();
        o.beginPath(); o.arc(s.x, y0 + s.L - s.w * .1, s.w * .6, 0, 7); o.fill();
      }
      // goutte qui se forme sous le jambage puis se détache
      if (s.stem && s.L >= max - .5 && !RM.matches) {
        s.drop += dt * (.55 + boost * .25);
        if (s.drop >= 1) {
          const hr = hero.getBoundingClientRect(), br = box.getBoundingClientRect();
          falling.push({ x: br.left - hr.left + s.x, y: br.top - hr.top + base + s.w * .7, vy: 40, r: s.w * .5 });
          s.drop = 0; s.L = max * rnd(.45, .7); s.sp = rnd(5, 11);
        }
      }
    }
    o.lineCap = 'round'; o.strokeStyle = 'rgba(255,228,206,.5)'; o.lineWidth = Math.max(2, fs * .018);
    o.beginPath(); for (let x = 0; x <= W; x += 6) { const y = coatY(x) - fs * .035; x ? o.lineTo(x, y) : o.moveTo(x, y); } o.stroke();
    o.lineWidth = Math.max(1.5, fs * .01); o.strokeStyle = 'rgba(255,228,206,.35)';
    for (const s of sites) if (s.L > 10) { o.beginPath(); o.moveTo(s.x - s.w * .22, coatY(s.x) + 4); o.lineTo(s.x - s.w * .22, coatY(s.x) + s.L - s.w * .3); o.stroke(); }
    o.setTransform(1, 0, 0, 1, 0, 0); o.globalCompositeOperation = 'destination-in'; o.drawImage(mask, 0, 0);
    ctx.drawImage(off, 0, 0, W, H);
    // gouttes pendantes (hors des lettres)
    for (const s of sites) if (s.stem && s.drop > 0) {
      const r = s.w * .5 * Math.min(1, s.drop * 1.3), y = base - 2 + r * (1 + s.drop * .6);
      ctx.fillStyle = '#4A2315';
      ctx.beginPath(); ctx.moveTo(s.x - s.w * .3, base - 3); ctx.quadraticCurveTo(s.x - r * .2, y - r, s.x - r, y); ctx.arc(s.x, y, r, Math.PI, 0, true); ctx.quadraticCurveTo(s.x + r * .2, y - r, s.x + s.w * .3, base - 3); ctx.fill();
      ctx.fillStyle = 'rgba(255,230,210,.5)'; ctx.beginPath(); ctx.arc(s.x - r * .35, y - r * .2, r * .25, 0, 7); ctx.fill();
    }
    // gouttes en chute, jusqu'à la rivière
    const hr = hero.getBoundingClientRect(), { ctx: dc, w: dw, h: dh } = fit(dcv, hr.width, hr.height);
    dc.clearRect(0, 0, dw, dh);
    if (falling.length) {
      const rTop = River.el.offsetTop;
      falling = falling.filter(f => {
        f.vy += 1500 * dt; f.y += f.vy * dt;
        if (f.y > rTop + River.surf(f.x)) { River.impact(f.x, f.vy, f.r * 1.6); return false; }
        const st = 1 + Math.min(1, f.vy / 900);
        dc.fillStyle = '#4A2315'; dc.beginPath(); dc.ellipse(f.x, f.y, f.r / Math.sqrt(st), f.r * st, 0, 0, 7); dc.fill();
        dc.fillStyle = 'rgba(255,230,210,.55)'; dc.beginPath(); dc.arc(f.x - f.r * .3, f.y - f.r * .4, f.r * .25, 0, 7); dc.fill();
        return true;
      });
    }
  });
})();

/* ===================== 03 · EXPLOSION DE CHOCOLAT ===================== */
(() => {
  const el = $('#boom'), bomb = $('#bomb');
  const goo = new Goo(el, { drainAfter: 2.4, drain: .3, poolColor: '#4A2315' });
  let gone = null;
  bomb.addEventListener('click', async () => {
    if (bomb.disabled) return;
    bomb.disabled = true;
    await anim(bomb, [
      { transform: 'scale(1)' }, { transform: 'scale(1.08,.94) rotate(-3deg)', offset: .2 }, { transform: 'scale(.95,1.07) rotate(4deg)', offset: .4 },
      { transform: 'scale(1.16,.9) rotate(-7deg)', offset: .6 }, { transform: 'scale(.9,1.14) rotate(8deg)', offset: .8 }, { transform: 'scale(1.32)' }
    ], { duration: 720, easing: 'ease-in' }).finished;
    const hr = el.getBoundingClientRect(), r = bomb.getBoundingClientRect(), cx = r.left - hr.left + r.width / 2, cy = r.top - hr.top + r.height / 2;
    gone = anim(bomb, [{ transform: 'scale(1.32)', opacity: 1 }, { transform: 'scale(0)', opacity: 0 }], { duration: 120, fill: 'forwards' });
    const cols = ['#3B1A0D', '#5B2C19', '#7A3E1F', '#7A3E1F', '#F35496'];
    for (let i = 0; i < 72; i++) {
      const a = rnd(0, Math.PI * 2), sp = rnd(320, 1150) * (Math.random() < .3 ? .55 : 1), rr = Math.random() < .25 ? rnd(12, 20) : rnd(4, 11);
      goo.emit(cx + Math.cos(a) * 14, cy + Math.sin(a) * 10, Math.cos(a) * sp, Math.sin(a) * sp - 260, rr, pick(cols));
    }
    burst(r.left + r.width / 2, r.top + r.height / 2, 46, { power: 1.7, spread: 1 });
    const ring = document.createElement('span'); ring.className = 'ringfx'; el.appendChild(ring);
    anim(ring, [{ transform: 'scale(1)', opacity: 1 }, { transform: 'scale(22)', opacity: 0, borderWidth: '1px' }], { duration: 520, easing: OUT }).finished.then(() => ring.remove());
    anim(el, [{ transform: 'none' }, { transform: 'translate(-7px,4px) rotate(-.6deg)' }, { transform: 'translate(6px,-5px) rotate(.5deg)' }, { transform: 'translate(-4px,2px)' }, { transform: 'none' }], { duration: 380 });
    await wait(2900);
    gone && gone.cancel();
    await anim(bomb, [{ transform: 'scale(0) rotate(-120deg)' }, { transform: 'scale(1) rotate(0)' }], { duration: 900, easing: SPRING }).finished;
    bomb.disabled = false;
  });
})();

/* ===================== 04 · BOUTONS ÉCLABOUSSURE ===================== */
(() => {
  const el = $('#splash'), btns = $$('.sbtn', el);
  const solids = () => { const hr = el.getBoundingClientRect(); return btns.map(b => { const r = b.getBoundingClientRect(); return { l: r.left - hr.left + 10, r: r.right - hr.left - 10, t: r.top - hr.top + 1, b: r.bottom - hr.top }; }); };
  const goo = new Goo(el, { solids, drainAfter: 1.6, drain: .3 });
  btns.forEach(b => {
    const c = b.dataset.c, lab = $('span', b), txt = lab.textContent; let lastHang = 0;
    b.addEventListener('click', e => {
      goo.o.poolColor = c;
      const hr = el.getBoundingClientRect(), r = b.getBoundingClientRect();
      const x = (e.clientX || r.left + r.width / 2) - hr.left, top = r.top - hr.top;
      for (let i = 0; i < 24; i++) { const a = -Math.PI / 2 + rnd(-1, 1) * 1.05, sp = rnd(280, 640); goo.emit(x + rnd(-24, 24), top - 5, Math.cos(a) * sp * .9, Math.sin(a) * sp, rnd(4.5, 11), c); }
      for (let i = 0; i < 6; i++) goo.emit(x + rnd(-30, 30), top - 2, rnd(-60, 60), -rnd(60, 160), rnd(6, 10), c);
      goo.emit(x, top - 8, rnd(-15, 15), -rnd(620, 720), 9, c); goo.emit(x, top - 8, rnd(-10, 10), -470, 6.5, c);
      const w = document.createElement('span'); w.className = 'wave'; w.style.left = (e.clientX ? e.clientX - r.left : r.width / 2) + 'px'; w.style.top = (e.clientY ? e.clientY - r.top : r.height / 2) + 'px'; b.appendChild(w);
      anim(w, [{ transform: 'scale(0)', opacity: 1 }, { transform: 'scale(16)', opacity: 0 }], { duration: 650, easing: OUT }).finished.then(() => w.remove());
      lab.textContent = 'Splash !'; clearTimeout(b._t); b._t = setTimeout(() => lab.textContent = txt, 900 * state.K);
    });
    b.addEventListener('pointermove', e => {
      const now = performance.now(); if (now - lastHang < 700 * state.K) return; lastHang = now;
      const hr = el.getBoundingClientRect(), r = b.getBoundingClientRect();
      goo.emit(clamp(e.clientX, r.left + 24, r.right - 24) - hr.left, r.bottom - hr.top - 3, 0, 0, 3, c, 'hang');
    });
  });
})();

/* ===================== 05 · POT DE PÂTE À TARTINER ===================== */
(() => {
  const box = $('#jarbox'), cv = $('canvas', box), range = $('#jarRange'), out = $('#jarOut');
  const N = 36, h = new Array(N).fill(0), v = new Array(N).fill(0);
  let L = .62, lv = 0, tgt = .62, jx = 0, jv = 0, drag = null, t = 0, bubbles = [], lid = 0, over = [0, 0, 0], acc = 0;
  const CW = 230, CH = 290, X0 = 30, Y0 = 40, JW = 170, JH = 240;
  const inner = { l: X0 + 7, r: X0 + JW - 7, t: Y0 + 20, b: Y0 + JH - 8 };
  function jarPath(c, inset = 0) {
    const l = X0 + inset, r = X0 + JW - inset, nl = X0 + 22 + inset, nr = X0 + JW - 22 - inset, top = Y0 + inset, b = Y0 + JH - inset, rad = 30;
    c.beginPath(); c.moveTo(nl, top); c.lineTo(nr, top); c.lineTo(nr, top + 14); c.quadraticCurveTo(r, top + 16, r, top + 36);
    c.lineTo(r, b - rad); c.quadraticCurveTo(r, b, r - rad, b); c.lineTo(l + rad, b); c.quadraticCurveTo(l, b, l, b - rad);
    c.lineTo(l, top + 36); c.quadraticCurveTo(l, top + 16, nl, top + 14); c.closePath();
  }
  const surfY = () => inner.b - Math.min(L, 1.04) * (inner.b - inner.t);
  const setTarget = val => {
    const nt = val / 100; const d = nt - tgt; tgt = nt;
    for (let i = 0; i < N; i++) v[i] += Math.sin(i / (N - 1) * Math.PI * 2) * clamp(d * 14, -4, 4);
    range.style.setProperty('--p', (val / 112 * 100) + '%');
  };
  range.addEventListener('input', () => setTarget(+range.value));
  setTarget(62);
  box.addEventListener('pointerdown', e => { drag = { x0: e.clientX - jx }; box.setPointerCapture(e.pointerId); });
  box.addEventListener('pointermove', e => { if (drag) jx = clamp(e.clientX - drag.x0, -70, 70); });
  const up = () => { drag = null; };
  box.addEventListener('pointerup', up); box.addEventListener('pointercancel', up);
  let pjx = 0, pv = 0;
  const msg = p => p > 100 ? 'Ça déborde !' : p >= 95 ? 'Pile poil' : p > 65 ? 'Ça monte !' : p > 25 ? 'Encore un peu' : p > 2 ? 'Presque vide' : 'Pot vide';
  loop(box, dt => {
    t += dt; acc += dt;
    if (!drag) { jv += (-jx * 160 - jv * 14) * dt; jx += jv * dt; }
    const vel = (jx - pjx) / Math.max(dt, 1e-3), accel = (vel - pv); pjx = jx; pv = vel;
    for (let i = 0; i < N; i++) v[i] += -accel * .0016 * (i - (N - 1) / 2) / N * 2;
    const pl = L; lv += ((tgt - L) * 50 - lv * 10) * dt; L += lv * dt; L = Math.max(0, L);
    while (acc > 1 / 60) {
      acc -= 1 / 60;
      for (let i = 0; i < N; i++) { v[i] += -.03 * h[i] - .05 * v[i]; h[i] += v[i]; }
      for (let p = 0; p < 3; p++) for (let i = 1; i < N - 1; i++) { const d = .2 * (h[i - 1] + h[i + 1] - 2 * h[i]); v[i] += d; }
    }
    if (Math.random() < dt * 2.5 && L > .08) bubbles.push({ x: rnd(inner.l + 12, inner.r - 12), y: inner.b - 4, r: rnd(2, 5), s: rnd(26, 60), p: rnd(0, 6) });
    box.style.transform = `translateX(${jx}px) rotate(${jx * .12 + clamp(jv * .01, -6, 6)}deg)`;
    box.classList.toggle('full', L > .9);
    lid += ((L > .9 ? 1 : 0) - lid) * Math.min(1, dt * 7);
    for (let k = 0; k < 3; k++) over[k] = clamp(over[k] + (L > 1.01 ? (14 + k * 9) * dt : -40 * dt), 0, 70 + k * 30);
    const pct = Math.round(L * 100);
    out.innerHTML = `<b>${pct}</b> %<small>${msg(pct)}</small>`;

    const { ctx: c } = fit(cv, CW, CH); c.clearRect(0, 0, CW, CH);
    c.save(); c.translate(0, 0);
    // verre arrière
    jarPath(c); c.fillStyle = 'rgba(255,255,255,.55)'; c.fill();
    // chocolat
    c.save(); jarPath(c, 3); c.clip();
    const sy = surfY(), wy = i => sy + h[i] * .9 + Math.sin(t * 2 + i * .4) * (RM.matches ? 0 : 1.2);
    const gx = c.createLinearGradient(0, sy, 0, inner.b); gx.addColorStop(0, '#83432A'); gx.addColorStop(.25, '#5B2C19'); gx.addColorStop(1, '#3B1A0D');
    c.fillStyle = gx; c.beginPath(); c.moveTo(X0, CH);
    for (let i = 0; i < N; i++) c.lineTo(lerp(X0, X0 + JW, i / (N - 1)), wy(i));
    c.lineTo(X0 + JW, CH); c.fill();
    c.strokeStyle = 'rgba(255,224,200,.55)'; c.lineWidth = 3; c.beginPath();
    for (let i = 2; i < N - 2; i++) { const x = lerp(X0, X0 + JW, i / (N - 1)), y = wy(i) + 4; i > 2 ? c.lineTo(x, y) : c.moveTo(x, y); }
    c.stroke();
    bubbles = bubbles.filter(b => {
      b.y -= b.s * dt; const top = sy + 4;
      if (b.y < top) return false;
      c.strokeStyle = 'rgba(255,226,205,.55)'; c.lineWidth = 1.5; c.beginPath(); c.arc(b.x + Math.sin(t * 3 + b.p) * 2, b.y, b.r, 0, 7); c.stroke();
      return true;
    });
    c.restore();
    // verre avant
    jarPath(c); c.lineWidth = 4; c.strokeStyle = '#1C1A5E'; c.lineJoin = 'round'; c.stroke();
    c.lineCap = 'round'; c.strokeStyle = 'rgba(255,255,255,.85)'; c.lineWidth = 7;
    c.beginPath(); c.moveTo(X0 + 18, Y0 + 64); c.lineTo(X0 + 18, Y0 + JH - 52); c.stroke();
    c.lineWidth = 4; c.beginPath(); c.moveTo(X0 + JW - 20, Y0 + 70); c.lineTo(X0 + JW - 20, Y0 + 96); c.stroke();
    // débordement : le chocolat passe le col et coule dehors
    if (L > 1.0 || over.some(o => o > 1)) {
      c.fillStyle = '#5B2C19';
      c.beginPath(); c.roundRect(X0 + 16, Y0 - 6, JW - 32, 16, 8); c.fill();
      [[X0 + 26, 0], [X0 + JW / 2 + 8, 1], [X0 + JW - 30, 2]].forEach(([x, k]) => {
        const ln = over[k]; if (ln < 1) return; const w = 12 + k * 2;
        c.beginPath(); c.roundRect(x - w / 2, Y0 + 2, w, ln, w / 2); c.fill();
        c.beginPath(); c.arc(x, Y0 + 2 + ln, w * .62, 0, 7); c.fill();
      });
      c.fillStyle = 'rgba(255,228,206,.5)'; c.beginPath(); c.roundRect(X0 + 26, Y0 - 3, JW - 70, 4, 2); c.fill();
    }
    // couvercle qui saute quand ça monte trop
    c.save(); c.translate(X0 + JW / 2 + lid * 62, Y0 - 4 - lid * 26); c.rotate(lid * .7);
    c.fillStyle = '#F35496'; c.strokeStyle = '#1C1A5E'; c.lineWidth = 4;
    c.beginPath(); c.roundRect(-68, -22, 136, 26, 9); c.fill(); c.stroke();
    c.fillStyle = 'rgba(255,255,255,.45)'; c.beginPath(); c.roundRect(-58, -17, 50, 5, 3); c.fill();
    c.restore();
    c.restore();
  });
})();

/* ===================== 06 · ENCRE DE POULPE ===================== */
(() => {
  const el = $('#ink'), oc = $('#inkOcto'), btn = $('#inkBtn');
  const cv = document.createElement('canvas'); cv.className = 'goo'; cv.style.filter = 'url(#gooInk)'; cv.setAttribute('aria-hidden', 'true'); el.appendChild(cv);
  let P = [], t = 0, pos = null, busy = false, trail = null;
  const W = () => el.clientWidth, H = () => el.clientHeight;
  const ow = () => oc.offsetWidth, oh = () => oc.offsetHeight;
  const place = () => { oc.style.transform = `translate(${pos.x - ow() / 2}px,${pos.y - oh() / 2}px)`; };
  function init() { pos = { x: W() * .32, y: H() * .45 }; place(); }
  new ResizeObserver(() => { if (!busy) { pos ? (pos.x = clamp(pos.x, 70, W() - 70), pos.y = clamp(pos.y, 70, H() - 90), place()) : init(); } }).observe(el);
  function puff(x, y, dx, dy, n, s = 1) {
    for (let i = 0; i < n; i++) {
      const sp = rnd(60, 380) * s, sd = rnd(-150, 150);
      P.push({ x: x + rnd(-8, 8), y: y + rnd(-8, 8), vx: -dx * sp - dy * sd, vy: -dy * sp + dx * sd, r: rnd(3, 8), R: rnd(14, 34) * s, age: 0, life: rnd(1.6, 2.8) });
    }
  }
  async function scare() {
    if (busy) return; busy = true;
    const w = W(), h = H();
    let tx, ty, k = 0;
    do { tx = rnd(80, w - 80); ty = rnd(70, h - 110); k++; } while (Math.hypot(tx - pos.x, ty - pos.y) < w * .38 && k < 30);
    const d = Math.hypot(tx - pos.x, ty - pos.y) || 1, dx = (tx - pos.x) / d, dy = (ty - pos.y) / d;
    await anim(oc, [{ transform: oc.style.transform + ' scale(1)' }, { transform: oc.style.transform + ' scale(1.18,.78)' }, { transform: oc.style.transform + ' scale(.84,1.2)' }], { duration: 260, easing: 'ease-in' }).finished;
    puff(pos.x, pos.y + oh() * .15, dx, dy, 95);
    const from = { ...pos }, ang = Math.atan2(dy, dx) * 57.3 + 90;
    trail = { from, dx, dy };
    await tween(460, p => {
      const e = 1 - Math.pow(1 - p, 3);
      pos.x = lerp(from.x, tx, e); pos.y = lerp(from.y, ty, e);
      const st = 1 + .35 * Math.sin(p * Math.PI);
      oc.style.transform = `translate(${pos.x - ow() / 2}px,${pos.y - oh() / 2}px) rotate(${ang * Math.sin(p * Math.PI) * .5}deg) scale(${1 / st},${st})`;
      if (Math.random() < .55) puff(pos.x, pos.y + oh() * .2, dx, dy, 1, .45);
    });
    trail = null; place();
    await wait(700);
    anim(oc, [{ transform: oc.style.transform }, { transform: oc.style.transform + ' rotate(-10deg) scale(1.08)' }, { transform: oc.style.transform + ' rotate(8deg)' }, { transform: oc.style.transform }], { duration: 600, easing: SPRING });
    busy = false;
  }
  btn.addEventListener('click', scare);
  oc.addEventListener('click', scare);
  loop(el, dt => {
    t += dt;
    const { ctx } = fit(cv, W(), H()); ctx.clearRect(0, 0, W(), H());
    if (!P.length) return;
    ctx.fillStyle = '#1C1A5E';
    P = P.filter(p => {
      p.age += dt;
      const dr = Math.exp(-2.4 * dt); p.vx *= dr; p.vy *= dr;
      p.vx += Math.sin(p.y * .03 + t * 1.3) * 26 * dt; p.vy += Math.cos(p.x * .03 - t) * 26 * dt - 8 * dt;
      p.x += p.vx * dt; p.y += p.vy * dt;
      const u = p.age / p.life;
      if (u < .55) p.r += (p.R - p.r) * Math.min(1, dt * 3);
      else p.r -= p.R * dt / (p.life * .45);
      if (p.r < .8) return false;
      ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, 7); ctx.fill();
      return true;
    });
  });
})();

/* ===================== 07 · TRANSITION GLACÉE ===================== */
(() => {
  const br = $('#browser'), view = $('#bview'), url = $('#burl'), svg = $('#bglaze'), path = $('path', svg), sprG = $('.spr', svg), spin = $('#bspin');
  const nav = cur => `<nav>${[['accueil', 'Accueil'], ['recettes', 'Recettes'], ['chef', 'Le chef']].map(([k, l]) => `<button data-p="${k}"${k === cur ? ' aria-current="page"' : ''}>${l}</button>`).join('')}</nav>`;
  const PAGES = {
    accueil: ['huitmains.fr/accueil', `<div class="hro"><img src="assets/m-chef.svg" alt=""><div><h4>La cuisine <em>qui se partage</em></h4><p>Des recettes à faire à huit mains.</p></div></div>`],
    recettes: ['huitmains.fr/recettes', `<h4>Nos <em>recettes</em></h4><div class="cards"><div><img src="assets/s-pizza.svg" alt="">Pizza</div><div><img src="assets/g-cupcake.svg" alt="">Cupcakes</div><div><img src="assets/s-makis.svg" alt="">Makis</div><div><img src="assets/g-cookie.svg" alt="">Cookies</div></div>`],
    chef: ['huitmains.fr/le-chef', `<div class="chefp"><img src="assets/m-coucou.svg" alt=""><div><h4>Le <em>chef</em></h4><p>Huit bras, zéro stress, et toujours une cuillère à lécher.</p></div></div>`]
  };
  let cur = 'accueil', busy = false, ci = 0;
  const render = p => { view.innerHTML = `<div class="pg">${nav(p)}${PAGES[p][1]}</div>`; url.textContent = PAGES[p][0]; };
  render(cur);
  const COLS = ['#F35496', '#5B2C19', '#C592E8'];
  view.addEventListener('click', async e => {
    const b = e.target.closest('button[data-p]'); if (!b || busy || b.dataset.p === cur) return;
    busy = true; const next = b.dataset.p;
    const W = br.clientWidth, H = br.clientHeight - 36, col = COLS[ci++ % COLS.length];
    svg.setAttribute('viewBox', `0 0 ${W} ${H}`); path.setAttribute('fill', col);
    const drips = Array.from({ length: 9 }, (_, i) => ({ x: (i + .5) / 9 * W + rnd(-12, 12), w: rnd(16, 30), L: rnd(30, 95) }));
    sprG.innerHTML = Array.from({ length: 30 }, () => `<rect width="9" height="3.6" rx="1.8" fill="${pick(['#F7D564', '#FFF6EC', '#25BBDF', '#7FAF6B', col === '#F35496' ? '#C592E8' : '#F35496'])}"/>`).join('');
    const sp = $$('rect', sprG).map(r => ({ r, x: rnd(8, W - 8), f: rnd(.08, .92), a: rnd(0, 180) }));
    const draw = (T, E, gr, ph) => {
      let d = `M0 ${T}`;
      for (let x = 0; x <= W; x += 8) d += `L${x} ${T + (T > -5 ? 7 * Math.sin(x * .035 + ph) : 0)}`;
      for (let x = W; x >= 0; x -= 4) {
        let y = E + 5 * Math.sin(x * .05 + ph * 1.3);
        for (const q of drips) { const u = (x - q.x) / (q.w / 2); if (Math.abs(u) < 1) y += q.L * gr * Math.pow(1 - u * u, .45); }
        d += `L${x} ${y}`;
      }
      path.setAttribute('d', d + 'Z');
      for (const s of sp) s.r.setAttribute('transform', `translate(${s.x} ${lerp(T, E, s.f)}) rotate(${s.a})`);
    };
    await tween(720, p => { const e = ease.inOut(p); draw(-20, lerp(-110, H + 10, e), .35 + .65 * p, p * 4); });
    render(next); cur = next;
    spin.style.opacity = 1;
    const sa = anim(spin, [{ transform: 'scale(.4) rotate(0)' }, { transform: 'scale(1) rotate(200deg)', offset: .5 }, { transform: 'scale(1) rotate(360deg)' }], { duration: 520, easing: OUT });
    await sa.finished;
    spin.style.opacity = 0;
    await tween(760, p => { const e = ease.inOut(p); draw(lerp(-20, H + 130, e), H + 10 + e * 140, 1, 4 + p * 4); });
    path.setAttribute('d', ''); sprG.innerHTML = '';
    busy = false;
  });
})();
}
