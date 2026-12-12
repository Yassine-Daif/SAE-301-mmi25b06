{
/* ============ outils communs ============ */
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const root = document.documentElement;
const RM = matchMedia('(prefers-reduced-motion: reduce)');
const A = 'assets/';
const PAL = ['#F35496', '#FC8CBE', '#C592E8', '#F7D564', '#7FAF6B', '#25BBDF', '#EC136D'];
const rnd = (a, b) => a + Math.random() * (b - a);
const pick = a => a[Math.floor(Math.random() * a.length)];
const clamp = (v, a, b) => Math.max(a, Math.min(b, v));
let K = 1; // facteur de ralenti

// ressort physique transformé en courbe CSS linear()
const SPRING = (() => {
  try { if (!CSS.supports('animation-timing-function', 'linear(0, 1)')) return 'cubic-bezier(.34,1.56,.64,1)'; } catch (e) { return 'cubic-bezier(.34,1.56,.64,1)'; }
  const z = .36, w = 2 * Math.PI * 2.1, wd = w * Math.sqrt(1 - z * z), pts = [];
  for (let i = 0; i <= 48; i++) { const t = i / 48; pts.push((1 - Math.exp(-z * w * t) * (Math.cos(wd * t) + z * w / wd * Math.sin(wd * t))).toFixed(4)); }
  pts[48] = '1';
  return 'linear(' + pts.join(',') + ')';
})();
const OUT = 'cubic-bezier(.16,1,.3,1)';
const anim = (el, kf, o) => { const a = el.animate(kf, typeof o === 'number' ? { duration: o } : o); a.playbackRate = 1 / K; if (RM.matches) { try { a.finish(); } catch (e) { a.cancel(); } } return a; };
const wait = ms => new Promise(r => setTimeout(r, ms * K));

// ralenti
const slowBtn = $('#slow');
slowBtn.addEventListener('click', () => {
  K = K === 1 ? 4 : 1;
  root.classList.toggle('slow', K > 1);
  slowBtn.setAttribute('aria-pressed', K > 1);
  document.getAnimations().forEach(a => { if (!(window.CSSAnimation && a instanceof CSSAnimation) && !(window.CSSTransition && a instanceof CSSTransition)) a.playbackRate = 1 / K; });
});

/* ============ vermicelles (confettis) ============ */
const fx = $('#fx'), fctx = fx.getContext('2d');
let parts = [], fxOn = false, DPR = 1;
const sizeFx = () => { DPR = Math.min(2, devicePixelRatio || 1); fx.width = innerWidth * DPR; fx.height = innerHeight * DPR; };
sizeFx(); addEventListener('resize', sizeFx);
function burst(x, y, n = 26, power = 1) {
  if (RM.matches) n = Math.min(n, 8);
  for (let i = 0; i < n; i++) {
    const a = -Math.PI / 2 + rnd(-1, 1) * Math.PI * .62, v = rnd(4, 10) * power;
    parts.push({ x, y, vx: Math.cos(a) * v, vy: Math.sin(a) * v, r: rnd(0, 6.3), vr: rnd(-.3, .3), len: rnd(8, 15), c: pick(PAL), life: 1, dec: rnd(.007, .014) });
  }
  if (!fxOn) { fxOn = true; requestAnimationFrame(fxTick); }
}
const burstEl = (el, n, p) => { const r = el.getBoundingClientRect(); burst(r.left + r.width / 2, r.top + r.height / 2, n, p); };
function fxTick() {
  fctx.setTransform(DPR, 0, 0, DPR, 0, 0); fctx.clearRect(0, 0, innerWidth, innerHeight);
  const s = 1 / K;
  parts = parts.filter(p => p.life > 0 && p.y < innerHeight + 60);
  fctx.lineCap = 'round'; fctx.lineWidth = 5;
  for (const p of parts) {
    p.vy += .32 * s; p.vx *= Math.pow(.985, s); p.vy *= Math.pow(.992, s);
    p.x += p.vx * s; p.y += p.vy * s; p.r += p.vr * s; p.life -= p.dec * s;
    fctx.save(); fctx.translate(p.x, p.y); fctx.rotate(p.r); fctx.globalAlpha = Math.min(1, p.life * 2.5);
    fctx.strokeStyle = p.c; fctx.beginPath(); fctx.moveTo(-p.len / 2, 0); fctx.lineTo(p.len / 2, 0); fctx.stroke(); fctx.restore();
  }
  if (parts.length) requestAnimationFrame(fxTick); else { fxOn = false; fctx.clearRect(0, 0, innerWidth, innerHeight); }
}

/* ============ héros : le chef jongle ============ */
const stage = $('#stage'), chef = $('#chef'), chefImg = $('#chef img'), bubble = $('#bubble'), floorEl = $('#floor');
const MOODS = [['m-chef', 'Miam !'], ['m-coucou', 'Coucou !'], ['m-miam', 'Trop bon !'], ['m-grandes-mains', 'À table !'], ['m-oeuf', 'Un œuf ?'], ['m-lilas', 'Et en lilas ?'], ['m-classique', 'Bonjour chef !']];
let mood = 0, tempMood = null;
const DN = ['d-01', 'd-05', 'd-09', 'd-04', 'd-10'];
const donuts = DN.map((n, i) => {
  const im = new Image(); im.src = A + n + '.svg'; im.alt = ''; im.className = 'donut'; im.draggable = false;
  stage.appendChild(im);
  return { el: im, ph: i / DN.length, st: 'jg', x: 0, y: 0, vx: 0, vy: 0, a: i * 70, op: 1, t0: 0 };
});
let lean = 0, leanT = 0, kick = 0, heroT = 0, heroLast = 0, heroVis = true;
stage.addEventListener('pointermove', e => { const r = stage.getBoundingClientRect(); leanT = clamp((e.clientX - r.left) / r.width - .5, -.5, .5) * 14; });
stage.addEventListener('pointerleave', () => leanT = 0);

function setMood(src, text) {
  anim(chefImg, [{ transform: 'scale(1,1)' }, { transform: 'scale(1.12,.84)', offset: .35 }, { transform: 'scale(.92,1.1)', offset: .6 }, { transform: 'scale(1,1)' }], { duration: 620, easing: 'ease-out' });
  setTimeout(() => { chefImg.src = A + src + '.svg'; }, 200 * K);
  bubble.textContent = text;
  bubble.getAnimations().forEach(a => a.cancel());
  anim(bubble, [{ transform: 'rotate(-20deg) scale(0)' }, { transform: 'rotate(-8deg) scale(1)', offset: .18 }, { transform: 'rotate(-8deg) scale(1)', offset: .82 }, { transform: 'rotate(4deg) scale(0)' }], { duration: 2000, easing: 'ease-out' });
  setTimeout(() => burstEl(bubble, 14, .7), 260 * K);
}
const nextMood = () => { mood = (mood + 1) % MOODS.length; setMood(...MOODS[mood]); };
chef.addEventListener('click', nextMood);
chef.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); nextMood(); } });

