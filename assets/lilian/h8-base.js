/* Copie du socle du labo de Lilian (public/labo-fichiers/lilian/js/h8-base.js), sans modification. */
/* Labo Huit mains · vol. 2 — socle commun : outils, boucle d'animation, vermicelles,
   moteur de chocolat liquide (Goo) et rendu de tentacules. */
window.H8 = (() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const root = document.documentElement;
  const RM = matchMedia('(prefers-reduced-motion: reduce)');
  const A = 'assets/';
  const PAL = ['#F35496', '#FC8CBE', '#C592E8', '#F7D564', '#7FAF6B', '#25BBDF', '#EC136D', '#FFF6EC'];
  const CHOCO = { noir: '#3B1A0D', lait: '#7A3E1F', fonce: '#5B2C19', blanc: '#FFF1DA', fram: '#F35496' };
  const rnd = (a, b) => a + Math.random() * (b - a);
  const pick = a => a[Math.floor(Math.random() * a.length)];
  const clamp = (v, a, b) => Math.max(a, Math.min(b, v));
  const lerp = (a, b, t) => a + (b - a) * t;
  const ease = { out: t => 1 - Math.pow(1 - t, 3), inOut: t => t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2, back: t => 1 + 2.4 * Math.pow(t - 1, 3) + 1.4 * Math.pow(t - 1, 2) };
  const state = { K: 1 };

  const SPRING = (() => {
    try { if (!CSS.supports('animation-timing-function', 'linear(0, 1)')) return 'cubic-bezier(.34,1.56,.64,1)'; } catch (e) { return 'cubic-bezier(.34,1.56,.64,1)'; }
    const z = .36, w = 2 * Math.PI * 2.1, wd = w * Math.sqrt(1 - z * z), pts = [];
    for (let i = 0; i <= 48; i++) { const t = i / 48; pts.push((1 - Math.exp(-z * w * t) * (Math.cos(wd * t) + z * w / wd * Math.sin(wd * t))).toFixed(4)); }
    pts[48] = '1';
    return 'linear(' + pts.join(',') + ')';
  })();
  const OUT = 'cubic-bezier(.16,1,.3,1)';
  const anim = (el, kf, o) => {
    const a = el.animate(kf, typeof o === 'number' ? { duration: o } : o);
    a.playbackRate = 1 / state.K;
    if (RM.matches) { try { a.finish(); } catch (e) { a.cancel(); } }
    return a;
  };
  const wait = ms => new Promise(r => setTimeout(r, ms * state.K));
  /* interpolation pilotée par rAF (respecte le ralenti) */
  const tween = (ms, fn) => new Promise(res => { if (RM.matches) { fn(1); return res(); } const t0 = performance.now(); const f = now => { const p = Math.min(1, (now - t0) / (ms * state.K)); fn(p); p < 1 ? requestAnimationFrame(f) : res(); }; requestAnimationFrame(f); });

  /* ralenti ×4 */
  const slowBtn = $('#slow');
  slowBtn && slowBtn.addEventListener('click', () => {
    state.K = state.K === 1 ? 4 : 1;
    root.classList.toggle('slow', state.K > 1);
    slowBtn.setAttribute('aria-pressed', state.K > 1);
    document.getAnimations().forEach(a => { if (!(window.CSSAnimation && a instanceof CSSAnimation) && !(window.CSSTransition && a instanceof CSSTransition)) a.playbackRate = 1 / state.K; });
  });

  /* boucle unique : chaque composant ne tourne que s'il est visible */
  const loops = [];
  const io = new IntersectionObserver(es => es.forEach(e => { for (const L of loops) if (L.el === e.target) L.vis = e.isIntersecting; }), { rootMargin: '80px' });
  function loop(el, fn) { const L = { el, fn, vis: false }; loops.push(L); io.observe(el); return L; }
  let last = performance.now();
  function tick(now) {
    const raw = Math.min(50, now - last) / 1000; last = now;
    const dt = raw / state.K;
    if (!document.hidden) for (const L of loops) if (L.vis) { try { L.fn(dt, now / 1000); } catch (e) { console.error(e); } }
    requestAnimationFrame(tick);
  }
  requestAnimationFrame(tick);

  /* canevas net sur écrans denses */
  function fit(cv, w, h) {
    const d = Math.min(2, devicePixelRatio || 1);
    w = w ?? cv.clientWidth; h = h ?? cv.clientHeight;
    if (cv.width !== Math.round(w * d) || cv.height !== Math.round(h * d)) { cv.width = Math.round(w * d); cv.height = Math.round(h * d); }
    const ctx = cv.getContext('2d'); ctx.setTransform(d, 0, 0, d, 0, 0);
    return { ctx, w, h, d };
  }
  const local = (e, el) => { const r = el.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top, w: r.width, h: r.height }; };

  /* images préchargées (pour les canevas) */
  const imgs = {};
  const img = n => { if (!imgs[n]) { const i = new Image(); i.src = A + n + '.svg'; imgs[n] = i; } return imgs[n]; };

  /* ============ vermicelles et miettes (calque plein écran) ============ */
  const fx = document.createElement('canvas'); fx.id = 'fx'; fx.setAttribute('aria-hidden', 'true'); document.body.appendChild(fx);
  const fctx = fx.getContext('2d');
  let parts = [], fxOn = false, FD = 1;
  const sizeFx = () => { FD = Math.min(2, devicePixelRatio || 1); fx.width = innerWidth * FD; fx.height = innerHeight * FD; };
  sizeFx(); addEventListener('resize', sizeFx);
  function burst(x, y, n = 26, o = {}) {
    const power = o.power || 1, colors = o.colors || PAL, shape = o.shape || 'line', spread = o.spread ?? .62, dir = o.dir ?? -Math.PI / 2;
    if (RM.matches) n = Math.min(n, 8);
    for (let i = 0; i < n; i++) {
      const a = dir + rnd(-1, 1) * Math.PI * spread, v = rnd(3, 10) * power;
      parts.push({ x, y, vx: Math.cos(a) * v, vy: Math.sin(a) * v, r: rnd(0, 6.3), vr: rnd(-.3, .3), len: shape === 'crumb' ? rnd(3, 7) : rnd(8, 15), c: pick(colors), life: 1, dec: rnd(.008, .016), shape });
    }
    if (!fxOn) { fxOn = true; requestAnimationFrame(fxTick); }
  }
  const burstEl = (el, n, o) => { const r = el.getBoundingClientRect(); burst(r.left + r.width / 2, r.top + r.height / 2, n, o); };
  function fxTick() {
    fctx.setTransform(FD, 0, 0, FD, 0, 0); fctx.clearRect(0, 0, innerWidth, innerHeight);
    const s = 1 / state.K;
    parts = parts.filter(p => p.life > 0 && p.y < innerHeight + 60);
    fctx.lineCap = 'round';
    for (const p of parts) {
      p.vy += .32 * s; p.vx *= Math.pow(.985, s); p.vy *= Math.pow(.992, s);
      p.x += p.vx * s; p.y += p.vy * s; p.r += p.vr * s; p.life -= p.dec * s;
      fctx.save(); fctx.translate(p.x, p.y); fctx.rotate(p.r); fctx.globalAlpha = Math.min(1, p.life * 2.5);
      if (p.shape === 'crumb') { fctx.fillStyle = p.c; fctx.beginPath(); fctx.moveTo(-p.len / 2, -p.len / 3); fctx.lineTo(p.len / 2, -p.len / 2); fctx.lineTo(p.len / 3, p.len / 2); fctx.lineTo(-p.len / 2, p.len / 3); fctx.fill(); }
      else { fctx.lineWidth = 5; fctx.strokeStyle = p.c; fctx.beginPath(); fctx.moveTo(-p.len / 2, 0); fctx.lineTo(p.len / 2, 0); fctx.stroke(); }
      fctx.restore();
    }
    if (parts.length) requestAnimationFrame(fxTick); else { fxOn = false; fctx.clearRect(0, 0, innerWidth, innerHeight); }
  }

  /* ============ Goo : chocolat liquide ============
     Des gouttes physiques dessinées en cercles + traînées ; le filtre SVG #gooGloss
     les soude en une nappe brillante. Les gouttes volent, se collent aux murs et aux
     « solides » (boutons…), glissent en laissant une coulure, et remplissent une flaque. */
  class Goo {
    constructor(host, o = {}) {
      this.host = host; this.o = o;
      this.cv = document.createElement('canvas'); this.cv.className = 'goo'; this.cv.setAttribute('aria-hidden', 'true');
      this.cv.style.filter = `url(#${o.filter || 'gooGloss'})`;
      (o.parent || host).appendChild(this.cv);
      this.blobs = []; this.pool = []; this.poolAge = 0; this.w = 1; this.h = 1;
      this.solids = o.solids || (() => []);
      new ResizeObserver(() => this.resize()).observe(host);
      this.resize();
      this.L = loop(host, dt => this.step(dt));
    }
    resize() { this.w = this.host.clientWidth; this.h = this.host.clientHeight; this.pool = new Array(Math.ceil(this.w / 5) + 2).fill(0).map((v, i) => this.pool[i] || 0); }
    emit(x, y, vx, vy, r, c, st = 'fly') { this.blobs.push({ x, y, vx, vy, r, c, st, trail: [], age: 0, hold: rnd(.5, 1.8), sx: 0, solid: null }); }
    poolAt(x) { const i = clamp(Math.round(x / 5), 0, this.pool.length - 1); return this.pool[i]; }
    addPool(x, r) {
      if (this.o.pool === false) return;
      const area = Math.PI * r * r, sig = Math.max(8, r * 2.2), amp = area / (sig * 2.5066);
      for (let i = 0; i < this.pool.length; i++) { const dx = i * 5 - x; this.pool[i] += amp * Math.exp(-dx * dx / (2 * sig * sig)); }
      this.poolAge = 0;
    }
    get busy() { return this.blobs.length > 0 || this.pool.some(v => v > .4); }
    step(dt) {
      const W = this.w, H = this.h, g = this.o.gravity ?? 1300, solids = this.solids();
      this.poolAge += dt;
      const sub = 2, h = dt / sub;
      for (let k = 0; k < sub; k++) for (const b of this.blobs) {
        b.age += h;
        if (b.st === 'fly') {
          const py = b.y;
          b.vy += g * h; b.vx *= Math.pow(.6, h); b.x += b.vx * h; b.y += b.vy * h;
          if (b.x < b.r * .6) { b.x = b.r * .6; this.stick(b); continue; }
          if (b.x > W - b.r * .6) { b.x = W - b.r * .6; this.stick(b); continue; }
          if (b.y < b.r * .6 && b.vy < 0) { b.y = b.r * .6; b.st = 'hang'; b.age = 0; continue; }
          for (const s of solids) {
            if (b.x > s.l - b.r * .3 && b.x < s.r + b.r * .3) {
              if (py <= s.t && b.y >= s.t - b.r * .2 && b.vy > 0) { b.y = s.t; b.st = 'sit'; b.solid = s; b.sx = b.x < (s.l + s.r) / 2 ? -1 : 1; b.vx = 0; b.vy = 0; break; }
              if (b.y > s.t && b.y < s.b) { b.x = b.vx > 0 ? s.l - b.r * .3 : s.r + b.r * .3; this.stick(b); break; }
            }
          }
          if (b.st === 'fly' && b.y > H - this.poolAt(b.x) - b.r * .3) { this.addPool(b.x, b.r); b.dead = true; }
        } else if (b.st === 'slide') {
          const sp = 14 + b.r * 2.4;
          b.y += sp * h; b.r -= h * (.5 + b.r * .02);
          const t = b.trail; if (!t.length || b.y - t[t.length - 1][1] > 3) t.push([b.x, b.y]);
          if (t.length > 40) t.shift();
          if (b.solid && b.y > b.solid.b + b.r) { b.st = 'fly'; b.vx = 0; b.vy = 40; b.trail = []; b.solid = null; }
          if (b.y > H - this.poolAt(b.x) - 2) { this.addPool(b.x, b.r); b.dead = true; }
          if (b.r < 1.5) b.dead = true;
        } else if (b.st === 'sit') {
          const s = b.solid; b.x += b.sx * (10 + b.r) * h; b.y = s.t;
          if (b.x < s.l || b.x > s.r) { b.x = clamp(b.x, s.l - 1, s.r + 1); b.st = 'slide'; b.trail = [[b.x, b.y]]; }
        } else if (b.st === 'hang') {
          if (b.age > b.hold) { b.st = 'fly'; b.vy = 20; }
          else { b.r += h * 1.5; const t = b.trail; if (!t.length) t.push([b.x, b.y - b.r]); b.y += h * 9; }
        }
      }
      this.blobs = this.blobs.filter(b => !b.dead && b.y < H + 60);
      // la flaque s'étale puis se vide
      const p = this.pool, n = p.length;
      if (n > 2) {
        const q = p.slice();
        for (let i = 1; i < n - 1; i++) q[i] = p[i] + (p[i - 1] + p[i + 1] - 2 * p[i]) * clamp(dt * 18, 0, .45);
        const drain = this.poolAge > (this.o.drainAfter ?? 1.6) ? Math.pow(this.o.drain ?? .25, dt) : 1;
        for (let i = 0; i < n; i++) p[i] = q[i] * drain;
      }
      this.draw();
    }
    stick(b) { b.st = 'slide'; b.vx = 0; b.vy = 0; b.trail = [[b.x, b.y]]; }
    draw() {
      const { ctx, w, h } = fit(this.cv, this.w, this.h);
      ctx.clearRect(0, 0, w, h);
      ctx.lineCap = 'round'; ctx.lineJoin = 'round';
      for (const b of this.blobs) {
        ctx.fillStyle = ctx.strokeStyle = b.c;
        if (b.trail.length > 1) {
          ctx.lineWidth = Math.max(2, b.r * 1.15);
          ctx.beginPath(); ctx.moveTo(b.trail[0][0], b.trail[0][1]);
          for (const [x, y] of b.trail) ctx.lineTo(x, y);
          ctx.lineTo(b.x, b.y); ctx.stroke();
        }
        ctx.beginPath();
        if (b.st === 'fly') { // goutte étirée dans le sens de la vitesse
          const v = Math.hypot(b.vx, b.vy), st = 1 + Math.min(.9, v / 900), a = Math.atan2(b.vy, b.vx);
          ctx.ellipse(b.x, b.y, b.r * st, b.r / Math.sqrt(st), a, 0, 7);
        } else if (b.st === 'sit') ctx.ellipse(b.x, b.y - b.r * .25, b.r * 1.3, b.r * .7, 0, 0, 7);
        else ctx.arc(b.x, b.y, b.r, 0, 7);
        ctx.fill();
      }
      if (this.o.pool !== false && this.pool.some(v => v > .3)) {
        ctx.fillStyle = this.o.poolColor || CHOCO.fonce;
        ctx.beginPath(); ctx.moveTo(0, h + 20);
        for (let i = 0; i < this.pool.length; i++) ctx.lineTo(i * 5, h - this.pool[i] + 2);
        ctx.lineTo(w, h + 20); ctx.fill();
      }
    }
  }

  /* ============ tentacules ============
     pts : axe central de la base à la pointe. Dessin en contour effilé, ventouses
     sur une face — d'après les tentacules « Crochet » de Jovany. */
  function catmull(pts, k = 3) {
    const out = [];
    for (let i = 0; i < pts.length - 1; i++) {
      const p0 = pts[Math.max(0, i - 1)], p1 = pts[i], p2 = pts[i + 1], p3 = pts[Math.min(pts.length - 1, i + 2)];
      for (let j = 0; j < k; j++) {
        const t = j / k, t2 = t * t, t3 = t2 * t;
        out.push([
          .5 * (2 * p1[0] + (-p0[0] + p2[0]) * t + (2 * p0[0] - 5 * p1[0] + 4 * p2[0] - p3[0]) * t2 + (-p0[0] + 3 * p1[0] - 3 * p2[0] + p3[0]) * t3),
          .5 * (2 * p1[1] + (-p0[1] + p2[1]) * t + (2 * p0[1] - 5 * p1[1] + 4 * p2[1] - p3[1]) * t2 + (-p0[1] + 3 * p1[1] - 3 * p2[1] + p3[1]) * t3)
        ]);
      }
    }
    out.push(pts[pts.length - 1]);
    return out;
  }
  function drawTentacle(ctx, pts, o = {}) {
    const w0 = o.w0 || 18, side = o.side || 1, P = catmull(pts, 3), n = P.length;
    if (n < 2) return;
    const L = [], R = [], W = [];
    for (let i = 0; i < n; i++) {
      const a = P[Math.max(0, i - 1)], b = P[Math.min(n - 1, i + 1)];
      let dx = b[0] - a[0], dy = b[1] - a[1]; const l = Math.hypot(dx, dy) || 1; dx /= l; dy /= l;
      const s = i / (n - 1), w = (w0 * Math.pow(1 - s, .8) + (o.tip ?? 1.6)) / 2;
      W.push([dx, dy, w]);
      L.push([P[i][0] - dy * w, P[i][1] + dx * w]); R.push([P[i][0] + dy * w, P[i][1] - dx * w]);
    }
    ctx.beginPath(); ctx.moveTo(L[0][0], L[0][1]);
    for (let i = 1; i < n; i++) ctx.lineTo(L[i][0], L[i][1]);
    const t = P[n - 1], tw = W[n - 1];
    ctx.arc(t[0], t[1], tw[2], Math.atan2(-tw[0], tw[1]), Math.atan2(tw[0], -tw[1]), true);
    for (let i = n - 1; i >= 0; i--) ctx.lineTo(R[i][0], R[i][1]);
    ctx.closePath();
    ctx.fillStyle = o.fill || '#FC8CBE'; ctx.fill();
    if (o.stroke) { ctx.lineWidth = o.lw || 3; ctx.strokeStyle = o.stroke; ctx.lineJoin = 'round'; ctx.stroke(); }
    if (o.shade !== false) { // ombre douce côté ventouses
      ctx.save(); ctx.clip();
      ctx.lineWidth = w0 * .5; ctx.strokeStyle = o.shadeColor || 'rgba(236,19,109,.16)'; ctx.lineCap = 'round';
      ctx.beginPath();
      for (let i = 0; i < n; i++) { const [dx, dy, w] = W[i]; const x = P[i][0] + side * dy * w * .9, y = P[i][1] - side * dx * w * .9; i ? ctx.lineTo(x, y) : ctx.moveTo(x, y); }
      ctx.stroke(); ctx.restore();
    }
    ctx.fillStyle = o.sucker || '#FFF0F6';
    const step = o.step || 3;
    for (let i = 2; i < n - 3; i += step) {
      const [dx, dy, w] = W[i]; if (w < 2.6) break;
      const x = P[i][0] + side * dy * w * .42, y = P[i][1] - side * dx * w * .42;
      ctx.beginPath(); ctx.ellipse(x, y, w * .3, w * .24, Math.atan2(dy, dx), 0, 7); ctx.fill();
    }
  }
  /* axe par courbure : base, angle de départ, longueur, enroulement total (radians), ondulation */
  function curlLine(x, y, a0, len, turn, n = 24, wav = 0, ph = 0, k = 2.6) {
    const pts = [[x, y]], ds = len / n; let a = a0;
    for (let i = 1; i <= n; i++) {
      const s = i / n;
      a = a0 + turn * Math.pow(s, k) + wav * Math.sin(ph + s * 5.5) * s;
      x += Math.cos(a) * ds; y += Math.sin(a) * ds; pts.push([x, y]);
    }
    return pts;
  }
  function fabrik(pts, base, tgt, seg, it = 4) {
    const n = pts.length, tot = seg * (n - 1), d = Math.hypot(tgt[0] - base[0], tgt[1] - base[1]);
    if (d >= tot) { const ux = (tgt[0] - base[0]) / d, uy = (tgt[1] - base[1]) / d; for (let i = 0; i < n; i++) pts[i] = [base[0] + ux * seg * i, base[1] + uy * seg * i]; return; }
    for (let k = 0; k < it; k++) {
      pts[n - 1] = [tgt[0], tgt[1]];
      for (let i = n - 2; i >= 0; i--) { const dx = pts[i][0] - pts[i + 1][0], dy = pts[i][1] - pts[i + 1][1], l = Math.hypot(dx, dy) || 1; pts[i] = [pts[i + 1][0] + dx / l * seg, pts[i + 1][1] + dy / l * seg]; }
      pts[0] = [base[0], base[1]];
      for (let i = 1; i < n; i++) { const dx = pts[i][0] - pts[i - 1][0], dy = pts[i][1] - pts[i - 1][1], l = Math.hypot(dx, dy) || 1; pts[i] = [pts[i - 1][0] + dx / l * seg, pts[i - 1][1] + dy / l * seg]; }
    }
  }

  /* apparition douce des fiches */
  const rv = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); rv.unobserve(e.target); } }), { rootMargin: '0px 0px -8% 0px' });
  $$('.fiche').forEach(f => rv.observe(f));

  return { $, $$, root, RM, A, PAL, CHOCO, rnd, pick, clamp, lerp, ease, state, SPRING, OUT, anim, wait, tween, loop, fit, local, img, burst, burstEl, Goo, drawTentacle, curlLine, fabrik, catmull };
})();
