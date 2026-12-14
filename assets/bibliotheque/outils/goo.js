/*
 * Chocolat liquide, repris du moteur « Goo » du labo de Lilian (h8-base.js) : des gouttes physiques dessinées en cercles
 * et en traînées, soudées par un filtre SVG en une nappe brillante. Elles volent, se collent aux bords, coulent et
 * remplissent une flaque qui se vide. Version simplifiée : pas d'obstacles dans la page.
 */
const FILTRE = `<svg width="0" height="0" style="position:absolute" aria-hidden="true"><filter id="chocolat-liquide" x="-10%" y="-10%" width="120%" height="120%" color-interpolation-filters="sRGB">
<feGaussianBlur in="SourceGraphic" stdDeviation="6" result="b"/><feColorMatrix in="b" values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 24 -10" result="g"/>
<feGaussianBlur in="g" stdDeviation="2.4" result="gb"/><feSpecularLighting in="gb" surfaceScale="3.5" specularConstant="1" specularExponent="26" lighting-color="#ffffff" result="sp"><feDistantLight azimuth="235" elevation="48"/></feSpecularLighting>
<feComposite in="sp" in2="g" operator="in" result="spi"/><feComposite in="spi" in2="g" operator="arithmetic" k1="0" k2=".6" k3="1" k4="0"/></filter></svg>`;

const borne = (v, a, b) => Math.max(a, Math.min(b, v));

export class ChocolatLiquide {
    constructor(hote, { flaque = '#432617', viderApres = 2.4, vidange = .3 } = {}) {
        if (!document.getElementById('chocolat-liquide')) document.body.insertAdjacentHTML('beforeend', FILTRE);
        this.hote = hote; this.flaqueCouleur = flaque; this.viderApres = viderApres; this.vidange = vidange;
        this.toile = document.createElement('canvas');
        this.toile.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;filter:url(#chocolat-liquide)';
        this.toile.setAttribute('aria-hidden', 'true');
        hote.append(this.toile);
        this.gouttes = []; this.ageFlaque = 0;
        this.w = hote.clientWidth; this.h = hote.clientHeight;
        this.flaque = new Array(Math.ceil(this.w / 5) + 2).fill(0);
        let avant = performance.now();
        const pas = (maintenant) => {
            this.avancer(Math.min(.04, (maintenant - avant) / 1000));
            avant = maintenant;
            if (!this.arrete) this.raf = requestAnimationFrame(pas);
        };
        this.raf = requestAnimationFrame(pas);
    }

    arreter() { this.arrete = true; cancelAnimationFrame(this.raf); }

    lancer(x, y, vx, vy, r, c) { this.gouttes.push({ x, y, vx, vy, r, c, etat: 'vol', trace: [], age: 0, tenue: .5 + Math.random() * 1.3 }); }

    niveau(x) { return this.flaque[borne(Math.round(x / 5), 0, this.flaque.length - 1)]; }

    remplir(x, r) {
        const aire = Math.PI * r * r, sig = Math.max(8, r * 2.2), amp = aire / (sig * 2.5066);
        for (let i = 0; i < this.flaque.length; i++) { const dx = i * 5 - x; this.flaque[i] += amp * Math.exp(-dx * dx / (2 * sig * sig)); }
        this.ageFlaque = 0;
    }

    coller(g) { g.etat = 'coule'; g.vx = 0; g.vy = 0; g.trace = [[g.x, g.y]]; }

    avancer(dt) {
        const W = this.w, H = this.h, h = dt / 2;
        this.ageFlaque += dt;
        for (let k = 0; k < 2; k++) for (const g of this.gouttes) {
            g.age += h;
            if (g.etat === 'vol') {
                g.vy += 1300 * h; g.vx *= .6 ** h; g.x += g.vx * h; g.y += g.vy * h;
                if (g.x < g.r * .6) { g.x = g.r * .6; this.coller(g); continue; }
                if (g.x > W - g.r * .6) { g.x = W - g.r * .6; this.coller(g); continue; }
                if (g.y < g.r * .6 && g.vy < 0) { g.y = g.r * .6; g.etat = 'pend'; g.age = 0; continue; }
                if (g.y > H - this.niveau(g.x) - g.r * .3) { this.remplir(g.x, g.r); g.mort = true; }
            } else if (g.etat === 'coule') {
                g.y += (14 + g.r * 2.4) * h; g.r -= h * (.5 + g.r * .02);
                if (!g.trace.length || g.y - g.trace[g.trace.length - 1][1] > 3) g.trace.push([g.x, g.y]);
                if (g.trace.length > 40) g.trace.shift();
                if (g.y > H - this.niveau(g.x) - 2) { this.remplir(g.x, g.r); g.mort = true; }
                if (g.r < 1.5) g.mort = true;
            } else if (g.age > g.tenue) { g.etat = 'vol'; g.vy = 20; } else { g.r += h * 1.5; g.y += h * 9; }
        }
        this.gouttes = this.gouttes.filter((g) => !g.mort && g.y < H + 60);
        const p = this.flaque, n = p.length, q = p.slice();
        for (let i = 1; i < n - 1; i++) q[i] = p[i] + (p[i - 1] + p[i + 1] - 2 * p[i]) * borne(dt * 18, 0, .45);
        const vide = this.ageFlaque > this.viderApres ? this.vidange ** dt : 1;
        for (let i = 0; i < n; i++) p[i] = q[i] * vide;
        this.dessiner();
    }

    dessiner() {
        const r = devicePixelRatio || 1, t = this.toile;
        if (t.width !== Math.round(this.w * r)) { t.width = Math.round(this.w * r); t.height = Math.round(this.h * r); }
        const ctx = t.getContext('2d');
        ctx.setTransform(r, 0, 0, r, 0, 0); ctx.clearRect(0, 0, this.w, this.h);
        ctx.lineCap = 'round'; ctx.lineJoin = 'round';
        for (const g of this.gouttes) {
            ctx.fillStyle = ctx.strokeStyle = g.c;
            if (g.trace.length > 1) {
                ctx.lineWidth = Math.max(2, g.r * 1.15); ctx.beginPath(); ctx.moveTo(g.trace[0][0], g.trace[0][1]);
                for (const [x, y] of g.trace) ctx.lineTo(x, y);
                ctx.lineTo(g.x, g.y); ctx.stroke();
            }
            ctx.beginPath();
            if (g.etat === 'vol') { const v = Math.hypot(g.vx, g.vy), e = 1 + Math.min(.9, v / 900); ctx.ellipse(g.x, g.y, g.r * e, g.r / Math.sqrt(e), Math.atan2(g.vy, g.vx), 0, 7); } else ctx.arc(g.x, g.y, g.r, 0, 7);
            ctx.fill();
        }
        if (this.flaque.some((v) => v > .3)) {
            ctx.fillStyle = this.flaqueCouleur; ctx.beginPath(); ctx.moveTo(0, this.h + 20);
            for (let i = 0; i < this.flaque.length; i++) ctx.lineTo(i * 5, this.h - this.flaque[i] + 2);
            ctx.lineTo(this.w, this.h + 20); ctx.fill();
        }
    }

    get occupe() { return this.gouttes.length > 0 || this.flaque.some((v) => v > .4); }
}
