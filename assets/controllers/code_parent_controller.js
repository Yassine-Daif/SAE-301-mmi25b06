import { Controller } from '@hotwired/stimulus';

/* Clavier du code parent : 4 chiffres remplissent les pastilles, puis le formulaire part tout seul. */
export default class extends Controller {
    static values = { envoyer: { type: Boolean, default: true } };
    static targets = ['champ', 'pastille', 'annonce'];

    taper(e) {
        if (this.champTarget.value.length >= 4) return;
        this.champTarget.value += e.currentTarget.dataset.chiffre;
        this.afficher();
        if (this.champTarget.value.length === 4 && this.envoyerValue) {
            this.element.requestSubmit();
        }
    }

    effacer() {
        this.champTarget.value = this.champTarget.value.slice(0, -1);
        this.afficher();
    }

    afficher() {
        const n = this.champTarget.value.length;
        this.element.classList.remove('e-code--erreur');
        this.pastilleTargets.forEach((p, i) => p.classList.toggle('e-code__rempli', i < n));
        this.annonceTarget.textContent = `${n} chiffre${n > 1 ? 's' : ''} sur 4`;
    }
}