donuts.forEach(d => d.el.addEventListener('pointerdown', e => {
  if (d.st !== 'jg') return;
  e.preventDefault();
  d.st = 'fall'; d.vx = rnd(-3.5, 3.5); d.vy = -rnd(5, 8); d.t0 = heroT;
  burst(e.clientX, e.clientY, 12, .6);
  if (!tempMood) { tempMood = setTimeout(() => { setMood(...MOODS[mood]); tempMood = null; }, 1500 * K); setMood('m-oups', 'Oups…'); }
}));

function heroFrame(now) {
  const dt = Math.min(50, now - (heroLast || now)) / K; heroLast = now;
  if (heroVis) heroT += dt;
  const W = stage.clientWidth, H = stage.clientHeight;
  const cw = chef.offsetWidth, ch = chef.offsetHeight, ds = donuts[0].el.offsetWidth || 80;
  const base = H - 36;
  const L = { x: W / 2 - cw * .46, y: base - ch * .5 }, R = { x: W / 2 + cw * .46, y: base - ch * .5 };
  const apex = Math.max(10, base - ch - Math.min(170, H * .3));
  const P = 1700, t = heroT;
  for (const d of donuts) {
    if (d.st === 'jg' || d.st === 'back') {
      const q = ((t / P + d.ph) % 1 + 1) % 1;
      let x, y, z;
      if (q < .74) { const u = q / .74; x = L.x + (R.x - L.x) * u; y = L.y + (R.y - L.y) * u - 4 * (L.y - apex) * u * (1 - u); z = 3; }
      else { const u = (q - .74) / .26; x = R.x + (L.x - R.x) * u; y = R.y - 70 * 4 * u * (1 - u) + 10; z = 1; }
      if (d.lastQ !== undefined && d.lastQ < .74 && q >= .74) kick = 1;
      d.lastQ = q;
      d.x = x; d.y = y; d.el.style.zIndex = z;
      d.a += dt * .32;
      if (d.st === 'back') { d.op = Math.min(1, d.op + dt / 400); if (d.op >= 1) d.st = 'jg'; }
    } else if (d.st === 'fall') {
      const s = dt / 16.7, fl = H - 22 - ds * .36;
      d.vy += .55 * s; d.x += d.vx * s; d.y += d.vy * s; d.a += d.vx * 4 * s;
      if (d.y > fl) { d.y = fl; d.vy *= -.48; d.vx *= .82; if (Math.abs(d.vy) < 1.2) d.vy = 0; }
      if (d.x < ds / 2 || d.x > W - ds / 2) { d.vx *= -.7; d.x = clamp(d.x, ds / 2, W - ds / 2); }
      d.el.style.zIndex = 4;
      if (heroT - d.t0 > 2200) { d.op -= dt / 350; if (d.op <= 0) { d.op = 0; d.st = 'back'; } }
    }
    d.el.style.opacity = d.op;
    d.el.style.transform = `translate(${d.x - ds / 2}px,${d.y - ds * .37}px) rotate(${d.a}deg)`;
  }
  lean += (leanT - lean) * Math.min(1, dt / 120);
  kick *= Math.pow(.86, dt / 16.7);
  const br = Math.sin(t / 420) * .014;
  const sx = 1 + .035 * kick - br * .6, sy = 1 - .05 * kick + br;
  chef.style.transform = `translateX(-50%) rotate(${lean}deg) scale(${sx},${sy})`;
  floorEl.style.transform = `scaleX(${1 + .06 * kick - br * 2})`;
  if (heroVis && !RM.matches) requestAnimationFrame(heroFrame); else heroRunning = false;
}
let heroRunning = false;
const startHero = () => { if (!heroRunning) { heroRunning = true; heroLast = 0; requestAnimationFrame(heroFrame); } };
const heroIO = new IntersectionObserver(es => { heroVis = es[0].isIntersecting; if (heroVis) startHero(); });
heroIO.observe(stage);
startHero();
if (RM.matches) requestAnimationFrame(heroFrame);

// gouttes du nappage sous le héros
function drawDrips(box, color, seed) {
  const W = box.clientWidth, H = box.clientHeight || 80;
  let s = seed;
  const R = () => (s = s * 16807 % 2147483647) / 2147483647;
  let d = `M0 0H${W}V10`;
  const n = Math.max(6, Math.round(W / 60));
  for (let i = n - 1; i >= 0; i--) { const x = W * i / n, y = 8 + R() * 10; d += ` Q${x + W / n / 2} ${y + 10} ${x} ${y}`; }
  d += 'Z';
  let drips = '', drops = '';
  const m = Math.max(5, Math.round(W / 95));
  for (let i = 0; i < m; i++) {
    const x = (i + .2 + R() * .6) * W / m, w = 12 + R() * 14, h = 18 + R() * (H - 34);
    drips += `<rect class="dr" x="${(x - w / 2).toFixed(1)}" y="2" width="${w.toFixed(1)}" height="${h.toFixed(1)}" rx="${(w / 2).toFixed(1)}" style="fill:${color}" data-d="${(2600 + R() * 3600).toFixed(0)}"/>`;
    if (i % 2 === 0) drops += `<circle class="dp" cx="${x.toFixed(1)}" cy="${(h - 2).toFixed(1)}" r="${(w * .32).toFixed(1)}" style="fill:${color}" data-d="${(3200 + R() * 4200).toFixed(0)}"/>`;
  }
  box.innerHTML = `<svg viewBox="0 0 ${W} ${H}" preserveAspectRatio="none" style="overflow:visible"><path d="${d}" style="fill:${color}"/>${drips}${drops}</svg>`;
  $$('.dr', box).forEach(r => { r.style.transformBox = 'fill-box'; r.style.transformOrigin = '50% 0'; anim(r, [{ transform: 'scaleY(1)' }, { transform: 'scaleY(1.28)' }, { transform: 'scaleY(.92)' }, { transform: 'scaleY(1)' }], { duration: +r.dataset.d, iterations: Infinity, easing: 'ease-in-out', delay: -Math.random() * 3000 }); });
  $$('.dp', box).forEach(c => { c.style.transformBox = 'fill-box'; c.style.transformOrigin = '50% 0'; anim(c, [{ transform: 'translateY(0) scale(.2)', opacity: 0 }, { transform: 'translateY(0) scale(1)', opacity: 1, offset: .55 }, { transform: 'translateY(6px) scale(.9,1.25)', opacity: 1, offset: .7 }, { transform: 'translateY(90px) scale(.7,1.4)', opacity: 0 }], { duration: +c.dataset.d, iterations: Infinity, easing: 'cubic-bezier(.55,0,1,.45)', delay: -Math.random() * 4000 }); });
}
const heroDrips = $('#heroDrips');
const skyColor = () => getComputedStyle($('.hero')).backgroundColor;
const paintHero = () => drawDrips(heroDrips, skyColor(), 7);
paintHero();
new ResizeObserver(() => paintHero()).observe(heroDrips);
matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => setTimeout(paintHero, 50));
new MutationObserver(() => setTimeout(paintHero, 50)).observe(root, { attributes: true, attributeFilter: ['data-theme'] });

