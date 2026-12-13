import { Controller } from '@hotwired/stimulus';

/* Bouton « Afficher » d'un champ mot de passe : évite les fautes de frappe, surtout sur téléphone. */
export default class extends Controller {
    static targets = ['champ', 'bouton'];

    basculer() {
        const visible = this.champTarget.type === 'password';
        this.champTarget.type = visible ? 'text' : 'password';
        this.boutonTarget.textContent = visible ? 'Masquer' : 'Afficher';
        this.boutonTarget.setAttribute('aria-pressed', visible ? 'true' : 'false');
    }
}
