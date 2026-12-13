import { Controller } from '@hotwired/stimulus';
import { RM } from '../bibliotheque/outils/toque.js';
import { ligneEnroulee, contourTentacule } from '../bibliotheque/outils/tentacule.js';

/* FAQ à tentacule (labo vol. 3 de Lilian) : la tentacule de la réponse ouverte se déroule, celle qui se ferme s'enroule. */
export default class extends Controller {
    static targets = ['question'];

    connect() {
        this.items = this.questionTargets.map((d) => ({ d, svg: d.querySelector('svg'), corps: d.querySelector('.corps'), ventouses: d.querySelector('.ventouses'), reponse: d.querySelector('.a-faq__reponse'), p: d.open ? 1 : 0, ph: Math.random() * 6 }));
        this.t = 0;
        this.surBascule = () => this.demarrer();
        this.questionTargets.forEach((d) => d.addEventListener('toggle', this.surBascule));
        this.demarrer();
    }

    disconnect() {
        cancelAnimationFrame(this.raf);
        this.questionTargets.forEach((d) => d.removeEventListener('toggle', this.surBascule));
    }

    demarrer() {
        cancelAnimationFrame(this.raf);
        let avant = performance.now();
        const pas = (maintenant) => {
            const dt = Math.min(.05, (maintenant - avant) / 1000);
            avant = maintenant;
            this.t += dt;
            let bouge = false;
            for (const it of this.items) {
                const cible = it.d.open ? 1 : 0;
                it.p = Math.max(0, Math.min(1, it.p + Math.max(-dt * 2.4, Math.min(dt * 1.5, cible - it.p))));
                if (it.p <= .001) { it.corps.setAttribute('d', ''); it.ventouses.setAttribute('d', ''); continue; }
                const h = it.reponse.clientHeight;
                if (h < 6) continue;
                it.svg.setAttribute('viewBox', `0 0 70 ${h}`);
                const e = 1 - (1 - it.p) ** 3, tour = Math.PI * (3.6 + (1.7 - 3.6) * e);
                const [corps, ventouses] = contourTentacule(ligneEnroulee(28, -6, Math.PI / 2 + .12, (h + 6) * (.2 + .8 * e), -tour, 30, RM.matches ? 0 : .14 * e, this.t * 2.2 + it.ph, 3.4), 20);
                it.corps.setAttribute('d', corps);
                it.ventouses.setAttribute('d', ventouses);
                // L'ondulation continue tant qu'une réponse est ouverte, sauf si l'utilisateur demande moins d'animations.
                if (it.p !== cible || (cible === 1 && !RM.matches)) bouge = true;
            }
            if (bouge) this.raf = requestAnimationFrame(pas);
        };
        this.raf = requestAnimationFrame(pas);
    }
}
