import { Controller } from '@hotwired/stimulus';

/* Onglets accessibles (motif ARIA « tabs ») : clic ou flèches gauche et droite, Début et Fin. */
export default class extends Controller {
    static targets = ['onglet', 'panneau'];

    choisir(event) {
        this.montrer(this.ongletTargets.indexOf(event.currentTarget));
    }

    clavier(event) {
        const i = this.ongletTargets.indexOf(event.currentTarget);
        const n = this.ongletTargets.length;
        const cible = { ArrowRight: (i + 1) % n, ArrowLeft: (i - 1 + n) % n, Home: 0, End: n - 1 }[event.key];
        if (cible === undefined) return;
        event.preventDefault();
        this.montrer(cible);
        this.ongletTargets[cible].focus();
    }

    montrer(index) {
        this.ongletTargets.forEach((onglet, i) => {
            onglet.setAttribute('aria-selected', i === index ? 'true' : 'false');
            onglet.tabIndex = i === index ? 0 : -1;
            this.panneauTargets[i].hidden = i !== index;
        });
    }
}
