import { Controller } from '@hotwired/stimulus';

/*
 * Menu repliable de l'en-tête sur petit écran.
 * Sans JavaScript, le menu reste visible (la classe « menu-pret » n'est jamais posée).
 */
export default class extends Controller {
    static targets = ['bouton', 'panneau'];

    connect() {
        this.element.classList.add('menu-pret');
        this.fermerSurEchap = (e) => { if (e.key === 'Escape') this.fermer(); };
        addEventListener('keydown', this.fermerSurEchap);
    }

    disconnect() {
        removeEventListener('keydown', this.fermerSurEchap);
    }

    basculer() {
        this.boutonTarget.getAttribute('aria-expanded') === 'true' ? this.fermer() : this.ouvrir();
    }

    ouvrir() {
        this.boutonTarget.setAttribute('aria-expanded', 'true');
        this.element.classList.add('menu-ouvert');
    }

    fermer() {
        this.boutonTarget.setAttribute('aria-expanded', 'false');
        this.element.classList.remove('menu-ouvert');
    }
}
