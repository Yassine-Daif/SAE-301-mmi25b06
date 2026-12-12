import { Controller } from '@hotwired/stimulus';
import { burst } from '../chouzy/outils.js';

/*
 * Vermicelles qui jaillissent au clic sur un bouton principal (concept du vol. 1 de Lilian,
 * aux couleurs de la DA). Posé une fois sur <body> : la délégation couvre toutes les pages.
 */
export default class extends Controller {
    connect() {
        this.surClic = (e) => {
            const bouton = e.target.closest('.bouton:not(.bouton-secondaire):not(.bouton-lien), .bouton-enfant');
            if (bouton && e.clientX) burst(e.clientX, e.clientY, 22, 0.9);
        };
        this.element.addEventListener('click', this.surClic);
    }

    disconnect() {
        this.element.removeEventListener('click', this.surClic);
    }
}
