/* Labo Huit mains · vol. 3 Chou'zy — 02 à 11 : mascotte, boutons, champs, étoiles, cadres, vitrine */
{
const { $, $$, rnd, pick, clamp, lerp, ease, fit, loop, local, burst, burstEl, RM, state, anim, SPRING, OUT, wait, tween, Goo } = H8;
const { COL, CRUMBS, pat, ready, mood, blinker } = CZ;
const NS = 'http://www.w3.org/2000/svg';

/* ===================== 02 · HUMEURS ===================== */
(() => {
  const logo = $('#moodLogo'), zz = $('#zz'), chips = $$('#f-moods .chip');
  let cur = 'ravi';
  chips.forEach(c => c.addEventListener('click', () => {
    if (c.dataset.m === cur) { logo.classList.remove('hop'); void logo.offsetWidth; logo.classList.add('hop'); return; }
    cur = c.dataset.m; chips.forEach(o => o.setAttribute('aria-checked', o === c));
    mood(logo, cur); zz.classList.toggle('on', cur === 'dodo');
    if (cur === 'gourmand') { const r = logo.getBoundingClientRect(); burst(r.left + r.width / 2, r.top + r.height * .55, 16, { shape: 'crumb', colors: CRUMBS, power: .7 }); }
  }));
  blinker(logo, () => cur);
})();

/* ===================== 03 · CHARGEMENT AU FAVICON ===================== */
(() => {
  const box = $('#favload'), cv = $('canvas', box), pct = $('#favPct'), btn = $('#favGo');
  const S = 200, k = S / 480;
  let sil = null, tents = [], p = 0, goal = 0, t = 0, bubbles = [], running = false, mask = null, liq = null;
  Promise.resolve("<svg width=\"480\" height=\"480\" viewBox=\"0 0 480 480\" fill=\"none\" xmlns=\"http://www.w3.org/2000/svg\">\n<g>\n<circle cx=\"240\" cy=\"240\" r=\"240\" fill=\"#432617\"/>\n<circle cx=\"240\" cy=\"240\" r=\"218\" fill=\"#F1E2C8\"/>\n<path d=\"M240.212 57C264.061 57 284.479 71.6925 292.908 92.5195C318.783 92.8434 339.659 113.92 339.659 139.872C339.659 154.273 333.228 167.171 323.084 175.856V300.881C267.836 315.087 212.588 315.087 157.34 300.881V175.856C147.196 167.171 140.766 154.273 140.766 139.872C140.766 113.921 161.64 92.8442 187.515 92.5195C195.944 71.6923 216.362 57.0001 240.212 57Z\" fill=\"#432617\"/>\n<g>\n<path d=\"M161.27 287.992C159.492 288.266 154.02 289.223 150.463 289.907C146.906 290.591 143.349 291.412 139.656 291.823C136.099 292.233 132.542 292.507 129.123 292.233C125.566 291.823 122.009 290.865 118.726 289.634C115.443 288.266 112.296 286.488 109.424 284.299C106.688 282.11 104.089 279.374 102.037 276.638C99.9846 273.765 98.2062 270.482 97.1118 267.199C95.8806 263.916 95.0599 260.222 94.7863 256.802C94.6495 253.246 94.7863 249.415 95.6071 246.132C96.4278 242.712 97.5222 238.882 99.711 236.556C101.9 234.094 105.73 232.179 108.876 232.042C112.023 231.768 116.264 233 118.589 235.052\" stroke-width=\"17\" stroke-linecap=\"round\" stroke=\"#432617\"/>\n<path d=\"M188.629 304.408C187.672 305.913 184.799 310.564 182.884 313.71C180.832 316.72 178.917 319.866 177.002 323.013C175.086 326.022 173.171 329.169 171.256 332.315C169.204 335.324 167.563 338.608 165.1 341.207C162.638 343.943 159.765 346.405 156.619 348.047C153.472 349.825 149.916 351.193 146.359 351.74C142.802 352.424 138.972 352.424 135.415 351.877C131.858 351.33 128.302 350.235 125.155 348.457C122.009 346.816 118.452 344.627 116.4 341.891C114.485 339.155 112.843 335.051 113.254 331.905C113.664 328.895 116.127 324.791 118.726 323.149\" stroke-width=\"17\" stroke-linecap=\"round\" stroke=\"#432617\"/>\n<path d=\"M218.725 309.88C218.452 311.658 217.904 317.13 217.357 320.687C216.947 324.381 216.536 327.937 216.126 331.631C215.579 335.188 215.168 338.881 214.758 342.438C214.348 346.131 213.8 349.688 213.39 353.382C212.98 356.939 212.569 360.632 212.022 364.189C211.612 367.746 211.612 371.576 210.517 374.996C209.56 378.279 207.918 381.836 205.593 384.298C203.267 386.897 199.984 389.086 196.837 390.317C193.554 391.412 189.724 391.822 186.304 391.412C182.884 390.864 179.191 389.36 176.455 387.444C173.719 385.392 170.436 382.109 169.752 379.1C169.204 376.09 170.436 371.302 172.487 369.25\" stroke-width=\"17\" stroke-linecap=\"round\" stroke=\"#432617\"/>\n<path d=\"M319.956 287.992C321.734 288.266 327.206 289.223 330.763 289.907C334.319 290.591 337.876 291.412 341.57 291.823C345.126 292.233 348.683 292.507 352.103 292.233C355.66 291.823 359.216 290.865 362.5 289.634C365.783 288.266 368.929 286.488 371.802 284.299C374.538 282.11 377.137 279.374 379.189 276.638C381.241 273.765 383.019 270.482 384.114 267.199C385.345 263.916 386.166 260.222 386.439 256.802C386.576 253.246 386.439 249.415 385.618 246.132C384.798 242.712 383.703 238.882 381.515 236.556C379.326 234.094 375.495 232.179 372.349 232.042C369.203 231.768 364.962 233 362.636 235.052\" stroke-width=\"17\" stroke-linecap=\"round\" stroke=\"#432617\"/>\n<path d=\"M292.596 304.408C293.554 305.913 296.426 310.564 298.341 313.71C300.393 316.72 302.309 319.866 304.224 323.013C306.139 326.022 308.054 329.169 309.969 332.315C312.021 335.324 313.663 338.608 316.125 341.207C318.588 343.943 321.46 346.405 324.607 348.047C327.753 349.825 331.31 351.193 334.866 351.74C338.423 352.424 342.254 352.424 345.81 351.877C349.367 351.33 352.924 350.235 356.07 348.457C359.216 346.816 362.773 344.627 364.825 341.891C366.74 339.155 368.382 335.051 367.972 331.905C367.561 328.895 365.099 324.791 362.5 323.149\" stroke-width=\"17\" stroke-linecap=\"round\" stroke=\"#432617\"/>\n<path d=\"M262.5 309.88C262.774 311.658 263.321 317.13 263.868 320.687C264.279 324.381 264.689 327.937 265.1 331.631C265.647 335.188 266.057 338.881 266.468 342.438C266.878 346.131 267.425 349.688 267.836 353.382C268.246 356.939 268.656 360.632 269.204 364.189C269.614 367.746 269.614 371.576 270.708 374.996C271.666 378.279 273.307 381.836 275.633 384.298C277.959 386.897 281.242 389.086 284.388 390.317C287.671 391.412 291.502 391.822 294.922 391.412C298.341 390.864 302.035 389.36 304.771 387.444C307.507 385.392 310.79 382.109 311.474 379.1C312.021 376.09 310.79 371.302 308.738 369.25\" stroke-width=\"17\" stroke-linecap=\"round\" stroke=\"#432617\"/>\n</g>\n</g>\n</svg>\n").then(txt => {
    const doc = new DOMParser().parseFromString(txt, 'image/svg+xml'), paths = [...doc.querySelectorAll('path')];
    sil = new Path2D(paths[0].getAttribute('d'));
    tents = paths.slice(1).map(q => ({ p: new Path2D(q.getAttribute('d')), w: +(q.getAttribute('stroke-width') || 0), fill: q.getAttribute('fill') }));
    start();
  });
  const off = () => { const c = document.createElement('canvas'); c.width = c.height = S * 2; const x = c.getContext('2d'); x.setTransform(2, 0, 0, 2, 0, 0); return [c, x]; };
  const shape = (x, col) => {
    x.save(); x.scale(k, k); x.fillStyle = col; x.strokeStyle = col; x.lineCap = 'round'; x.lineJoin = 'round';
    x.fill(sil); for (const q of tents) { if (q.w) { x.lineWidth = q.w; x.stroke(q.p); } if (q.fill && q.fill !== 'none') x.fill(q.p); }
    x.restore();
  };
  async function start() {
    if (!sil || running) return; running = true; p = 0; goal = 0; box.classList.remove('done');
    while (goal < 100) { await wait(rnd(120, 420)); goal = Math.min(100, goal + rnd(6, 22)); }
    await wait(500);
    box.classList.add('done');
    const r = box.getBoundingClientRect(); burst(r.left + r.width / 2, r.top + r.height * .3, 22, { shape: 'crumb', colors: [COL.citron, COL.doree, COL.lait], power: 1 });
    running = false;
  }
  btn.addEventListener('click', start);
  loop(box, dt => {
    if (!sil) return;
    t += dt; p += (goal - p) * Math.min(1, dt * 3);
    pct.textContent = Math.round(p) + ' %';
    const { ctx } = fit(cv, S, S); ctx.clearRect(0, 0, S, S);
    ctx.fillStyle = COL.noir; ctx.beginPath(); ctx.arc(S / 2, S / 2, S / 2, 0, 7); ctx.fill();
    ctx.fillStyle = '#F1E2C8'; ctx.beginPath(); ctx.arc(S / 2, S / 2, S / 2 - 9, 0, 7); ctx.fill();
    shape(ctx, COL.pate);
    if (!mask) { [mask] = off(); shape(mask.getContext('2d'), '#000'); liq = off(); }
    const [lc, lx] = liq; lx.setTransform(2, 0, 0, 2, 0, 0); lx.globalCompositeOperation = 'source-over'; lx.clearRect(0, 0, S, S);
    const top = 36, bot = 172, y0 = bot - (bot - top) * p / 100;
    const wv = x => y0 + (RM.matches ? 0 : 4 * Math.sin(x * .07 + t * 3) + 2.5 * Math.sin(x * .13 - t * 2.1));
    const g = lx.createLinearGradient(0, y0, 0, bot); g.addColorStop(0, '#7A4A2E'); g.addColorStop(.3, COL.lait); g.addColorStop(1, COL.noir);
    lx.fillStyle = g; lx.beginPath(); lx.moveTo(0, S); for (let x = 0; x <= S; x += 4) lx.lineTo(x, wv(x)); lx.lineTo(S, S); lx.fill();
    lx.strokeStyle = 'rgba(241,226,200,.55)'; lx.lineWidth = 3; lx.lineCap = 'round'; lx.beginPath(); for (let x = 60; x <= 140; x += 4) { const y = wv(x) + 5; x > 60 ? lx.lineTo(x, y) : lx.moveTo(x, y); } lx.stroke();
    if (p > 4 && Math.random() < dt * 4) bubbles.push({ x: rnd(80, 120), y: bot, r: rnd(2, 4), s: rnd(20, 40) });
    bubbles = bubbles.filter(b => { b.y -= b.s * dt; if (b.y < wv(b.x) + 3) return false; lx.strokeStyle = 'rgba(241,226,200,.6)'; lx.lineWidth = 1.5; lx.beginPath(); lx.arc(b.x + Math.sin(t * 4 + b.y) * 1.5, b.y, b.r, 0, 7); lx.stroke(); return true; });
    lx.setTransform(1, 0, 0, 1, 0, 0); lx.globalCompositeOperation = 'destination-in'; lx.drawImage(mask, 0, 0);
    ctx.drawImage(lc, 0, 0, S, S);
  });
})();

/* ===================== 04 · LETTRES EN PÂTE ===================== */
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
    const up = () => { if (drag && drag.i === i) { drag = null; L.el.classList.remove('grab'); const r = L.el.getBoundingClientRect(); if (Math.hypot(L.x, L.y) > 60) burst(r.left + r.width / 2, r.top + r.height / 2, 8, { shape: 'crumb', colors: [COL.doree, COL.pate], power: .5 }); } };
    L.el.addEventListener('pointerup', up); L.el.addEventListener('pointercancel', up);
  });
  // une lettre qui s'étire toute seule de temps en temps, pour inviter à jouer
  (async () => { while (true) { await wait(rnd(2600, 4200)); if (drag || RM.matches) continue; const L = pick(S); L.vy -= rnd(500, 800); L.vx += rnd(-200, 200); } })();
  loop(p, dt => {
    const h = Math.min(dt, 1 / 30);
    S.forEach((L, i) => {
      if (!(drag && drag.i === i)) {
        let tx = 0, ty = 0;
        if (drag) { const k = [0, .34, .13][Math.abs(i - drag.i)] || 0; tx = S[drag.i].x * k; ty = S[drag.i].y * k; }
        L.vx += ((tx - L.x) * 260 - L.vx * 8) * h; L.vy += ((ty - L.y) * 260 - L.vy * 8) * h; L.x += L.vx * h; L.y += L.vy * h;
      }
      const len = Math.hypot(L.x, L.y);
      if (len < .05 && Math.abs(L.vx) + Math.abs(L.vy) < .05) { if (!L.rest) { L.el.style.transform = ''; L.rest = true; } return; }
      L.rest = false;
      const s = 1 + len / (L.w * 1.15), th = Math.atan2(L.y, L.x);
      L.el.style.transform = `translate(${L.x * .42}px,${L.y * .42}px) rotate(${th}rad) scale(${s},${1 / Math.pow(s, .33)}) rotate(${-th}rad)`;
    });
  });
})();

