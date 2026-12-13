import { Controller } from '@hotwired/stimulus';

/* Copie un texte (code de réduction) et l'annonce sur le bouton pendant deux secondes. */
export default class extends Controller {
    static values = { texte: String };
    static targets = ['bouton'];

    async copier() {
        await navigator.clipboard.writeText(this.texteValue);
        const libelle = this.boutonTarget.querySelector('span') ?? this.boutonTarget;
        const avant = libelle.textContent;
        libelle.textContent = 'Copié';
        setTimeout(() => { libelle.textContent = avant; }, 2000);
    }
}