/* ============ boutons glacés ============ */
$$('.gbtn').forEach(b => {
  const coat = document.createElement('span'); coat.className = 'coat';
  let html = '';
  for (let i = 0; i < 7; i++) html += `<span class="dr" style="left:${8 + i * 14 + rnd(-3, 3)}%;--h:${rnd(8, 22).toFixed(0)}px;--d:${(i * .035 + rnd(0, .05)).toFixed(3)}s"></span>`;
  for (let i = 0; i < 6; i++) html += `<span class="sp" style="left:${10 + i * 15 + rnd(-4, 4)}%;top:${rnd(14, 60).toFixed(0)}%;background:${pick(PAL.filter(c => c !== getComputedStyle(b).getPropertyValue('--g').trim()))};--r:${rnd(-70, 70).toFixed(0)}deg;--d:${(i * .03).toFixed(2)}s"></span>`;
  coat.innerHTML = html; b.prepend(coat);
  b.addEventListener('click', e => {
    const x = e.clientX || b.getBoundingClientRect().left + b.offsetWidth / 2, y = e.clientY || b.getBoundingClientRect().top;
    burst(x, y, 22, .8);
    if (b.querySelector('.lb2')) { b.classList.add('done'); clearTimeout(b._t); b._t = setTimeout(() => b.classList.remove('done'), 1500 * K); }
  });
});

/* ============ autocollants ============ */
$$('.stk', $('#stickers')).forEach(s => s.addEventListener('click', () => {
  const r0 = parseFloat(getComputedStyle(s).getPropertyValue('--r')) || 0, r1 = Math.round(rnd(-14, 14));
  anim(s, [
    { transform: `rotate(${r0}deg)` },
    { transform: `translateY(-46px) rotate(${r0 + 25}deg) scale(1.12)`, offset: .35 },
    { transform: `translateY(0) rotate(${r1}deg) scale(1.22)`, offset: .6 },
    { transform: `rotate(${r1}deg) scale(.94)`, offset: .78 },
    { transform: `rotate(${r1}deg) scale(1)` }], { duration: 720, easing: 'ease-out' });
  s.style.setProperty('--r', r1 + 'deg');
  setTimeout(() => burstEl(s, 10, .55), 430 * K);
}));

/* ============ pastilles ============ */
const chips = $$('.pill', $('#chips')), RECIPES = [48, 31, 14, 9, 6, 3];
const updChips = () => {
  const n = chips.filter(c => c.getAttribute('aria-pressed') === 'true').length;
  const c = $('#chipCount'); c.innerHTML = `<b>${n}</b> filtre${n > 1 ? 's' : ''} · <span>${RECIPES[n]}</span> recettes`;
  anim(c.querySelector('b'), [{ transform: 'scale(1.6) rotate(-10deg)' }, { transform: 'scale(1)' }], { duration: 500, easing: SPRING });
};
chips.forEach(c => {
  c.addEventListener('pointerdown', e => { const r = c.getBoundingClientRect(); c.style.setProperty('--x', (e.clientX - r.left) / r.width * 100 + '%'); c.style.setProperty('--y', (e.clientY - r.top) / r.height * 100 + '%'); });
  c.addEventListener('click', () => {
    const on = c.getAttribute('aria-pressed') !== 'true';
    c.setAttribute('aria-pressed', on);
    anim(c, [{ transform: 'rotate(0)' }, { transform: 'rotate(-5deg)', offset: .3 }, { transform: 'rotate(3deg)', offset: .6 }, { transform: 'rotate(0)' }], 420);
    if (on) burstEl(c, 8, .45);
    updChips();
  });
});

/* ============ ruban gourmand ============ */
const RIB = ['g-cupcake', 's-pizza', 'g-croissant', 's-burger', 'g-milkshake', 's-makis', 'g-cookie', 's-galette', 'g-cafe', 's-legumes', 'g-churro', 's-croque'];
const ribbon = $('#ribbon');
const ribHTML = RIB.map((n, i) => `<img src="${A + n}.svg" alt="" loading="lazy">${i % 3 === 2 ? '<span>Miam</span>' : ''}`).join('');
ribbon.innerHTML = ribHTML + ribHTML;
let ribX = 0, ribSpeed = 1, ribTarget = 1, ribLast = 0, ribVis = false;
ribbon.parentElement.addEventListener('pointerenter', () => ribTarget = .22);
ribbon.parentElement.addEventListener('pointerleave', () => ribTarget = 1);
function ribFrame(now) {
  const dt = Math.min(50, now - (ribLast || now)) / K; ribLast = now;
  ribSpeed += (ribTarget - ribSpeed) * Math.min(1, dt / 200);
  ribX -= .06 * dt * ribSpeed;
  const half = ribbon.scrollWidth / 2;
  if (half && -ribX > half) ribX += half;
  ribbon.style.transform = `translateX(${ribX}px)`;
  if (ribVis) requestAnimationFrame(ribFrame);
}
new IntersectionObserver(es => { const v = es[0].isIntersecting && !RM.matches; if (v && !ribVis) { ribVis = true; ribLast = 0; requestAnimationFrame(ribFrame); } ribVis = v; }).observe(ribbon.parentElement);

