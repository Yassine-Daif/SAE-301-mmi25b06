import { Controller } from '@hotwired/stimulus';

/* Propose l'adresse d'une nouvelle page à partir de son titre, tant que l'adresse n'a pas été modifiée à la main. */
export default class extends Controller {
    static targets = ['titre', 'slug'];

    connect() {
        this.slugTarget.addEventListener('input', () => { this.slugTarget.dataset.touche = '1'; });
    }

    remplir() {
        if (this.slugTarget.dataset.touche) return;
        this.slugTarget.value = this.titreTarget.value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 120);
    }
}
