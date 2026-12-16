import { Controller } from '@hotwired/stimulus';
import { exploser } from '../bibliotheque/outils/explosion.js';

/* Easter egg du pied de page enfants : la pâtisserie éclate en quelques gouttes autour d'elle (bibliotheque/outils/explosion.js). */
export default class extends Controller {
    static values = { couleurs: { type: Array, default: ['#432617', '#5B2C19', '#5B2C19', '#6B3A22', '#906F4E'] } };

    exploser() {
        exploser(this.element.querySelector('img'), this.couleursValue);
    }
}
