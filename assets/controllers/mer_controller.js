import { Controller } from '@hotwired/stimulus';
import { anim, clamp, COULEURS, ease, fit, local, loop, rnd, RM, wait } from '../chouzy/outils.js';

/*
 * Mer de chocolat du pied de page (labo de Lilian, zg.js) : houle, éclaboussures au clic,
 * pâtisseries qui flottent (un clic les fait plonger) et une tentacule qui sort de temps en temps.
 * Les URL des images viennent de Twig (asset()), car AssetMapper versionne les noms de fichiers.
 */
const PATISSERIES = [['eclair', 80], ['macaron-rose', 58], ['chou', 66], ['madeleine', 64], ['tartelette', 66], ['macaron-choco', 54], ['croissant', 74]];

export default class extends Controller {
    static targets = ['arriere', 'avant', 'tentacule'];
    static values = { images: Object };

    connect() {
        const el = this.element, back = this.arriereTarget, front = this.avantTarget, rise = this.tentaculeTarget;
        const floats = PATISSERIES.filter(([nom]) => this.imagesValue[nom]).map(([nom, w], i) => {
            const im = document.createElement('img');
            im.className = 'flotte'; im.src = this.imagesValue[nom]; im.alt = ''; im.draggable = false;
            im.style.setProperty('--w', w + 'px');
            el.appendChild(im);
            return { im, f: i / PATISSERIES.length + rnd(-0.03, 0.03), d: -1, w, sp: rnd(0.008, 0.015) };
        });
        let W = 1, H = 1, N = 0, h = [], v = [], t = 0, acc = 0, drops = [];
        const base = () => H * 0.45;
        const resize = () => {
            W = el.clientWidth; H = el.clientHeight;
            floats.forEach((f) => { f.w = f.im.offsetWidth || f.w; });
            const n = Math.max(24, Math.round(W / 10));
            if (n !== N) { N = n; h = new Array(N).fill(0); v = new Array(N).fill(0); }
        };
        this.observateur = new ResizeObserver(resize);
        this.observateur.observe(el);
        resize();
        const amb = (x) => (RM.matches ? 0 : 6 * Math.sin(x * 0.0095 + t * 1.1) + 4 * Math.sin(x * 0.024 - t * 0.8) + 2 * Math.sin(x * 0.05 + t * 1.6));
        const surf = (x) => { const f = clamp(x / W * (N - 1), 0, N - 1), i = Math.floor(f), j = Math.min(N - 1, i + 1), a = f - i; return base() + h[i] * (1 - a) + h[j] * a + amb(x); };
        const poke = (x, dv, wd = 2) => { const c = Math.round(clamp(x / W * (N - 1), 0, N - 1)); for (let k = -wd; k <= wd; k++) { const i = c + k; if (i >= 0 && i < N) v[i] += dv * (1 - Math.abs(k) / (wd + 1)); } };
        const splash = (x, n = 12, p = 1) => { poke(x, 10 * p, 3); for (let i = 0; i < n; i++) drops.push({ x: x + rnd(-10, 10), y: surf(x) - 2, vx: rnd(-160, 160) * p, vy: -rnd(220, 500) * p, r: rnd(2.5, 7) }); };
        const phys = () => {
            for (let i = 0; i < N; i++) { v[i] += -0.028 * h[i] - 0.04 * v[i]; h[i] += v[i]; }
            for (let p = 0; p < 4; p++) for (let i = 1; i < N - 1; i++) v[i] += 0.22 * (h[i - 1] + h[i + 1] - 2 * h[i]);
        };
        let lp = null;
        el.addEventListener('pointermove', (e) => {
            const q = local(e, el), now = performance.now();
            if (lp) { const dt = Math.max(8, now - lp.t) / 1000, vy = (q.y - lp.y) / dt, vx = (q.x - lp.x) / dt, s = surf(q.x); if (q.y > s - 50 && q.y < s + 40) poke(q.x, clamp(vy * 0.018, -7, 7) + Math.min(3, Math.abs(vx) * 0.002), 2); }
            lp = { x: q.x, y: q.y, t: now };
        });
        el.addEventListener('click', (e) => splash(local(e, el).x, 14, 1));
        floats.forEach((f) => f.im.addEventListener('click', (e) => { e.stopPropagation(); if (f.d < 0) f.d = 0; }));
        this.actif = true;
        const peek = async () => {
            await wait(rnd(5000, 9000));
            if (!this.actif) return;
            if (!RM.matches && el.getBoundingClientRect().top < innerHeight) {
                const x = rnd(W * 0.15, W * 0.85), y0 = base() + 40, y1 = base() - 120, flip = Math.random() < 0.5 ? -1 : 1;
                rise.style.left = (x - 39) + 'px';
                splash(x, 8, 0.7);
                await anim(rise, [{ transform: `translateY(${y0}px) scaleX(${flip})` }, { transform: `translateY(${y1}px) scaleX(${flip}) rotate(-6deg)`, offset: 0.3 }, { transform: `translateY(${y1 + 6}px) scaleX(${flip}) rotate(8deg)`, offset: 0.55 }, { transform: `translateY(${y1}px) scaleX(${flip}) rotate(-5deg)`, offset: 0.75 }, { transform: `translateY(${y0}px) scaleX(${flip})` }], { duration: 3000, easing: 'ease-in-out' }).finished;
                splash(x, 6, 0.5);
            }
            peek();
        };
        peek();
        const wave = (c, col, off, k, sp) => {
            c.fillStyle = col; c.beginPath(); c.moveTo(0, H);
            for (let x = 0; x <= W + 8; x += 8) { const i = Math.round(clamp(x / W * (N - 1), 0, N - 1)); c.lineTo(x, base() + off + h[i] * k + (RM.matches ? 0 : 7 * Math.sin(x * 0.008 - t * sp) + 4 * Math.sin(x * 0.03 + t * 0.7))); }
            c.lineTo(W, H); c.fill();
        };
        this.arreter = loop(el, (dt) => {
            t += dt; acc += dt;
            let n = 0;
            while (acc > 1 / 60 && n < 4) { phys(); acc -= 1 / 60; n++; }
            const b = fit(back, W, H);
            b.clearRect(0, 0, W, H);
            wave(b, 'rgba(144,111,78,.55)', -24, 0.3, 0.7);
            wave(b, COULEURS.lait, -11, 0.5, 1.05);
            const c = fit(front, W, H);
            c.clearRect(0, 0, W, H);
            c.fillStyle = COULEURS.noir; c.beginPath(); c.moveTo(0, H);
            for (let x = 0; x <= W + 6; x += 6) c.lineTo(x, surf(x));
            c.lineTo(W, H); c.fill();
            c.save(); c.lineCap = 'round'; c.setLineDash([80, 60, 20, 90]); c.lineDashOffset = -t * 34;
            c.strokeStyle = 'rgba(241,226,200,.3)'; c.lineWidth = 3; c.beginPath();
            for (let x = 0; x <= W; x += 6) { const y = surf(x) + 7; x ? c.lineTo(x, y) : c.moveTo(x, y); }
            c.stroke(); c.restore();
            drops = drops.filter((d) => { d.vy += 1300 * dt; d.x += d.vx * dt; d.y += d.vy * dt; if (d.vy > 0 && d.y > surf(d.x)) { poke(d.x, Math.min(14, d.vy * 0.01 + d.r * 0.6), 2); return false; } return d.x > -20 && d.x < W + 20; });
            for (const d of drops) { const st = 1 + Math.min(0.8, Math.hypot(d.vx, d.vy) / 1000); c.fillStyle = COULEURS.noir; c.beginPath(); c.ellipse(d.x, d.y, d.r * st, d.r / Math.sqrt(st), Math.atan2(d.vy, d.vx), 0, 7); c.fill(); }
            for (const f of floats) {
                if (!RM.matches) f.f += f.sp * dt;
                if (f.f > 1.1) f.f = -0.1;
                const x = f.f * W, slope = (surf(x + 14) - surf(x - 14)) / 28;
                let dy = 0;
                if (f.d >= 0) { f.d += dt; if (f.d < 0.3) dy = ease.inOut(f.d / 0.3) * f.w * 0.7; else { if (!f.pop) { f.pop = 1; splash(x, 10, 0.9); } const u = f.d - 0.3; dy = f.w * 0.7 * Math.exp(-u * 5) * Math.cos(u * 11); if (u > 1.4) { f.d = -1; f.pop = 0; } } }
                const y = surf(x) - f.w * 0.62 + dy + Math.sin(t * 2 + f.f * 9) * 2;
                f.im.style.transform = `translate(${(x - f.w / 2).toFixed(1)}px,${y.toFixed(1)}px) rotate(${(Math.atan(slope) * 57 + Math.sin(t * 1.6 + f.f * 7) * 5).toFixed(1)}deg)`;
            }
        });
    }

    disconnect() {
        this.actif = false;
        this.arreter?.();
        this.observateur?.disconnect();
        this.element.querySelectorAll('.flotte').forEach((im) => im.remove());
    }
}
