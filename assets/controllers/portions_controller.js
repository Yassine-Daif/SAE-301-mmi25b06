import { Controller } from '@hotwired/stimulus';

/* « Pour combien ? » : recalcule chaque quantité selon le nombre de parts (1 à 24), arrondie pour rester lisible. */
export default class extends Controller {
    static values = { base: Number };
    static targets = ['nombre', 'quantite', 'moins', 'plus'];

    connect() {
        this.parts = this.baseValue;
        this.afficher(false);
    }

    moins() {
        this.parts = Math.max(1, this.parts - 1);
        this.afficher(true);
    }

    plus() {
        this.parts = Math.min(24, this.parts + 1);
        this.afficher(true);
    }

    afficher(anime) {
        this.nombreTarget.textContent = `${this.parts} part${this.parts > 1 ? 's' : ''}`;
        this.moinsTarget.disabled = this.parts <= 1;
        this.plusTarget.disabled = this.parts >= 24;
        this.quantiteTargets.forEach((q) => {
            const brut = (Number(q.dataset.quantite) * this.parts) / this.baseValue;
            const valeur = brut >= 20 ? Math.round(brut / 5) * 5 : Math.round(brut * 2) / 2;
            q.textContent = `${String(valeur).replace('.', ',')}${q.dataset.unite ? ` ${q.dataset.unite}` : ''}`;
            if (anime) {
                q.classList.remove('vient-de-changer');
                void q.offsetWidth;
                q.classList.add('vient-de-changer');
            }
        });
    }
}
