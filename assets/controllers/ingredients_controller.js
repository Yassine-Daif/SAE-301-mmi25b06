import { Controller } from '@hotwired/stimulus';

/*
 * Liste d'ingrédients à cocher : le bouton « C'est parti » s'active quand tout est coché.
 */
export default class extends Controller {
    static targets = ['case', 'bouton'];

    connect() {
        this.compter();
    }

    compter() {
        const reste = this.caseTargets.filter((c) => !c.checked).length;
        const libelle = this.boutonTarget.querySelector('span');
        libelle.textContent = reste ? `C'est parti ! (encore ${reste} chose${reste > 1 ? 's' : ''})` : "C'est parti !";
        this.boutonTarget.disabled = reste > 0;
    }
}
