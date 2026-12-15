import { Controller } from '@hotwired/stimulus';
import { RM } from '../bibliotheque/outils/toque.js';

/*
 * Étapes numérotées (templates/components/Bloc/Adulte/TroisPoints.html.twig, styles blocs/trois-points.css).
 * Quand la section arrive à l'écran, un fil de chocolat se dessine en arc d'un numéro au suivant, et un petit
 * Chou'zy saute le long du fil ; chaque fiche s'éveille quand il pose le pied sur son numéro. Quand les fiches
 * sont l'une sous l'autre (mobile), pas de fil : elles s'éveillent l'une après l'autre.
 * Si la section est déjà à l'écran au démarrage, ou si l'on réduit les animations, tout est affiché d'emblée.
 */
const SAUT = .75; // durée d'un saut d'un numéro au suivant, en secondes
const POSE = .22; // petite pause sur chaque numéro
const ARC = 44; // hauteur de l'arc au-dessus des numéros, en px

const doux = (u) => .5 - Math.cos(Math.PI * u) / 2;

export default class extends Controller {
    static targets = ['trace', 'fil', 'guide', 'point', 'numero'];

    connect() {
        this.longueur = 0; this.reperes = []; this.position = 0;
        this.mesurer();
        this.redim = new ResizeObserver(() => { this.mesurer(); this.dessiner(); });
        this.redim.observe(this.element);

        if (RM.matches || this.element.getBoundingClientRect().top < innerHeight * .8) { this.terminer(); return; }
        this.element.classList.add('est-attente');
        this.dessiner();
        this.vue = new IntersectionObserver(([e]) => { if (e.isIntersecting) { this.vue.disconnect(); this.lancer(); } }, { threshold: .4 });
        this.vue.observe(this.element);
    }

    disconnect() {
        this.redim.disconnect();
        this.vue?.disconnect();
        cancelAnimationFrame(this.raf);
        this.minuteries?.forEach(clearTimeout);
    }

    // Centre de chaque numéro dans le cadre, puis le chemin en arcs qui les relie.
    mesurer() {
        const cadre = this.element.getBoundingClientRect();
        const centres = this.numeroTargets.map((n) => {
            const r = n.getBoundingClientRect();
            // une fiche qui attend est 26 px plus bas (blocs/trois-points.css) : on vise sa place finale
            const attente = this.element.classList.contains('est-attente') && !n.closest('li').classList.contains('est-atteint') ? 26 : 0;
            return { x: r.left - cadre.left + r.width / 2, y: r.top - cadre.top + r.height / 2 - attente, rayon: r.width / 2 };
        });
        const enLigne = centres.length > 1 && centres.every((c) => Math.abs(c.y - centres[0].y) < 24);
        this.element.classList.toggle('est-colonne', !enLigne);
        this.centres = centres;
        if (!enLigne) { this.longueur = 0; return; }

        let d = `M${centres[0].x} ${centres[0].y}`;
        this.reperes = [0];
        for (let i = 1; i < centres.length; i++) {
            const a = centres[i - 1], b = centres[i], haut = Math.min(a.y, b.y) - ARC;
            d += `C${a.x + (b.x - a.x) * .25} ${haut} ${a.x + (b.x - a.x) * .75} ${haut} ${b.x} ${b.y}`;
            this.filTarget.setAttribute('d', d);
            this.reperes.push(this.filTarget.getTotalLength());
        }
        this.traceTarget.setAttribute('d', d);
        this.filTarget.setAttribute('d', d);
        this.longueur = this.filTarget.getTotalLength();
        this.filTarget.style.strokeDasharray = `${this.longueur} ${this.longueur}`;
    }

    // Dessine le fil jusqu'à this.position (en px le long du chemin) et pose Chou'zy au bout.
    dessiner() {
        if (!this.longueur) return;
        this.filTarget.style.strokeDashoffset = String(this.longueur - this.position);
        if (this.guideTarget.hidden) return;
        const p = this.filTarget.getPointAtLength(this.position), w = this.guideTarget.offsetWidth, h = this.guideTarget.offsetHeight;
        const rayon = this.centres[0]?.rayon ?? 27;
        this.guideTarget.style.transform = `translate(${p.x - w / 2}px, ${p.y - rayon - h + 6}px)`;
    }

    eveiller(i) {
        const point = this.pointTargets[i];
        if (!point || point.classList.contains('est-atteint')) return;
        point.classList.add('est-atteint');
        if (!this.guideTarget.hidden && !RM.matches) {
            this.guideTarget.animate([{ transform: `${this.guideTarget.style.transform} scale(1.15, .8)` }, { transform: this.guideTarget.style.transform }], { duration: 260, easing: 'ease-out' });
        }
    }

    lancer() {
        if (!this.longueur) {
            // fiches l'une sous l'autre : elles s'éveillent tour à tour
            this.minuteries = this.pointTargets.map((_, i) => setTimeout(() => this.eveiller(i), 120 + i * 260));
            return;
        }
        this.guideTarget.hidden = false;
        this.eveiller(0);
        const sauts = this.reperes.length - 1, debut = performance.now();
        const pas = (maintenant) => {
            const t = (maintenant - debut) / 1000, k = Math.floor(t / (SAUT + POSE));
            if (k >= sauts) {
                this.position = this.longueur; this.dessiner(); this.eveiller(sauts);
                return;
            }
            const u = Math.min(1, (t - k * (SAUT + POSE)) / SAUT);
            this.position = this.reperes[k] + doux(u) * (this.reperes[k + 1] - this.reperes[k]);
            this.dessiner();
            if (u >= 1) this.eveiller(k + 1);
            this.raf = requestAnimationFrame(pas);
        };
        this.raf = requestAnimationFrame(pas);
    }

    terminer() {
        this.position = this.longueur;
        this.dessiner();
        this.pointTargets.forEach((p) => p.classList.add('est-atteint'));
    }
}
