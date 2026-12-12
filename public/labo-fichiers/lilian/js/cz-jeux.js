/* Labo Huit mains · vol. 3 Chou'zy — 12 à 19 : ça coule, et la toque joue */
{
const { $, $$, rnd, pick, clamp, lerp, ease, fit, loop, local, burst, burstEl, RM, state, anim, SPRING, OUT, wait, tween, img, curlLine, fabrik, catmull, Goo } = H8;
const { COL, CRUMBS, pat, ready, mood, blinker } = CZ;
const NS = 'http://www.w3.org/2000/svg';

/* tentacule façon logo : épais aplat doré décalé + trait chocolat */
function logoTentacle(ctx, pts, s = 1) {
  const P = catmull(pts, 3);
  ctx.lineCap = 'round'; ctx.lineJoin = 'round';
  ctx.save(); ctx.translate(4 * s, 5 * s);
  ctx.strokeStyle = COL.doree; ctx.lineWidth = 22 * s; ctx.beginPath(); P.forEach((p, i) => i ? ctx.lineTo(p[0], p[1]) : ctx.moveTo(p[0], p[1])); ctx.stroke();
  ctx.restore();
  ctx.strokeStyle = COL.noir; ctx.lineWidth = 6 * s; ctx.beginPath(); P.forEach((p, i) => i ? ctx.lineTo(p[0], p[1]) : ctx.moveTo(p[0], p[1])); ctx.stroke();
}

/* ===================== 12 · EXPLOSION DE CHOU ===================== */
(() => {
  const el = $('#boom'), bomb = $('#bomb');
  const goo = new Goo(el, { drainAfter: 2.4, drain: .3, poolColor: COL.noir });
  bomb.addEventListener('click', async () => {
    if (bomb.disabled) return;
    bomb.disabled = true;
    await anim(bomb, [{ transform: 'scale(1)' }, { transform: 'scale(1.08,.94) rotate(-3deg)', offset: .2 }, { transform: 'scale(.95,1.07) rotate(4deg)', offset: .4 }, { transform: 'scale(1.16,.9) rotate(-7deg)', offset: .6 }, { transform: 'scale(.9,1.14) rotate(8deg)', offset: .8 }, { transform: 'scale(1.32)' }], { duration: 720, easing: 'ease-in' }).finished;
    const hr = el.getBoundingClientRect(), r = bomb.getBoundingClientRect(), cx = r.left - hr.left + r.width / 2, cy = r.top - hr.top + r.height / 2;
    const gone = anim(bomb, [{ transform: 'scale(1.32)', opacity: 1 }, { transform: 'scale(0)', opacity: 0 }], { duration: 120, fill: 'forwards' });
    const cols = [COL.noir, COL.lait, COL.lait, '#6B3A22', COL.moka];
    for (let i = 0; i < 72; i++) { const a = rnd(0, Math.PI * 2), sp = rnd(320, 1150) * (Math.random() < .3 ? .55 : 1), rr = Math.random() < .25 ? rnd(12, 20) : rnd(4, 11); goo.emit(cx + Math.cos(a) * 14, cy + Math.sin(a) * 10, Math.cos(a) * sp, Math.sin(a) * sp - 260, rr, pick(cols)); }
    burst(r.left + r.width / 2, r.top + r.height / 2, 40, { shape: 'crumb', colors: CRUMBS, power: 1.7, spread: 1 });
    const ring = document.createElement('span'); ring.className = 'ringfx'; el.appendChild(ring);
    anim(ring, [{ transform: 'scale(1)', opacity: 1 }, { transform: 'scale(22)', opacity: 0, borderWidth: '1px' }], { duration: 520, easing: OUT }).finished.then(() => ring.remove());
    anim(el, [{ transform: 'none' }, { transform: 'translate(-7px,4px) rotate(-.6deg)' }, { transform: 'translate(6px,-5px) rotate(.5deg)' }, { transform: 'translate(-4px,2px)' }, { transform: 'none' }], { duration: 380 });
    await wait(2900);
    gone.cancel();
    await anim(bomb, [{ transform: 'scale(0) rotate(-120deg)' }, { transform: 'scale(1) rotate(0)' }], { duration: 900, easing: SPRING }).finished;
    bomb.disabled = false;
  });
})();

/* ===================== 13 · VERRINE DES PLACES ===================== */
(() => {
  const box = $('#vglass'), cv = $('canvas', box), out = $('#vOut');
  const CW = 180, CH = 250, TOP = 22, BOT = 236, TL = 22, TR = 158, BL = 36, BR = 144, MAX = 8;
  const KIND = [['Biscuit', COL.doree], ['Crème', COL.blanc], ['Coulis', COL.fram], ['Crème', COL.blanc], ['Biscuit', COL.doree], ['Crème', COL.blanc], ['Coulis', COL.fram], ['Chantilly', COL.blanc]];
  const N = 30, h = new Array(N).fill(0), v = new Array(N).fill(0);
  let n = 0, lv = [], t = 0, jx = 0, jv = 0, drag = null, pjx = 0, pv = 0, pour = null, berry = 0, acc = 0;
  const LH = (BOT - TOP - 26) / MAX;
  const xAt = (y, side) => side < 0 ? lerp(BL, TL, (BOT - y) / (BOT - TOP)) : lerp(BR, TR, (BOT - y) / (BOT - TOP));
  function glass(c, inset = 0) {
    c.beginPath(); c.moveTo(TL + inset, TOP); c.lineTo(BL + inset, BOT - 18); c.quadraticCurveTo(BL + inset + 2, BOT - inset, BL + 20, BOT - inset);
    c.lineTo(BR - 20, BOT - inset); c.quadraticCurveTo(BR - inset - 2, BOT - inset, BR - inset, BOT - 18); c.lineTo(TR - inset, TOP); c.closePath();
  }
  const msg = () => n >= MAX ? 'Complet ! On garde une cuillère ?' : n === 0 ? 'Personne pour l’instant' : `Encore ${MAX - n} place${MAX - n > 1 ? 's' : ''}`;
  const show = () => { out.innerHTML = `<b>${n}</b>/${MAX} places<small>${msg()}</small>`; anim($('b', out), [{ transform: 'scale(1.4)' }, { transform: 'none' }], { duration: 420, easing: SPRING }); };
  show();
  const slosh = k => { for (let i = 0; i < N; i++) v[i] += Math.sin(i / (N - 1) * Math.PI * 2 + rnd(-.3, .3)) * k; };
  $('#vAdd').addEventListener('click', () => {
    if (n >= MAX) { slosh(2.5); anim(box, [{ transform: 'none' }, { transform: 'rotate(-4deg)' }, { transform: 'rotate(3deg)' }, { transform: 'none' }], { duration: 360 }); return; }
    lv.push({ k: KIND[n], y: 0, vy: 0 }); n++; pour = { c: KIND[n - 1][1], t: 0 }; slosh(1.6); show();
    if (n === MAX) { berry = .001; const r = box.getBoundingClientRect(); setTimeout(() => burst(r.left + r.width / 2, r.top + 20, 22, { shape: 'crumb', colors: [COL.fram, COL.rose, COL.blanc], power: .9 }), 500 * state.K); }
  });
  $('#vSub').addEventListener('click', () => { if (!n) return; n--; lv.pop(); berry = 0; slosh(1.2); show(); });
  box.addEventListener('pointerdown', e => { drag = { x0: e.clientX - jx }; box.setPointerCapture(e.pointerId); });
  box.addEventListener('pointermove', e => { if (drag) jx = clamp(e.clientX - drag.x0, -60, 60); });
  const up = () => { drag = null; }; box.addEventListener('pointerup', up); box.addEventListener('pointercancel', up);
  loop(box, dt => {
    t += dt; acc += dt;
    if (!drag) { jv += (-jx * 160 - jv * 13) * dt; jx += jv * dt; }
    const vel = (jx - pjx) / Math.max(dt, 1e-3), a = vel - pv; pjx = jx; pv = vel;
    for (let i = 0; i < N; i++) v[i] += -a * .0014 * (i - (N - 1) / 2) / N * 2;
    while (acc > 1 / 60) { acc -= 1 / 60; for (let i = 0; i < N; i++) { v[i] += -.03 * h[i] - .05 * v[i]; h[i] += v[i]; } for (let p = 0; p < 3; p++) for (let i = 1; i < N - 1; i++) v[i] += .2 * (h[i - 1] + h[i + 1] - 2 * h[i]); }
    box.style.transform = `translateX(${jx.toFixed(1)}px) rotate(${(jx * .1 + clamp(jv * .008, -5, 5)).toFixed(2)}deg)`;
    lv.forEach(L => { L.vy += ((1 - L.y) * 90 - L.vy * 12) * dt; L.y += L.vy * dt; });
    const { ctx: c } = fit(cv, CW, CH); c.clearRect(0, 0, CW, CH);
    glass(c); c.fillStyle = 'rgba(255,251,240,.6)'; c.fill();
    c.save(); glass(c, 3); c.clip();
    let cum = 0; const bound = (i, x, top) => { const j = clamp(Math.round((x - TL) / (TR - TL) * (N - 1)), 0, N - 1); return BOT - 3 - cum + (top ? h[j] * .9 : h[j] * .35 + 2 * Math.sin(x * .09 + i * 2.1)); };
    for (let i = 0; i < lv.length; i++) {
      const L = lv[i], isTop = i === lv.length - 1, y0 = cum;
      c.fillStyle = L.k[1]; c.beginPath();
      for (let x = 0; x <= CW; x += 6) { const y = bound(i, x, false); x ? c.lineTo(x, y) : c.moveTo(x, y); }
      cum = y0 + LH * L.y;
      for (let x = CW; x >= 0; x -= 6) c.lineTo(x, bound(i + 1, x, isTop));
      c.closePath(); c.fill();
      if (L.k[0] === 'Biscuit') { c.fillStyle = 'rgba(67,38,23,.28)'; for (let k = 0; k < 9; k++) { const x = 40 + (k * 37) % 100, y = BOT - 3 - y0 - LH * L.y * ((k * .37) % 1) - 2; c.beginPath(); c.arc(x, y, 1.8, 0, 7); c.fill(); } }
      c.strokeStyle = 'rgba(67,38,23,.35)'; c.lineWidth = 2; c.beginPath(); for (let x = 0; x <= CW; x += 6) { const y = bound(i + 1, x, isTop); x ? c.lineTo(x, y) : c.moveTo(x, y); } c.stroke();
    }
    if (pour) {
      pour.t += dt; const sy = BOT - 3 - cum, w = 12 * Math.sin(Math.min(1, pour.t / .45) * Math.PI);
      if (pour.t > .45) pour = null; else { c.fillStyle = pour.c; c.beginPath(); c.roundRect(CW / 2 - w / 2, -10, w, sy + 14, w / 2); c.fill(); }
    }
    c.restore();
    // framboise du dessus quand c'est complet
    if (berry > 0) {
      berry = Math.min(1, berry + dt * 1.6);
      const y = lerp(-30, BOT - 3 - cum - 10, ease.back(berry)) + h[N >> 1];
      c.fillStyle = COL.fram; c.strokeStyle = COL.noir; c.lineWidth = 3; c.beginPath(); c.arc(CW / 2, y, 13, 0, 7); c.fill(); c.stroke();
      c.fillStyle = COL.rose; [[-4, -4], [4, -1], [0, 5]].forEach(([dx, dy]) => { c.beginPath(); c.arc(CW / 2 + dx, y + dy, 2.6, 0, 7); c.fill(); });
    }
    glass(c); c.lineWidth = 3.5; c.strokeStyle = COL.noir; c.lineJoin = 'round'; c.stroke();
    c.strokeStyle = 'rgba(255,255,255,.85)'; c.lineCap = 'round'; c.lineWidth = 6; c.beginPath(); c.moveTo(TL + 14, TOP + 26); c.lineTo(BL + 10, BOT - 50); c.stroke();
    c.lineWidth = 3.5; c.beginPath(); c.moveTo(TR - 14, TOP + 30); c.lineTo(TR - 17, TOP + 58); c.stroke();
    c.fillStyle = COL.noir; c.beginPath(); c.ellipse(CW / 2, TOP, (TR - TL) / 2, 6, 0, 0, 7); c.lineWidth = 3; c.stroke();
  });
})();

/* ===================== 14 · RUBAN DE NAPPAGE ===================== */
(() => {
  const el = $('#ribt'), svg = $('svg', el), A = $('#ribA'), B = $('#ribB'), tA = $('#tpA'), tB = $('#tpB'), dr = $('#ribDrips');
  const UA = 'MOINS SUCRÉ ✦ AUSSI BON ✦ ', UB = 'bake it healthy & easy · chou’zy · ';
  tA.textContent = UA.repeat(5); tB.textContent = UB.repeat(5);
  const outl = (p, w) => { const o = document.createElementNS(NS, 'path'); o.setAttribute('fill', 'none'); o.setAttribute('stroke', COL.noir); o.setAttribute('stroke-width', w); o.setAttribute('stroke-linecap', 'round'); p.before(o); return o; };
  const Ao = outl(A, 70), Bo = outl(B, 66);
  dr.setAttribute('stroke', COL.noir); dr.setAttribute('stroke-width', 3.5);
  let uA = 520, uB = 380, t = 0, amp = 1, ampT = 1, sp = 1;
  const measure = () => { const m = (cls, s) => { const x = document.createElementNS(NS, 'text'); x.setAttribute('class', cls); x.textContent = s; svg.appendChild(x); const l = x.getComputedTextLength(); x.remove(); return l; }; uA = m('tA', UA) || uA; uB = m('tB', UB) || uB; };
  document.fonts.ready.then(measure);
  const wave = (x, cy, a, k, ph) => cy + a * Math.sin(x * k + ph) + a * .32 * Math.sin(x * k * 2.3 - ph * 1.4);
  const pathD = (cy, a, k, ph) => { let d = ''; for (let x = -80; x <= 680; x += 10) d += (x === -80 ? 'M' : 'L') + x + ' ' + wave(x, cy, a, k, ph).toFixed(1); return d; };
  const DX = [70, 150, 215, 300, 390, 455, 540];
  const dp = document.createElementNS(NS, 'path'); dr.appendChild(dp);
  el.addEventListener('pointerenter', () => { ampT = 1.9; }); el.addEventListener('pointerleave', () => { ampT = 1; });
  el.addEventListener('pointermove', e => { const q = local(e, el); sp = 1 + Math.abs(q.x / q.w - .5) * 1.6; });
  loop(el, dt => {
    if (RM.matches) dt *= .15;
    amp += (ampT - amp) * Math.min(1, dt * 3); t += dt * lerp(1, sp, amp - 1);
    const pa = [105, 24 * amp, .012, t * 1.6], pb = [196, 26 * amp, .0095, -t * 1.25 + 1];
    const da = pathD(...pa), db = pathD(...pb);
    A.setAttribute('d', da); Ao.setAttribute('d', da); B.setAttribute('d', db); Bo.setAttribute('d', db);
    tA.setAttribute('startOffset', -((t * 48) % uA)); tB.setAttribute('startOffset', -(uB - (t * 38) % uB));
    let d = '';
    DX.forEach((x, i) => {
      const y = wave(x, ...pb) + 27, L = 14 + 10 * (i % 3) + 6 * Math.sin(t * 1.4 + i * 1.7) * amp, w = 12 + (i % 2) * 4, r = w / 2, b = r * 1.2;
      d += `M${x - r - 8} ${y - 6}Q${x - r} ${y - 4} ${x - r} ${y + 6}V${y + L}a${b} ${b} 0 1 0 ${w} 0V${y + 6}Q${x + r} ${y - 4} ${x + r + 8} ${y - 6}`;
    });
    dp.setAttribute('d', d);
  });
})();

/* ===================== 15 · LA TOQUE AUX SIX BRAS ===================== */
(() => {
  const el = $('#octo'), cv = $('canvas', el), head = $('#octoHead'), bub = $('#octoBub');
  const BX = [138, 158, 180, 212, 234, 254], BY = [207, 219, 223, 223, 219, 207], SEG = 16, ORDER = [0, 5, 1, 4, 2, 3];
  let W = 1, H = 1, hw = 260, s = .69, hx = 0, hy = 0, htx = null, t = 0, px = 0, py = 0, pin = false, chomp = 0;
  const T = BX.map((_, i) => ({ i, P: [], mode: 'idle', snack: null, ph: rnd(0, 6), curl: (i < 3 ? 1 : -1) * rnd(3, 4.2) }));
  const SN = ['macaron-citron', 'eclair', 'cupcake', 'chou', 'madeleine'], SPOTS = [[.1, .86], [.3, .93], [.5, .95], [.7, .93], [.9, .86]];
  const snacks = SN.map((f, k) => {
    const b = document.createElement('button'); b.className = 'snack'; b.setAttribute('aria-label', 'Donner cette pâtisserie à la toque');
    b.innerHTML = `<img src="${pat(f)}" alt="">`; el.appendChild(b);
    const sn = { el: b, k, x: 0, y: 0, a: 0, state: 'rest', sw: 76 };
    b.addEventListener('click', e => { e.stopPropagation(); give(sn); });
    return sn;
  });
  ready.then(() => $$('*', head).forEach(n => n.style.animation = 'none'));
  const anchor = (i, bob) => [hx + (BX[i] - 196) * s, hy + BY[i] * s - 6 + bob];
  const reach = () => Math.min(H * .44, 200, W * .36);
  const mouth = bob => [hx, hy + 172 * s + bob];
  function resize() {
    W = el.clientWidth; H = el.clientHeight; hw = Math.min(260, W * .5); s = hw / 377; head.style.width = hw + 'px';
    if (!hx) { hx = W / 2; hy = H * .04; }
    snacks.forEach(sn => { sn.sw = sn.el.offsetWidth || 76; if (sn.state === 'rest') { sn.x = SPOTS[sn.k][0] * W; sn.y = SPOTS[sn.k][1] * H - sn.sw * .4; } });
  }
  new ResizeObserver(resize).observe(el); resize();
  el.addEventListener('pointermove', e => { const q = local(e, el); px = q.x; py = q.y; pin = true; });
  el.addEventListener('pointerleave', () => { pin = false; });
  function give(sn) {
    if (sn.state !== 'rest') return;
    let best = null, bd = 1e9;
    for (const tt of T) if (tt.mode === 'idle' || tt.mode === 'touch') { const a = anchor(tt.i, 0), d = Math.hypot(a[0] - sn.x, a[1] - sn.y); if (d < bd) { bd = d; best = tt; } }
    if (!best) return;
    best.mode = 'fetch'; best.snack = sn; best.t0 = t; sn.state = 'wanted'; htx = clamp(sn.x, W * .25, W * .75);
    mood(head, 'curieux');
  }
  function eat(tt) {
    const sn = tt.snack; sn.state = 'gone'; tt.mode = 'idle'; tt.snack = null; htx = null;
    const r = el.getBoundingClientRect();
    burst(r.left + sn.x, r.top + sn.y, 22, { shape: 'crumb', colors: CRUMBS, power: 1 });
    anim(sn.el, [{ opacity: 1 }, { opacity: 0 }], { duration: 120, fill: 'forwards' });
    chomp = 1; mood(head, 'gourmand');
    bub.textContent = pick(['Miam !', 'Trop bon !', 'Encore !', 'Slurp !']);
    const bx = hx + hw * .36, by = hy;
    anim(bub, [{ transform: `translate(${bx}px,${by + 10}px) scale(0) rotate(-12deg)`, opacity: 1 }, { transform: `translate(${bx}px,${by}px) scale(1) rotate(-6deg)`, opacity: 1, offset: .25 }, { transform: `translate(${bx}px,${by - 6}px) scale(1) rotate(-6deg)`, opacity: 1, offset: .8 }, { transform: `translate(${bx}px,${by - 16}px) scale(.8)`, opacity: 0 }], { duration: 1300, easing: 'ease-out' });
    setTimeout(() => mood(head, 'ravi'), 1300 * state.K);
    setTimeout(() => {
      sn.x = SPOTS[sn.k][0] * W + rnd(-16, 16); sn.y = SPOTS[sn.k][1] * H - sn.sw * .4; sn.a = 0; sn.state = 'rest';
      sn.el.getAnimations().forEach(a => a.cancel());
      anim(sn.el, [{ opacity: 0, transform: `translate(${sn.x - sn.sw / 2}px,${sn.y - sn.sw / 2}px) scale(0)` }, { opacity: 1, transform: `translate(${sn.x - sn.sw / 2}px,${sn.y - sn.sw / 2}px) scale(1)` }], { duration: 650, easing: SPRING });
    }, 2400 * state.K);
  }
  loop(el, dt => {
    t += dt; chomp = Math.max(0, chomp - dt * 2.2);
    const tx = htx ?? (pin ? W / 2 + (px - W / 2) * .25 : W / 2), ty = H * .04 + (pin ? (py - H / 2) * .04 : 0);
    hx += (tx - hx) * Math.min(1, dt * 2.2); hy += (ty - hy) * Math.min(1, dt * 2);
    const bob = RM.matches ? 0 : Math.sin(t * 1.7) * 6, L = reach(), seg = L / SEG;
    const free = T.filter(tt => tt.mode === 'idle' || tt.mode === 'touch');
    free.forEach(tt => tt.mode = 'idle');
    if (pin) free.map(tt => { const a = anchor(tt.i, bob); return [Math.hypot(a[0] - px, a[1] - py), tt]; }).filter(([d]) => d > L * .35 && d < L * 1.02).sort((a, b) => a[0] - b[0]).slice(0, 2).forEach(([, tt]) => tt.mode = 'touch');
    for (const tt of T) {
      const [ax, ay] = anchor(tt.i, bob);
      const a0 = lerp(Math.PI * .8, Math.PI * .2, tt.i / 5) + (pin ? clamp((px - hx) / W, -.5, .5) * .5 : 0);
      const idle = curlLine(ax, ay, a0, L, tt.curl * (.85 + .25 * Math.sin(t * .9 + tt.ph)), SEG, RM.matches ? 0 : .3, t * 1.5 + tt.ph, 2.6);
      if (!tt.P.length) tt.P = idle.map(p => p.slice());
      let D = idle, k = 5;
      if (tt.mode !== 'idle') {
        D = tt.P.map(p => p.slice());
        let tg;
        if (tt.mode === 'touch') tg = [px + Math.sin(t * 7 + tt.i) * 5, py + Math.cos(t * 6 + tt.i) * 5];
        else if (tt.mode === 'fetch') tg = [tt.snack.x, tt.snack.y];
        else tg = mouth(bob);
        fabrik(D, [ax, ay], tg, seg, 4); k = tt.mode === 'touch' ? 7 : 9;
        const tip = tt.P[SEG];
        if (tt.mode === 'fetch' && (Math.hypot(tip[0] - tg[0], tip[1] - tg[1]) < 18 || t - tt.t0 > 2.2)) { tt.mode = 'carry'; tt.snack.state = 'held'; }
        if (tt.mode === 'carry' && Math.hypot(tip[0] - tg[0], tip[1] - tg[1]) < 24) eat(tt);
      }
      tt.P[0] = [ax, ay];
      for (let j = 1; j <= SEG; j++) { tt.P[j][0] += (D[j][0] - tt.P[j][0]) * Math.min(1, dt * k); tt.P[j][1] += (D[j][1] - tt.P[j][1]) * Math.min(1, dt * k); }
      for (let j = 1; j <= SEG; j++) { const p = tt.P[j], q = tt.P[j - 1], dx = p[0] - q[0], dy = p[1] - q[1], l = Math.hypot(dx, dy) || 1; p[0] = q[0] + dx / l * seg; p[1] = q[1] + dy / l * seg; }
      if (tt.snack && tt.snack.state === 'held') { const a = tt.P[SEG], b = tt.P[SEG - 2]; tt.snack.x = a[0]; tt.snack.y = a[1]; tt.snack.a = Math.atan2(a[1] - b[1], a[0] - b[0]) * 57.3 - 90; }
    }
    const { ctx } = fit(cv, W, H); ctx.clearRect(0, 0, W, H);
    ctx.fillStyle = 'rgba(67,38,23,.12)'; ctx.beginPath(); ctx.ellipse(hx, H - 18, hw * .9, 12, 0, 0, 7); ctx.fill();
    for (const i of ORDER) logoTentacle(ctx, T[i].P, Math.max(.9, s * 1.2));
    const sq = chomp ? 1 + Math.sin(chomp * Math.PI * 3) * .06 * chomp : 1;
    head.style.transform = `translate(${hx - 196 * s}px,${hy + bob}px) rotate(${clamp((tx - hx) * .05, -8, 8)}deg) scale(${2 - sq},${sq})`;
    for (const sn of snacks) if (sn.state !== 'gone') sn.el.style.transform = `translate(${sn.x - sn.sw / 2}px,${sn.y - sn.sw / 2 + (sn.state === 'rest' ? Math.sin(t * 2 + sn.k) * 3 : 0)}px) rotate(${sn.a}deg)`;
  });
})();

/* ===================== 16 · TOUR DE PÂTISSERIES ===================== */
(() => {
  const el = $('#tower'), cv = $('canvas', el), sc = $('#tScore'), bestEl = $('#tBest'), over = $('#tOver'), msg = $('#tMsg');
  // hauteur visible de chaque dessin dans son carré de 120
  const META = { 'macaron-rose': [26, 98], 'macaron-citron': [26, 98], 'macaron-choco': [26, 98], millefeuille: [28, 96], brownie: [36, 98], chou: [26, 104], tartelette: [24, 104], gateau: [32, 100], cupcake: [9, 106], religieuse: [20, 106], cannele: [30, 105], 'tarte-citron': [34, 104], croissant: [30, 88], eclair: [40, 96] };
  const NAMES = Object.keys(META);
  NAMES.forEach(n => img('cz/p-' + n));
  let W = 1, H = 1, stack = [], hold = null, fall = null, cam = 0, sway = 0, swayV = 0, t = 0, sw = 0, score = 0, mode = 'play', debris = [], flash = null;
  let best = 0; try { best = +localStorage.getItem('cz-tour') || 0; } catch (e) { }
  const DW = () => clamp(W * .3, 84, 124), S = () => DW() / 120, PLATE = () => H - 40;
  const hgt = n => (META[n][1] - META[n][0]) * S();
  const topH = () => { const l = stack[stack.length - 1]; return l ? l.b + hgt(l.n) - 7 * S() : 0; };
  const Y = h => PLATE() - h + cam;
  function reset() { stack = [{ x: W / 2, n: pick(NAMES), b: 0, sq: 0 }]; hold = { n: pick(NAMES), show: true }; fall = null; cam = 0; sway = swayV = 0; score = 0; mode = 'play'; debris = []; sc.textContent = 0; bestEl.textContent = 'record ' + best; over.hidden = true; }
  new ResizeObserver(() => { W = el.clientWidth; H = el.clientHeight; if (!stack.length && mode === 'play') reset(); }).observe(el);
  W = el.clientWidth || 300; H = el.clientHeight || 460; reset();
  const lean = i => sway * Math.pow(i, 1.3) * 2.2;
  const topX = () => stack.length ? stack[stack.length - 1].x + lean(stack.length - 1) : W / 2;
  const tip = () => { const A = Math.min(W * .3, 150), w = 1.5 + score * .1; return [W / 2 + A * Math.sin(sw * w), 70 + 6 * Math.sin(sw * w * 2)]; };
  function drop() {
    if (mode !== 'play' || fall || !hold || !hold.show) return;
    const [x, y] = tip(); fall = { x, yb: y + hgt(hold.n) + 8, vy: 0, n: hold.n }; hold.show = false;
    setTimeout(() => { hold = { n: pick(NAMES), show: true }; }, 380 * state.K);
  }
  el.addEventListener('pointerdown', e => { if (!e.target.closest('button')) drop(); });
  el.addEventListener('keydown', e => { if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); mode === 'over' ? reset() : drop(); } });
  $('#tAgain').addEventListener('click', e => { e.stopPropagation(); reset(); el.focus(); });
  function lose(dx) {
    mode = 'over';
    debris.push({ x: fall.x, y: fall.yb - hgt(fall.n) / 2, vx: Math.sign(dx) * 160, vy: -120, r: 0, vr: Math.sign(dx) * 5, n: fall.n });
    fall = null;
    setTimeout(() => {
      stack.forEach((s, i) => debris.push({ x: s.x + lean(i), y: Y(s.b + hgt(s.n) / 2), vx: rnd(-220, 220), vy: rnd(-260, -60), r: 0, vr: rnd(-7, 7), n: s.n }));
      stack = [];
      if (score > best) { best = score; try { localStorage.setItem('cz-tour', best); } catch (e) { } }
      msg.innerHTML = score > 0 && score === best ? `Nouveau record&nbsp;!<br>${score} pâtisserie${score > 1 ? 's' : ''}` : `Patatras&nbsp;!<br>${score} pâtisserie${score > 1 ? 's' : ''}`;
      bestEl.textContent = 'record ' + best; over.hidden = false; anim(over, [{ opacity: 0 }, { opacity: 1 }], { duration: 300 });
    }, 320 * state.K);
  }
  const drawP = (ctx, n, cx, yb, q = 0, rot = 0) => {
    const s = S(), dw = DW(), top = META[n][0] * s, bot = META[n][1] * s;
    ctx.save(); ctx.translate(cx, yb); ctx.rotate(rot); ctx.scale(1 + q, 1 - q);
    ctx.drawImage(img('cz/p-' + n), -dw / 2, -bot, dw, dw); ctx.restore();
  };
  loop(el, dt => {
    t += dt; sw += dt;
    if (!stack.length && mode === 'play') reset();
    swayV += (-sway * 26 - swayV * 2.6) * dt; sway += swayV * dt;
    const camT = Math.max(0, topH() - H * .48); cam += (camT - cam) * Math.min(1, dt * 3);
    if (fall) {
      fall.vy += 2200 * dt; fall.yb += fall.vy * dt;
      const land = Y(topH());
      if (fall.yb >= land) {
        const dx = fall.x - topX();
        if (Math.abs(dx) > DW() * .46) lose(dx);
        else {
          let x = stack[stack.length - 1].x + dx; const perfect = Math.abs(dx) < 6;
          if (perfect) { x = stack[stack.length - 1].x; const r = el.getBoundingClientRect(); burst(r.left + fall.x, r.top + land, 18, { shape: 'crumb', colors: [COL.citron, COL.doree, COL.blanc], power: .9 }); flash = { txt: pick(['Parfait !', 'Pile !', 'Au poil !']), t: 0, x: fall.x, y: land }; }
          stack.push({ x, n: fall.n, b: topH(), sq: 1 }); swayV += dx * .5 / Math.sqrt(stack.length);
          score++; sc.textContent = score; anim(sc, [{ transform: 'scale(1.35)' }, { transform: 'none' }], { duration: 400, easing: SPRING });
          fall = null;
        }
      }
    }
    debris = debris.filter(d => { d.vy += 1500 * dt; d.x += d.vx * dt; d.y += d.vy * dt; d.r += d.vr * dt; return d.y < H + 120; });
    const { ctx } = fit(cv, W, H); ctx.clearRect(0, 0, W, H);
    const dw = DW(), py = Y(0);
    if (py < H + 40) {
      ctx.fillStyle = COL.blanc; ctx.strokeStyle = COL.noir; ctx.lineWidth = 3;
      ctx.beginPath(); ctx.roundRect(W / 2 - 10, py + 8, 20, 40, 4); ctx.fill(); ctx.stroke();
      ctx.beginPath(); ctx.ellipse(W / 2, py + 6, dw * .95, 12, 0, 0, 7); ctx.fill(); ctx.stroke();
      ctx.strokeStyle = COL.creme; ctx.setLineDash([2, 10]); ctx.beginPath(); ctx.ellipse(W / 2, py + 5, dw * .75, 7, 0, 0, 7); ctx.stroke(); ctx.setLineDash([]);
    }
    stack.forEach((s, i) => { s.sq = Math.max(0, s.sq - dt * 3); const yb = Y(s.b); if (yb < -10) return; drawP(ctx, s.n, s.x + lean(i), yb, Math.sin(s.sq * Math.PI) * .12, lean(i) * .002); });
    for (const d of debris) { ctx.save(); ctx.translate(d.x, d.y); ctx.rotate(d.r); ctx.drawImage(img('cz/p-' + d.n), -dw / 2, -dw / 2, dw, dw); ctx.restore(); }
    if (fall) drawP(ctx, fall.n, fall.x, fall.yb);
    const [tx, ty] = tip();
    if (hold && hold.show && mode === 'play') drawP(ctx, hold.n, tx, ty + hgt(hold.n) + 8);
    const pts = []; for (let i = 0; i <= 14; i++) { const u = i / 14, a = 1 - u; pts.push([a * a * a * (W / 2) + 3 * a * a * u * (W / 2) + 3 * a * u * u * tx + u * u * u * tx, a * a * a * -30 + 3 * a * a * u * 30 + 3 * a * u * u * (ty - 40) + u * u * u * (ty + 4)]); }
    const cu = curlLine(pts[14][0], pts[14][1], Math.atan2(pts[14][1] - pts[13][1], pts[14][0] - pts[13][0]), 26, (tx > W / 2 ? -1 : 1) * 3.4, 6, 0, 0, 1.4);
    logoTentacle(ctx, pts.concat(cu.slice(1)), .9);
    if (flash) { flash.t += dt; const a = 1 - flash.t / .9; if (a <= 0) flash = null; else { ctx.globalAlpha = a; ctx.font = '800 24px "Baloo 2"'; ctx.textAlign = 'center'; ctx.lineWidth = 5; ctx.strokeStyle = COL.noir; ctx.strokeText(flash.txt, flash.x, flash.y - 40 - flash.t * 30); ctx.fillStyle = COL.citron; ctx.fillText(flash.txt, flash.x, flash.y - 40 - flash.t * 30); ctx.globalAlpha = 1; } }
    if (score === 0 && mode === 'play' && !fall) { ctx.font = '600 15px "DM Sans"'; ctx.textAlign = 'center'; ctx.fillStyle = COL.doux || '#736048'; ctx.fillText('Clique pour lâcher la pâtisserie', W / 2, H * .52); }
  });
})();

