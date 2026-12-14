import { Controller } from '@hotwired/stimulus';

/* Bouton œil d'un champ secret (mot de passe, code parent) : affiche ou masque le texte saisi. */
export default class extends Controller {
    static targets = ['champ', 'montrer', 'cacher'];

    basculer(event) {
        const visible = this.champTarget.type === 'password';
        this.champTarget.type = visible ? 'text' : 'password';
        this.montrerTarget.toggleAttribute('hidden', visible);
        this.cacherTarget.toggleAttribute('hidden', !visible);
        event.currentTarget.setAttribute('aria-pressed', String(visible));
        event.currentTarget.setAttribute('aria-label', visible ? 'Masquer le texte saisi' : 'Afficher le texte saisi');
    }
}
