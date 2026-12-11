import { Controller } from '@hotwired/stimulus';

/* Lit la consigne à voix haute (synthèse vocale du navigateur), pour les enfants qui ne lisent pas encore. */
export default class extends Controller {
    static targets = ['texte'];

    connect() {
        if (!('speechSynthesis' in window)) {
            this.element.querySelector('[data-action~="lecture#lire"]')?.remove();
        }
    }

    disconnect() {
        window.speechSynthesis?.cancel();
    }

    lire() {
        speechSynthesis.cancel();
        const phrase = new SpeechSynthesisUtterance(this.texteTarget.textContent.trim());
        phrase.lang = 'fr-FR';
        phrase.rate = 0.9;
        speechSynthesis.speak(phrase);
    }
}
