import { Controller } from '@hotwired/stimulus';
import { RM } from '../bibliotheque/outils/toque.js';

/* Étoiles de progression (labo vol. 3 de Lilian) : à la première apparition, les étoiles gagnées se remplissent une à une, puis le diplôme tombe comme un tampon. */
export default class extends Controller {
    static targets = ['etoile', 'diplome'];

    connect() {
        if (RM.matches) return;
        this.element.classList.add('est-a-animer');
        this.observateur = new IntersectionObserver(([e]) => {
            if (!e.isIntersecting) return;
            this.observateur.disconnect();
            this.animer();
        }, { threshold: .5 });
        this.observateur.observe(this.element);
    }

    disconnect() {
        this.observateur?.disconnect();
    }

    async animer() {
        const gagnees = this.etoileTargets.filter((e) => e.classList.contains('est-gagnee'));
        for (const etoile of gagnees) {
            await new Promise((r) => { setTimeout(r, 260); });
            etoile.classList.add('est-allumee');
            etoile.animate([{ transform: 'none' }, { transform: 'translateY(-14px) rotate(-20deg) scale(1.25)', offset: .4 }, { transform: 'none' }], { duration: 700, easing: 'ease-out' });
        }
        if (this.hasDiplomeTarget) {
            await new Promise((r) => { setTimeout(r, 450); });
            this.diplomeTarget.animate([{ transform: 'scale(2.4) rotate(-30deg)', opacity: 0 }, { transform: 'scale(.92) rotate(8deg)', opacity: 1, offset: .55 }, { transform: 'rotate(6deg)', opacity: 1 }], { duration: 650, easing: 'cubic-bezier(.3,1.4,.6,1)', fill: 'backwards' });
        }
        this.element.classList.remove('est-a-animer');
    }
}
