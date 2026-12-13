import { Controller } from '@hotwired/stimulus';
import { RM } from '../bibliotheque/outils/toque.js';

/*
 * Chargement au favicon (labo vol. 3 de Lilian, cz-ui.js) : la silhouette de la toque se remplit de chocolat
 * qui clapote. Le pourcentage avance tout seul jusqu'à 90 %, puis passe à 100 % quand le jeu a fini de charger.
 */
const S = 200, K = S / 480;

export default class extends Controller {
    static targets = ['toile', 'pourcent', 'ecran', 'jeu'];
    static values = { svg: String };

    async connect() {
        this.p = 0; this.but = 0; this.t = 0; this.bulles = [];
        const doc = new DOMParser().parseFromString(await (await fetch(this.svgValue)).text(), 'image/svg+xml');
        const chemins = [...doc.querySelectorAll('path')];
        this.silhouette = new Path2D(chemins[0].getAttribute('d'));
        this.tentacules = chemins.slice(1).map((q) => ({ p: new Path2D(q.getAttribute('d')), w: +(q.getAttribute('stroke-width') || 0), fill: q.getAttribute('fill') }));
        this.masque = this.toileHors(); this.forme(this.masque.getContext('2d'), '#000');
        this.liquide = this.toileHors();
        this.avancer();
        if (this.jeuTarget.contentDocument?.readyState === 'complete' && this.jeuTarget.contentDocument.URL !== 'about:blank') this.fini();
        let avant = performance.now();
        const pas = (maintenant) => {
            const dt = Math.min(.05, (maintenant - avant) / 1000);
            avant = maintenant;
            this.dessiner(dt);
            if (!this.termine) this.raf = requestAnimationFrame(pas);
        };
        this.raf = requestAnimationFrame(pas);
    }

    disconnect() {
        cancelAnimationFrame(this.raf);
        clearTimeout(this.minuterie);
    }

    avancer() {
        if (this.charge || this.but >= 90) return;
        this.but = Math.min(90, this.but + 6 + Math.random() * 16);
        this.minuterie = setTimeout(() => this.avancer(), 120 + Math.random() * 300);
    }

    fini() {
        this.charge = true;
        this.but = 100;
        setTimeout(() => {
            this.ecranTarget.classList.add('est-fini');
            setTimeout(() => { this.termine = true; this.ecranTarget.hidden = true; }, RM.matches ? 0 : 600);
        }, RM.matches ? 0 : 700);
    }

    toileHors() {
        const c = document.createElement('canvas');
        c.width = c.height = S * 2;
        c.getContext('2d').setTransform(2, 0, 0, 2, 0, 0);
        return c;
    }

    forme(x, couleur) {
        x.save(); x.scale(K, K);
        x.fillStyle = couleur; x.strokeStyle = couleur; x.lineCap = 'round'; x.lineJoin = 'round';
        x.fill(this.silhouette);
        for (const q of this.tentacules) {
            if (q.w) { x.lineWidth = q.w; x.stroke(q.p); }
            if (q.fill && q.fill !== 'none') x.fill(q.p);
        }
        x.restore();
    }

    dessiner(dt) {
        this.t += dt;
        this.p += (this.but - this.p) * Math.min(1, dt * 3);
        this.pourcentTarget.textContent = `${Math.round(this.p)} %`;
        const toile = this.toileTarget, ctx = toile.getContext('2d'), r = devicePixelRatio || 1;
        if (toile.width !== S * r) { toile.width = toile.height = S * r; }
        ctx.setTransform(r, 0, 0, r, 0, 0);
        ctx.clearRect(0, 0, S, S);
        ctx.fillStyle = '#432617'; ctx.beginPath(); ctx.arc(S / 2, S / 2, S / 2, 0, 7); ctx.fill();
        ctx.fillStyle = '#F1E2C8'; ctx.beginPath(); ctx.arc(S / 2, S / 2, S / 2 - 9, 0, 7); ctx.fill();
        this.forme(ctx, '#E5C89C');
        const lx = this.liquide.getContext('2d');
        lx.setTransform(2, 0, 0, 2, 0, 0); lx.globalCompositeOperation = 'source-over'; lx.clearRect(0, 0, S, S);
        const haut = 36, bas = 172, y0 = bas - (bas - haut) * this.p / 100, t = this.t;
        const vague = (x) => y0 + (RM.matches ? 0 : 4 * Math.sin(x * .07 + t * 3) + 2.5 * Math.sin(x * .13 - t * 2.1));
        const g = lx.createLinearGradient(0, y0, 0, bas);
        g.addColorStop(0, '#7A4A2E'); g.addColorStop(.3, '#5B2C19'); g.addColorStop(1, '#432617');
        lx.fillStyle = g; lx.beginPath(); lx.moveTo(0, S);
        for (let x = 0; x <= S; x += 4) lx.lineTo(x, vague(x));
        lx.lineTo(S, S); lx.fill();
        if (this.p > 4 && !RM.matches && Math.random() < dt * 4) this.bulles.push({ x: 80 + Math.random() * 40, y: bas, r: 2 + Math.random() * 2, s: 20 + Math.random() * 20 });
        this.bulles = this.bulles.filter((b) => {
            b.y -= b.s * dt;
            if (b.y < vague(b.x) + 3) return false;
            lx.strokeStyle = 'rgba(241,226,200,.6)'; lx.lineWidth = 1.5; lx.beginPath(); lx.arc(b.x, b.y, b.r, 0, 7); lx.stroke();
            return true;
        });
        lx.setTransform(1, 0, 0, 1, 0, 0); lx.globalCompositeOperation = 'destination-in'; lx.drawImage(this.masque, 0, 0);
        ctx.drawImage(this.liquide, 0, 0, S, S);
    }
}