/* ===================== 17 · NOTE EN CHOUX ===================== */
(() => {
  const wrap = $('#rate'), logo = $('#rLogo'), bub = $('#rBub'), avgEl = $('#rAvg'), nEl = $('#rN');
  const MO = ['dodo', 'curieux', 'ravi', 'ravi', 'gourmand'], TX = ['Zzz… bof.', 'Mouais, ça va.', 'Pas mal du tout !', 'Trop bon !', 'Le meilleur atelier !'];
  let val = 0, hov = 0, n = 312, sum = 4.6 * 312, shown = 4.6, cur = 'ravi';
  const btns = [0, 1, 2, 3, 4].map(i => {
    const b = document.createElement('button'); b.className = 'rd'; b.setAttribute('role', 'radio'); b.setAttribute('aria-checked', 'false');
    b.setAttribute('aria-label', `${i + 1} chou${i ? 'x' : ''} sur 5`); b.tabIndex = i ? -1 : 0;
    b.innerHTML = `<img src="${pat('chou')}" alt="">`; wrap.appendChild(b); return b;
  });
  const paint = () => btns.forEach((b, i) => { b.classList.toggle('on', i < val); b.classList.toggle('hov', i < hov && i >= val); b.setAttribute('aria-checked', i === val - 1); b.tabIndex = (val ? i === val - 1 : i === 0) ? 0 : -1; });
  async function rate(v) {
    const first = !val, prev = val; val = v; paint();
    btns.slice(0, v).forEach((b, k) => anim($('img', b), [{ transform: 'none' }, { transform: 'translateY(-22px) rotate(-14deg) scale(1.12)', offset: .4 }, { transform: 'translateY(2px) scale(1.1,.88)', offset: .75 }, { transform: 'none' }], { duration: 520, delay: k * 70, easing: 'ease-out' }));
    setTimeout(() => { const r = btns[v - 1].getBoundingClientRect(); burst(r.left + r.width / 2, r.top + r.height / 2, 8 + v * 4, { shape: 'crumb', colors: [COL.doree, COL.blanc, COL.citron], power: .6 + v * .1 }); }, (v - 1) * 70 * state.K + 160);
    if (MO[v - 1] !== cur) { cur = MO[v - 1]; mood(logo, cur); }
    else { logo.classList.remove('hop'); void logo.offsetWidth; logo.classList.add('hop'); }
    bub.textContent = TX[v - 1];
    anim(bub, [{ transform: 'scale(.6) rotate(-6deg)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 480, easing: SPRING });
    if (first) { n++; nEl.textContent = n.toLocaleString('fr-FR'); }
    sum += v - prev;
    const from = shown, to = sum / n;
    tween(700, p => { shown = lerp(from, to, ease.out(p)); avgEl.textContent = shown.toFixed(1).replace('.', ','); });
  }
  btns.forEach((b, i) => { b.addEventListener('pointerenter', () => { hov = i + 1; paint(); }); b.addEventListener('click', () => rate(i + 1)); });
  wrap.addEventListener('pointerleave', () => { hov = 0; paint(); });
  wrap.addEventListener('keydown', e => { const d = { ArrowRight: 1, ArrowUp: 1, ArrowLeft: -1, ArrowDown: -1 }[e.key]; if (!d) return; e.preventDefault(); const v = clamp((val || 0) + d, 1, 5); rate(v); btns[v - 1].focus(); });
  blinker(logo, () => cur);
})();

/* ===================== 18 · CRÉNEAUX ===================== */
(() => {
  $$('#slots .slot').forEach(sl => {
    let n = +sl.dataset.n; const btn = $('.btn', sl), pl = $('.places', sl), stamp = $('.stamp', sl);
    const label = () => n ? `<b>${n}</b> place${n > 1 ? 's' : ''}` : '<b>0</b> place · complet';
    if (!n) { btn.disabled = true; btn.textContent = 'Complet'; }
    btn.addEventListener('click', async () => {
      if (!n || btn.disabled) return;
      btn.disabled = true;
      const old = $('b', pl); n--;
      // le chiffre défile vers le haut
      const nb = document.createElement('i'); nb.style.cssText = 'position:absolute;left:0;top:0;font-style:normal'; nb.textContent = n; old.style.position = 'relative';
      const inner = document.createElement('i'); inner.style.cssText = 'display:block;font-style:normal'; inner.textContent = n + 1; old.textContent = ''; old.append(inner, nb);
      anim(inner, [{ transform: 'none' }, { transform: 'translateY(-110%)' }], { duration: 380, easing: OUT, fill: 'forwards' });
      await anim(nb, [{ transform: 'translateY(110%)' }, { transform: 'none' }], { duration: 420, easing: SPRING, fill: 'forwards' }).finished;
      pl.innerHTML = label();
      stamp.textContent = n ? 'Réservé' : 'Complet';
      anim(stamp, [{ transform: 'translateY(-50%) rotate(-30deg) scale(2.6)', opacity: 0 }, { transform: 'translateY(-50%) rotate(-10deg) scale(.92)', opacity: 1, offset: .6 }, { transform: 'translateY(-50%) rotate(-12deg) scale(1)', opacity: 1 }], { duration: 520, easing: 'cubic-bezier(.3,1.4,.6,1)', fill: 'forwards' });
      anim(sl, [{ transform: 'none' }, { transform: 'translateY(3px) scale(.99)' }, { transform: 'none' }], { duration: 260, delay: 300 });
      const r = stamp.getBoundingClientRect(); setTimeout(() => burst(r.left + r.width / 2, r.top + r.height / 2, 14, { shape: 'crumb', colors: [COL.fram, COL.rose, COL.doree], power: .8 }), 320 * state.K);
      if (!n) { btn.textContent = 'Complet'; return; }
      await wait(1500);
      anim(stamp, [{ opacity: 1 }, { opacity: 0 }], { duration: 300, fill: 'forwards' });
      btn.disabled = false;
    });
  });
})();

/* ===================== 19 · FAQ À TENTACULE ===================== */
(() => {
  function outline(pts, w0) {
    const P = catmull(pts, 3), n = P.length, L = [], R = [], S = [];
    for (let i = 0; i < n; i++) {
      const a = P[Math.max(0, i - 1)], b = P[Math.min(n - 1, i + 1)];
      let dx = b[0] - a[0], dy = b[1] - a[1]; const l = Math.hypot(dx, dy) || 1; dx /= l; dy /= l;
      const w = (w0 * Math.pow(1 - i / (n - 1), .8) + 1.6) / 2;
      L.push([P[i][0] - dy * w, P[i][1] + dx * w]); R.push([P[i][0] + dy * w, P[i][1] - dx * w]);
      if (i > 2 && i < n - 4 && i % 3 === 0 && w > 2.6) S.push([P[i][0] + dy * w * .4, P[i][1] - dx * w * .4, w * .28]);
    }
    const f = p => p[0].toFixed(1) + ' ' + p[1].toFixed(1);
    let d = 'M' + f(L[0]); for (let i = 1; i < n; i++) d += 'L' + f(L[i]); for (let i = n - 1; i >= 0; i--) d += 'L' + f(R[i]);
    let s = ''; for (const [x, y, r] of S) s += `M${(x - r).toFixed(1)} ${y.toFixed(1)}a${r.toFixed(1)} ${r.toFixed(1)} 0 1 0 ${(2 * r).toFixed(1)} 0a${r.toFixed(1)} ${r.toFixed(1)} 0 1 0 ${(-2 * r).toFixed(1)} 0`;
    return [d + 'Z', s];
  }
  const items = $$('#faq .qa').map(qa => {
    const svg = $('.tent', qa), body = $('path', svg), suck = document.createElementNS(NS, 'path');
    body.setAttribute('fill', COL.pate); suck.setAttribute('fill', COL.blanc); svg.appendChild(suck);
    return { qa, btn: $('.q', qa), svg, body, suck, ain: $('.ain', qa), p: 0, tg: 0, ph: rnd(0, 6), drawn: false };
  });
  items.forEach(it => it.btn.addEventListener('click', () => {
    const open = it.tg === 0;
    items.forEach(o => { o.tg = 0; o.qa.classList.remove('open'); o.btn.setAttribute('aria-expanded', 'false'); });
    if (open) { it.tg = 1; it.qa.classList.add('open'); it.btn.setAttribute('aria-expanded', 'true'); }
  }));
  let t = 0;
  loop($('#faq'), dt => {
    t += dt;
    for (const it of items) {
      it.p = clamp(it.p + clamp(it.tg - it.p, -dt * 2.4, dt * 1.5), 0, 1);
      if (it.p <= .001) { if (it.drawn) { it.body.setAttribute('d', ''); it.suck.setAttribute('d', ''); it.drawn = false; } continue; }
      const h = it.ain.clientHeight; if (h < 6) continue;
      it.svg.setAttribute('viewBox', `0 0 100 ${h}`);
      const e = ease.out(it.p), L = (h + 6) * (.2 + .8 * e), turn = lerp(Math.PI * 3.6, Math.PI * 1.7, e);
      const pts = curlLine(32, -6, Math.PI / 2 + .12, L, -turn, 30, RM.matches ? 0 : .14 * e, t * 2.2 + it.ph, 3.4);
      const [d, s] = outline(pts, 22);
      it.body.setAttribute('d', d); it.suck.setAttribute('d', s); it.drawn = true;
    }
  });
})();
}
