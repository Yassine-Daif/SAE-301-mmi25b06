import { Controller } from '@hotwired/stimulus';

/* Ajoute la classe « est-visible » quand l'élément entre à l'écran (une seule fois). */
export default class extends Controller {
    connect() {
        this.observateur = new IntersectionObserver((entrees) => {
            if (entrees.some((e) => e.isIntersecting)) {
                this.element.classList.add('est-visible');
                this.observateur.disconnect();
            }
        }, { threshold: 0.5 });
        this.observateur.observe(this.element);
    }

    disconnect() {
        this.observateur.disconnect();
    }
}
