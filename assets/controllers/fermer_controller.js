import { Controller } from '@hotwired/stimulus';

/* Masque l'élément (message fermable). */
export default class extends Controller {
    fermer() {
        this.element.hidden = true;
    }
}
