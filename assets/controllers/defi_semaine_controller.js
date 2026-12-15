import { Controller } from '@hotwired/stimulus';

/* Défi de la semaine (templates/enfants/defi.html.twig) : la carte astuce se retourne au toucher, et se remet à l'endroit au second toucher. */
export default class extends Controller {
    static targets = ['astuce'];

    retourner(e) {
        const ouverte = this.astuceTarget.classList.toggle('est-retournee');
        e.currentTarget.setAttribute('aria-expanded', String(ouverte));
        if (!ouverte) return;
        // le bouton se cache sous la carte retournée : le focus passe sur l'astuce
        const dos = this.astuceTarget.querySelector('.e-astuce__dos');
        setTimeout(() => dos.focus(), 50);
        dos.addEventListener('click', this.refermer, { once: true });
    }

    refermer = () => {
        this.astuceTarget.classList.remove('est-retournee');
        const face = this.astuceTarget.querySelector('.e-astuce__face');
        face.setAttribute('aria-expanded', 'false');
        setTimeout(() => face.focus(), 400);
    };
}