/* ===================== 05 · BOUTONS NAPPAGE ===================== */
(() => {
  const el = $('#btns'), btns = $$('.nb', el);
  const solids = () => { const hr = el.getBoundingClientRect(); return btns.map(b => { const r = b.getBoundingClientRect(); return { l: r.left - hr.left + 10, r: r.right - hr.left - 10, t: r.top - hr.top + 1, b: r.bottom - hr.top }; }); };
  const goo = new Goo(el, { solids, drainAfter: 1.4, drain: .3 });
  const NAP = { choc: COL.doree, citron: COL.lait, creme: COL.noir };
  btns.forEach(b => {
    b.style.overflow = 'hidden';
    const col = NAP[[...b.classList].find(c => NAP[c])], svg = document.createElementNS(NS, 'svg'), path = document.createElementNS(NS, 'path');
    svg.setAttribute('class', 'drip'); path.setAttribute('fill', col); svg.appendChild(path); b.prepend(svg);
    const D = Array.from({ length: 7 }, (_, i) => ({ f: (i + .5) / 7 + rnd(-.04, .04), w: rnd(10, 16), L: rnd(8, 22), ph: rnd(0, 6) }));
    let g = 0, tg = 0, t = 0, run = false;
    const draw = () => {
      const W = b.offsetWidth + 6, band = 9 * g;
      svg.setAttribute('viewBox', `0 0 ${W} 70`);
      if (g < .01) { path.setAttribute('d', ''); return; }
      let d = `M0 0H${W}V${band}`;
      for (let i = D.length - 1; i >= 0; i--) { const q = D[i], x = q.f * W, r = q.w / 2 * Math.min(1, g * 1.4), L = (q.L + 3 * Math.sin(t * 2 + q.ph)) * ease.out(g); d += `L${(x + r + 5).toFixed(1)} ${band}Q${(x + r).toFixed(1)} ${band} ${(x + r).toFixed(1)} ${(band + 5).toFixed(1)}V${(band + L).toFixed(1)}a${r} ${r} 0 0 1 ${-2 * r} 0V${(band + 5).toFixed(1)}Q${(x - r).toFixed(1)} ${band} ${(x - r - 5).toFixed(1)} ${band}`; }
      path.setAttribute('d', d + `L0 ${band}Z`);
    };
    const tick = now => { t = now / 1000; g += (tg - g) * .12; draw(); if (Math.abs(tg - g) > .002 || tg) requestAnimationFrame(tick); else run = false; };
    const go = v => { tg = v; if (!run) { run = true; requestAnimationFrame(tick); } };
    b.addEventListener('pointerenter', () => go(1)); b.addEventListener('pointerleave', () => go(0));
    b.addEventListener('focus', () => go(1)); b.addEventListener('blur', () => go(0));
    draw();
    const c = b.dataset.c, lab = $('span', b), txt = lab.innerHTML;
    b.addEventListener('click', e => {
      goo.o.poolColor = c;
      const hr = el.getBoundingClientRect(), r = b.getBoundingClientRect(), x = (e.clientX || r.left + r.width / 2) - hr.left, top = r.top - hr.top;
      for (let i = 0; i < 22; i++) { const a = -Math.PI / 2 + rnd(-1, 1) * 1.05, sp = rnd(280, 620); goo.emit(x + rnd(-24, 24), top - 5, Math.cos(a) * sp * .9, Math.sin(a) * sp, rnd(4.5, 11), c); }
      goo.emit(x, top - 8, rnd(-15, 15), -rnd(620, 700), 9, c);
      const w = document.createElement('span'); w.className = 'wave'; w.style.left = (e.clientX ? e.clientX - r.left : r.width / 2) + 'px'; w.style.top = (e.clientY ? e.clientY - r.top : r.height / 2) + 'px'; b.appendChild(w);
      anim(w, [{ transform: 'scale(0)', opacity: 1 }, { transform: 'scale(22)', opacity: 0 }], { duration: 650, easing: OUT }).finished.then(() => w.remove());
      lab.textContent = pick(['Splash !', 'Miam !', 'Hop !']); clearTimeout(b._t); b._t = setTimeout(() => lab.innerHTML = txt, 900 * state.K);
    });
  });
})();

