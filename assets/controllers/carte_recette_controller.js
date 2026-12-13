import { Controller } from '@hotwired/stimulus';
import { RM } from '../bibliotheque/outils/toque.js';

/* Carte recette (labo vol. 1 de Lilian) : inclinaison 3D vers la souris. Le reste (cadre, tentacule) est en CSS au survol. */
export default class extends Controller {
    incliner(e) {
        if (e.pointerType !== 'mouse' || RM.matches) return;
        const r = this.element.getBoundingClientRect();
        const px = (e.clientX - r.left) / r.width - .5, py = (e.clientY - r.top) / r.height - .5;
        this.element.style.setProperty('--ry', `${(px * 16).toFixed(2)}deg`);
        this.element.style.setProperty('--rx', `${(-py * 12).toFixed(2)}deg`);
    }

    redresser() {
        this.element.style.setProperty('--ry', '0deg');
        this.element.style.setProperty('--rx', '0deg');
    }
}
