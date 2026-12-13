import { Controller } from '@hotwired/stimulus';

/*
 * Aperçu de la carte cadeau sur la page Offrir : le montant suit la formule cochée
 * (le prix est la fin de son libellé, « Adulte · 75 € »), le prénom suit le champ destinataire.
 */
export default class extends Controller {
    static targets = ['carte'];

    maj() {
        const coche = this.element.querySelector('input[type="radio"]:checked');
        const libre = this.element.querySelector('input[name$="[montantLibre]"]');
        const prenom = this.element.querySelector('input[name$="[destinataire]"]');
        const montant = this.carteTarget.querySelector('.a-carte-cadeau__montant');
        const pour = this.carteTarget.querySelector('.a-carte-cadeau__pour strong');
        const prix = coche?.closest('label')?.textContent.match(/(\d+(?:[,.]\d+)?)\s*€/);
        if (montant) {
            const valeur = prix ? prix[1] : (libre?.value || '');
            if (valeur) montant.textContent = `${valeur} €`;
        }
        if (pour) pour.textContent = `Pour ${prenom?.value.trim() || 'Sacha'}`;
    }
}
