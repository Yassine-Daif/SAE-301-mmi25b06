import { Controller } from '@hotwired/stimulus';
import { RM } from '../bibliotheque/outils/toque.js';

/* Après une réservation : le compteur de places part du nombre d'avant et descend une place à la fois, puis le tampon « Réservé » tombe. */
export default class extends Controller {
    static targets = ['compteur', 'tampon'];
    static values = { depuis: Number };

    async connect() {
        if (RM.matches) return;
        const vers = Number(this.compteurTarget.textContent);
        this.tamponTarget.style.opacity = 0;
        for (let n = this.depuisValue; n >= vers; n--) {
            this.compteurTarget.textContent = n;
            this.compteurTarget.animate([{ transform: 'translateY(-60%)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 260, easing: 'ease-out' });
            await new Promise((r) => { setTimeout(r, 320); });
        }
        this.tamponTarget.style.opacity = '';
        this.tamponTarget.animate([{ transform: 'scale(2.6) rotate(-24deg)', opacity: 0 }, { transform: 'scale(.92) rotate(-6deg)', opacity: 1, offset: .6 }, { transform: 'rotate(-8deg)', opacity: 1 }], { duration: 600, easing: 'cubic-bezier(.3,1.4,.6,1)' });
    }
}
