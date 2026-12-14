import { Controller } from '@hotwired/stimulus';

/* Menu d'actions en <details> : se ferme au clic ailleurs, avec Échap, et un seul reste ouvert. */
export default class extends Controller {
    connect() {
        this.fermerDehors = (e) => { if (!this.element.contains(e.target)) this.element.open = false; };
        this.fermerEchap = (e) => {
            if (e.key === 'Escape' && this.element.open) {
                this.element.open = false;
                this.element.querySelector('summary').focus();
            }
        };
        document.addEventListener('click', this.fermerDehors);
        document.addEventListener('keydown', this.fermerEchap);
    }

    disconnect() {
        document.removeEventListener('click', this.fermerDehors);
        document.removeEventListener('keydown', this.fermerEchap);
    }
}
