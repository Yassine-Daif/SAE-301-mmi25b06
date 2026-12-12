/*
 * Outils d'animation communs, repris du labo de Lilian (public/labo-fichiers/lilian/js/h8-base.js).
 * Différences : module ES au lieu d'une variable globale, pas de ralenti ×4,
 * et les vermicelles prennent les couleurs de la DA officielle au lieu de la palette du vol. 1.
 */
export const RM = matchMedia('(prefers-reduced-motion: reduce)');

export const COULEURS = {
    noir: '#432617', lait: '#5B2C19', moka: '#906F4E', burly: '#DEB887', pate: '#E5C89C',
    cclair: '#F1E2C8', blanc: '#FFFBF0', doree: '#EAA951', citron: '#FFD84D',
};
export const VERMICELLES = [COULEURS.doree, COULEURS.citron, COULEURS.lait, COULEURS.pate, COULEURS.burly];

export const rnd = (a, b) => a + Math.random() * (b - a);
export const pick = (liste) => liste[Math.floor(Math.random() * liste.length)];
export const clamp = (v, a, b) => Math.max(a, Math.min(b, v));
export const ease = {
    out: (t) => 1 - Math.pow(1 - t, 3),
    inOut: (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2),
};
export const wait = (ms) => new Promise((r) => setTimeout(r, ms));

export const anim = (el, images, options) => {
    const a = el.animate(images, options);
    if (RM.matches) {
        a.finish();
    }
    return a;
};

/* Une seule boucle requestAnimationFrame : chaque animation ne tourne que si son élément est visible. */
const boucles = new Set();
const observateur = new IntersectionObserver(
    (entrees) => entrees.forEach((e) => boucles.forEach((b) => { if (b.el === e.target) b.visible = e.isIntersecting; })),
    { rootMargin: '80px' },
);
let precedent = performance.now();
function tic(maintenant) {
    const dt = Math.min(50, maintenant - precedent) / 1000;
    precedent = maintenant;
    if (!document.hidden) {
        boucles.forEach((b) => b.visible && b.fn(dt));
    }
    requestAnimationFrame(tic);
}
requestAnimationFrame(tic);

/** Démarre fn(dt) à chaque image tant que el est visible ; renvoie une fonction d'arrêt. */
export function loop(el, fn) {
    const b = { el, fn, visible: false };
    boucles.add(b);
    observateur.observe(el);
    return () => { boucles.delete(b); observateur.unobserve(el); };
}

/** Canevas net sur les écrans denses. */
export function fit(cv, w, h) {
    const d = Math.min(2, devicePixelRatio || 1);
    if (cv.width !== Math.round(w * d) || cv.height !== Math.round(h * d)) {
        cv.width = Math.round(w * d);
        cv.height = Math.round(h * d);
    }
    const ctx = cv.getContext('2d');
    ctx.setTransform(d, 0, 0, d, 0, 0);
    return ctx;
}

export const local = (e, el) => {
    const r = el.getBoundingClientRect();
    return { x: e.clientX - r.left, y: e.clientY - r.top };
};

/* ---------- vermicelles (calque plein écran, créé au premier usage) ---------- */
let fx, fctx, parts = [], actif = false;
function preparerCalque() {
    fx = document.createElement('canvas');
    fx.className = 'calque-vermicelles';
    fx.setAttribute('aria-hidden', 'true');
    document.body.appendChild(fx);
    fctx = fx.getContext('2d');
    const taille = () => { const d = Math.min(2, devicePixelRatio || 1); fx.width = innerWidth * d; fx.height = innerHeight * d; fctx.setTransform(d, 0, 0, d, 0, 0); };
    taille();
    addEventListener('resize', taille);
}

export function burst(x, y, n = 26, power = 1) {
    if (!fx) preparerCalque();
    if (RM.matches) n = Math.min(n, 8);
    for (let i = 0; i < n; i++) {
        const a = -Math.PI / 2 + rnd(-1, 1) * Math.PI * 0.62, v = rnd(3, 10) * power;
        parts.push({ x, y, vx: Math.cos(a) * v, vy: Math.sin(a) * v, r: rnd(0, 6.3), vr: rnd(-0.3, 0.3), len: rnd(8, 15), c: pick(VERMICELLES), life: 1, dec: rnd(0.008, 0.016) });
    }
    if (!actif) { actif = true; requestAnimationFrame(dessinerVermicelles); }
}

export const burstEl = (el, n, power) => {
    const r = el.getBoundingClientRect();
    burst(r.left + r.width / 2, r.top + r.height / 2, n, power);
};

function dessinerVermicelles() {
    fctx.clearRect(0, 0, innerWidth, innerHeight);
    parts = parts.filter((p) => p.life > 0 && p.y < innerHeight + 60);
    fctx.lineCap = 'round';
    fctx.lineWidth = 5;
    for (const p of parts) {
        p.vy += 0.32; p.vx *= 0.985; p.vy *= 0.992;
        p.x += p.vx; p.y += p.vy; p.r += p.vr; p.life -= p.dec;
        fctx.save();
        fctx.translate(p.x, p.y);
        fctx.rotate(p.r);
        fctx.globalAlpha = Math.min(1, p.life * 2.5);
        fctx.strokeStyle = p.c;
        fctx.beginPath(); fctx.moveTo(-p.len / 2, 0); fctx.lineTo(p.len / 2, 0); fctx.stroke();
        fctx.restore();
    }
    if (parts.length) requestAnimationFrame(dessinerVermicelles);
    else { actif = false; fctx.clearRect(0, 0, innerWidth, innerHeight); }
}
