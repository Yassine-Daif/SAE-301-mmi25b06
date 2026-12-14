import { Controller } from '@hotwired/stimulus';

/*
 * Recalcule les quantités d'une liste d'ingrédients pour N personnes.
 * Seul le nombre en tête de ligne change (« 120 g de farine », « 1/2 citron ») ; « 1 pincée de sel » reste arrondi à l'entier.
 */
export default class extends Controller {
    static targets = ['nombre', 'ingredient'];
    static values = { base: Number };

    connect() {
        this.personnes = this.baseValue;
        this.textes = this.ingredientTargets.map((li) => li.textContent);
    }

    plus() { this.changer(1); }
    moins() { this.changer(-1); }

    changer(pas) {
        this.personnes = Math.min(24, Math.max(1, this.personnes + pas));
        this.nombreTarget.textContent = this.personnes;
        const facteur = this.personnes / this.baseValue;
        this.ingredientTargets.forEach((li, i) => {
            li.textContent = this.textes[i].replace(/^(\d+(?:[.,]\d+)?)(?:\/(\d+))?/, (tout, n, d) => {
                const valeur = parseFloat(n.replace(',', '.')) / (d ? parseInt(d, 10) : 1) * facteur;
                const arrondi = valeur >= 10 ? Math.round(valeur) : Math.round(valeur * 2) / 2;
                return String(arrondi || 0.5).replace('.', ',');
            });
        });
    }
}
