/* Labo Huit mains · vol. 2 — manèges : 13 carrousel présentoir, 14 miam ou bof, 15 FAQ à tentacule */
{
const { $, $$, rnd, pick, clamp, lerp, ease, fit, loop, local, burst, burstEl, RM, state, anim, SPRING, OUT, wait, tween, curlLine, catmull } = H8;

/* ===================== 13 · CARROUSEL PRÉSENTOIR ===================== */
(() => {
  const el = $('#carou'), ring = $('#ring'), nm = $('#cName'), ds = $('#cDesc'), dots = $('#standDots');
  const D = [
    { f: 'd-09', n: 'La Barbe à papa', d: 'Glaçage rose, vermicelles au chocolat' },
    { f: 'd-06', n: 'Le Zèbre', d: 'Chocolat et vanille en rayures' },
    { f: 'd-11', n: 'Le Citron étoilé', d: 'Glaçage citron, étoiles lilas' },
    { f: 'd-05', n: 'La Framboise', d: 'Glaçage framboise, filet de chocolat' },
    { f: 'd-02', n: 'Le Tout-chocolat', d: 'Chocolat noir, bonbons et perles' },
    { f: 'd-08', n: 'Le Lilas', d: 'Glaçage lilas marbré, vermicelles' },
    { f: 'd-07', n: 'La Vanille', d: 'Crème vanille, vermicelles arc-en-ciel' },
    { f: 'd-10', n: 'Le Choco-fraise', d: 'Chocolat, coulis framboise, perles' }
  ];
  const N = D.length, STEP = Math.PI * 2 / N;
  const items = D.map((d, i) => {
    const b = document.createElement('button'); b.className = 'cd'; b.type = 'button'; b.tabIndex = -1;
    b.setAttribute('aria-label', d.n); b.innerHTML = `<span class="sh"></span><img src="assets/${d.f}.svg" alt="">`;
    ring.appendChild(b); return b;
  });
  let rot = 0, vel = 0, goal = null, drag = null, active = -1, idle = 0, hover = false, t = 0, bw = 150;
  const idx = r => ((Math.round(r / STEP) % N) + N) % N;
  const go = i => { const cur = rot / STEP; let d = ((i - cur) % N + N) % N; if (d > N / 2) d -= N; goal = rot + d * STEP; idle = 0; };
  const setActive = i => {
    if (i === active) return; active = i;
    nm.textContent = D[i].n; ds.textContent = D[i].d;
    anim(nm, [{ transform: 'translateY(14px) rotate(-3deg)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 520, easing: SPRING });
    anim(ds, [{ opacity: 0 }, { opacity: 1 }], { duration: 400, delay: 80, fill: 'backwards' });
  };
  new ResizeObserver(() => { bw = items[0].offsetWidth || 150; }).observe(el);
  el.addEventListener('pointerenter', () => hover = true);
  el.addEventListener('pointerleave', () => hover = false);
  el.addEventListener('pointerdown', e => {
    if (e.target.closest('.carr')) return;
    drag = { x0: e.clientX, r0: rot, lx: e.clientX, lt: performance.now(), v: 0, moved: 0, on: e.target.closest('.cd') };
    el.setPointerCapture(e.pointerId); goal = null; vel = 0;
  });
  el.addEventListener('pointermove', e => {
    if (!drag) return;
    const R = Math.min(el.clientWidth * .36, 360), now = performance.now();
    rot = drag.r0 - (e.clientX - drag.x0) / R * 1.1;
    drag.v = -(e.clientX - drag.lx) / R * 1.1 / Math.max(.008, (now - drag.lt) / 1000);
    drag.lx = e.clientX; drag.lt = now; drag.moved = Math.max(drag.moved, Math.abs(e.clientX - drag.x0));
  });
  const end = () => {
    if (!drag) return;
    if (drag.moved < 6 && drag.on) go(items.indexOf(drag.on));
    else vel = clamp(drag.v, -14, 14);
    drag = null; idle = 0;
  };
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
      if (!hover && !RM.matches) { idle += dt; if (idle > 3.6) go(active + 1); }
    }
    const w = el.clientWidth, h = el.clientHeight, R = Math.min(w * .36, 360), cy = h * .52, ry = Math.min(58, R * .2);
    items.forEach((b, i) => {
      const a = i * STEP - rot, x = Math.sin(a) * R, z = Math.cos(a), k = (z + 1) / 2;
      const s = lerp(.5, 1.12, k * k), y = cy + z * ry - bw * .55 + Math.sin(t * 2 + i) * 4 * k;
      b.style.transform = `translate(${x - bw / 2}px,${y}px) scale(${s}) rotate(${(-x / R * 10).toFixed(2)}deg)`;
      b.style.zIndex = Math.round(k * 40);
      b.style.filter = `brightness(${lerp(.7, 1, k).toFixed(3)}) saturate(${lerp(.65, 1, k).toFixed(3)}) blur(${((1 - k) * 1.8).toFixed(2)}px)`;
    });
    dots.style.strokeDashoffset = (rot / (Math.PI * 2) * 1100).toFixed(1);
    setActive(idx(rot));
  });
})();

/* ===================== 14 · MIAM OU BOF ===================== */
(() => {
  const deck = $('#deck'), tally = $('#tally');
  const R = [
    { i: 's-pizza', n: 'Pizza tentacules', m: ['30 min', 'Dès 5 ans'], bg: '#FFE3B8' },
    { i: 'g-cupcake', n: 'Cupcakes nuage', m: ['45 min', 'Dès 4 ans'], bg: '#FDDCEB' },
    { i: 's-makis', n: 'Makis arc-en-ciel', m: ['40 min', 'Dès 7 ans'], bg: '#D9F0E1' },
    { i: 's-burger', n: 'Mini burgers', m: ['35 min', 'Dès 6 ans'], bg: '#FFE9C7' },
    { i: 'g-cookie', n: 'Cookie géant', m: ['25 min', 'Dès 3 ans'], bg: '#F3E1FC' },
    { i: 's-croque', n: 'Croque rigolo', m: ['15 min', 'Dès 4 ans'], bg: '#DFF2FA' }
  ];
  let cards = [], miam = 0, bof = 0, busy = false;
  const upd = () => { tally.textContent = `${miam} miam · ${bof} bof`; };
  const pose = (c, k, animate) => {
    const tf = `translateY(${Math.min(k, 3) * 11}px) scale(${1 - Math.min(k, 3) * .05})`;
    c.style.zIndex = 100 - k; c.style.opacity = k > 3 ? 0 : 1;
    if (animate) anim(c, [{ transform: c.style.transform || tf }, { transform: tf }], { duration: 500, easing: SPRING });
    c.style.transform = tf;
  };
  function build(drop) {
    deck.innerHTML = '';
    cards = R.map((r, i) => {
      const c = document.createElement('div'); c.className = 'scard2';
      c.innerHTML = `<div class="ph" style="--bgc:${r.bg}"><img src="assets/${r.i}.svg" alt=""></div><h4>${r.n}</h4><div class="meta">${r.m.map(x => `<span>${x}</span>`).join('')}</div><span class="stamp miam">MIAM !</span><span class="stamp bof">BOF</span>`;
      deck.appendChild(c); return c;
    });
    cards.forEach((c, k) => { pose(c, k); if (drop) anim(c, [{ transform: `translate(${rnd(-60, 60)}px,-460px) rotate(${rnd(-30, 30)}deg)`, opacity: 0 }, { transform: c.style.transform, opacity: k > 3 ? 0 : 1 }], { duration: 700, delay: (cards.length - k) * 70, easing: SPRING, fill: 'backwards' }); });
    arm();
  }
  function empty() {
    const e = document.createElement('div'); e.className = 'empty';
    e.innerHTML = `<img src="assets/m-coucou.svg" alt=""><span>Tu as tout goûté&nbsp;!<br>${miam} miam, ${bof} bof</span><button class="kbtn2">Rebattre les cartes</button>`;
    deck.appendChild(e);
    anim(e, [{ transform: 'scale(.6)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 600, easing: SPRING });
    $('button', e).addEventListener('click', () => build(true));
  }
  async function fling(c, dir, from = { x: 0, y: 0, r: 0 }, vy = 0) {
    busy = true;
    const W = deck.clientWidth + 420, x = dir * W, y = from.y + vy * .25 + 40;
    $('.stamp.' + (dir > 0 ? 'miam' : 'bof'), c).style.opacity = 1;
    if (dir > 0) { miam++; burstEl(c, 30, { power: 1.2 }); } else bof++;
    upd();
    cards.shift();
    cards.forEach((n, k) => pose(n, k, true));
    await anim(c, [{ transform: `translate(${from.x}px,${from.y}px) rotate(${from.r}deg)` }, { transform: `translate(${x}px,${y}px) rotate(${dir * 42}deg)` }], { duration: 460, easing: 'cubic-bezier(.25,.6,.4,1)', fill: 'forwards' }).finished;
    c.remove(); busy = false;
    if (!cards.length) empty(); else arm();
  }
  function arm() {
    const c = cards[0]; if (!c || c._armed) return; c._armed = true;
    const sm = $('.stamp.miam', c), sb = $('.stamp.bof', c);
    let d = null;
    c.addEventListener('pointerdown', e => {
      if (busy || cards[0] !== c) return;
      const r = c.getBoundingClientRect();
      d = { x0: e.clientX, y0: e.clientY, top: e.clientY < r.top + r.height / 2 ? 1 : -1, lx: e.clientX, ly: e.clientY, lt: performance.now(), vx: 0, vy: 0, x: 0, y: 0, r: 0 };
      c.setPointerCapture(e.pointerId);
    });
    c.addEventListener('pointermove', e => {
      if (!d) return;
      const now = performance.now(), dt = Math.max(.008, (now - d.lt) / 1000);
      d.vx = (e.clientX - d.lx) / dt; d.vy = (e.clientY - d.ly) / dt; d.lx = e.clientX; d.ly = e.clientY; d.lt = now;
      d.x = e.clientX - d.x0; d.y = (e.clientY - d.y0) * .6; d.r = d.x * .07 * d.top;
      c.style.transform = `translate(${d.x}px,${d.y}px) rotate(${d.r}deg)`;
      sm.style.opacity = clamp(d.x / 100, 0, 1); sb.style.opacity = clamp(-d.x / 100, 0, 1);
      const n = cards[1]; if (n) n.style.transform = `translateY(${11 - 11 * Math.min(1, Math.abs(d.x) / 140)}px) scale(${.95 + .05 * Math.min(1, Math.abs(d.x) / 140)})`;
    });
    const up = () => {
      if (!d) return; const q = d; d = null;
      if (Math.abs(q.x) > 110 || Math.abs(q.vx) > 800) fling(c, Math.sign(q.x || q.vx), q, q.vy);
      else {
        anim(c, [{ transform: c.style.transform }, { transform: 'translateY(0) scale(1)' }], { duration: 600, easing: SPRING });
        c.style.transform = 'translateY(0px) scale(1)'; sm.style.opacity = sb.style.opacity = 0;
        if (cards[1]) pose(cards[1], 1, true);
      }
    };
    c.addEventListener('pointerup', up); c.addEventListener('pointercancel', up);
  }
  const vote = async dir => {
    const c = cards[0]; if (!c || busy) return;
    busy = true;
    await anim(c, [{ transform: 'none' }, { transform: `translateX(${dir * 18}px) rotate(${dir * 5}deg)` }], { duration: 140, easing: 'ease-out', fill: 'forwards' }).finished;
    fling(c, dir, { x: dir * 18, y: 0, r: dir * 5 }, 0);
  };
  $('#vMiam').addEventListener('click', () => vote(1));
  $('#vBof').addEventListener('click', () => vote(-1));
  build(false); upd();
})();

/* ===================== 15 · QUESTIONS À TENTACULE =====================
   L'axe de la tentacule est intégré pas à pas : la courbure croît vers la pointe.
   En s'ouvrant, l'enroulement total passe de 3,6 π (bien roulée) à 1,7 π : la pointe reste
   recourbée sous le coin de la réponse, comme si elle la tenait. */
(() => {
  const NS = 'http://www.w3.org/2000/svg';
  function outline(pts, w0) {
    const P = catmull(pts, 3), n = P.length, L = [], R = [], S = [];
    for (let i = 0; i < n; i++) {
      const a = P[Math.max(0, i - 1)], b = P[Math.min(n - 1, i + 1)];
      let dx = b[0] - a[0], dy = b[1] - a[1]; const l = Math.hypot(dx, dy) || 1; dx /= l; dy /= l;
      const w = (w0 * Math.pow(1 - i / (n - 1), .8) + 1.6) / 2;
      L.push([P[i][0] - dy * w, P[i][1] + dx * w]); R.push([P[i][0] + dy * w, P[i][1] - dx * w]);
      if (i > 2 && i < n - 4 && i % 3 === 0 && w > 2.6) S.push([P[i][0] + dy * w * .42, P[i][1] - dx * w * .42, w * .3]);
    }
    const f = p => p[0].toFixed(1) + ' ' + p[1].toFixed(1);
    let d = 'M' + f(L[0]);
    for (let i = 1; i < n; i++) d += 'L' + f(L[i]);
    for (let i = n - 1; i >= 0; i--) d += 'L' + f(R[i]);
    let s = '';
    for (const [x, y, r] of S) s += `M${(x - r).toFixed(1)} ${y.toFixed(1)}a${r.toFixed(1)} ${r.toFixed(1)} 0 1 0 ${(2 * r).toFixed(1)} 0a${r.toFixed(1)} ${r.toFixed(1)} 0 1 0 ${(-2 * r).toFixed(1)} 0`;
    return [d + 'Z', s];
  }
  const items = $$('#faq .qa').map(qa => {
    const svg = $('.tent', qa), body = $('path', svg), suck = document.createElementNS(NS, 'path');
    suck.setAttribute('fill', '#FDDCEB'); svg.appendChild(suck);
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
      const e = ease.out(it.p), L = (h + 6) * (.2 + .8 * e);
      const turn = lerp(Math.PI * 3.6, Math.PI * 1.7, e);
      const pts = curlLine(32, -6, Math.PI / 2 + .12, L, -turn, 30, RM.matches ? 0 : .14 * e, t * 2.2 + it.ph, 3.4);
      const [d, s] = outline(pts, 20);
      it.body.setAttribute('d', d); it.suck.setAttribute('d', s); it.drawn = true;
    }
  });
})();
}
