import { Controller } from '@hotwired/stimulus';
import { inlinerToque, humeur, sauter } from '../bibliotheque/outils/toque.js';

/* Toque vivante seule (page Bravo) : elle arrive avec l'humeur donnée et saute au clic. */
export default class extends Controller {
    static values = { svg: String, humeur: { type: String, default: 'ravi' } };

    async connect() {
        await inlinerToque(this.element, this.svgValue);
        humeur(this.element, this.element.dataset.humeurVoulue || this.humeurValue);
        sauter(this.element);
    }

    sauter() {
        sauter(this.element);
    }
}
