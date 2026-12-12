import { Controller } from '@hotwired/stimulus';

/* Ombre sous l'en-tête collant dès qu'on défile. */
export default class extends Controller {
    connect() {
        this.surDefilement = () => this.element.classList.toggle('defile', scrollY > 8);
        addEventListener('scroll', this.surDefilement, { passive: true });
        this.surDefilement();
    }

    disconnect() {
        removeEventListener('scroll', this.surDefilement);
    }
}
