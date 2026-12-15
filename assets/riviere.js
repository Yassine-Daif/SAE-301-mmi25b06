/*
 * Rivière de chocolat en haut du héros (élément .nappe.crown de templates/components/Bloc/Enfant/Heros.html.twig).
 * Reprend la rivière du labo vol. 2 de Lilian (h8-fluides.js) : une surface en ressorts couplés, une houle,
 * des reflets qui glissent, et le pointeur qui remue le chocolat. Elle pend du haut de la page. Les coulures
 * ne sont pas des tubes réguliers : chacune s'allonge à sa vitesse, son goulot se pince, puis une goutte se
 * détache et tombe, et la coulure remonte d'un coup avant de repartir.
 * Chargé à part (module sans dépendance), comme assets/rideau.js. Si l'on réduit les animations, une seule image fixe.
 */
const RM = matchMedia('(prefers-reduced-motion: reduce)');
const CHOCOLAT = '#432617'; // --cz-chocolat-noir
const LAIT = '#5B2C19'; // --cz-chocolat-lait
const REFLET = 'rgba(255, 251, 240, '; // --cz-blanc-creme, avec une opacité
const CHUTE = 170; // hauteur sous la bande où les gouttes continuent de tomber, en s'effaçant
const PAS = 10; // une colonne d'eau tous les 10 px

const hasard = (a, b) => a + Math.random() * (b - a);
const borne = (v, a, b) => Math.max(a, Math.min(b, v));

