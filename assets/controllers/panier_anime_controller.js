import { Controller } from '@hotwired/stimulus';
import { RM } from '../bibliotheque/outils/toque.js';

/*
    Boutique et panier : l'image d'un article s'envole vers le panier de l'en-tête avant l'envoi de « Ajouter »,
    et une ligne du panier se replie avant l'envoi de « Supprimer ». Le formulaire part ensuite normalement.
    Sans animation (réglage du système ou mode confort), le formulaire part tout de suite.
*/
export default class extends Controller {
    static values = { image: String };

    ajouter(e) {
        const img = this.element.closest(this.imageValue || 'li')?.querySelector('img');
        const panier = [...document.querySelectorAll('.a-entete a[href$="/panier"]')].find((a) => a.offsetParent);
        if (this.sansAnimation() || !img || !panier) return;
        e.preventDefault();
        const de = img.getBoundingClientRect(), vers = panier.getBoundingClientRect();
        const vol = img.cloneNode();
        Object.assign(vol.style, { position: 'fixed', left: `${de.left}px`, top: `${de.top}px`, width: `${de.width}px`, height: `${de.height}px`, objectFit: 'cover', borderRadius: '16px', border: '3px solid #432617', zIndex: 9999, pointerEvents: 'none' });
        document.body.append(vol);
        const dx = vers.left + vers.width / 2 - (de.left + de.width / 2), dy = vers.top + vers.height / 2 - (de.top + de.height / 2);
        const fin = 24 / de.width;
        vol.animate([
            { transform: 'translate(0, 0) scale(1) rotate(0deg)', opacity: 1 },
            { transform: `translate(${dx * .45}px, ${dy * .45 - 90}px) scale(.5) rotate(-14deg)`, opacity: 1, offset: .55 },
            { transform: `translate(${dx}px, ${dy}px) scale(${fin}) rotate(10deg)`, opacity: .6 },
        ], { duration: 700, easing: 'cubic-bezier(.5, 0, .3, 1)' }).finished.then(() => {
            vol.remove();
            panier.animate([{ scale: 1 }, { scale: 1.35, rotate: '-10deg' }, { scale: .9, rotate: '6deg' }, { scale: 1, rotate: '0deg' }], { duration: 420 });
            setTimeout(() => this.element.submit(), 380);
        });
    }

    retirer(e) {
        const ligne = this.element.closest('li');
        if (this.sansAnimation() || !ligne) return;
        e.preventDefault();
        ligne.animate([
            { transform: 'none', opacity: 1 },
            { transform: 'rotate(-2deg) scale(1.02)', opacity: 1, offset: .25 },
            { transform: 'translateX(60px) rotate(4deg) scale(.6)', opacity: 0 },
        ], { duration: 420, easing: 'cubic-bezier(.5, 0, .75, 0)', fill: 'forwards' }).finished.then(() => this.element.submit());
    }

    sansAnimation() {
        return RM.matches || document.body.classList.contains('confort');
    }
}