/* ============ cartes recette ============ */
$$('[data-tilt]').forEach(c => {
  c.addEventListener('pointermove', e => {
    if (e.pointerType !== 'mouse' || RM.matches) return;
    const r = c.getBoundingClientRect(), px = (e.clientX - r.left) / r.width - .5, py = (e.clientY - r.top) / r.height - .5;
    c.classList.add('live'); c.style.setProperty('--ry', (px * 16).toFixed(2) + 'deg'); c.style.setProperty('--rx', (-py * 12).toFixed(2) + 'deg');
  });
  c.addEventListener('pointerleave', () => { c.classList.remove('live'); c.style.setProperty('--ry', '0deg'); c.style.setProperty('--rx', '0deg'); });
});
$$('.fav').forEach(f => f.addEventListener('click', () => {
  const on = f.getAttribute('aria-pressed') !== 'true', n = f.querySelector('.n');
  f.setAttribute('aria-pressed', on); f.setAttribute('aria-label', on ? 'Retirer des favoris' : 'Ajouter aux favoris');
  n.textContent = +n.textContent + (on ? 1 : -1);
  anim(f, [{ transform: 'scale(1)' }, { transform: 'scale(.8)', offset: .25 }, { transform: 'scale(1.18)', offset: .6 }, { transform: 'scale(1)' }], { duration: 520, easing: 'ease-out' });
  if (on) setTimeout(() => burstEl(f, 28, .8), 120 * K);
}));

