/* Labo Huit mains · vol. 2 — le poulpe s'en mêle : 16 chef aux huit bras, 17 fabrique, 18 tour, 19 note, 20 grattage */
{
const { $, $$, rnd, pick, clamp, lerp, ease, fit, loop, local, burst, burstEl, RM, state, anim, SPRING, OUT, wait, tween, img, drawTentacle, curlLine, fabrik } = H8;

/* ===================== 16 · LE CHEF AUX HUIT BRAS =====================
   Chaque bras : 18 articulations. Au repos, l'axe suit un enroulement vivant (courbure
   qui ondule) ; pour toucher ou attraper, on résout la chaîne par FABRIK puis on lisse. */
(() => {
  const el = $('#octo'), cv = $('canvas', el), head = $('#octoHead'), bub = $('#octoBub');
  const NT = 8, SEG = 18, ORDER = [0, 7, 1, 6, 2, 5, 3, 4];
  let W = 1, H = 1, hw = 150, hh = 236, hx = 0, hy = 0, htx = null, t = 0, px = 0, py = 0, pin = false, chomp = 0;
  const T = Array.from({ length: NT }, (_, i) => ({ i, P: [], mode: 'idle', snack: null, ph: rnd(0, 6), curl: (i < 4 ? 1 : -1) * rnd(1.8, 2.8), touch: 0 }));
  const SN = ['d-09', 'd-06', 'd-12', 'd-05'], SPOTS = [[.12, .8], [.33, .9], [.7, .88], [.9, .62]];
  const snacks = SN.map((f, k) => {
    const b = document.createElement('button'); b.className = 'snack'; b.setAttribute('aria-label', 'Donner ce donut au chef');
    b.innerHTML = `<img src="assets/${f}.svg" alt="">`; el.appendChild(b);
    const s = { el: b, k, x: 0, y: 0, a: 0, state: 'rest', sw: 70 };
    b.addEventListener('click', e => { e.stopPropagation(); give(s); });
    return s;
  });
  const anchor = i => [hx + lerp(-.3, .3, i / (NT - 1)) * hw, hy + hh * .84];
  const reach = () => Math.min(H * .6, 250, W * .42);
  const mouth = () => [hx, hy + hh * .66];
  function resize() {
    W = el.clientWidth; H = el.clientHeight; hw = head.offsetWidth || 150; hh = hw * 311 / 197;
    if (!hx) { hx = W / 2; hy = H * .08; }
    snacks.forEach(s => { s.sw = s.el.offsetWidth || 70; if (s.state === 'rest') { s.x = SPOTS[s.k][0] * W; s.y = SPOTS[s.k][1] * H; } });
  }
  new ResizeObserver(resize).observe(el); resize();
  el.addEventListener('pointermove', e => { const q = local(e, el); px = q.x; py = q.y; pin = true; });
  el.addEventListener('pointerleave', () => { pin = false; });
  function give(s) {
    if (s.state !== 'rest') return;
    let best = null, bd = 1e9;
    for (const tt of T) if (tt.mode === 'idle' || tt.mode === 'touch') { const a = anchor(tt.i), d = Math.hypot(a[0] - s.x, a[1] - s.y); if (d < bd) { bd = d; best = tt; } }
    if (!best) return;
    best.mode = 'fetch'; best.snack = s; best.t0 = t; s.state = 'wanted'; htx = clamp(s.x, W * .2, W * .8);
  }
  function eat(tt) {
    const s = tt.snack; s.state = 'gone'; tt.mode = 'idle'; tt.snack = null; htx = null;
    const r = el.getBoundingClientRect();
    burst(r.left + s.x, r.top + s.y, 22, { shape: 'crumb', colors: ['#E2A45C', '#F35496', '#5B2C19', '#F7D564'], power: 1 });
    anim(s.el, [{ opacity: 1 }, { opacity: 0 }], { duration: 120, fill: 'forwards' });
    chomp = 1;
    bub.textContent = pick(['Miam !', 'Trop bon !', 'Encore !', 'Slurp !']);
    anim(bub, [{ transform: `translate(${hx + hw * .38}px,${hy + hh * .1}px) scale(0) rotate(-12deg)`, opacity: 1 }, { transform: `translate(${hx + hw * .38}px,${hy}px) scale(1) rotate(-6deg)`, opacity: 1, offset: .25 }, { transform: `translate(${hx + hw * .38}px,${hy - 6}px) scale(1) rotate(-6deg)`, opacity: 1, offset: .8 }, { transform: `translate(${hx + hw * .38}px,${hy - 16}px) scale(.8)`, opacity: 0 }], { duration: 1300, easing: 'ease-out' });
    setTimeout(() => {
      s.x = SPOTS[s.k][0] * W + rnd(-20, 20); s.y = SPOTS[s.k][1] * H; s.a = 0; s.state = 'rest';
      s.el.getAnimations().forEach(a => a.cancel());
      anim(s.el, [{ opacity: 0, transform: `translate(${s.x - s.sw / 2}px,${s.y - s.sw * .37}px) scale(0)` }, { opacity: 1, transform: `translate(${s.x - s.sw / 2}px,${s.y - s.sw * .37}px) scale(1)` }], { duration: 650, easing: SPRING });
    }, 2400 * state.K);
  }
  loop(el, dt => {
    t += dt; chomp = Math.max(0, chomp - dt * 2.2);
    const tx = htx ?? (pin ? W / 2 + (px - W / 2) * .28 : W / 2), ty = H * .08 + (pin ? (py - H / 2) * .05 : 0);
    hx += (tx - hx) * Math.min(1, dt * 2.2); hy += (ty - hy) * Math.min(1, dt * 2);
    const bob = RM.matches ? 0 : Math.sin(t * 1.7) * 6, L = reach(), seg = L / SEG;
    // qui touche le doigt ? les deux bras libres les plus proches, s'il est à portée
    const free = T.filter(tt => tt.mode === 'idle' || tt.mode === 'touch');
    free.forEach(tt => tt.mode = 'idle');
    if (pin) free.map(tt => { const a = anchor(tt.i); return [Math.hypot(a[0] - px, a[1] + bob - py), tt]; }).filter(([d]) => d > L * .35 && d < L * 1.02).sort((a, b) => a[0] - b[0]).slice(0, 2).forEach(([, tt]) => tt.mode = 'touch');
    for (const tt of T) {
      const [ax, ay0] = anchor(tt.i), ay = ay0 + bob;
      const a0 = lerp(Math.PI * .86, Math.PI * .14, tt.i / (NT - 1)) + (pin ? clamp((px - hx) / W, -.5, .5) * .5 : 0);
      const idle = curlLine(ax, ay, a0, L, tt.curl * (.85 + .25 * Math.sin(t * .9 + tt.ph)), SEG, RM.matches ? 0 : .3, t * 1.5 + tt.ph, 2.2);
      if (!tt.P.length) tt.P = idle.map(p => p.slice());
      let D = idle, k = 5;
      if (tt.mode !== 'idle') {
        D = tt.P.map(p => p.slice());
        let tg;
        if (tt.mode === 'touch') tg = [px + Math.sin(t * 7 + tt.i) * 5, py + Math.cos(t * 6 + tt.i) * 5];
        else if (tt.mode === 'fetch') tg = [tt.snack.x, tt.snack.y];
        else tg = mouth().map((v, j) => v + (j ? bob : 0));
        fabrik(D, [ax, ay], tg, seg, 4); k = tt.mode === 'touch' ? 7 : 9;
        const tip = tt.P[SEG];
        if (tt.mode === 'fetch' && (Math.hypot(tip[0] - tg[0], tip[1] - tg[1]) < 18 || t - tt.t0 > 2.2)) { tt.mode = 'carry'; tt.snack.state = 'held'; }
        if (tt.mode === 'carry' && Math.hypot(tip[0] - tg[0], tip[1] - tg[1]) < 22) eat(tt);
      }
      tt.P[0] = [ax, ay];
      for (let j = 1; j <= SEG; j++) { tt.P[j][0] += (D[j][0] - tt.P[j][0]) * Math.min(1, dt * k); tt.P[j][1] += (D[j][1] - tt.P[j][1]) * Math.min(1, dt * k); }
      // on garde la longueur des segments (sinon le lissage les écrase)
      for (let j = 1; j <= SEG; j++) { const p = tt.P[j], q = tt.P[j - 1], dx = p[0] - q[0], dy = p[1] - q[1], l = Math.hypot(dx, dy) || 1; p[0] = q[0] + dx / l * seg; p[1] = q[1] + dy / l * seg; }
      if (tt.snack && tt.snack.state === 'held') { const a = tt.P[SEG], b = tt.P[SEG - 2]; tt.snack.x = a[0]; tt.snack.y = a[1]; tt.snack.a = Math.atan2(a[1] - b[1], a[0] - b[0]) * 57.3 - 90; }
    }
    const { ctx } = fit(cv, W, H); ctx.clearRect(0, 0, W, H);
    ctx.fillStyle = 'rgba(8,6,40,.35)'; ctx.beginPath(); ctx.ellipse(hx, H - 22, hw * 1.3, 14, 0, 0, 7); ctx.fill();
    for (const i of ORDER) drawTentacle(ctx, T[i].P, { w0: hw * .17, fill: '#FC8CBE', stroke: '#1C1A5E', lw: 3, sucker: '#FFF0F6', side: i < 4 ? 1 : -1 });
    const sq = chomp ? 1 + Math.sin(chomp * Math.PI * 3) * .06 * chomp : 1;
    head.style.transform = `translate(${hx - hw / 2}px,${hy + bob}px) rotate(${clamp((tx - hx) * .05, -8, 8)}deg) scale(${2 - sq},${sq})`;
    for (const s of snacks) if (s.state !== 'gone') s.el.style.transform = `translate(${s.x - s.sw / 2}px,${s.y - s.sw * .37 + (s.state === 'rest' ? Math.sin(t * 2 + s.k) * 3 : 0)}px) rotate(${s.a}deg)`;
  });
})();

/* ===================== 17 · LA FABRIQUE À DONUTS ===================== */
(() => {
  const svg = $('#dsvg'), nameEl = $('#dname');
  const NS = 'http://www.w3.org/2000/svg', CX = 160, CY = 140, RX = 128, RY = 88;
  const G = { rose: ['#F58BB8', 'Rose bonbon'], choco: ['#5B2C19', 'Tout-chocolat'], lilas: ['#C592E8', 'Lilas'], fram: ['#EC136D', 'Framboise'], blanc: ['#FFF3DD', 'Vanille'] };
  svg.innerHTML = `
    <defs><radialGradient id="dgh" cx="42%" cy="30%" r="75%"><stop offset="0" stop-color="#F8D7A2"/><stop offset=".65" stop-color="#E8B571"/><stop offset="1" stop-color="#D4914B"/></radialGradient></defs>
    <ellipse cx="160" cy="262" rx="120" ry="15" fill="rgba(5,4,30,.35)"/>
    <g id="dnt" style="transform-box:view-box;transform-origin:160px 250px">
      <ellipse cx="${CX}" cy="${CY + 26}" rx="${RX}" ry="${RY}" fill="#D08A43" stroke="#1C1A5E" stroke-width="5"/>
      <path fill="url(#dgh)" fill-rule="evenodd" stroke="#1C1A5E" stroke-width="5" d="M${CX - RX} ${CY}a${RX} ${RY} 0 1 0 ${2 * RX} 0a${RX} ${RY} 0 1 0 ${-2 * RX} 0ZM${CX - 34} ${CY - 4}a34 20 0 1 0 68 0a34 20 0 1 0 -68 0Z"/>
      <g id="glz"></g><g id="drz"></g><g id="spr"></g><g id="prl"></g>
    </g>
    <g id="pour"></g>`;
  const dnt = $('#dnt', svg), glz = $('#glz', svg), drz = $('#drz', svg), spr = $('#spr', svg), prl = $('#prl', svg), pour = $('#pour', svg);
  const P = (th, f) => [CX + RX * f * Math.cos(th), CY + RY * f * Math.sin(th)];
  let cur = null, tops = { spr: false, drz: false, perle: false }, busy = Promise.resolve();
  const squash = (k = 1) => anim(dnt, [{ transform: 'none' }, { transform: `scale(${1 + .05 * k},${1 - .06 * k})` }, { transform: 'none' }], { duration: 420, easing: SPRING });
  function glazeD(g, dr, ph, drips) {
    let d = '';
    for (let i = 0; i <= 96; i++) { const th = i / 96 * Math.PI * 2, f = lerp(.36, .84 + .035 * Math.sin(5 * th + ph) + .02 * Math.sin(11 * th + ph * 2), g); const [x, y] = P(th, f); d += (i ? 'L' : 'M') + x.toFixed(1) + ' ' + y.toFixed(1); }
    d += 'Z';
    for (let i = 96; i >= 0; i--) { const th = i / 96 * Math.PI * 2, f = .36 + .02 * Math.sin(4 * th + ph); const [x, y] = P(th, f); d += (i === 96 ? 'M' : 'L') + x.toFixed(1) + ' ' + (y - 4).toFixed(1); }
    d += 'Z';
    for (const q of drips) {
      const f = lerp(.36, .84 + .035 * Math.sin(5 * q.th + ph) + .02 * Math.sin(11 * q.th + ph * 2), g), [x, y] = P(q.th, f), L = q.L * dr, r = q.w / 2;
      if (L < 1) continue;
      d += `M${(x - r - 5).toFixed(1)} ${(y - 6).toFixed(1)}Q${(x - r).toFixed(1)} ${(y - 2).toFixed(1)} ${(x - r).toFixed(1)} ${(y + 6).toFixed(1)}V${(y + L).toFixed(1)}a${r} ${r} 0 0 0 ${2 * r} 0V${(y + 6).toFixed(1)}Q${(x + r).toFixed(1)} ${(y - 2).toFixed(1)} ${(x + r + 5).toFixed(1)} ${(y - 6).toFixed(1)}Z`;
    }
    return d;
  }
  async function glaze(key) {
    const [col] = G[key];
    const g = document.createElementNS(NS, 'g'), body = document.createElementNS(NS, 'path'), hl = document.createElementNS(NS, 'path');
    body.setAttribute('fill', col); body.setAttribute('stroke', '#1C1A5E'); body.setAttribute('stroke-width', '3.5'); body.setAttribute('stroke-linejoin', 'round');
    hl.setAttribute('fill', 'none'); hl.setAttribute('stroke', '#fff'); hl.setAttribute('stroke-width', '7'); hl.setAttribute('stroke-linecap', 'round'); hl.setAttribute('opacity', '0');
    let hd = ''; for (let i = 0; i <= 12; i++) { const [x, y] = P(Math.PI * (1.1 + i * .028), .66); hd += (i ? 'L' : 'M') + x.toFixed(1) + ' ' + y.toFixed(1); }
    const [a1, b1] = P(Math.PI * 1.55, .66), [a2, b2] = P(Math.PI * 1.62, .66);
    hl.setAttribute('d', hd + `M${a1.toFixed(1)} ${b1.toFixed(1)}L${a2.toFixed(1)} ${b2.toFixed(1)}`);
    g.append(body, hl); glz.appendChild(g);
    const ph = rnd(0, 6), drips = Array.from({ length: 7 }, () => ({ th: rnd(.12, .88) * Math.PI, L: rnd(6, 18), w: rnd(10, 16) }));
    // filet qui tombe du haut
    const st = document.createElementNS(NS, 'rect'); st.setAttribute('x', 152); st.setAttribute('width', 16); st.setAttribute('rx', 8); st.setAttribute('fill', col); st.setAttribute('stroke', '#1C1A5E'); st.setAttribute('stroke-width', 3); pour.appendChild(st);
    await tween(260, p => { st.setAttribute('y', -30); st.setAttribute('height', 30 + (CY - 10) * ease.inOut(p)); });
    body.setAttribute('d', glazeD(0, 0, ph, drips)); squash(.6);
    await tween(820, p => {
      const e = ease.back(Math.min(1, p * 1.05));
      body.setAttribute('d', glazeD(e, Math.max(0, (p - .45) / .55), ph, drips));
      st.setAttribute('y', -30 + (CY + 10) * ease.inOut(p)); st.setAttribute('height', Math.max(0, (CY + 20) * (1 - ease.inOut(p))));
      hl.setAttribute('opacity', (Math.max(0, p - .6) / .4 * .6).toFixed(2));
    });
    st.remove();
    [...glz.children].slice(0, -1).forEach(o => o.remove());
    cur = key; name();
  }
  const sprPts = () => Array.from({ length: 70 }, () => { const th = rnd(0, Math.PI * 2), f = Math.sqrt(rnd(.25, .62)) ; const [x, y] = P(th, f); return [x, y - 3]; }).filter(([x, y]) => Math.hypot((x - CX) / 40, (y - CY + 4) / 25) > 1.25);
  function setSpr(on) {
    if (!on) { [...spr.children].forEach(r => anim(r, [{ opacity: 1 }, { opacity: 0, transform: r.style.transform + ' translateY(-40px)' }], { duration: 300, fill: 'forwards' }).finished.then(() => r.remove())); return; }
    const COLS = ['#F7D564', '#25BBDF', '#7FAF6B', '#FFF6EC', '#F35496', '#C592E8', '#1C1A5E'];
    sprPts().forEach(([x, y]) => {
      const r = document.createElementNS(NS, 'rect'), a = rnd(0, 180), c = pick(COLS.filter(c => !(cur === 'choco' && c === '#1C1A5E')));
      r.setAttribute('x', -4.5); r.setAttribute('y', -1.6); r.setAttribute('width', 9); r.setAttribute('height', 3.2); r.setAttribute('rx', 1.6); r.setAttribute('fill', c);
      r.style.transform = `translate(${x}px,${y}px) rotate(${a}deg)`; spr.appendChild(r);
      anim(r, [{ transform: `translate(${x}px,${y - 210}px) rotate(${a + 200}deg)`, opacity: 0 }, { opacity: 1, offset: .2 }, { transform: `translate(${x}px,${y}px) rotate(${a}deg)`, offset: .78 }, { transform: `translate(${x}px,${y - 5}px) rotate(${a}deg)`, offset: .88 }, { transform: `translate(${x}px,${y}px) rotate(${a}deg)` }], { duration: 760, delay: rnd(0, 520), easing: 'cubic-bezier(.45,0,.55,1)', fill: 'backwards' });
    });
    setTimeout(() => squash(.5), 600 * state.K);
  }
  function setDrz(on) {
    drz.innerHTML = ''; if (!on) return;
    let d = 'M52 116'; const pts = [[52, 116], [88, 178], [112, 92], [150, 200], [176, 84], [208, 198], [234, 96], [262, 166]];
    for (let i = 1; i < pts.length; i++) { const [x0, y0] = pts[i - 1], [x1, y1] = pts[i]; d += `Q${(x0 + x1) / 2 + (i % 2 ? -14 : 14)} ${(y0 + y1) / 2} ${x1} ${y1}`; }
    const p = document.createElementNS(NS, 'path'); p.setAttribute('d', d); p.setAttribute('fill', 'none');
    p.setAttribute('stroke', cur === 'choco' ? '#FFF3DD' : '#5B2C19'); p.setAttribute('stroke-width', 6); p.setAttribute('stroke-linecap', 'round'); p.setAttribute('stroke-linejoin', 'round');
    drz.appendChild(p);
    // on ne garde le filet que sur le dessus du donut (pas dans le trou)
    drz.setAttribute('mask', 'url(#drzMask)');
    if (!$('#drzMask', svg)) $('defs', svg).insertAdjacentHTML('beforeend', `<mask id="drzMask"><ellipse cx="${CX}" cy="${CY}" rx="${RX * .9}" ry="${RY * .9}" fill="#fff"/><ellipse cx="${CX}" cy="${CY - 4}" rx="44" ry="27" fill="#000"/></mask>`);
    const len = p.getTotalLength(); p.style.strokeDasharray = len;
    anim(p, [{ strokeDashoffset: len }, { strokeDashoffset: 0 }], { duration: 1100, easing: 'cubic-bezier(.6,.1,.3,1)', fill: 'backwards' });
  }
  function setPrl(on) {
    if (!on) { [...prl.children].forEach(c => anim(c, [{ opacity: 1 }, { opacity: 0 }], { duration: 250, fill: 'forwards' }).finished.then(() => c.remove())); return; }
    const C = ['#FFF6EC', '#F7D564', '#FC8CBE', '#C592E8'];
    sprPts().slice(0, 16).forEach(([x, y], k) => {
      const g = document.createElementNS(NS, 'g'), r = rnd(4, 6.5), c = pick(C);
      g.innerHTML = `<circle r="${r}" fill="${c}" stroke="#1C1A5E" stroke-width="1.5"/><circle cx="${-r * .35}" cy="${-r * .35}" r="${r * .3}" fill="#fff" opacity=".8"/>`;
      g.style.transform = `translate(${x}px,${y}px)`; prl.appendChild(g);
      anim(g, [{ transform: `translate(${x}px,${y}px) scale(0)` }, { transform: `translate(${x}px,${y}px) scale(1)` }], { duration: 600, delay: k * 45, easing: SPRING, fill: 'backwards' });
    });
  }
  function name() {
    const w = []; if (tops.spr) w.push('aux vermicelles'); if (tops.drz) w.push('au filet'); if (tops.perle) w.push('perlé');
    const n = (cur ? 'Le ' + G[cur][1] : 'Le Nature') + (w.length ? ' ' + w.join(', ').replace(/, ([^,]*)$/, ' et $1') : '');
    if (nameEl.textContent !== n) { nameEl.textContent = n; anim(nameEl, [{ transform: 'translateY(8px)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 400, easing: SPRING }); }
  }
  const swatches = $$('#maker .sw'), toggles = $$('#maker .tp[data-t]');
  const pickGlaze = key => { swatches.forEach(s => s.setAttribute('aria-pressed', s.dataset.g === key)); busy = busy.then(() => glaze(key)).then(() => { if (tops.drz) setDrz(true); }); return busy; };
  const setTop = (t, on) => { tops[t] = on; $(`#maker .tp[data-t="${t}"]`).setAttribute('aria-pressed', on); ({ spr: setSpr, drz: setDrz, perle: setPrl })[t](on); name(); };
  swatches.forEach(s => s.addEventListener('click', () => pickGlaze(s.dataset.g)));
  toggles.forEach(b => b.addEventListener('click', () => setTop(b.dataset.t, !tops[b.dataset.t])));
  $('#surprise').addEventListener('click', async () => {
    Object.keys(tops).forEach(t => tops[t] && setTop(t, false));
    await pickGlaze(pick(Object.keys(G).filter(k => k !== cur)));
    for (const t of Object.keys(tops)) if (Math.random() < .6) { setTop(t, true); await wait(260); }
    burstEl(svg, 26, { power: 1.1 });
  });
  name();
  new IntersectionObserver((es, o) => es.forEach(e => { if (e.isIntersecting) { o.disconnect(); pickGlaze('rose').then(() => setTop('spr', true)); } }), { threshold: .5 }).observe(svg);
})();

/* ===================== 18 · LA TOUR DE DONUTS ===================== */
(() => {
  const el = $('#tower'), cv = $('canvas', el), sc = $('#tScore'), bestEl = $('#tBest'), over = $('#tOver'), msg = $('#tMsg');
  const NAMES = ['d-09', 'd-05', 'd-12', 'd-02', 'd-07', 'd-11', 'd-08', 'd-10', 'd-06', 'd-01', 'd-03', 'd-04'];
  NAMES.forEach(img);
  let W = 1, H = 1, stack = [], hold = null, fall = null, cam = 0, sway = 0, swayV = 0, t = 0, sw = 0, score = 0, mode = 'play', debris = [], flash = null;
  let best = 0; try { best = +localStorage.getItem('h8-tour') || 0; } catch (e) { }
  const DW = () => clamp(W * .26, 70, 108), DH = () => DW() * 68 / 92, STEP = () => DH() * .5, PLATE = () => H - 34;
  const newHold = () => ({ n: pick(NAMES), show: true });
  function reset() {
    stack = [{ x: W / 2, n: pick(NAMES), sq: 0 }]; hold = newHold(); fall = null; cam = 0; sway = swayV = 0; score = 0; mode = 'play'; debris = [];
    sc.textContent = 0; bestEl.textContent = 'record ' + best; over.hidden = true;
  }
  new ResizeObserver(() => { W = el.clientWidth; H = el.clientHeight; if (!stack.length) reset(); }).observe(el);
  const topX = () => { const n = stack.length - 1; return stack[n].x + sway * Math.pow(n, 1.35) * 2.2; };
  const tip = () => { const A = Math.min(W * .32, 150), w = 1.5 + score * .1; return [W / 2 + A * Math.sin(sw * w), 74 + 6 * Math.sin(sw * w * 2)]; };
  function drop() {
    if (mode !== 'play' || fall || !hold.show) return;
    const [x, y] = tip(); fall = { x, y: y + DH() * .42, vy: 0, n: hold.n }; hold.show = false;
    setTimeout(() => { hold = newHold(); }, 380 * state.K);
  }
  el.addEventListener('pointerdown', e => { if (!e.target.closest('button')) drop(); });
  el.addEventListener('keydown', e => { if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); mode === 'over' ? reset() : drop(); } });
  $('#tAgain').addEventListener('click', e => { e.stopPropagation(); reset(); el.focus(); });
  function lose(dx) {
    mode = 'over';
    debris.push({ x: fall.x, y: fall.y, vx: Math.sign(dx) * 160, vy: -120, r: 0, vr: Math.sign(dx) * 5, n: fall.n });
    fall = null;
    setTimeout(() => {
      stack.forEach((s, i) => { const y = PLATE() - DH() * .42 - i * STEP() + cam; debris.push({ x: s.x + sway * Math.pow(i, 1.35) * 2.2, y, vx: rnd(-220, 220), vy: rnd(-260, -60), r: 0, vr: rnd(-7, 7), n: s.n }); });
      stack = [];
      if (score > best) { best = score; try { localStorage.setItem('h8-tour', best); } catch (e) { } }
      msg.innerHTML = score > 0 && score === best ? `Nouveau record&nbsp;!<br>${score} donut${score > 1 ? 's' : ''}` : `Patatras&nbsp;!<br>${score} donut${score > 1 ? 's' : ''}`;
      bestEl.textContent = 'record ' + best; over.hidden = false;
      anim(over, [{ opacity: 0 }, { opacity: 1 }], { duration: 300 });
    }, 320 * state.K);
  }
  loop(el, dt => {
    t += dt; sw += dt;
    if (!stack.length && mode === 'play') reset();
    swayV += (-sway * 26 - swayV * 2.6) * dt; sway += swayV * dt;
    const camT = Math.max(0, (stack.length - 1) * STEP() - H * .42); cam += (camT - cam) * Math.min(1, dt * 3);
    if (fall) {
      fall.vy += 2200 * dt; fall.y += fall.vy * dt;
      const land = PLATE() - DH() * .42 - stack.length * STEP() + cam;
      if (fall.y >= land) {
        const dx = fall.x - topX();
        if (Math.abs(dx) > DW() * .62) lose(dx);
        else {
          let x = stack[stack.length - 1].x + dx, perfect = Math.abs(dx) < 6;
          if (perfect) { x = stack[stack.length - 1].x; const r = el.getBoundingClientRect(); burst(r.left + fall.x, r.top + land, 22, { power: .9 }); flash = { txt: pick(['Parfait !', 'Pile !', 'Au poil !']), t: 0, x: fall.x, y: land }; }
          stack.push({ x, n: fall.n, sq: 1 }); swayV += dx * .5 / Math.sqrt(stack.length);
          score++; sc.textContent = score; anim(sc, [{ transform: 'scale(1.35)' }, { transform: 'none' }], { duration: 400, easing: SPRING });
          fall = null;
        }
      }
    }
    debris = debris.filter(d => { d.vy += 1500 * dt; d.x += d.vx * dt; d.y += d.vy * dt; d.r += d.vr * dt; return d.y < H + 120; });
    const { ctx } = fit(cv, W, H); ctx.clearRect(0, 0, W, H);
    const dw = DW(), dh = DH();
    // assiette
    const py = PLATE() + cam;
    if (py < H + 40) { ctx.fillStyle = '#fff'; ctx.strokeStyle = '#1C1A5E'; ctx.lineWidth = 3; ctx.beginPath(); ctx.ellipse(W / 2, py + 6, dw * .95, 13, 0, 0, 7); ctx.fill(); ctx.stroke(); ctx.fillStyle = 'rgba(28,26,94,.12)'; ctx.beginPath(); ctx.ellipse(W / 2, py + 4, dw * .7, 7, 0, 0, 7); ctx.fill(); }
    stack.forEach((s, i) => {
      s.sq = Math.max(0, s.sq - dt * 3);
      const x = s.x + sway * Math.pow(i, 1.35) * 2.2, y = PLATE() - dh * .42 - i * STEP() + cam, q = Math.sin(s.sq * Math.PI) * .14;
      if (y < -dh) return;
      ctx.drawImage(img(s.n), x - dw * (1 + q) / 2, y - dh * (1 - q) / 2 + dh * q * .4, dw * (1 + q), dh * (1 - q));
    });
    for (const d of debris) { ctx.save(); ctx.translate(d.x, d.y); ctx.rotate(d.r); ctx.drawImage(img(d.n), -dw / 2, -dh / 2, dw, dh); ctx.restore(); }
    if (fall) ctx.drawImage(img(fall.n), fall.x - dw / 2, fall.y - dh / 2, dw, dh);
    // tentacule qui balance le prochain donut
    const [tx, ty] = tip();
    if (hold && hold.show && mode === 'play') ctx.drawImage(img(hold.n), tx - dw / 2, ty + dh * .42 - dh / 2, dw, dh);
    const pts = []; for (let i = 0; i <= 14; i++) { const u = i / 14, a = 1 - u; pts.push([a * a * a * (W / 2) + 3 * a * a * u * (W / 2) + 3 * a * u * u * tx + u * u * u * tx, a * a * a * -30 + 3 * a * a * u * 30 + 3 * a * u * u * (ty - 40) + u * u * u * (ty + 6)]); }
    drawTentacle(ctx, pts, { w0: 26, fill: '#FC8CBE', stroke: '#1C1A5E', lw: 3, sucker: '#FFF0F6', side: tx > W / 2 ? 1 : -1, tip: 7 });
    if (flash) { flash.t += dt; const a = 1 - flash.t / .9; if (a <= 0) flash = null; else { ctx.globalAlpha = a; ctx.font = '700 22px Fredoka'; ctx.textAlign = 'center'; ctx.fillStyle = '#F7D564'; ctx.fillText(flash.txt, flash.x, flash.y - 40 - flash.t * 30); ctx.globalAlpha = 1; } }
    if (score === 0 && mode === 'play' && !fall) { ctx.font = '600 15px Fredoka'; ctx.textAlign = 'center'; ctx.fillStyle = 'rgba(255,246,236,.75)'; ctx.fillText('Clique pour lâcher le donut', W / 2, H * .5); }
  });
})();

/* ===================== 19 · NOTE EN DONUTS ===================== */
(() => {
  const wrap = $('#rate'), chef = $('#rChef'), bub = $('#rBub'), avgEl = $('#rAvg'), nEl = $('#rN');
  const MO = ['m-oups', 'm-classique', 'm-oeuf', 'm-coucou', 'm-miam'], TX = ['Bof… pas pour moi', 'Mouais, ça va', 'Pas mal du tout !', 'Trop bon !', 'Le meilleur du monde !'];
  let val = 0, hov = 0, n = 1283, sum = 4.2 * 1283, shown = 4.2;
  const btns = [0, 1, 2, 3, 4].map(i => {
    const b = document.createElement('button'); b.className = 'rd'; b.setAttribute('role', 'radio'); b.setAttribute('aria-checked', 'false');
    b.setAttribute('aria-label', `${i + 1} donut${i ? 's' : ''} sur 5`); b.tabIndex = i ? -1 : 0;
    b.innerHTML = `<img src="assets/${['d-09', 'd-05', 'd-12', 'd-11', 'd-02'][i]}.svg" alt="">`; wrap.appendChild(b); return b;
  });
  const paint = () => btns.forEach((b, i) => { b.classList.toggle('on', i < val); b.classList.toggle('hov', i < hov); b.setAttribute('aria-checked', i === val - 1); b.tabIndex = (val ? i === val - 1 : i === 0) ? 0 : -1; });
  async function rate(v) {
    const first = !val, prev = val; val = v; paint();
    btns.slice(0, v).forEach((b, k) => anim($('img', b), [{ transform: 'none' }, { transform: 'translateY(-22px) rotate(-14deg) scale(1.12)', offset: .4 }, { transform: 'translateY(2px) scale(1.08,.9)', offset: .75 }, { transform: 'none' }], { duration: 520, delay: k * 70, easing: 'ease-out' }));
    setTimeout(() => burstEl(btns[v - 1], 10 + v * 5, { power: .6 + v * .12 }), (v - 1) * 70 * state.K + 160);
    await anim(chef, [{ transform: 'none' }, { transform: 'scale(1.1,.86)' }], { duration: 140, easing: 'ease-in' }).finished;
    chef.src = `assets/${MO[v - 1]}.svg`; bub.textContent = TX[v - 1];
    anim(chef, [{ transform: 'scale(1.1,.86)' }, { transform: 'none' }], { duration: 600, easing: SPRING });
    anim(bub, [{ transform: 'scale(.6) rotate(-6deg)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 480, easing: SPRING });
    if (first) { n++; nEl.textContent = n.toLocaleString('fr-FR'); }
    sum += v - prev;
    const from = shown, to = sum / n;
    tween(700, p => { shown = lerp(from, to, ease.out(p)); avgEl.textContent = shown.toFixed(1).replace('.', ','); });
  }
  btns.forEach((b, i) => {
    b.addEventListener('pointerenter', () => { hov = i + 1; paint(); });
    b.addEventListener('click', () => rate(i + 1));
  });
  wrap.addEventListener('pointerleave', () => { hov = 0; paint(); });
  wrap.addEventListener('keydown', e => {
    const d = { ArrowRight: 1, ArrowUp: 1, ArrowLeft: -1, ArrowDown: -1 }[e.key]; if (!d) return;
    e.preventDefault(); const v = clamp((val || 0) + d, 1, 5); rate(v); btns[v - 1].focus();
  });
})();

/* ===================== 20 · TABLETTE À GRATTER ===================== */
(() => {
  const tk = $('#ticket'), cv = $('canvas', tk), prize = $('.prize', tk), btn = $('#newBar');
  let ctx, W, H, D, done = false, last = null, n = 0, down = false, gone = null;
  function bar() {
    const f = fit(cv); ctx = f.ctx; W = f.w; H = f.h; D = f.d; done = false; last = null; n = 0;
    gone && gone.cancel(); gone = null;
    ctx.globalCompositeOperation = 'source-over';
    const g = ctx.createLinearGradient(0, 0, W, H); g.addColorStop(0, '#74391F'); g.addColorStop(1, '#4A2315');
    ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    const cols = 5, rows = 3, pad = 7, cw = (W - pad * (cols + 1)) / cols, ch = (H - pad * (rows + 1)) / rows;
    for (let r = 0; r < rows; r++) for (let c = 0; c < cols; c++) {
      const x = pad + c * (cw + pad), y = pad + r * (ch + pad);
      ctx.fillStyle = '#5E2D1A'; ctx.beginPath(); ctx.roundRect(x, y, cw, ch, 6); ctx.fill();
      ctx.lineWidth = 2.5; ctx.strokeStyle = 'rgba(255,214,182,.28)'; ctx.beginPath(); ctx.moveTo(x + 4, y + ch - 3); ctx.lineTo(x + 3, y + 3); ctx.lineTo(x + cw - 3, y + 4); ctx.stroke();
      ctx.strokeStyle = 'rgba(0,0,0,.35)'; ctx.beginPath(); ctx.moveTo(x + cw - 2, y + 5); ctx.lineTo(x + cw - 3, y + ch - 2); ctx.lineTo(x + 5, y + ch - 2); ctx.stroke();
    }
    ctx.font = `700 ${Math.round(W * .085)}px Fredoka`; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    ctx.fillStyle = 'rgba(0,0,0,.35)'; ctx.fillText('GRATTE-MOI', W / 2 + 1.5, H / 2 + 2);
    ctx.fillStyle = 'rgba(255,220,192,.55)'; ctx.fillText('GRATTE-MOI', W / 2, H / 2);
  }
  function scratch(e) {
    if (done) return;
    const q = local(e, cv);
    ctx.globalCompositeOperation = 'destination-out'; ctx.lineCap = ctx.lineJoin = 'round'; ctx.lineWidth = 44;
    ctx.beginPath(); if (last) ctx.moveTo(last.x, last.y); else ctx.moveTo(q.x - .1, q.y); ctx.lineTo(q.x, q.y); ctx.stroke();
    if (!last || Math.hypot(q.x - last.x, q.y - last.y) > 14) burst(e.clientX, e.clientY, 3, { shape: 'crumb', colors: ['#5B2C19', '#74391F', '#3B1A0D'], power: .45, spread: .5, dir: Math.PI / 2 });
    last = q;
    if (++n % 8 === 0) check();
  }
  function check() {
    const d = ctx.getImageData(0, 0, cv.width, cv.height).data; let c = 0, tot = 0;
    for (let i = 3; i < d.length; i += 4 * 24) { tot++; if (d[i] < 40) c++; }
    if (c / tot > .5) melt();
  }
  function melt() {
    done = true;
    gone = anim(cv, [{ transform: 'none', opacity: 1, filter: 'none' }, { transform: 'translateY(14px) scaleY(1.08)', opacity: .85, offset: .4 }, { transform: 'translateY(60px) scaleY(1.4)', opacity: 0, filter: 'blur(3px)' }], { duration: 950, easing: 'ease-in', fill: 'forwards' });
    burstEl(tk, 46, { power: 1.3 });
    anim(prize, [{ transform: 'scale(1)' }, { transform: 'scale(1.06) rotate(-1deg)' }, { transform: 'none' }], { duration: 600, delay: 300, easing: SPRING });
  }
  cv.addEventListener('pointerdown', e => { down = true; last = null; cv.setPointerCapture(e.pointerId); scratch(e); });
  cv.addEventListener('pointermove', e => { if (down) scratch(e); });
  const up = () => { down = false; last = null; };
  cv.addEventListener('pointerup', up); cv.addEventListener('pointercancel', up);
  btn.addEventListener('click', () => { bar(); anim(cv, [{ transform: 'translateY(-105%)' }, { transform: 'none' }], { duration: 650, easing: SPRING }); });
  document.fonts.ready.then(bar);
  let lw = 0; new ResizeObserver(() => { if (Math.abs(tk.clientWidth - lw) > 2) { lw = tk.clientWidth; bar(); } }).observe(tk);
})();
}
