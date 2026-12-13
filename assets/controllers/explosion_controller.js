import { Controller } from '@hotwired/stimulus';
import { RM } from '../bibliotheque/outils/toque.js';
import { ChocolatLiquide } from '../bibliotheque/outils/goo.js';

/*
 * Easter egg du pied de page (explosion de chou, labo vol. 3 ; explosion de chocolat, labo vol. 2) :
 * la pâtisserie gonfle, tremble et éclate en chocolat sur tout l'écran ; les gouttes collent aux bords, coulent et font une flaque qui se vide.
 */
export default class extends Controller {
    static values = { couleurs: { type: Array, default: ['#432617', '#5B2C19', '#5B2C19', '#6B3A22', '#906F4E'] } };

    async exploser() {
        if (this.enCours) return;
        this.enCours = true;
        const img = this.element.querySelector('img');
        if (RM.matches) {
            await img.animate([{ transform: 'none' }, { transform: 'scale(1.2) rotate(-8deg)' }, { transform: 'none' }], { duration: 400 }).finished;
            this.enCours = false;
            return;
        }
        await img.animate([{ transform: 'scale(1)' }, { transform: 'scale(1.08,.94) rotate(-3deg)', offset: .2 }, { transform: 'scale(.95,1.07) rotate(4deg)', offset: .4 }, { transform: 'scale(1.16,.9) rotate(-7deg)', offset: .6 }, { transform: 'scale(.9,1.14) rotate(8deg)', offset: .8 }, { transform: 'scale(1.4)' }], { duration: 720, easing: 'ease-in' }).finished;
        const ecran = document.createElement('div');
        ecran.style.cssText = 'position:fixed;inset:0;z-index:9999;pointer-events:none';
        document.body.append(ecran);
        const chocolat = new ChocolatLiquide(ecran);
        // Le point de départ reste dans l'écran, sinon tout le chocolat tombe au même endroit.
        const r = this.element.getBoundingClientRect(), cx = Math.min(innerWidth - 40, Math.max(40, r.left + r.width / 2)), cy = Math.min(innerHeight - 120, Math.max(80, r.top + r.height / 2));
        const parti = img.animate([{ transform: 'scale(1.4)', opacity: 1 }, { transform: 'scale(0)', opacity: 0 }], { duration: 120, fill: 'forwards' });
        const c = this.couleursValue;
        for (let i = 0; i < 80; i++) {
            const a = Math.random() * Math.PI * 2, v = (320 + Math.random() * 900) * (Math.random() < .3 ? .55 : 1), rayon = Math.random() < .25 ? 12 + Math.random() * 8 : 4 + Math.random() * 7;
            chocolat.lancer(cx + Math.cos(a) * 14, cy + Math.sin(a) * 10, Math.cos(a) * v, Math.sin(a) * v - 420, rayon, c[i % c.length]);
        }
        document.body.animate([{ transform: 'none' }, { transform: 'translate(-7px,4px) rotate(-.4deg)' }, { transform: 'translate(6px,-5px) rotate(.3deg)' }, { transform: 'translate(-4px,2px)' }, { transform: 'none' }], { duration: 380 });
        await new Promise((res) => { setTimeout(res, 2900); });
        parti.cancel();
        img.animate([{ transform: 'scale(0) rotate(-120deg)' }, { transform: 'none' }], { duration: 900, easing: 'cubic-bezier(.34,1.56,.64,1)' });
        const attendre = () => { if (chocolat.occupe) setTimeout(attendre, 300); else { chocolat.arreter(); ecran.remove(); this.enCours = false; } };
        attendre();
    }
}