/* ===================== 06 · CHAMP À TENTACULE ===================== */
(() => {
  const box = $('#mail'), form = $('#mailForm'), inp = $('#mailIn'), msg = $('#mailMsg'), cro = $('#crochet');
  const ok = v => /^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i.test(v.trim());
  const upd = () => { box.classList.toggle('typing', inp.value.length > 0 && !ok(inp.value)); box.classList.toggle('ok', ok(inp.value)); };
  inp.addEventListener('input', upd);
  inp.addEventListener('focus', () => { if (!inp.value) box.classList.add('typing'); });
  inp.addEventListener('blur', () => { if (!inp.value) box.classList.remove('typing'); });
  form.addEventListener('submit', async e => {
    e.preventDefault();
    if (!ok(inp.value)) { inp.classList.remove('bad'); void inp.offsetWidth; inp.classList.add('bad'); msg.textContent = "Il manque un petit bout à l'adresse."; return; }
    const br = box.getBoundingClientRect(), ir = inp.getBoundingClientRect(), cr = cro.getBoundingClientRect();
    const env = document.createElement('span'); env.className = 'env'; box.appendChild(env);
    const x0 = ir.left - br.left + ir.width / 2 - 23, y0 = ir.top - br.top, x1 = cr.left - br.left + cr.width * .3, y1 = cr.top - br.top + 4;
    await anim(env, [{ transform: `translate(${x0}px,${y0}px) scale(.4) rotate(0)` }, { transform: `translate(${(x0 + x1) / 2}px,${Math.min(y0, y1) - 60}px) scale(1.1) rotate(-20deg)`, offset: .5 }, { transform: `translate(${x1}px,${y1}px) scale(1) rotate(8deg)` }], { duration: 650, easing: 'cubic-bezier(.3,.7,.4,1)', fill: 'forwards' }).finished;
    box.classList.remove('ok', 'typing');
    anim(env, [{ transform: `translate(${x1}px,${y1}px) rotate(8deg)`, opacity: 1 }, { transform: `translate(${x1}px,${y1 + 40}px) rotate(-6deg) scale(.7)`, opacity: 1, offset: .6 }, { transform: `translate(${x1}px,${y1 + 70}px) rotate(-6deg) scale(.5)`, opacity: 0 }], { duration: 650, easing: 'cubic-bezier(.5,-0.4,.7,1)', fill: 'forwards' }).finished.then(() => env.remove());
    msg.textContent = "C'est noté ! Première recette le 1er du mois.";
    anim(msg, [{ transform: 'translateY(6px)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 400, easing: SPRING });
    inp.value = '';
    setTimeout(() => { msg.textContent = ''; }, 4200 * state.K);
  });
})();

/* ===================== 07 · ÉTOILES DE PROGRESSION ===================== */
(() => {
  const row = $('#srow'), card = $('#scard'), m = $('#smsg'), dip = $('#diplome');
  const star = (cx, cy, R, r) => { let d = ''; for (let i = 0; i < 10; i++) { const a = -Math.PI / 2 + i * Math.PI / 5, q = i % 2 ? r : R; d += (i ? 'L' : 'M') + (cx + Math.cos(a) * q).toFixed(1) + ' ' + (cy + Math.sin(a) * q).toFixed(1); } return d + 'Z'; };
  const D = star(27, 28, 25, 11.5);
  const S = [0, 1, 2, 3].map(() => {
    const s = document.createElement('span'); s.className = 'sstar';
    s.innerHTML = `<svg viewBox="0 0 54 54" aria-hidden="true"><path d="${D}" fill="${COL.doree}" stroke="${COL.doree}" stroke-width="3" stroke-linejoin="round" transform="translate(3 3)"/><path d="${D}" fill="${COL.blanc}" stroke="${COL.noir}" stroke-width="3" stroke-linejoin="round"/><path class="fill" d="${D}" fill="${COL.citron}" stroke="${COL.noir}" stroke-width="3" stroke-linejoin="round"/></svg>`;
    row.appendChild(s); return s;
  });
  const TX = ['Aucun atelier pour l’instant', 'Première étoile, bien joué !', 'Deux étoiles, ça monte !', 'Encore 1 atelier avant le diplôme !', 'Diplôme obtenu, bravo Léon !'];
  let n = 0;
  const say = () => { m.textContent = TX[n]; anim(m, [{ opacity: 0, transform: 'translateY(6px)' }, { opacity: 1, transform: 'none' }], { duration: 380, easing: SPRING }); };
  $('#sAdd').addEventListener('click', async () => {
    if (n >= 4) { anim(card, [{ transform: 'rotate(-2deg)' }, { transform: 'rotate(-5deg) scale(1.03)' }, { transform: 'rotate(-2deg)' }], { duration: 400, easing: SPRING }); return; }
    const s = S[n]; n++; s.classList.add('on');
    anim(s, [{ transform: 'none' }, { transform: 'translateY(-14px) rotate(-20deg) scale(1.25)', offset: .4 }, { transform: 'none' }], { duration: 700, easing: 'ease-out' });
    const r = s.getBoundingClientRect(); burst(r.left + r.width / 2, r.top + r.height / 2, 16, { shape: 'crumb', colors: [COL.citron, COL.doree, COL.blanc], power: .8 });
    anim(card, [{ transform: 'rotate(-2deg)' }, { transform: 'rotate(1deg) scale(1.02)' }, { transform: 'rotate(-2deg)' }], { duration: 500, easing: SPRING });
    say();
    if (n === 4) {
      await wait(450);
      dip.setAttribute('aria-hidden', 'false');
      anim(dip, [{ transform: 'scale(2.4) rotate(-30deg)', opacity: 0 }, { transform: 'scale(.92) rotate(8deg)', opacity: 1, offset: .55 }, { transform: 'scale(1) rotate(6deg)', opacity: 1 }], { duration: 650, easing: 'cubic-bezier(.3,1.4,.6,1)', fill: 'forwards' });
      anim(card, [{ transform: 'rotate(-2deg)' }, { transform: 'rotate(-2deg) translateY(6px) scale(.98)' }, { transform: 'rotate(-2deg)' }], { duration: 300, delay: 300 });
      const cr = card.getBoundingClientRect(); setTimeout(() => burst(cr.right - 40, cr.top, 34, { shape: 'crumb', colors: [COL.citron, COL.doree, COL.lait], power: 1.3 }), 330 * state.K);
    }
  });
  $('#sReset').addEventListener('click', () => {
    n = 0; S.forEach(s => s.classList.remove('on'));
    dip.getAnimations().forEach(a => a.cancel()); dip.setAttribute('aria-hidden', 'true'); say();
  });
})();

/* ===================== 08 · CADRE TARTELETTE ===================== */
(() => {
  const fr = $('#tframe'), g = $('#feston'), im = $('#tImg'), wipe = $('#tWipe'), nm = $('#tName');
  const C = 150, R = 124, N = 16;
  let d = '';
  for (let i = 0; i < N; i++) {
    const a0 = i / N * Math.PI * 2, a1 = (i + 1) / N * Math.PI * 2, x0 = C + Math.cos(a0) * R, y0 = C + Math.sin(a0) * R, x1 = C + Math.cos(a1) * R, y1 = C + Math.sin(a1) * R, rr = Math.hypot(x1 - x0, y1 - y0) * .56;
    d += (i ? '' : `M${x0.toFixed(1)} ${y0.toFixed(1)}`) + `A${rr.toFixed(1)} ${rr.toFixed(1)} 0 0 1 ${x1.toFixed(1)} ${y1.toFixed(1)}`;
  }
  const pearls = Array.from({ length: N }, (_, i) => { const a = (i + .5) / N * Math.PI * 2; return `<circle cx="${(C + Math.cos(a) * (R + 8)).toFixed(1)}" cy="${(C + Math.sin(a) * (R + 8)).toFixed(1)}" r="5" fill="${COL.blanc}" stroke="${COL.noir}" stroke-width="2"/>`; }).join('');
  g.innerHTML = `<path d="${d}Z" fill="${COL.doree}" transform="translate(6 6)"/><path d="${d}Z" fill="${COL.doree}" stroke="${COL.noir}" stroke-width="3" stroke-linejoin="round"/>${pearls}<circle cx="150" cy="150" r="112" fill="${COL.pate}" stroke="${COL.noir}" stroke-width="3"/><circle cx="150" cy="150" r="107" fill="none" stroke="${COL.burly}" stroke-width="3" stroke-dasharray="3 9" stroke-linecap="round"/>`;
  g.style.transformBox = 'view-box'; g.style.transformOrigin = '150px 150px';
  const spin = anim(g, [{ transform: 'rotate(0)' }, { transform: 'rotate(360deg)' }], { duration: 60000, iterations: Infinity });
  fr.addEventListener('pointerenter', () => spin.updatePlaybackRate(6 / state.K)); fr.addEventListener('pointerleave', () => spin.updatePlaybackRate(1 / state.K));
  const PH = [['entremets-caramel', 'Entremets caramel'], ['tarte-pommes', 'Tarte aux pommes'], ['dome-chocolat', 'Dôme chocolat framboise'], ['entremets-pecan', 'Entremets noix de pécan'], ['eclairs', 'Éclairs du dimanche'], ['gateau-fruits', 'Gâteau aux fruits rouges']];
  PH.forEach(([f]) => { new Image().src = `assets/cz/ph-${f}.jpg`; });
  wipe.innerHTML = `<svg viewBox="0 0 200 200" preserveAspectRatio="none" style="width:100%;height:100%;display:block"><path fill="${COL.blanc}"/><path fill="${COL.creme}"/></svg>`;
  const [pA, pB] = $$('path', wipe);
  let k = 0, busy = false;
  const band = (top, bot, ph) => { let s = `M-5 ${top}`; for (let x = -5; x <= 205; x += 10) s += `L${x} ${(top + 7 * Math.sin(x * .05 + ph)).toFixed(1)}`; for (let x = 205; x >= -5; x -= 10) s += `L${x} ${(bot + 9 * Math.sin(x * .045 - ph * 1.3)).toFixed(1)}`; return s + 'Z'; };
  fr.addEventListener('click', async () => {
    if (busy) return; busy = true; k = (k + 1) % PH.length;
    await tween(520, p => { const e = ease.inOut(p); pB.setAttribute('d', band(lerp(215, -20, e), 230, p * 5)); pA.setAttribute('d', band(lerp(230, -10, Math.min(1, e * 1.05)), 230, p * 5 + 1)); });
    im.src = `assets/cz/ph-${PH[k][0]}.jpg`; im.alt = PH[k][1]; nm.textContent = PH[k][1];
    anim(nm, [{ transform: 'translateY(10px) rotate(-3deg)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 500, easing: SPRING });
    await tween(560, p => { const e = ease.inOut(p); pA.setAttribute('d', band(-30, lerp(230, -30, e), 5 + p * 5)); pB.setAttribute('d', band(-30, lerp(236, -20, Math.min(1, e * .96)), 6 + p * 5)); });
    pA.setAttribute('d', ''); pB.setAttribute('d', '');
    busy = false;
  });
})();

/* ===================== 09 · PHOTO À TENTACULE ===================== */
(() => {
  const N = 14, C = 60; let d = '';
  for (let i = 0; i < N * 2; i++) { const a = i / (N * 2) * Math.PI * 2, r = i % 2 ? 46 : 57; d += (i ? 'L' : 'M') + (C + Math.cos(a) * r).toFixed(1) + ' ' + (C + Math.sin(a) * r).toFixed(1); }
  const svg = $('#stk').ownerSVGElement;
  svg.innerHTML = `<path d="${d}Z" fill="${COL.doree}" stroke="${COL.doree}" stroke-width="3" stroke-linejoin="round" transform="translate(5 5)"/><path d="${d}Z" fill="${COL.citron}" stroke="${COL.noir}" stroke-width="3" stroke-linejoin="round"/>`;
  const pc = $('#pcard');
  pc.addEventListener('click', () => pc.classList.toggle('peek'));
})();

/* ===================== 10 · CARROUSEL PRÉSENTOIR ===================== */
(() => {
  const el = $('#carou'), ring = $('#ring'), nm = $('#cName'), ds = $('#cDesc');
  const D = [
    ['eclair', 'L’éclair chocolat', 'Crème légère, un quart de sucre en moins'],
    ['chou', 'Le chou à la crème', 'Pâte à choux et chantilly vanille'],
    ['tartelette', 'La tartelette framboise', 'Sablé, crème et framboises du jardin'],
    ['macaron-rose', 'Le macaron rose', 'Coque framboise, ganache blanche'],
    ['cookie', 'Le cookie', 'Pépites de chocolat noir, sucre complet'],
    ['madeleine', 'La madeleine', 'Miel de Champagne et zeste de citron'],
    ['croissant', 'Le croissant', 'Pur beurre, le goûter du dimanche'],
    ['cupcake', 'Le cupcake', 'Crème fouettée et framboise'],
    ['gateau', 'Le fraisier chocolat', 'Biscuit, crème et coulis de fraise'],
    ['cannele', 'Le cannelé', 'Caramélisé dehors, fondant dedans'],
    ['tarte-citron', 'La tarte citron', 'Meringue toastée, citron de saison'],
    ['millefeuille', 'Le mille-feuille', 'Feuilletage et crème vanille']
  ];
  const N = D.length, STEP = Math.PI * 2 / N;
  const items = D.map(([f, n]) => { const b = document.createElement('button'); b.className = 'cd'; b.type = 'button'; b.tabIndex = -1; b.setAttribute('aria-label', n); b.innerHTML = `<img src="${pat(f)}" alt="">`; ring.appendChild(b); return b; });
  let rot = 0, vel = 0, goal = null, drag = null, active = -1, idle = 0, hover = false, t = 0, bw = 150;
  const idx = r => ((Math.round(r / STEP) % N) + N) % N;
  const go = i => { const cur = rot / STEP; let d = ((i - cur) % N + N) % N; if (d > N / 2) d -= N; goal = rot + d * STEP; idle = 0; };
  const setActive = i => {
    if (i === active) return; active = i;
    nm.textContent = D[i][1]; ds.textContent = D[i][2];
    anim(nm, [{ transform: 'translateY(14px) rotate(-3deg)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 520, easing: SPRING });
    anim(ds, [{ opacity: 0 }, { opacity: 1 }], { duration: 400, delay: 80, fill: 'backwards' });
    anim($('img', items[i]), [{ transform: 'none' }, { transform: 'translateY(-26px) rotate(-8deg) scale(1.05,.95)', offset: .35 }, { transform: 'translateY(0) scale(1.1,.88)', offset: .65 }, { transform: 'none' }], { duration: 650, delay: 120, easing: 'ease-out' });
  };
  new ResizeObserver(() => { bw = items[0].offsetWidth || 150; }).observe(el);
  el.addEventListener('pointerenter', () => hover = true);
  el.addEventListener('pointerleave', () => hover = false);
  el.addEventListener('pointerdown', e => { if (e.target.closest('.carr')) return; drag = { x0: e.clientX, r0: rot, lx: e.clientX, lt: performance.now(), v: 0, moved: 0, on: e.target.closest('.cd') }; el.setPointerCapture(e.pointerId); goal = null; vel = 0; });
  el.addEventListener('pointermove', e => {
    if (!drag) return;
    const R = Math.min(el.clientWidth * .38, 380), now = performance.now();
    rot = drag.r0 - (e.clientX - drag.x0) / R * 1.1;
    drag.v = -(e.clientX - drag.lx) / R * 1.1 / Math.max(.008, (now - drag.lt) / 1000); drag.lx = e.clientX; drag.lt = now; drag.moved = Math.max(drag.moved, Math.abs(e.clientX - drag.x0));
  });
  const end = () => { if (!drag) return; if (drag.moved < 6 && drag.on) go(items.indexOf(drag.on)); else vel = clamp(drag.v, -14, 14); drag = null; idle = 0; };
  el.addEventListener('pointerup', end); el.addEventListener('pointercancel', end);
  $('#cPrev').addEventListener('click', () => go(active - 1));
  $('#cNext').addEventListener('click', () => go(active + 1));
  el.addEventListener('keydown', e => { if (e.key === 'ArrowLeft') { go(active - 1); e.preventDefault(); } if (e.key === 'ArrowRight') { go(active + 1); e.preventDefault(); } });
  loop(el, dt => {
    t += dt;
    if (!drag) {
      if (goal !== null) { vel += ((goal - rot) * 46 - vel * 10) * dt; if (Math.abs(goal - rot) < .0008 && Math.abs(vel) < .01) { rot = goal; goal = null; vel = 0; } }
      else if (Math.abs(vel) > .6) vel *= Math.pow(.18, dt);
      else { const tg = Math.round(rot / STEP) * STEP; vel += ((tg - rot) * 40 - vel * 9) * dt; }
      rot += vel * dt;
      if (!hover && !RM.matches) { idle += dt; if (idle > 3.4) go(active + 1); }
    }
    const w = el.clientWidth, h = el.clientHeight, R = Math.min(w * .38, 380), cy = h - 150, ry = Math.min(46, R * .14);
    items.forEach((b, i) => {
      const a = i * STEP - rot, x = Math.sin(a) * R, z = Math.cos(a), k = (z + 1) / 2;
      const s = lerp(.42, 1.08, k * k), y = cy + z * ry - bw + Math.sin(t * 2 + i) * 3 * k;
      b.style.transform = `translate(${(x - bw / 2).toFixed(1)}px,${y.toFixed(1)}px) scale(${s.toFixed(3)}) rotate(${(-x / R * 10).toFixed(2)}deg)`;
      b.style.zIndex = Math.round(k * 40);
      b.style.filter = `brightness(${lerp(.72, 1, k).toFixed(3)}) blur(${((1 - k) * 1.6).toFixed(2)}px)`;
    });
    setActive(idx(rot));
  });
})();

/* ===================== 11 · TABLETTE À GRATTER ===================== */
(() => {
  const tk = $('#ticket'), cv = $('canvas', tk), prize = $('.prize', tk), btn = $('#newBar');
  let ctx, W, H, done = false, last = null, n = 0, down = false, gone = null;
  function bar() {
    const f = fit(cv); ctx = f.ctx; W = f.w; H = f.h; done = false; last = null; n = 0;
    gone && gone.cancel(); gone = null;
    ctx.globalCompositeOperation = 'source-over';
    const g = ctx.createLinearGradient(0, 0, W, H); g.addColorStop(0, COL.lait); g.addColorStop(1, COL.noir);
    ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    const cols = W > 420 ? 6 : 4, rows = 3, pad = 8, cw = (W - pad * (cols + 1)) / cols, ch = (H - pad * (rows + 1)) / rows;
    for (let r = 0; r < rows; r++) for (let c = 0; c < cols; c++) {
      const x = pad + c * (cw + pad), y = pad + r * (ch + pad);
      ctx.fillStyle = '#4E2816'; ctx.beginPath(); ctx.roundRect(x, y, cw, ch, 7); ctx.fill();
      ctx.lineWidth = 3; ctx.strokeStyle = 'rgba(241,226,200,.22)'; ctx.beginPath(); ctx.moveTo(x + 4, y + ch - 4); ctx.lineTo(x + 4, y + 4); ctx.lineTo(x + cw - 4, y + 4); ctx.stroke();
      ctx.strokeStyle = 'rgba(0,0,0,.3)'; ctx.beginPath(); ctx.moveTo(x + cw - 3, y + 6); ctx.lineTo(x + cw - 3, y + ch - 3); ctx.lineTo(x + 6, y + ch - 3); ctx.stroke();
    }
    ctx.font = `800 ${Math.round(Math.min(W * .09, 52))}px "Baloo 2"`; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    ctx.fillStyle = COL.noir; ctx.fillText('GRATTE-MOI', W / 2 + 3, H / 2 + 5);
    ctx.fillStyle = COL.doree; ctx.fillText('GRATTE-MOI', W / 2, H / 2 + 2);
  }
  function scratch(e) {
    if (done) return;
    const q = local(e, cv);
    ctx.globalCompositeOperation = 'destination-out'; ctx.lineCap = ctx.lineJoin = 'round'; ctx.lineWidth = 44;
    ctx.beginPath(); if (last) ctx.moveTo(last.x, last.y); else ctx.moveTo(q.x - .1, q.y); ctx.lineTo(q.x, q.y); ctx.stroke();
    if (!last || Math.hypot(q.x - last.x, q.y - last.y) > 14) burst(e.clientX, e.clientY, 3, { shape: 'crumb', colors: [COL.lait, COL.noir, '#4E2816'], power: .45, spread: .5, dir: Math.PI / 2 });
    last = q;
    if (++n % 8 === 0) check();
  }
  function check() { const d = ctx.getImageData(0, 0, cv.width, cv.height).data; let c = 0, tot = 0; for (let i = 3; i < d.length; i += 4 * 24) { tot++; if (d[i] < 40) c++; } if (c / tot > .5) melt(); }
  function melt() {
    done = true;
    gone = anim(cv, [{ transform: 'none', opacity: 1, filter: 'none' }, { transform: 'translateY(14px) scaleY(1.08)', opacity: .85, offset: .4 }, { transform: 'translateY(60px) scaleY(1.4)', opacity: 0, filter: 'blur(3px)' }], { duration: 950, easing: 'ease-in', fill: 'forwards' });
    burstEl(tk, 40, { shape: 'crumb', colors: [COL.citron, COL.doree, COL.fram], power: 1.2 });
    anim(prize, [{ transform: 'scale(1)' }, { transform: 'scale(1.05) rotate(-1deg)' }, { transform: 'none' }], { duration: 600, delay: 300, easing: SPRING });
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
