import { Controller } from '@hotwired/stimulus';

/* Paiement : les champs de carte et le bouton « Payer » ne servent que pour la carte bancaire. */
export default class extends Controller {
    static targets = ['carte', 'bouton'];
    static values = { payer: String, surPlace: String };

    connect() {
        this.maj();
    }

    maj() {
        const choix = this.element.querySelector('input[name$="[mode]"]:checked');
        const surPlace = choix?.value === 'sur_place';
        if (this.hasCarteTarget) this.carteTarget.hidden = surPlace;
        if (this.hasBoutonTarget) this.boutonTarget.textContent = surPlace ? this.surPlaceValue : this.payerValue;
    }
}
