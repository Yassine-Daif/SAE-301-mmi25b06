import { Controller } from '@hotwired/stimulus';

/* Barre des jours des créneaux : la pilule chocolat glisse sous le jour choisi, puis la page descend jusqu'à ce jour. */
export default class extends Controller {
    static targets = ['barre', 'pilule', 'jour'];

    connect() {
        this.placer(this.jourTargets.find((j) => j.getAttribute('aria-current')) ?? this.jourTargets[0], false);
        this.redimension = () => this.placer(this.jourTargets.find((j) => j.getAttribute('aria-current')), false);
        addEventListener('resize', this.redimension);
    }

    disconnect() { removeEventListener('resize', this.redimension); }

    choisir(event) {
        const jour = event.currentTarget;
        if (jour.getAttribute('aria-disabled')) {
            event.preventDefault();
            return;
        }
        this.jourTargets.forEach((j) => j.removeAttribute('aria-current'));
        jour.setAttribute('aria-current', 'date');
        this.placer(jour, true);
    }

    placer(jour, anime) {
        if (!jour) return;
        const p = this.piluleTarget;
        p.style.transition = anime ? '' : 'none';
        p.style.width = `${jour.offsetWidth}px`;
        p.style.height = `${jour.offsetHeight}px`;
        p.style.translate = `${jour.offsetLeft}px ${jour.offsetTop}px`;
        p.style.opacity = '1';
    }
}
