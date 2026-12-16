/*
 * Rivière de chocolat en haut du héros (élément .nappe.crown de templates/components/Bloc/Enfant/Heros.html.twig)
 * et sous l'en-tête des autres pages (bande .riviere-page de templates/base.html.twig : nappe plus haute, coulures moins nombreuses et plus larges).
 * Reprend la rivière du labo vol. 2 de Lilian (h8-fluides.js) : une surface en ressorts couplés, une houle,
 * des reflets qui glissent, et le pointeur qui remue le chocolat. Elle pend du haut de la page.
 * Les coulures suivent un chocolat épais : chacune garde à peu près sa largeur, se raccorde à la nappe par un
 * conge arrondi et finit par une tête ronde plus large que le corps. Elle ralentit en s'allongeant et la plupart
 * s'arrêtent. De temps en temps, une vague de chocolat descend le long d'une coulure et la relance. Une coulure
 * assez longue alourdit sa tête, son cou se pince, puis la goutte se détache (un fil qui casse, une gouttelette)
 * et oscille en tombant ; la coulure remonte d'un coup.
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

function riviere(el, courtes = false) {
    const toile = document.createElement('canvas');
    toile.setAttribute('aria-hidden', 'true');
    el.append(toile);
    const ctx = toile.getContext('2d');

    let W = 1, H = 1, N = 0, h = [], v = [], t = hasard(0, 20), acc = 0, coulures = [], creux = [], gouttes = [], visible = true, elan = 0;
    // Tous les réglages propres aux deux usages : héros, ou bandeau sous l'en-tête (moins de coulures, plus larges, nappe plus haute).
    const reglages = courtes ? {
        // Même épaisseur dans le héros, plus haut, que dans le bandeau de 56 px.
        nappe: (h) => Math.min(26, h * .46),
        longueur: .52,
        largeur: (L) => (Math.random() < .35 ? hasard(30, 38) : hasard(22, 30)) + L * .08,
        emplacements: (largeur) => {
            // 1 à 2 coulures sur mobile, 3 à 4 sur tablette, 4 à 5 sur grand écran, jamais près des bords.
            const n = largeur < 600 ? (Math.random() < .45 ? 1 : 2) : largeur < 1200 ? (Math.random() < .5 ? 3 : 4) : (Math.random() < .5 ? 4 : 5);
            const marge = 55, pas = (largeur - 2 * marge) / n;
            return Array.from({ length: n }, (_, i) => marge + pas * (i + .5) + (Math.random() - .5) * pas * .5);
        },
        creux: { pas: [140, 280], largeur: [70, 150], p: [7, 18] },
        seuil: () => 36,
        plafond: 52,
    } : {
        nappe: (h) => Math.min(46, h * .38),
        longueur: 1,
        largeur: (L) => (Math.random() < .2 ? hasard(15, 21) : hasard(10, 14)) + L * .06,
        emplacements: (largeur) => {
            const xs = [];
            for (let x = hasard(15, 60); x < largeur - 15; x += hasard(38, 150)) xs.push(x);
            return xs;
        },
        creux: { pas: [110, 240], largeur: [50, 120], p: [5, 15] },
        seuil: (c) => 70 + c.w,
        plafond: Infinity,
    };
    const base = () => reglages.nappe(H);

    function nouvelleCoulure(x) {
        const u = Math.random(), Lfin = (u < .45 ? hasard(6, 26) : u < .85 ? hasard(28, 66) : hasard(72, 125)) * reglages.longueur;
        // une longue coulure porte plus de chocolat : elle est aussi plus large
        const w = reglages.largeur(Lfin);
        const c = { x, w, Lfin, L: hasard(2, Lfin), vL: 0, v: hasard(16, 32), tete: hasard(1.1, 1.25), pince: 0, penche: hasard(-.05, .05), ondes: [], etat: 'coule', attente: 0 };
        if (c.L > Lfin * .8) { c.L = Lfin; c.etat = 'repos'; c.attente = hasard(1, 9); }
        return c;
    }

    function redimensionner() {
        W = el.clientWidth; H = el.clientHeight;
        const dpr = Math.min(2, devicePixelRatio || 1);
        toile.width = Math.round(W * dpr); toile.height = Math.round((H + CHUTE) * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        const n = Math.max(24, Math.round(W / PAS));
        if (n !== N) { N = n; h = new Array(N).fill(0); v = new Array(N).fill(0); }
        coulures = reglages.emplacements(W).map(nouvelleCoulure);
        // larges creux où le chocolat s'affaisse entre les coulures : le bord n'est jamais une ligne droite
        creux = [];
        for (let x = hasard(0, 80); x < W + 40; x += hasard(...reglages.creux.pas)) {
            creux.push({ x, w: hasard(...reglages.creux.largeur), p: hasard(...reglages.creux.p), ph: hasard(0, 6) });
        }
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
        // Le creux reste borné : un pointeur très rapide ne creuse plus la nappe en pointe.
        for (let i = 0; i < N; i++) { v[i] += -.028 * h[i] - .04 * v[i]; h[i] = borne(h[i] + v[i], -22, 22); }
        const G = new Array(N).fill(0), D = new Array(N).fill(0);
        for (let p = 0; p < 4; p++) {
            for (let i = 0; i < N; i++) {
                if (i > 0) { G[i] = .22 * (h[i] - h[i - 1]); v[i - 1] += G[i]; }
                if (i < N - 1) { D[i] = .22 * (h[i] - h[i + 1]); v[i + 1] += D[i]; }
            }
            for (let i = 0; i < N; i++) { if (i > 0) h[i - 1] += G[i]; if (i < N - 1) h[i + 1] += D[i]; }
        }
    }

    // Au-delà de cette longueur, la tête finit par se détacher. Sous l'en-tête, les coulures restent contenues pour ne pas cacher les titres.
    const seuil = reglages.seuil, PLAFOND = reglages.plafond;
    const R = (c) => c.w / 2 * c.tete;
    const boutDe = (c) => surface(c.x) - 2 + c.L + R(c);

    function avancerCoulures(dt) {
        for (const c of coulures) {
            for (const o of c.ondes) o.y += 65 * dt;
            if (c.etat === 'coule') {
                // un chocolat épais ralentit à mesure qu'il s'allonge
                c.L += c.v * (1 + elan * .6) * Math.max(0, 1 - c.L / c.Lfin) ** .7 * dt + .2 * dt;
                if (c.L >= c.Lfin - .4) {
                    if (c.Lfin > seuil(c)) c.etat = 'goutte';
                    else { c.etat = 'repos'; c.attente = hasard(3, 11); }
                }
            } else if (c.etat === 'repos') {
                c.attente -= dt * (1 + elan);
                if (c.attente <= 0 && !c.ondes.length && c.L < PLAFOND) {
                    // une vague de chocolat descend le long de la coulure ; arrivée en bas, elle la relance
                    c.ondes.push({ y: -4, a: hasard(.35, .6), allonge: hasard(10, 38) });
                }
            } else if (c.etat === 'goutte') {
                // la tête s'alourdit et tire la coulure, le cou se pince de plus en plus vite
                c.tete += (1.62 - c.tete) * 1.4 * dt;
                c.L += 7 * dt;
                c.pince = Math.min(1, c.pince + (.3 + 2.6 * c.pince * c.pince) * dt);
                if (c.pince >= 1) detacher(c);
            } else if (c.etat === 'recul') {
                // la coulure remonte comme un ressort, puis se repose
                c.vL += ((c.Lfin - c.L) * 90 - c.vL * 11) * dt;
                c.L += c.vL * dt;
                c.attente -= dt;
                if (c.attente <= 0) { c.etat = 'repos'; c.attente = hasard(2, 7); }
            }
            c.ondes = c.ondes.filter((o) => {
                if (o.y < c.L) return true;
                c.Lfin = Math.min(PLAFOND, c.L + o.allonge); c.v = hasard(14, 26); c.etat = 'coule';
                return false;
            });
        }
        gouttes = gouttes.filter((g) => {
            g.age += dt; g.vy += 1250 * dt; g.x += g.vx * dt; g.y += g.vy * dt;
            return g.y < H + CHUTE + 20;
        });
    }

    function detacher(c) {
        const r = R(c), bas = boutDe(c), rg = r * .92;
        gouttes.push({ x: c.x + c.penche * c.L, y: bas - rg, vx: hasard(-4, 4), vy: hasard(30, 60), r: rg, age: 0, coulure: c });
        gouttes.push({ x: c.x + c.penche * c.L, y: bas - r * 2.4, vx: hasard(-6, 6), vy: hasard(10, 30), r: Math.max(1.2, c.w * .09), age: 0 });
        pousser(c.x, -2, 1);
        c.Lfin = Math.max(6, c.L - r * 1.9); c.vL = -40; c.tete = hasard(1.1, 1.2); c.pince = 0;
        c.etat = 'recul'; c.attente = .9;
    }

    const smax = (a, b) => (a + b + Math.sqrt((a - b) ** 2 + 2.2)) / 2;

    // Demi-largeur de la coulure à la distance y sous la nappe : conge, corps à peine effilé, vagues, cou, tête ronde.
    function demiLargeur(c, y) {
        const r = R(c), yc = c.L;
        let corps = c.w / 2 * (1 - .14 * borne(y / Math.max(c.L, 1), 0, 1)) + c.w * .8 * Math.exp(-Math.max(0, y) / (c.w * .55));
        for (const o of c.ondes) corps += c.w / 2 * o.a * Math.exp(-(((y - o.y) / (c.w * .9)) ** 2));
        if (c.pince > 0) corps *= 1 - .86 * c.pince ** 1.6 * Math.exp(-(((y - (yc - r * 1.05)) / (c.w * .35 + r * .45)) ** 2));
        if (y > yc) corps *= borne(1 - (y - yc) / (r * .55), 0, 1);
        const dy = y - yc, tete = Math.abs(dy) < r ? Math.sqrt(r * r - dy * dy) : 0;
        return smax(corps, tete);
    }

    function dessinerCoulure(c) {
        const s = surface(c.x) - 2, fin = c.L + R(c);
        const gauche = [], droite = [], conge = c.w * 1.5;
        // Le haut de la coulure (le conge) suit la surface sur ses bords : quand le pointeur creuse la nappe,
        // un haut plat dépassait sous la surface et dessinait une lame horizontale.
        const bord = (xb, yy) => { const m = borne(yy / conge, 0, 1); return (surface(xb) - 2) * (1 - m) + s * m + yy; };
        for (let y = -6; ; y += y > c.L ? .8 : 2) {
            const yy = Math.min(y, fin), d = demiLargeur(c, yy), x = c.x + c.penche * Math.max(0, yy);
            gauche.push(x - d, bord(x - d, yy)); droite.push(x + d, bord(x + d, yy));
            if (yy >= fin) break;
        }
        ctx.moveTo(gauche[0], gauche[1]);
        for (let i = 2; i < gauche.length; i += 2) ctx.lineTo(gauche[i], gauche[i + 1]);
        for (let i = droite.length - 2; i >= 0; i -= 2) ctx.lineTo(droite[i], droite[i + 1]);
        ctx.closePath();
    }

    function dessinerCreux(k) {
        const p = k.p * (.75 + .25 * Math.sin(t * .7 + k.ph)) * (1 + elan * .3), d = k.w / 2;
        // Les deux bords du creux partent de la surface là où ils sont, pas à la hauteur du milieu.
        const sg = surface(k.x - d) - 3, sd = surface(k.x + d) - 3, s = surface(k.x) - 3;
        ctx.moveTo(k.x - d, sg);
        ctx.bezierCurveTo(k.x - d * .45, s + p * 1.25, k.x + d * .45, s + p * 1.25, k.x + d, sd);
        ctx.lineTo(k.x + d, -2); ctx.lineTo(k.x - d, -2);
        ctx.closePath();
    }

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

        // reflets : un filet le long du corps, un point brillant sur la tête
        ctx.save();
        ctx.lineCap = 'round'; ctx.strokeStyle = REFLET + '.16)'; ctx.lineWidth = 1.6; ctx.fillStyle = REFLET + '.3)';
        for (const c of coulures) {
            const r = R(c), s = surface(c.x) - 2;
            if (c.L > c.w * 1.6) {
                ctx.beginPath();
                for (let y = c.w * .9; y < c.L - r * .6; y += 3) { const x = c.x + c.penche * y - demiLargeur(c, y) * .45; y > c.w ? ctx.lineTo(x, s + y) : ctx.moveTo(x, s + y); }
                ctx.stroke();
            }
            if (c.L > 4) { ctx.beginPath(); ctx.ellipse(c.x + c.penche * c.L - r * .4, s + c.L - r * .15, r * .18, r * .3, -.4, 0, 7); ctx.fill(); }
        }
        ctx.restore();

        // gouttes qui tombent : un fil les retient un instant, puis elles oscillent (allongées, aplaties) en s'effaçant sous la bande
        for (const g of gouttes) {
            ctx.globalAlpha = borne(1 - (g.y - H) / CHUTE, 0, 1);
            ctx.fillStyle = CHOCOLAT;
            if (g.coulure && g.age < .07) {
                const c = g.coulure;
                ctx.strokeStyle = CHOCOLAT; ctx.lineWidth = Math.max(1, c.w * .12 * (1 - g.age / .07)); ctx.lineCap = 'round';
                ctx.beginPath(); ctx.moveTo(c.x + c.penche * c.L, boutDe(c) - 1); ctx.lineTo(g.x, g.y - g.r * .8); ctx.stroke();
            }
            const o = .24 * Math.exp(-g.age * 5) * Math.cos(g.age * 36), etire = 1 + Math.min(.2, g.vy / 3500);
            ctx.beginPath(); ctx.ellipse(g.x, g.y, g.r * (1 + o) / etire, g.r * (1 - o) * etire, 0, 0, 7); ctx.fill();
            if (g.r > 2.5) { ctx.fillStyle = REFLET + '.35)'; ctx.beginPath(); ctx.ellipse(g.x - g.r * .35, g.y - g.r * .35, g.r * .2, g.r * .28, -.4, 0, 7); ctx.fill(); }
        }
        ctx.globalAlpha = 1;
    }

    // Le pointeur remue le chocolat quand il passe près de la surface (on écoute tout le héros).
    let avant = null;
    const zone = el.closest('section, main') || el.parentElement;
    zone.addEventListener('pointermove', (e) => {
        if (RM.matches) return;
        const r = el.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top, maintenant = performance.now();
        if (avant && x >= 0 && x <= W) {
            const dt = Math.max(8, maintenant - avant.t) / 1000, vy = (y - avant.y) / dt, vx = (x - avant.x) / dt, s = surface(x);
            if (y > s - 40 && y < s + 50) pousser(x, borne(vy * .012, -4, 4) + Math.min(2, Math.abs(vx) * .0015), 2);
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

// La bande sous l'en-tête (templates/base.html.twig) prend la couleur de la section qui la suit.
function fondSuivant(el) {
    // Le script du module est placé entre la bande et le contenu de la page.
    let n = el.nextElementSibling;
    while (n && (n.tagName === 'SCRIPT' || n.tagName === 'STYLE' || n.tagName === 'LINK' || n.tagName === 'TEMPLATE')) n = n.nextElementSibling;
    if (!n) return '';
    const c = getComputedStyle(n).backgroundColor;
    return c === 'transparent' || c === 'rgba(0, 0, 0, 0)' ? '' : c;
}

document.querySelectorAll('.nappe.crown').forEach((el) => {
    const bande = el.closest('.riviere-page');
    // Le héros prend les coulures du bandeau : un seul chocolat sur tout le site.
    if (!bande) { riviere(el, true); return; }
    if (document.querySelector('.hero .nappe.crown')) { bande.remove(); return; }
    bande.style.backgroundColor = fondSuivant(bande);
    riviere(el, true);
});
