import { Controller } from '@hotwired/stimulus';

/* Filtre une grille de cartes sans recharger : un texte cherché et une pilule choisie (data-tags de chaque carte). */
export default class extends Controller {
    static targets = ['carte', 'filtre', 'recherche', 'vide'];

    choisir(event) {
        this.filtreTargets.forEach((f) => f.setAttribute('aria-pressed', f === event.currentTarget ? 'true' : 'false'));
        this.filtrer();
    }

    toutes() {
        this.rechercheTarget.value = '';
        this.choisir({ currentTarget: this.filtreTargets[0] });
    }

    filtrer() {
        const texte = this.rechercheTarget.value.trim().toLowerCase();
        const tag = this.filtreTargets.find((f) => f.getAttribute('aria-pressed') === 'true')?.dataset.valeur ?? '';
        let visibles = 0;
        this.carteTargets.forEach((carte) => {
            const ok = carte.dataset.texte.includes(texte) && (!tag || carte.dataset.tags.split(' ').includes(tag));
            carte.hidden = !ok;
            visibles += ok ? 1 : 0;
        });
        this.videTarget.hidden = visibles > 0;
    }
}
