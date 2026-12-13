import { Controller } from '@hotwired/stimulus';

/* Pastilles filtres (labo vol. 1 de Lilian) : la couleur se répand depuis le point de clic, puis la page du filtre s'ouvre. */
export default class extends Controller {
    connect() {
        this.surAppui = (e) => {
            const lien = e.target.closest('a');
            if (!lien) return;
            const r = lien.getBoundingClientRect();
            lien.style.setProperty('--x', `${((e.clientX - r.left) / r.width) * 100}%`);
            lien.style.setProperty('--y', `${((e.clientY - r.top) / r.height) * 100}%`);
            lien.classList.add('est-choisie');
        };
        this.element.addEventListener('pointerdown', this.surAppui);
    }

    disconnect() {
        this.element.removeEventListener('pointerdown', this.surAppui);
    }
}
