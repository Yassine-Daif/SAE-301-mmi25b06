import { Controller } from '@hotwired/stimulus';

/* Un <details> ouvert sur grand écran, replié sur téléphone (ex. : filtres du catalogue). */
export default class extends Controller {
    static values = { largeur: { type: Number, default: 900 } };

    connect() {
        if (matchMedia(`(max-width: ${this.largeurValue}px)`).matches) {
            this.element.open = false;
        }
    }
}
