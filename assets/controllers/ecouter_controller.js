import { Controller } from '@hotwired/stimulus';

/* Lit un texte à voix haute avec la synthèse vocale du navigateur. Un second clic arrête la lecture. */
export default class extends Controller {
    static values = { texte: String };

    connect() {
        if (!('speechSynthesis' in window)) this.element.hidden = true;
    }

    lire() {
        if (speechSynthesis.speaking) {
            speechSynthesis.cancel();
            return;
        }
        const phrase = new SpeechSynthesisUtterance(this.texteValue);
        phrase.lang = 'fr-FR';
        phrase.rate = 0.9;
        phrase.onstart = () => this.element.setAttribute('aria-pressed', 'true');
        phrase.onend = phrase.onerror = () => this.element.setAttribute('aria-pressed', 'false');
        speechSynthesis.speak(phrase);
    }
}
