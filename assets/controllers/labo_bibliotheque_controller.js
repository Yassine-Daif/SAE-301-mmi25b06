import { Controller } from '@hotwired/stimulus';

/*
 * Page Bibliothèque du labo : largeur et univers des aperçus, hauteur automatique des cadres.
 * Le choix est gardé dans le navigateur (localStorage) pour la prochaine visite.
 */
export default class extends Controller {
    static targets = ['cadre'];

    connect() {
        this.reglages = { largeur: 1200, univers: 'adultes', ...JSON.parse(localStorage.getItem('cz-bibliotheque') || '{}') };
        this.surMessage = (e) => {
            if (e.origin !== location.origin || !e.data?.bibliotheque) return;
            const cadre = this.element.querySelector(`iframe[data-code="${e.data.bibliotheque}"]`);
            if (cadre) cadre.style.height = `${e.data.hauteur}px`;
        };
        addEventListener('message', this.surMessage);
        this.appliquer();
    }

    disconnect() {
        removeEventListener('message', this.surMessage);
    }

    largeur(e) {
        this.reglages.largeur = Number(e.currentTarget.dataset.largeur);
        this.appliquer();
    }

    univers(e) {
        this.reglages.univers = e.currentTarget.dataset.choixUnivers;
        this.appliquer();
    }

    appliquer() {
        localStorage.setItem('cz-bibliotheque', JSON.stringify(this.reglages));
        this.element.querySelectorAll('[data-largeur]').forEach((b) => b.setAttribute('aria-checked', String(Number(b.dataset.largeur) === this.reglages.largeur)));
        this.element.querySelectorAll('[data-choix-univers]').forEach((b) => b.setAttribute('aria-checked', String(b.dataset.choixUnivers === this.reglages.univers)));
        this.cadreTargets.forEach((cadre) => {
            cadre.style.setProperty('--lb-largeur', `${this.reglages.largeur}px`);
            const iframe = cadre.querySelector('iframe');
            const src = `${iframe.dataset.src}?univers=${this.reglages.univers}`;
            if (!iframe.src.endsWith(src)) iframe.src = src;
        });
    }
}
