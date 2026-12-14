import { Controller } from '@hotwired/stimulus';

/* Formulaire de filtres en GET : il s'envoie seul quand un choix change, et après une pause dans la recherche. */
export default class extends Controller {
    changer() {
        this.element.requestSubmit();
    }

    saisir() {
        clearTimeout(this.minuteur);
        this.minuteur = setTimeout(() => this.element.requestSubmit(), 500);
    }

    disconnect() {
        clearTimeout(this.minuteur);
    }
}
