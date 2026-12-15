import { Controller } from '@hotwired/stimulus';
import { RM } from '../bibliotheque/outils/toque.js';

/*
 * Boîte à badges (templates/enfants/badges.html.twig, styles pages/enfants-collection.css).
 * À la première apparition, les médaillons tombent un à un dans leurs alvéoles.
 * Toucher un badge gagné le fait tourner dans une gerbe d'étoiles ; toucher un badge caché le fait trembler
 * et Chou'zy sort la tête de la boîte. Le texte lu (nom et description, ou indice) passe par une zone aria-live.
 */
const ETOILE = 'M9 1l2.3 4.8 5.2.6-3.8 3.6 1 5.2L9 12.7 4.3 15.2l1-5.2L1.5 6.4l5.2-.6Z';

export default class extends Controller {
    static targets = ['case', 'chouzy', 'annonce'];

    connect() {
        if (RM.matches) return;
        this.element.classList.add('est-a-poser');
        this.vue = new IntersectionObserver(([e]) => {
            if (!e.isIntersecting) return;
            this.vue.disconnect();
            this.caseTargets.forEach((c, i) => setTimeout(() => c.classList.add('est-posee'), 150 + i * 110));
            setTimeout(() => this.element.classList.remove('est-a-poser'), 300 + this.caseTargets.length * 110 + 700);
        }, { threshold: .25 });
        this.vue.observe(this.element);
    }

    disconnect() {
        this.vue?.disconnect();
    }

    toucher(e) {
        const bouton = e.currentTarget, medaille = bouton.querySelector('.e-boite__medaille');
        this.annonceTarget.textContent = '';
        setTimeout(() => { this.annonceTarget.textContent = bouton.dataset.annonce; }, 60);
        if (RM.matches) return;
        if (bouton.closest('.est-gagne')) {
            medaille.animate([{ transform: 'perspective(400px) rotateY(0) scale(1)' }, { transform: 'perspective(400px) rotateY(180deg) scale(1.2)', offset: .5 }, { transform: 'perspective(400px) rotateY(360deg) scale(1)' }], { duration: 750, easing: 'cubic-bezier(.3,1.3,.6,1)' });
            this.etincelles(bouton.closest('li'));
        } else {
            bouton.animate([{ rotate: '0deg' }, { rotate: '-12deg' }, { rotate: '10deg' }, { rotate: '-6deg' }, { rotate: '3deg' }, { rotate: '0deg' }], { duration: 500, easing: 'ease-out' });
            this.chouzyTarget.animate([{ translate: '0 -62%' }, { translate: '0 -98%', offset: .3 }, { translate: '0 -98%', rotate: '-8deg', offset: .5 }, { translate: '0 -98%', rotate: '8deg', offset: .7 }, { translate: '0 -62%' }], { duration: 1300, easing: 'ease-in-out' });
        }
    }

    etincelles(caseBadge) {
        for (let i = 0; i < 9; i++) {
            const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            svg.setAttribute('viewBox', '0 0 18 18');
            svg.setAttribute('aria-hidden', 'true');
            svg.classList.add('e-boite__etincelle');
            svg.innerHTML = `<path d="${ETOILE}"/>`;
            caseBadge.append(svg);
            const a = (i / 9) * Math.PI * 2 + Math.random() * .4, d = 70 + Math.random() * 40;
            svg.animate([
                { transform: 'translate(0, 0) scale(.2) rotate(0)', opacity: 1 },
                { transform: `translate(${Math.cos(a) * d}px, ${Math.sin(a) * d}px) scale(1) rotate(${180 + Math.random() * 180}deg)`, opacity: 1, offset: .7 },
                { transform: `translate(${Math.cos(a) * d * 1.1}px, ${Math.sin(a) * d * 1.1 + 20}px) scale(.6) rotate(360deg)`, opacity: 0 },
            ], { duration: 900, easing: 'cubic-bezier(.2,.8,.4,1)' }).finished.then(() => svg.remove());
        }
    }
}
