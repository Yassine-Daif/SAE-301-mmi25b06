import { Controller } from '@hotwired/stimulus';

/* Ouvre un <dialog> (composant Base:Dialogue) depuis un bouton : data-dialogue-cible-value="id". */
export default class extends Controller {
    static values = { cible: String };

    ouvrir() {
        document.getElementById(this.cibleValue)?.showModal();
    }
}
