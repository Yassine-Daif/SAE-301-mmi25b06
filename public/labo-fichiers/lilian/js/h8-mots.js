/* Labo Huit mains · vol. 2 — « des mots qui se mangent » (08 à 12) */
{
const { $, $$, rnd, pick, clamp, lerp, ease, fit, loop, local, burst, RM, state, anim, SPRING, OUT, wait, tween } = H8;

/* ===================== 08 · LETTRES COOKIES =====================
   Une bouchée = un grand cercle + deux encoches de dents, posés au bord le plus proche du clic,
   cumulés dans un masque CSS (intersection). Trois bouchées et la lettre est finie. */
(() => {
  const p = $('#cookies'), eater = $('#eater'), cnt = $('#biteCount');
  const txt = p.textContent; p.textContent = '';
  let total = 0;
  const letters = [...txt].map(ch => {
    const s = document.createElement('span'); s.setAttribute('aria-hidden', 'true');
    if (/\s/.test(ch)) { s.className = 'ck sp'; s.textContent = ' '; p.appendChild(s); return null; }
    s.className = 'ck'; s.textContent = ch; p.appendChild(s);
    s.style.backgroundPosition = `${rnd(0, .4).toFixed(2)}em ${rnd(0, .4).toFixed(2)}em, ${rnd(0, .5).toFixed(2)}em ${rnd(0, .5).toFixed(2)}em, ${rnd(0, .6).toFixed(2)}em ${rnd(0, .6).toFixed(2)}em, 0 0`;
    return { s, bites: [], n: 0, busy: false };
  }).filter(Boolean);
  const paint = L => {
    const m = L.bites.map(b => `radial-gradient(circle at ${b.x}% ${b.y}%, transparent ${b.r}em, #000 calc(${b.r}em + 1px))`).join(',');
    L.s.style.webkitMaskImage = L.s.style.maskImage = m || '';
    L.s.style.webkitMaskComposite = 'source-in'; L.s.style.maskComposite = 'intersect';
  };
  async function bite(L, e) {
    if (L.busy || L.n >= 3) return;
    L.busy = true;
    const r = L.s.getBoundingClientRect();
    let u = (e.clientX - r.left) / r.width - .5, v = (e.clientY - r.top) / r.height - .5;
    if (Math.abs(u) + Math.abs(v) < .05) { u = rnd(-.5, .5); v = -.5; }
    const a = Math.atan2(v * r.height, u * r.width);
    const cx = 50 + Math.cos(a) * 54, cy = 52 + Math.sin(a) * 44, R = .4 + rnd(0, .07);
    const main = { x: cx, y: cy, r: 0 }, t1 = { x: 0, y: 0, r: 0 }, t2 = { x: 0, y: 0, r: 0 };
    L.bites.push(main, t1, t2);
    const back = a + Math.PI, emPx = parseFloat(getComputedStyle(L.s).fontSize);
    const place = (t, da, rr) => { const px = Math.cos(back + da) * R * .92 * emPx, py = Math.sin(back + da) * R * .92 * emPx; t.x = cx + px / r.width * 100; t.y = cy + py / r.height * 100; t.r = rr; };
    anim(L.s, [{ transform: 'none' }, { transform: `scale(.9,1.07) rotate(${rnd(-8, 8)}deg)` }, { transform: 'none' }], { duration: 380, easing: SPRING });
    burst(e.clientX, e.clientY, 12, { shape: 'crumb', colors: ['#E2A45C', '#C98A43', '#F4CD8C', '#3B1A0D'], power: .8, spread: .45, dir: a });
    await tween(150, p => { const k = ease.out(p); main.r = R * k; place(t1, -.58, .12 * k); place(t2, .58, .12 * k); paint(L); });
    L.n++; total++;
    cnt.textContent = total + (total > 1 ? ' bouchées' : ' bouchée');
    anim(eater, [{ transform: 'none' }, { transform: 'translateY(-16px) scale(.94,1.08) rotate(-4deg)' }, { transform: 'scale(1.06,.92)' }, { transform: 'none' }], { duration: 460, easing: 'ease-out' });
    if (L.n >= 3) {
      await wait(120);
      const gone = anim(L.s, [{ transform: 'none', opacity: 1 }, { transform: 'scale(.2) rotate(30deg)', opacity: 0 }], { duration: 260, easing: 'ease-in', fill: 'forwards' });
      burst(r.left + r.width / 2, r.top + r.height / 2, 18, { shape: 'crumb', colors: ['#E2A45C', '#C98A43', '#F4CD8C', '#3B1A0D'], power: 1, spread: 1 });
      await wait(3500);
      L.bites = []; L.n = 0; paint(L); gone.cancel();
      anim(L.s, [{ transform: 'scale(0) translateY(20px)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 800, easing: SPRING });
    }
    L.busy = false;
  }
  letters.forEach(L => L.s.addEventListener('pointerdown', e => bite(L, e)));
})();

/* ===================== 09 · ENSEIGNE NÉON ===================== */
(() => {
  const el = $('#neon'), btn = $('#power'), sign = $('.sign:not(.mirror)', el), mir = $('.mirror', el);
  $$('.words b', sign).forEach(b => { b.innerHTML = [...b.textContent].map(c => `<span class="l">${c}</span>`).join(''); });
  mir.innerHTML = sign.innerHTML; $('img', mir).alt = '';
  const L = $$('.l', sign), LM = $$('.l', mir), IM = [$('img', sign), $('img', mir)];
  const B = 2; // le « v » de Ouvert fait des siennes
  let on = false, timers = [], touched = false;
  const later = (ms, f) => timers.push(setTimeout(f, ms * state.K));
  const set = (i, v) => { L[i].classList.toggle('lit', v); LM[i].classList.toggle('lit', v); };
  const setImg = v => IM.forEach(m => m.classList.toggle('off', !v));
  function sparks() {
    const er = el.getBoundingClientRect(), lr = L[B].getBoundingClientRect();
    for (let k = 0; k < 7; k++) {
      const s = document.createElement('i'); s.className = 'spark'; el.appendChild(s);
      const x = lr.left - er.left + lr.width * rnd(.2, .8), y = lr.top - er.top + lr.height * rnd(.2, .7), dx = rnd(-40, 40), dy = rnd(30, 90);
      anim(s, [{ transform: `translate(${x}px,${y}px)`, opacity: 1 }, { transform: `translate(${x + dx * .6}px,${y - 14}px)`, opacity: 1, offset: .3 }, { transform: `translate(${x + dx}px,${y + dy}px)`, opacity: 0 }], { duration: rnd(420, 700), easing: 'cubic-bezier(.2,.6,.6,1)' }).finished.then(() => s.remove());
    }
  }
  function stutter() {
    if (!on) return;
    later(rnd(1600, 4200), () => {
      if (!on) return;
      let tt = 0;
      for (let k = 0, n = 2 + Math.floor(rnd(0, 4)); k < n; k++) { later(tt, () => set(B, false)); tt += rnd(40, 130); later(tt, () => set(B, true)); tt += rnd(30, 110); }
      if (!RM.matches) sparks();
      later(tt, stutter);
    });
  }
  function power(v) {
    on = v; timers.forEach(clearTimeout); timers = [];
    btn.setAttribute('aria-pressed', v);
    if (v) {
      el.classList.add('on');
      L.forEach((_, i) => {
        let tt = rnd(0, 220);
        if (!RM.matches) for (let k = 0, n = 1 + Math.floor(rnd(0, 4)); k < n; k++) { later(tt, () => set(i, true)); tt += rnd(25, 90); later(tt, () => set(i, false)); tt += rnd(40, 170); }
        later(tt, () => set(i, true));
      });
      let ti = 60; for (let k = 0; k < 3; k++) { later(ti, () => setImg(true)); ti += rnd(40, 90); later(ti, () => setImg(false)); ti += rnd(60, 140); }
      later(ti, () => setImg(true));
      later(900, stutter);
    } else {
      L.forEach((_, i) => set(i, false)); setImg(false);
      el.classList.remove('on');
    }
  }
  setImg(false);
  btn.addEventListener('click', () => { touched = true; power(!on); });
  new IntersectionObserver((es, o) => es.forEach(e => { if (e.isIntersecting && !touched) { o.disconnect(); setTimeout(() => !touched && power(true), 700); } }), { threshold: .6 }).observe(el);
})();

/* ===================== 10 · TEXTE EN VERMICELLES ===================== */
(() => {
  const el = $('#sprt'), cv = $('canvas', el), label = $('#sprWord');
  const WORDS = ['MIAM', 'DONUT', 'GOÛTER', '8 MAINS'];
  const COLS = ['#F35496', '#FC8CBE', '#C592E8', '#F7D564', '#7FAF6B', '#25BBDF', '#FFF6EC'];
  const N = 900;
  const P = Array.from({ length: N }, (_, i) => ({ x: rnd(0, 600), y: rnd(-200, 0), vx: 0, vy: 0, tx: 0, ty: 0, a: rnd(0, 3.14), ra: rnd(0, 3.14), on: false, ci: i % COLS.length }));
  P.sort((a, b) => a.ci - b.ci);
  let W = 1, H = 1, wi = 0, mx = -999, my = -999, ready = false;
  function targets(word) {
    W = el.clientWidth; H = el.clientHeight;
    const oc = document.createElement('canvas'); oc.width = W; oc.height = H; const c = oc.getContext('2d');
    c.font = '700 200px Fredoka'; const m = c.measureText(word).width;
    const fs = Math.min(H * .62, 200 * (W * .86) / m);
    c.font = `700 ${fs}px Fredoka`; c.textAlign = 'center'; c.textBaseline = 'middle'; c.fillText(word, W / 2, H / 2 + fs * .05);
    const d = c.getImageData(0, 0, W, H).data;
    let pts = [];
    for (let step = 3; step < 14; step++) {
      pts = [];
      for (let y = 0; y < H; y += step) for (let x = (y / step % 2) * step / 2; x < W; x += step) if (d[(Math.floor(y) * W + Math.floor(x)) * 4 + 3] > 128) pts.push([x, y]);
      if (pts.length <= N) break;
    }
    for (let i = pts.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [pts[i], pts[j]] = [pts[j], pts[i]]; }
    return pts;
  }
  function setWord(i) {
    const pts = targets(WORDS[i]); label.textContent = WORDS[i];
    const idx = P.map((_, k) => k); for (let k = idx.length - 1; k > 0; k--) { const j = Math.floor(Math.random() * (k + 1)); [idx[k], idx[j]] = [idx[j], idx[k]]; }
    idx.forEach((pi, k) => { const p = P[pi]; if (k < pts.length) { p.tx = pts[k][0]; p.ty = pts[k][1]; p.on = true; } else { p.on = false; p.tx = rnd(0, W); p.ty = H + rnd(30, 120); } });
    ready = true;
  }
  document.fonts.ready.then(() => { setWord(0); new ResizeObserver(() => setWord(wi)).observe(el); });
  el.addEventListener('pointermove', e => { const q = local(e, el); mx = q.x; my = q.y; });
  el.addEventListener('pointerleave', () => { mx = my = -999; });
  el.addEventListener('click', e => {
    const q = local(e, el);
    P.forEach(p => { const a = Math.atan2(p.y - q.y, p.x - q.x), s = rnd(350, 1000); p.vx += Math.cos(a) * s; p.vy += Math.sin(a) * s - 200; });
    wi = (wi + 1) % WORDS.length; setTimeout(() => setWord(wi), 280 * state.K);
  });
  loop(el, dt => {
    if (!ready) return;
    const h = Math.min(dt, 1 / 30);
    for (const p of P) {
      let ax = (p.tx - p.x) * 70 - p.vx * 10, ay = (p.ty - p.y) * 70 - p.vy * 10;
      if (!p.on) ay += 600;
      const dx = p.x - mx, dy = p.y - my, d2 = dx * dx + dy * dy;
      if (d2 < 4900) { const d = Math.sqrt(d2) || 1, f = (1 - d / 70) * 9000; ax += dx / d * f; ay += dy / d * f; }
      p.vx += ax * h; p.vy += ay * h; p.x += p.vx * h; p.y += p.vy * h;
      const sp = Math.hypot(p.vx, p.vy);
      const ta = sp > 60 ? Math.atan2(p.vy, p.vx) : p.ra;
      let da = ((ta - p.a) % Math.PI + Math.PI * 1.5) % Math.PI - Math.PI / 2;
      p.a += da * Math.min(1, h * (sp > 60 ? 12 : 3));
    }
    const { ctx } = fit(cv, W, H); ctx.clearRect(0, 0, W, H);
    ctx.lineCap = 'round'; ctx.lineWidth = 3.4;
    let ci = -1;
    for (const p of P) {
      if (p.ci !== ci) { if (ci >= 0) ctx.stroke(); ci = p.ci; ctx.strokeStyle = COLS[ci]; ctx.beginPath(); }
      const c = Math.cos(p.a) * 3.6, s = Math.sin(p.a) * 3.6;
      ctx.moveTo(p.x - c, p.y - s); ctx.lineTo(p.x + c, p.y + s);
    }
    ctx.stroke();
  });
})();

/* ===================== 11 · LETTRES EN PÂTE ===================== */
(() => {
  const p = $('#dough'); const txt = p.textContent; p.textContent = '';
  const S = [...txt].map(ch => { const s = document.createElement('span'); s.className = 'dl'; s.textContent = ch; s.setAttribute('aria-hidden', 'true'); p.appendChild(s); return { el: s, x: 0, y: 0, vx: 0, vy: 0, w: 40, rest: true }; });
  let drag = null;
  const measure = () => S.forEach(L => { L.w = L.el.offsetWidth || 40; });
  document.fonts.ready.then(measure); new ResizeObserver(measure).observe(p);
  S.forEach((L, i) => {
    L.el.addEventListener('pointerdown', e => { e.preventDefault(); drag = { i, sx: e.clientX - L.x, sy: e.clientY - L.y }; L.el.setPointerCapture(e.pointerId); L.el.classList.add('grab'); });
    L.el.addEventListener('pointermove', e => {
      if (!drag || drag.i !== i) return;
      const dx = e.clientX - drag.sx, dy = e.clientY - drag.sy, d = Math.hypot(dx, dy) || 1, lim = 170, f = lim * Math.tanh(d / lim) / d;
      L.x = dx * f; L.y = dy * f; L.vx = L.vy = 0;
    });
    const up = () => { if (drag && drag.i === i) { drag = null; L.el.classList.remove('grab'); } };
    L.el.addEventListener('pointerup', up); L.el.addEventListener('pointercancel', up);
  });
  loop(p, dt => {
    const h = Math.min(dt, 1 / 30);
    S.forEach((L, i) => {
      if (!(drag && drag.i === i)) {
        let tx = 0, ty = 0;
        if (drag) { const k = [0, .34, .13][Math.abs(i - drag.i)] || 0; tx = S[drag.i].x * k; ty = S[drag.i].y * k; }
        const ax = (tx - L.x) * 260 - L.vx * 8, ay = (ty - L.y) * 260 - L.vy * 8;
        L.vx += ax * h; L.vy += ay * h; L.x += L.vx * h; L.y += L.vy * h;
      }
      const len = Math.hypot(L.x, L.y);
      if (len < .05 && Math.abs(L.vx) + Math.abs(L.vy) < .05) { if (!L.rest) { L.el.style.transform = ''; L.el.style.fontWeight = ''; L.rest = true; } return; }
      L.rest = false;
      const s = 1 + len / (L.w * 1.15), th = Math.atan2(L.y, L.x);
      L.el.style.transform = `translate(${L.x * .42}px,${L.y * .42}px) rotate(${th}rad) scale(${s},${1 / Math.pow(s, .33)}) rotate(${-th}rad)`;
      L.el.style.fontWeight = Math.round(700 - Math.min(320, len * 2.6));
    });
  });
})();

/* ===================== 12 · TEXTE SUR NAPPAGE ===================== */
(() => {
  const el = $('#ribt'), svg = $('svg', el), A = $('#ribA'), B = $('#ribB'), tA = $('#tpA'), tB = $('#tpB'), dr = $('#ribDrips');
  const UA = 'DONUTS ✦ POULPE ✦ CHOCOLAT ✦ VERMICELLES ✦ ', UB = 'la chocolaterie · huit mains · ';
  tA.textContent = UA.repeat(5); tB.textContent = UB.repeat(5);
  let uA = 520, uB = 380, t = 0, amp = 1, ampT = 1, sp = 1;
  const measure = () => {
    const m = (cls, s) => { const x = document.createElementNS('http://www.w3.org/2000/svg', 'text'); x.setAttribute('class', cls); x.textContent = s; svg.appendChild(x); const l = x.getComputedTextLength(); x.remove(); return l; };
    uA = m('tA', UA) || uA; uB = m('tB', UB) || uB;
  };
  document.fonts.ready.then(measure);
  const wave = (x, cy, a, k, ph) => cy + a * Math.sin(x * k + ph) + a * .32 * Math.sin(x * k * 2.3 - ph * 1.4);
  const pathD = (cy, a, k, ph) => { let d = ''; for (let x = -80; x <= 680; x += 10) d += (x === -80 ? 'M' : 'L') + x + ' ' + wave(x, cy, a, k, ph).toFixed(1); return d; };
  const DX = [70, 150, 215, 300, 390, 455, 540];
  const dp = document.createElementNS('http://www.w3.org/2000/svg', 'path'); dr.appendChild(dp);
  el.addEventListener('pointerenter', () => { ampT = 1.9; }); el.addEventListener('pointerleave', () => { ampT = 1; });
  el.addEventListener('pointermove', e => { const q = local(e, el); sp = 1 + Math.abs(q.x / q.w - .5) * 1.6; });
  loop(el, dt => {
    if (RM.matches) dt *= .15;
    amp += (ampT - amp) * Math.min(1, dt * 3); t += dt * lerp(1, sp, amp - 1);
    const pa = [110, 24 * amp, .012, t * 1.6], pb = [196, 26 * amp, .0095, -t * 1.25 + 1];
    A.setAttribute('d', pathD(...pa)); B.setAttribute('d', pathD(...pb));
    tA.setAttribute('startOffset', -((t * 48) % uA));
    tB.setAttribute('startOffset', -(uB - (t * 38) % uB));
    let d = '';
    DX.forEach((x, i) => {
      const y = wave(x, ...pb) + 24, L = 14 + 10 * (i % 3) + 6 * Math.sin(t * 1.4 + i * 1.7) * amp, w = 11 + (i % 2) * 4;
      const r = w / 2, b = r * 1.25;
      d += `M${x - r - 7} ${y - 8}Q${x - r} ${y - 6} ${x - r} ${y + 6}V${y + L}a${b} ${b} 0 1 0 ${w} 0V${y + 6}Q${x + r} ${y - 6} ${x + r + 7} ${y - 8}Z`;
    });
    dp.setAttribute('d', d);
  });
})();
}