function riviere(el) {
    const toile = document.createElement('canvas');
    toile.setAttribute('aria-hidden', 'true');
    el.append(toile);
    const ctx = toile.getContext('2d');

    let W = 1, H = 1, N = 0, h = [], v = [], t = hasard(0, 20), acc = 0, coulures = [], creux = [], gouttes = [], visible = true, elan = 0;
    const base = () => Math.min(46, H * .38);

    function nouvelleCoulure(x) {
        const grosse = Math.random() < .25;
        const w = grosse ? hasard(15, 22) : hasard(7, 14);
        const Lmax = grosse ? hasard(60, 105) : hasard(26, 70);
        return { x, w, Lmax, L0: hasard(4, 10), L: hasard(4, Lmax), vL: 0, vitesse: hasard(5, 16), ph: hasard(0, 6), recul: 0 };
    }

    function redimensionner() {
        W = el.clientWidth; H = el.clientHeight;
        const dpr = Math.min(2, devicePixelRatio || 1);
        toile.width = Math.round(W * dpr); toile.height = Math.round((H + CHUTE) * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        const n = Math.max(24, Math.round(W / PAS));
        if (n !== N) { N = n; h = new Array(N).fill(0); v = new Array(N).fill(0); }
        coulures = [];
        for (let x = hasard(20, 70); x < W - 15; x += hasard(55, 165)) coulures.push(nouvelleCoulure(x));
        // larges creux où le chocolat s'affaisse entre les coulures : le bord n'est jamais une ligne droite
        creux = [];
        for (let x = hasard(0, 80); x < W + 40; x += hasard(110, 240)) creux.push({ x, w: hasard(50, 120), p: hasard(5, 15), ph: hasard(0, 6) });
        if (RM.matches) dessiner(0);
    }

    const houle = (x) => RM.matches ? 0 : (5 + elan * 4) * Math.sin(x * .011 + t * 1.15) + (3.5 + elan * 2) * Math.sin(x * .027 - t * .8);
    const colonne = (x) => borne(x / W * (N - 1), 0, N - 1);
    function surface(x) {
        const f = colonne(x), i = Math.floor(f), j = Math.min(N - 1, i + 1), a = f - i;
        return base() + h[i] * (1 - a) + h[j] * a + houle(x);
    }
    function pousser(x, dv, large = 2) {
        const c = Math.round(colonne(x));
        for (let k = -large; k <= large; k++) { const i = c + k; if (i >= 0 && i < N) v[i] += dv * (1 - Math.abs(k) / (large + 1)); }
    }

    function physique() {
        for (let i = 0; i < N; i++) { v[i] += -.028 * h[i] - .04 * v[i]; h[i] += v[i]; }
        const G = new Array(N).fill(0), D = new Array(N).fill(0);
        for (let p = 0; p < 4; p++) {
            for (let i = 0; i < N; i++) {
                if (i > 0) { G[i] = .22 * (h[i] - h[i - 1]); v[i - 1] += G[i]; }
                if (i < N - 1) { D[i] = .22 * (h[i] - h[i + 1]); v[i + 1] += D[i]; }
            }
            for (let i = 0; i < N; i++) { if (i > 0) h[i - 1] += G[i]; if (i < N - 1) h[i + 1] += D[i]; }
        }
    }

    function avancerCoulures(dt) {
        for (const c of coulures) {
            if (c.recul > 0) {
                // après la chute, la coulure remonte comme un ressort, puis se remet à couler
                c.vL += ((c.L0 - c.L) * 60 - c.vL * 9) * dt;
                c.L += c.vL * dt;
                c.recul -= dt;
                continue;
            }
            const respire = .6 + .5 * Math.sin(t * .9 + c.ph) + .3 * Math.sin(t * 2.3 + c.ph * 2);
            c.L += c.vitesse * Math.max(.15, respire) * (1 + elan * .6) * dt;
            if (c.L >= c.Lmax) {
                const r = rayon(c);
                gouttes.push({ x: c.x, y: boutDe(c), vx: hasard(-6, 6), vy: hasard(20, 60), r: r * .95 });
                pousser(c.x, -2.5, 1);
                c.recul = .7; c.vL = 0;
                c.Lmax = c.w > 14 ? hasard(60, 105) : hasard(26, 70);
            }
        }
        gouttes = gouttes.filter((g) => {
            g.vy += 1100 * dt; g.x += g.vx * dt; g.y += g.vy * dt;
            return g.y < H + CHUTE + 20;
        });
    }

    const rayon = (c) => c.w * (.42 + .14 * borne(c.L / c.Lmax, 0, 1));

    // Une coulure : large raccord avec la nappe, corps qui s'affine, puis une goutte renflée au bout.
    function dessinerCoulure(c) {
        const s = surface(c.x) - 2, r = rayon(c), demi = c.w / 2, x = c.x;
        const aile = c.w * 1.7;
        const pince = borne(c.L / c.Lmax, 0, 1) ** 3; // le goulot se resserre juste avant la chute
        const cou = r * (.72 - .3 * pince);
        const bout = s + Math.max(c.L, aile * .55 + r);
        const hc = Math.sqrt(r * r - cou * cou);
        const a1 = Math.atan2(-hc, -cou), a2 = Math.atan2(-hc, cou);
        const milieu = s + (bout - s) * .42;
        ctx.moveTo(x - demi - aile, s - 8);
        ctx.bezierCurveTo(x - demi - aile * .35, s - 2, x - demi * 1.05, s + aile * .15, x - demi, s + aile * .5);
        ctx.bezierCurveTo(x - demi * .96, milieu, x - cou, bout - hc - r * 1.3, x - cou, bout - hc);
        ctx.arc(x, bout, r, a1, a2, true);
        ctx.bezierCurveTo(x + cou, bout - hc - r * 1.3, x + demi * .96, milieu, x + demi, s + aile * .5);
        ctx.bezierCurveTo(x + demi * 1.05, s + aile * .15, x + demi + aile * .35, s - 2, x + demi + aile, s - 8);
        ctx.closePath();
    }

    function dessinerCreux(k) {
        const s = surface(k.x) - 3, p = k.p * (.75 + .25 * Math.sin(t * .7 + k.ph)) * (1 + elan * .3), d = k.w / 2;
        ctx.moveTo(k.x - d, s);
        ctx.bezierCurveTo(k.x - d * .45, s + p * 1.25, k.x + d * .45, s + p * 1.25, k.x + d, s);
        ctx.closePath();
    }

    const boutDe = (c) => surface(c.x) - 2 + Math.max(c.L, c.w * .85 + rayon(c));

    function dessiner(dt) {
        t += dt;
        ctx.clearRect(0, 0, W, H + CHUTE);

        // nappe du fond, au lait, plus basse et décalée
        ctx.fillStyle = LAIT;
        ctx.beginPath(); ctx.moveTo(0, -2);
        for (let x = 0; x <= W + 8; x += 8) {
            const i = Math.round(colonne(x));
            ctx.lineTo(x, base() + 12 + h[i] * .45 + (RM.matches ? 0 : 6 * Math.sin(x * .009 - t * 1.05 + 1) + 3 * Math.sin(x * .031 + t * .6)));
        }
        ctx.lineTo(W, -2); ctx.closePath(); ctx.fill();

        // nappe principale, puis ses creux et ses coulures (remplis à part : aucune forme ne se soustrait à une autre)
        ctx.fillStyle = CHOCOLAT;
        ctx.beginPath(); ctx.moveTo(0, -2);
        for (let x = 0; x <= W + 6; x += 6) ctx.lineTo(x, surface(x));
        ctx.lineTo(W, -2); ctx.closePath(); ctx.fill();
        for (const k of creux) { ctx.beginPath(); dessinerCreux(k); ctx.fill(); }
        for (const c of coulures) { ctx.beginPath(); dessinerCoulure(c); ctx.fill(); }

        // reflets qui glissent le long de la surface
        ctx.save();
        ctx.lineCap = 'round';
        ctx.setLineDash([70, 55, 18, 80]); ctx.lineDashOffset = t * 34;
        ctx.strokeStyle = REFLET + '.2)'; ctx.lineWidth = 3;
        ctx.beginPath(); for (let x = 0; x <= W; x += 6) { const y = surface(x) - 9; x ? ctx.lineTo(x, y) : ctx.moveTo(x, y); } ctx.stroke();
        ctx.setLineDash([24, 120]); ctx.lineDashOffset = -t * 22;
        ctx.strokeStyle = REFLET + '.1)'; ctx.lineWidth = 2;
        ctx.beginPath(); for (let x = 0; x <= W; x += 6) { const y = surface(x) - 20; x ? ctx.lineTo(x, y) : ctx.moveTo(x, y); } ctx.stroke();
        ctx.restore();

        // brillant au bout de chaque coulure
        ctx.fillStyle = REFLET + '.28)';
        for (const c of coulures) {
            if (c.L < 8) continue;
            const r = rayon(c), bout = boutDe(c);
            ctx.beginPath(); ctx.ellipse(c.x - r * .38, bout - r * .3, r * .2, r * .3, -.5, 0, 7); ctx.fill();
        }

        // gouttes qui tombent : étirées par la vitesse, elles s'effacent sous la bande
        for (const g of gouttes) {
            const etire = 1 + Math.min(.9, g.vy / 900);
            ctx.globalAlpha = borne(1 - (g.y - H) / CHUTE, 0, 1);
            ctx.fillStyle = CHOCOLAT;
            ctx.beginPath(); ctx.ellipse(g.x, g.y, g.r / Math.sqrt(etire), g.r * etire, 0, 0, 7); ctx.fill();
            ctx.fillStyle = REFLET + '.4)';
            ctx.beginPath(); ctx.arc(g.x - g.r * .3, g.y - g.r * .4, g.r * .25, 0, 7); ctx.fill();
        }
        ctx.globalAlpha = 1;
    }

    // Le pointeur remue le chocolat quand il passe près de la surface (on écoute tout le héros).
    let avant = null;
    const zone = el.closest('section') || el.parentElement;
    zone.addEventListener('pointermove', (e) => {
        if (RM.matches) return;
        const r = el.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top, maintenant = performance.now();
        if (avant && x >= 0 && x <= W) {
            const dt = Math.max(8, maintenant - avant.t) / 1000, vy = (y - avant.y) / dt, vx = (x - avant.x) / dt, s = surface(x);
            if (y > s - 40 && y < s + 50) pousser(x, borne(vy * .016, -6, 6) + Math.min(3, Math.abs(vx) * .002), 2);
        }
        avant = { x, y, t: maintenant };
    });
    // Le défilement agite la surface, comme les nappages du labo vol. 3.
    let dernierY = scrollY;
    addEventListener('scroll', () => { elan = Math.min(1.6, elan + Math.abs(scrollY - dernierY) * .004); dernierY = scrollY; }, { passive: true });

    new ResizeObserver(redimensionner).observe(el);
    redimensionner();
    if (RM.matches) return;

    new IntersectionObserver(([e]) => { visible = e.isIntersecting; }).observe(el);
    let precedent = performance.now();
    const image = (maintenant) => {
        const dt = Math.min(.05, (maintenant - precedent) / 1000);
        precedent = maintenant;
        if (visible && !document.hidden) {
            acc += dt;
            let n = 0; while (acc > 1 / 60 && n < 4) { physique(); acc -= 1 / 60; n++; }
            elan *= .3 ** dt;
            avancerCoulures(dt);
            dessiner(dt);
        }
        requestAnimationFrame(image);
    };
    requestAnimationFrame(image);
}

document.querySelectorAll('.nappe.crown').forEach(riviere);