/* ============ petites / grandes mains ============ */
const sw = $('#switch'), screen = $('#screen'), head = $('.head', sw);
$$('button', sw).forEach(b => b.addEventListener('click', () => {
  const adult = b.dataset.m === 'adult';
  if (sw.classList.contains('adult') === adult) return;
  sw.classList.toggle('adult', adult); screen.classList.toggle('adult', adult);
  $$('button', sw).forEach(x => x.setAttribute('aria-pressed', x === b));
  anim(head, [{ transform: 'translateY(0) rotate(0) scale(1)' }, { transform: `translateY(-20px) rotate(${adult ? 16 : -16}deg) scale(1.05,.95)`, offset: .4 }, { transform: 'translateY(2px) rotate(0) scale(1.1,.9)', offset: .75 }, { transform: 'translateY(0) rotate(0) scale(1)' }], { duration: 640, easing: 'ease-out' });
  const v = adult ? $('.adv', screen) : $('.kidv', screen);
  anim(v.firstElementChild, [{ transform: 'translateY(16px) scale(.9)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 600, delay: 160, easing: SPRING, fill: 'backwards' });
}));

/* ============ minuteur donut ============ */
const dial = $('#dial'), tmas = $('#tmas');
(() => {
  const C = 2 * Math.PI * 80; let sp = '';
  for (let i = 0; i < 22; i++) { const a = i / 22 * 360 + rnd(-5, 5), r = rnd(70, 90); sp += `<rect class="spk" data-a="${(a / 360).toFixed(3)}" x="${-5}" y="-2" width="11" height="4.2" rx="2.1" fill="${pick(PAL.filter(c => c !== '#F35496' && c !== '#EC136D'))}" transform="rotate(${a - 90} 110 110) translate(${110 + r} 110) rotate(${rnd(-80, 80).toFixed(0)})" opacity="0"/>`; }
  dial.innerHTML = `<svg viewBox="0 0 220 220"><circle cx="110" cy="110" r="80" fill="none" stroke="#1C1A5E" stroke-width="54"/><circle cx="110" cy="110" r="80" fill="none" stroke="#E8B571" stroke-width="46"/><circle cx="110" cy="110" r="80" fill="none" stroke="#F2C98D" stroke-width="10" stroke-dasharray="60 440" transform="rotate(200 110 110)" stroke-linecap="round"/><circle id="glaze" cx="110" cy="110" r="80" fill="none" stroke="#F35496" stroke-width="36" stroke-linecap="round" stroke-dasharray="${C}" stroke-dashoffset="${C}" transform="rotate(-90 110 110)"/><circle cx="110" cy="110" r="57" class="hole"/>${sp}</svg><div class="t"><div><b id="ttime">2:00</b><small id="tstate">en pause</small></div></div>`;
})();
const glaze = $('#glaze'), CIRC = 2 * Math.PI * 80, spks = $$('.spk', dial);
let tTotal = 120, tLeft = 84, tRun = false, tLast = 0, tLastSec = -1;
const fmt = s => { s = Math.max(0, Math.ceil(s)); return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); };
function tDraw() {
  const p = clamp(1 - tLeft / tTotal, 0, 1);
  glaze.setAttribute('stroke-dashoffset', (CIRC * (1 - p)).toFixed(1));
  glaze.style.opacity = p > 0.003 ? 1 : 0;
  spks.forEach(s => s.setAttribute('opacity', +s.dataset.a <= p ? 1 : 0));
  $('#ttime').textContent = fmt(tLeft);
}
function tFrame(now) {
  if (!tRun) return;
  const dt = (now - (tLast || now)) / 1000; tLast = now;
  tLeft -= dt;
  const sec = Math.ceil(tLeft);
  if (sec !== tLastSec && sec <= 5 && sec > 0) anim(tmas, [{ transform: 'rotate(0)' }, { transform: 'rotate(-9deg) scale(1.05)', offset: .25 }, { transform: 'rotate(8deg)', offset: .6 }, { transform: 'rotate(0)' }], 420);
  tLastSec = sec;
  if (tLeft <= 0) { tLeft = 0; tRun = false; tDraw(); tDone(); return; }
  tDraw(); requestAnimationFrame(tFrame);
}
function tDone() {
  $('#tgo').textContent = 'Relancer'; $('#tstate').textContent = "c'est cuit !";
  tmas.src = A + 'm-miam.svg';
  anim(tmas, [{ transform: 'translateY(0) scale(1)' }, { transform: 'translateY(-36px) scale(.95,1.06)', offset: .35 }, { transform: 'translateY(0) scale(1.1,.88)', offset: .65 }, { transform: 'none' }], { duration: 700, iterations: 2 });
  anim(dial, [{ transform: 'scale(1)' }, { transform: 'scale(1.08) rotate(-4deg)', offset: .4 }, { transform: 'scale(1)' }], { duration: 600, easing: SPRING });
  burstEl(dial, 40, 1);
}
$('#tgo').addEventListener('click', () => {
  if (tLeft <= 0) { tLeft = tTotal; tmas.src = A + 'm-minuteur.svg'; }
  tRun = !tRun; tLast = 0;
  $('#tgo').textContent = tRun ? 'Pause' : 'Reprendre'; $('#tstate').textContent = tRun ? 'ça cuit…' : 'en pause';
  if (tRun) requestAnimationFrame(tFrame);
  anim(glaze, [{ strokeWidth: 36 }, { strokeWidth: 44 }, { strokeWidth: 36 }], { duration: 400, easing: 'ease-out' });
});
$('#tadd').addEventListener('click', () => { tLeft += 30; tTotal = Math.max(tTotal, tLeft); if (tLeft > 0) tmas.src = A + 'm-minuteur.svg'; tDraw(); anim($('#ttime'), [{ transform: 'translateY(-8px)', color: '#F35496' }, { transform: 'none' }], { duration: 450, easing: SPRING }); });
$('#treset').addEventListener('click', () => { tRun = false; tLeft = tTotal; tmas.src = A + 'm-minuteur.svg'; $('#tgo').textContent = 'Démarrer'; $('#tstate').textContent = 'en pause'; tDraw(); });
$$('#tpre button').forEach(b => b.addEventListener('click', () => {
  tRun = false; tTotal = tLeft = +b.dataset.s; tmas.src = A + 'm-minuteur.svg';
  $$('#tpre button').forEach(x => x.setAttribute('aria-pressed', x === b));
  $('#tgo').textContent = 'Démarrer'; $('#tstate').textContent = 'en pause'; tDraw();
}));
tDraw();

/* ============ pas à pas ============ */
const STEPS = [
  { t: 'On se lave les mains !', s: 'Savon, eau tiède, et on chante une chanson.', m: 'm-coucou', n: 'Laver' },
  { t: 'On écrase tout !', s: 'Les pommes de terre cuites, encore chaudes.', m: 'm-grandes-mains', n: 'Écraser' },
  { t: 'On roule des boudins', s: "Puis on coupe des morceaux gros comme un pouce.", m: 'm-lilas', n: 'Rouler' },
  { t: "Plouf, dans l'eau qui bout !", s: 'Deux minutes : ils remontent quand ils sont cuits.', m: 'm-minuteur', n: 'Cuire' },
  { t: "Miam, c'est prêt !", s: 'Un peu de beurre à la sauge, et à table.', m: 'm-miam', n: 'Fini' }];
const tb = $('#tentbar'), stack = $('#cardstack');
const BODY = 'M26 50 C 110 16, 190 76, 290 46 S 470 20, 548 42';
tb.innerHTML = `<path d="${BODY}" fill="none" stroke="#E9C0FA" stroke-width="28" stroke-linecap="round"/><path id="tcurl" d="M548 42 c 30 9, 44 -8, 36 -22 c -6 -11, -22 -9, -21 2" fill="none" stroke="#E9C0FA" stroke-width="13" stroke-linecap="round"/><path id="tfill" d="${BODY}" fill="none" stroke="#FC8CBE" stroke-width="28" stroke-linecap="round"/><path d="M60 40 C 120 22, 160 40, 200 50" fill="none" stroke="#fff" stroke-opacity=".55" stroke-width="5" stroke-linecap="round"/><g id="tsuck"></g>`;
const tfill = $('#tfill'), tcurl = $('#tcurl'), TL = tfill.getTotalLength(), FR = [.1, .37, .64, .91];
tfill.style.strokeDasharray = TL; tfill.style.strokeDashoffset = TL;
$('#tsuck').innerHTML = FR.map((f, i) => { const p = tfill.getPointAtLength(TL * f); return `<g class="vt" style="transform-box:fill-box;transform-origin:center"><circle cx="${p.x.toFixed(1)}" cy="${p.y.toFixed(1)}" r="12" fill="#fff" stroke="#F35496" stroke-width="4"/><circle class="vin" cx="${p.x.toFixed(1)}" cy="${p.y.toFixed(1)}" r="5" fill="#FC8CBE"/></g>`; }).join('');
const vts = $$('.vt', tb);
let step = 1;
function scardHTML(i) { const s = STEPS[i]; return `<img src="${A + s.m}.svg" alt=""><div><p>${s.t}</p><small>${s.s}</small></div>`; }
function renderStep(dir) {
  const done = step >= 4, f = done ? 1 : FR[step] + .015;
  tfill.style.transition = `stroke-dashoffset ${.7 * K}s cubic-bezier(.34,1.3,.64,1)`;
  tfill.style.strokeDashoffset = (TL * (1 - f)).toFixed(1);
  tcurl.setAttribute('stroke', done ? '#FC8CBE' : '#E9C0FA');
  vts.forEach((v, i) => {
    const on = i <= step;
    const was = v.classList.contains('on');
    v.classList.toggle('on', on);
    v.querySelector('.vin').setAttribute('fill', on ? '#F35496' : '#FC8CBE');
    v.firstElementChild.setAttribute('fill', on ? '#FDDCEB' : '#fff');
    if (on && !was && dir) anim(v, [{ transform: 'scale(1)' }, { transform: 'scale(1.55)', offset: .4 }, { transform: 'scale(1)' }], { duration: 520, delay: 380, easing: 'ease-out' });
  });
  $('#slbl').textContent = done ? 'Recette terminée' : `Étape ${step + 1} sur 4`;
  $('#sname').textContent = STEPS[step].n;
  $('#sprev').disabled = step === 0;
  $('#snext').textContent = done ? 'Recommencer' : step === 3 ? "C'est prêt ! →" : 'Étape suivante →';
  const old = stack.querySelector('.scard'), nc = document.createElement('div');
  nc.className = 'scard'; nc.innerHTML = scardHTML(step); stack.appendChild(nc);
  if (old && dir) {
    anim(old, [{ transform: 'none', opacity: 1 }, { transform: `translateX(${-dir * 38}%) rotate(${-dir * 9}deg)`, opacity: 0 }], { duration: 380, easing: 'cubic-bezier(.5,0,.75,0)', fill: 'forwards' }).onfinish = () => old.remove();
    anim(nc, [{ transform: `translateX(${dir * 45}%) rotate(${dir * 10}deg)`, opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 650, delay: 120, easing: SPRING, fill: 'backwards' });
    anim(nc.querySelector('img'), [{ transform: 'translateY(0)' }, { transform: 'translateY(-16px) rotate(-6deg)', offset: .5 }, { transform: 'none' }], { duration: 520, delay: 520 });
  } else if (old) old.remove();
  if (done && dir) setTimeout(() => burstEl(stack, 36, .9), 450 * K);
}
$('#snext').addEventListener('click', () => { if (step >= 4) { step = 0; renderStep(-1); } else { step++; renderStep(1); } });
$('#sprev').addEventListener('click', () => { if (step > 0) { step--; renderStep(-1); } });
renderStep(0);

/* ============ liste de courses ============ */
const ITEMS = ['800 g de pommes de terre', '240 g de farine', "1 jaune d'œuf", '60 g de beurre', '8 feuilles de sauge', '1 pincée de sel'];
const list = $('#list');
list.innerHTML = ITEMS.map((t, i) => `<li><label><input type="checkbox" id="ing${i}" ${i === 0 || i === 2 ? 'checked' : ''}><span class="box"><svg viewBox="0 0 18 18" fill="none"><path d="M3.5 9.5l3.5 3.5 7.5-8" stroke="#fff" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span class="it">${t}<svg preserveAspectRatio="none"><path fill="none" stroke="#F35496" stroke-width="2.6" stroke-linecap="round"/></svg></span></label></li>`).join('');
const waves = () => $$('.it', list).forEach(it => {
  const w = it.offsetWidth + 4, sv = it.querySelector('svg'), p = sv.querySelector('path');
  let d = 'M2 5'; for (let x = 2; x < w - 2; x += 10) d += ` q 2.5 -4.5 5 0 t 5 0`;
  sv.setAttribute('viewBox', `0 0 ${w} 10`); p.setAttribute('d', d);
  const L = p.getTotalLength(); p.style.setProperty('--len', L); it.style.setProperty('--len', L);
});
const ready = $('#ready');
function updList(fromUser, box) {
  const cbs = $$('input', list), n = cbs.filter(c => c.checked).length;
  $('#lcount').textContent = `${n} sur ${cbs.length}`;
  $('#lbar').style.width = n / cbs.length * 100 + '%';
  const all = n === cbs.length;
  if (all && !ready.classList.contains('on') && fromUser) setTimeout(() => burstEl(ready, 34, .9), 300 * K);
  ready.classList.toggle('on', all);
  if (fromUser && box && box.previousElementSibling.checked) burstEl(box, 7, .4);
}
list.addEventListener('change', e => updList(true, e.target.nextElementSibling));
waves(); updList(false);
(document.fonts ? document.fonts.ready : Promise.resolve()).then(waves);
new ResizeObserver(waves).observe(list);

/* ============ pour combien ============ */
const BASE = [['Pommes de terre', 800, 'g'], ['Farine', 240, 'g'], ['Beurre', 60, 'g'], ['Sauge', 8, 'feuilles']];
let pers = 4;
const odo = $('#odo'), heads = $('#heads'), qty = $('#qty');
odo.innerHTML = [1, 2, 3, 4, 5, 6, 7, 8].map(n => `<span>${n}</span>`).join('');
qty.innerHTML = BASE.map(b => `<div><b data-v="0">0 ${b[2]}</b>${b[0]}</div>`).join('');
const addHead = animate => {
  const im = new Image(); im.src = A + 'm-tete.svg'; im.alt = ''; im.style.rotate = rnd(-10, 10).toFixed(0) + 'deg';
  heads.appendChild(im);
  if (animate) anim(im, [{ transform: 'translateY(40px) scale(0)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 650, easing: SPRING });
};
function updServe(animate) {
  odo.style.transform = `translateY(${-(pers - 1) * 54}px)`;
  $('#pers').textContent = pers > 1 ? 'personnes' : 'personne';
  $('#pminus').disabled = pers <= 1; $('#pplus').disabled = pers >= 8;
  $$('b', qty).forEach((b, i) => {
    const from = +b.dataset.v, to = Math.round(BASE[i][1] * pers / 4 / (BASE[i][2] === 'g' ? 10 : 1)) * (BASE[i][2] === 'g' ? 10 : 1), t0 = performance.now(), dur = (animate ? 600 : 1) * K;
    b.dataset.v = to;
    const step = now => { const k = clamp((now - t0) / dur, 0, 1), e = 1 - Math.pow(1 - k, 3); b.textContent = Math.round(from + (to - from) * e) + ' ' + BASE[i][2]; if (k < 1) requestAnimationFrame(step); };
    requestAnimationFrame(step);
  });
}
for (let i = 0; i < pers; i++) addHead(false);
updServe(false);
$('#pplus').addEventListener('click', () => { if (pers >= 8) return; pers++; addHead(true); updServe(true); if (pers === 8) setTimeout(() => burstEl(heads, 20, .7), 200 * K); });
$('#pminus').addEventListener('click', () => {
  if (pers <= 1) return; pers--;
  const im = heads.lastElementChild;
  anim(im, [{ transform: 'none', opacity: 1 }, { transform: 'translateY(30px) rotate(30deg) scale(.4)', opacity: 0 }], { duration: 380, easing: 'cubic-bezier(.5,0,.75,0)', fill: 'forwards' }).onfinish = () => im.remove();
  updServe(true);
});

/* ============ machine à poulpes ============ */
const VERS = [['v-donut', 'Donut'], ['v-huit-mains', 'Huit mains'], ['v-bebe', 'Bébé'], ['v-pixel', 'Pixel'], ['v-toque', 'Toque vivante'], ['v-neon', 'Néon'], ['v-pop', 'Pop art'], ['v-ballon', 'Ballon'], ['v-tasse', 'Tasse'], ['v-amigurumi', 'Amigurumi'], ['v-chou', 'Chou à la crème'], ['v-retro', 'Rétro']];
const NV = VERS.length, COPIES = 5;
const reels = $$('.reel', $('#reels')).map((el, i) => {
  const strip = document.createElement('div'); strip.className = 'strip';
  let h = ''; for (let c = 0; c < COPIES; c++) VERS.forEach(v => h += `<div class="cell"><img src="${A + v[0]}.svg" alt="${v[1]}" loading="lazy"></div>`);
  strip.innerHTML = h; el.appendChild(strip);
  return { el, strip, pos: NV + [0, 5, 6][i] };
});
const cellH = () => reels[0].el.clientHeight;
const placeReels = () => { const H = cellH(); reels.forEach(r => { r.el.style.setProperty('--h', H + 'px'); r.strip.style.transform = `translateY(${-r.pos * H}px)`; }); };
placeReels(); new ResizeObserver(placeReels).observe(reels[0].el);
let spinning = false;
const lever = $('#lever');
lever.addEventListener('click', async () => {
  if (spinning) return; spinning = true;
  lever.classList.add('pull'); setTimeout(() => lever.classList.remove('pull'), 260 * K);
  reels.forEach(r => r.el.classList.remove('win'));
  $('#result').innerHTML = 'Ça tourne…';
  const H = cellH(), jackpot = Math.random() < .28, first = Math.floor(Math.random() * NV);
  const res = reels.map((r, i) => jackpot ? first : Math.floor(Math.random() * NV));
  await Promise.all(reels.map((r, i) => {
    r.pos = NV + (r.pos % NV); r.strip.style.transform = `translateY(${-r.pos * H}px)`;
    const target = NV * 3 + res[i];
    const a = anim(r.strip, [{ transform: `translateY(${-r.pos * H}px)` }, { transform: `translateY(${-target * H}px)` }], { duration: 1100 + i * 480, delay: 120, easing: 'cubic-bezier(.18,.72,.26,1.06)', fill: 'forwards' });
    return a.finished.then(() => { r.pos = target; r.strip.style.transform = `translateY(${-target * H}px)`; a.cancel(); anim(r.el, [{ transform: 'translateY(0)' }, { transform: 'translateY(3px)' }, { transform: 'none' }], 200); });
  }));
  const names = res.map(i => VERS[i][1]);
  const same = res[0] === res[1] && res[1] === res[2];
  const pair = !same && (res[0] === res[1] || res[1] === res[2] || res[0] === res[2]);
  if (same) {
    $('#result').innerHTML = `Jackpot ! Tu es un poulpe <b>${names[0]}</b>, trois fois.`;
    reels.forEach(r => r.el.classList.add('win'));
    burstEl($('.machine'), 70, 1.25);
  } else if (pair) {
    const dup = res[0] === res[1] || res[0] === res[2] ? names[0] : names[1];
    $('#result').innerHTML = `Presque ! Deux poulpes <b>${dup}</b>. Encore un coup ?`;
  } else $('#result').innerHTML = `Tu es un peu <b>${names[0]}</b>, un peu <b>${names[1]}</b> et beaucoup <b>${names[2]}</b>.`;
  spinning = false;
});

/* ============ navigation gourmande ============ */
const NAV = [['i-accueil', 'Accueil', 'Les recettes du moment et le chef du jour.'], ['i-galerie', 'Galerie', 'Les photos de vos plats, cadrées serré.'], ['i-donnees', 'Données', 'Cette semaine : 1 284 donuts glacés ensemble.'], ['i-partenaires', 'Partenaires', 'Les boulangeries et les écoles qui cuisinent avec nous.'], ['i-contact', 'Contact', 'Une question ? Le poulpe répond à huit mains.']];
const gnav = $('#gnav'), glz = $('#glz');
gnav.insertAdjacentHTML('beforeend', NAV.map((n, i) => `<button role="tab" aria-current="${i === 0}" aria-selected="${i === 0}" tabindex="${i === 0 ? 0 : -1}"><img src="${A + n[0]}.svg" alt="">${n[1]}</button>`).join(''));
const navBtns = $$('button', gnav);
let navI = 0, glzX = 0;
const placeGlz = () => { glzX = navBtns[navI].offsetLeft; glz.style.width = navBtns[navI].offsetWidth + 'px'; glz.style.transform = `translateX(${glzX}px)`; };
function goNav(i, focus) {
  if (i === navI) return;
  const b = navBtns[i], x0 = glzX, x1 = b.offsetLeft, w = b.offsetWidth, span = Math.abs(x1 - x0) + w;
  glz.getAnimations().forEach(a => a.cancel());
  anim(glz, [{ transform: `translateX(${x0}px) scaleX(1)`, transformOrigin: '0 50%' }, { transform: `translateX(${Math.min(x0, x1)}px) scaleX(${span / w}) scaleY(.82)`, transformOrigin: '0 50%', offset: .45 }, { transform: `translateX(${x1}px) scaleX(1.06) scaleY(.94)`, transformOrigin: '0 50%', offset: .8 }, { transform: `translateX(${x1}px) scaleX(1)`, transformOrigin: '0 50%' }], { duration: 560, easing: 'cubic-bezier(.45,0,.2,1)' });
  glzX = x1; glz.style.transform = `translateX(${x1}px)`;
  navBtns.forEach((x, j) => { x.setAttribute('aria-current', j === i); x.setAttribute('aria-selected', j === i); x.tabIndex = j === i ? 0 : -1; });
  anim(b.querySelector('img'), [{ transform: 'translateY(0) scale(1)' }, { transform: 'translateY(2px) scale(1.15,.82)', offset: .3 }, { transform: 'translateY(-12px) scale(.94,1.08)', offset: .6 }, { transform: 'translateY(-3px) scale(1.06)' }], { duration: 560, easing: 'ease-out' });
  navI = i; if (focus) b.focus();
  const out = $('#navout'); out.textContent = NAV[i][2];
  anim(out, [{ opacity: 0, transform: 'translateY(8px)' }, { opacity: 1, transform: 'none' }], { duration: 400, easing: OUT });
}
navBtns.forEach((b, i) => b.addEventListener('click', () => goNav(i)));
gnav.addEventListener('keydown', e => { if (e.key === 'ArrowRight') goNav((navI + 1) % NV2(), true); if (e.key === 'ArrowLeft') goNav((navI + NV2() - 1) % NV2(), true); });
function NV2() { return navBtns.length; }
$('#navout').textContent = NAV[0][2];
placeGlz(); new ResizeObserver(placeGlz).observe(gnav);

/* ============ curseurs ============ */
const curz = $('#curz'), ccan = curz.querySelector('canvas'), cctx = ccan.getContext('2d');
$$('#curseg button').forEach(b => b.addEventListener('click', () => {
  curz.dataset.c = b.dataset.c;
  $$('#curseg button').forEach(x => x.setAttribute('aria-pressed', x === b));
  anim(b.querySelector('img'), [{ transform: 'rotate(0)' }, { transform: 'rotate(-18deg) scale(1.2)', offset: .4 }, { transform: 'none' }], { duration: 480, easing: 'ease-out' });
}));
let cp = [], cOn = false, cW = 0, cH = 0;
const sizeC = () => { const d = Math.min(2, devicePixelRatio || 1); cW = curz.clientWidth; cH = curz.clientHeight; ccan.width = cW * d; ccan.height = cH * d; cctx.setTransform(d, 0, 0, d, 0, 0); };
sizeC(); new ResizeObserver(sizeC).observe(curz);
curz.addEventListener('pointermove', e => {
  if (RM.matches) return;
  const r = curz.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top;
  for (let i = 0; i < 2; i++) cp.push({ x: x + rnd(-6, 6), y: y + rnd(-6, 6), vx: rnd(-1, 1), vy: rnd(-1.5, .5), a: rnd(0, 6.3), va: rnd(-.15, .15), c: pick(PAL), l: 1 });
  if (cp.length > 160) cp.splice(0, cp.length - 160);
  if (!cOn) { cOn = true; requestAnimationFrame(cTick); }
});
function cTick() {
  cctx.clearRect(0, 0, cW, cH); const s = 1 / K;
  cp = cp.filter(p => p.l > 0);
  cctx.lineCap = 'round'; cctx.lineWidth = 4.5;
  for (const p of cp) {
    p.vy += .12 * s; p.x += p.vx * s; p.y += p.vy * s; p.a += p.va * s; p.l -= .018 * s;
    cctx.save(); cctx.translate(p.x, p.y); cctx.rotate(p.a); cctx.globalAlpha = Math.min(1, p.l * 1.6); cctx.strokeStyle = p.c;
    cctx.beginPath(); cctx.moveTo(-5, 0); cctx.lineTo(5, 0); cctx.stroke(); cctx.restore();
  }
  if (cp.length) requestAnimationFrame(cTick); else { cOn = false; cctx.clearRect(0, 0, cW, cH); }
}
$$('a', curz).forEach(a => a.addEventListener('click', e => { e.preventDefault(); burst(e.clientX, e.clientY, 14, .6); }));

/* ============ chargement pixel ============ */
let lp = 0;
const lpix = $('#lpix'), lpct = $('#lpct');
if (RM.matches) { lpix.style.setProperty('--p', '64%'); lpct.textContent = '64 %'; }
else (function loop() {
  lp = lp >= 100 ? 0 : Math.min(100, lp + rnd(0, 7) * (Math.random() < .15 ? 0 : 1));
  lpix.style.setProperty('--p', lp + '%'); lpct.textContent = Math.round(lp) + ' %';
  setTimeout(loop, (lp >= 100 ? 900 : 140) * K);
})();

/* ============ notifications ============ */
const toasts = $('#toasts');
function toast(icon, title, sub) {
  while (toasts.children.length >= 3) toasts.firstElementChild.remove();
  const t = document.createElement('div'); t.className = 'toast'; t.setAttribute('role', 'status');
  t.innerHTML = `<img class="peek" src="${A}v-bebe.svg" alt=""><img class="ic" src="${A + icon}.svg" alt=""><p>${title}<small>${sub}</small></p><button>Annuler</button><span class="life"></span>`;
  toasts.appendChild(t);
  anim(t, [{ transform: 'translate(120%,30px) rotate(14deg)' }, { transform: 'rotate(-2deg)' }], { duration: 720, easing: SPRING, fill: 'forwards' });
  const pk = t.querySelector('.peek');
  anim(pk, [{ transform: 'translateY(70%) rotate(0)' }, { transform: 'translateY(70%) rotate(0)', offset: .45 }, { transform: 'translateY(0) rotate(-8deg)', offset: .7 }, { transform: 'translateY(0) rotate(6deg)', offset: .85 }, { transform: 'translateY(0) rotate(-4deg)' }], { duration: 1400, fill: 'forwards' });
  const life = anim(t.querySelector('.life'), [{ transform: 'scaleX(1)' }, { transform: 'scaleX(0)' }], { duration: 4000, delay: 500, fill: 'forwards' });
  const bye = () => { life.cancel(); anim(t, [{ transform: 'rotate(-2deg)', opacity: 1 }, { transform: 'translate(40%,10px) rotate(10deg) scale(.8)', opacity: 0 }], { duration: 380, easing: 'cubic-bezier(.5,0,.75,0)', fill: 'forwards' }).onfinish = () => t.remove(); };
  life.onfinish = bye;
  t.addEventListener('pointerenter', () => life.pause());
  t.addEventListener('pointerleave', () => life.play());
  t.querySelector('button').addEventListener('click', bye);
}
$('#toastA').addEventListener('click', () => toast('d-09', 'Miam ! Ajouté à tes favoris.', 'Gnocchis au beurre de sauge'));
$('#toastB').addEventListener('click', () => toast('g-cupcake', 'Liste de courses à jour.', '6 ingrédients pour 4 personnes'));

/* ============ nappages vivants ============ */
const lays = $$('#nap .lay');
function napDrops(lay, many) {
  let sv = lay.querySelector('svg');
  if (!sv) { sv = document.createElementNS('http://www.w3.org/2000/svg', 'svg'); lay.appendChild(sv); }
  const W = lay.clientWidth, H = lay.clientHeight, c = lay.dataset.c, n = many ? 14 : 1;
  sv.setAttribute('viewBox', `0 0 ${W} ${H}`);
  for (let i = 0; i < n; i++) {
    const e = document.createElementNS('http://www.w3.org/2000/svg', 'ellipse'), x = rnd(20, W - 20), r = rnd(4, 8);
    e.setAttribute('cx', x); e.setAttribute('cy', rnd(44, 58)); e.setAttribute('rx', r); e.setAttribute('ry', r * 1.15); e.setAttribute('fill', c);
    e.style.transformBox = 'fill-box'; e.style.transformOrigin = '50% 0';
    sv.appendChild(e);
    anim(e, [{ transform: 'translateY(0) scale(.2)', opacity: 0 }, { transform: 'translateY(0) scale(1)', opacity: 1, offset: .4 }, { transform: 'translateY(5px) scale(.9,1.3)', opacity: 1, offset: .55 }, { transform: `translateY(${H}px) scale(.7,1.5)`, opacity: .2 }], { duration: rnd(1600, 2600), delay: many ? rnd(0, 700) : 0, easing: 'cubic-bezier(.55,0,1,.45)', fill: 'forwards' }).onfinish = () => e.remove();
  }
}
lays.forEach(l => l.addEventListener('click', () => napDrops(l, true)));
$('#napgo').addEventListener('click', () => lays.forEach((l, i) => setTimeout(() => napDrops(l, true), i * 180 * K)));
let napVis = false;
new IntersectionObserver(es => { napVis = es[0].isIntersecting; }).observe($('#nap'));
if (!RM.matches) setInterval(() => { if (napVis && document.visibilityState === 'visible') napDrops(pick(lays), false); }, 700);
}
