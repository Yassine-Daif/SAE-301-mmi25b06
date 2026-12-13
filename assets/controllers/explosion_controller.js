import { Controller } from '@hotwired/stimulus';

/*
 * Gerbe de morceaux depuis le point cliqué, animée avec l'API Web Animations.
 * chou : les choux montent, tournent et retombent (pesanteur) ;
 * chocolat : les carrés partent en étoile, ralentissent et fondent (s'aplatissent).
 */
export default class extends Controller {
    static values = { type: { type: String, default: 'chou' }, nombre: { type: Number, default: 18 } };

    lancer(e) {
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const x = e.clientX || this.element.getBoundingClientRect().left + this.element.offsetWidth / 2;
        const y = e.clientY || this.element.getBoundingClientRect().top;
        for (let i = 0; i < this.nombreValue; i++) {
            this.typeValue === 'chocolat' ? this.carre(x, y, i) : this.chou(x, y);
        }
    }

    morceau(classe, taille) {
        const m = document.createElement('span');
        m.className = `anim-explosion__morceau ${classe}`;
        m.style.setProperty('--t', `${taille}px`);
        document.body.append(m);
        return m;
    }

    chou(x, y) {
        const m = this.morceau('anim-explosion__chou', 18 + Math.random() * 16);
        const vx = (Math.random() - 0.5) * 520;
        const haut = 160 + Math.random() * 220;
        const tour = (Math.random() - 0.5) * 720;
        m.animate([
            { transform: `translate(${x}px, ${y}px) scale(.4) rotate(0)` },
            { transform: `translate(${x + vx * 0.5}px, ${y - haut}px) scale(1) rotate(${tour / 2}deg)`, offset: 0.4 },
            { transform: `translate(${x + vx}px, ${y + 260}px) scale(.9) rotate(${tour}deg)`, opacity: 0 },
        ], { duration: 1300 + Math.random() * 400, easing: 'cubic-bezier(.3, .6, .6, 1)' }).finished.then(() => m.remove());
    }

    carre(x, y, i) {
        const m = this.morceau('anim-explosion__carre', 14 + Math.random() * 12);
        const angle = (Math.PI * 2 * i) / this.nombreValue;
        const d = 90 + Math.random() * 110;
        const dx = Math.cos(angle) * d;
        const dy = Math.sin(angle) * d;
        m.animate([
            { transform: `translate(${x}px, ${y}px) rotate(0) scale(.5)` },
            { transform: `translate(${x + dx}px, ${y + dy}px) rotate(${angle * 90}deg) scale(1)`, offset: 0.55 },
            { transform: `translate(${x + dx}px, ${y + dy + 40}px) rotate(${angle * 90}deg) scale(1.4, .2)`, opacity: 0 },
        ], { duration: 1400, easing: 'cubic-bezier(.2, .8, .3, 1)' }).finished.then(() => m.remove());
    }
}
