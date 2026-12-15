import { Controller } from '@hotwired/stimulus';

/* Compte les caractères d'une zone de texte (« 12 / 1000 caractères »). */
export default class extends Controller {
    static targets = ['saisie', 'nombre'];

    connect() {
        this.compter();
    }

    compter() {
        this.nombreTarget.textContent = this.saisieTarget.value.length;
    }
}
