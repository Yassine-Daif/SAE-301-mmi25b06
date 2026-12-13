import { Controller } from '@hotwired/stimulus';
import { RM } from '../bibliotheque/outils/toque.js';

/*
 * Pas à pas (labo vol. 1 de Lilian) : une ventouse par étape le long de la tentacule. À l'arrivée sur une étape,
 * le remplissage part de l'étape précédente, la nouvelle ventouse grossit, puis la fiche glisse depuis la droite.
 */
export default class extends Controller {
    static targets = ['barre', 'rempli', 'ventouses'];
    static values = { n: Number, total: Number };

    connect() {
        const chemin = this.rempliTarget, L = chemin.getTotalLength(), total = this.totalValue;
        const fraction = (i) => .06 + (.88 * i) / Math.max(1, total - 1);
        this.ventousesTarget.innerHTML = Array.from({ length: total }, (_, i) => {
            const p = chemin.getPointAtLength(L * fraction(i));
            return `<g class="${i < this.nValue ? 'est-faite' : ''}"><circle cx="${p.x.toFixed(1)}" cy="${p.y.toFixed(1)}" r="12"/><circle class="coeur" cx="${p.x.toFixed(1)}" cy="${p.y.toFixed(1)}" r="5"/></g>`;
        }).join('');
        const vers = this.nValue >= total ? 1 : fraction(this.nValue - 1) + .015;
        const depuis = this.nValue > 1 ? fraction(this.nValue - 2) + .015 : 0;
        chemin.style.strokeDasharray = L;
        chemin.style.strokeDashoffset = L * (1 - (RM.matches ? vers : depuis));
        if (RM.matches) return;
        requestAnimationFrame(() => requestAnimationFrame(() => {
            chemin.style.transition = 'stroke-dashoffset .7s cubic-bezier(.34,1.3,.64,1)';
            chemin.style.strokeDashoffset = L * (1 - vers);
        }));
        const nouvelle = this.ventousesTarget.children[this.nValue - 1];
        nouvelle?.animate([{ transform: 'scale(1)' }, { transform: 'scale(1.55)', offset: .4 }, { transform: 'scale(1)' }], { duration: 520, delay: 380, easing: 'ease-out' });
        document.querySelector('.e-pas__fiche')?.animate([{ transform: 'translateX(45%) rotate(6deg)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 650, delay: 120, easing: 'cubic-bezier(.34, 1.56, .64, 1)', fill: 'backwards' });
    }
}
