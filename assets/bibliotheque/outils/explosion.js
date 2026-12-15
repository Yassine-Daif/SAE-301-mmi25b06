import { RM } from './toque.js';
import { ChocolatLiquide } from './goo.js';

/*
 * Explosion de chocolat (labo vol. 2 et 3) : l'image gonfle, tremble et éclate en chocolat sur tout l'écran ;
 * les gouttes collent aux bords, coulent et font une flaque qui se vide. Puis l'image se reforme.
 * Utilisée par le contrôleur explosion (donut du pied enfants) et par les pâtisseries de la mer de chocolat (assets/lilian/cz-base.js).
 * scale, rotate et opacity s'ajoutent au transform de l'image : une pâtisserie déplacée à chaque image reste à sa place.
 */
const CHOCOLATS = ['#432617', '#5B2C19', '#5B2C19', '#6B3A22', '#906F4E'];
// Une pâtisserie déjà en train d'éclater attend la fin ; les autres peuvent éclater en même temps.
const enCours = new WeakSet();

export async function exploser(img, couleurs = CHOCOLATS) {
    if (enCours.has(img)) return;
    enCours.add(img);
    if (RM.matches) {
        await img.animate([{ scale: 1, rotate: '0deg' }, { scale: 1.2, rotate: '-8deg' }, { scale: 1, rotate: '0deg' }], { duration: 400 }).finished;
        enCours.delete(img);
        return;
    }
    await img.animate([
        { scale: 1, rotate: '0deg' }, { scale: '1.08 .94', rotate: '-3deg', offset: .2 }, { scale: '.95 1.07', rotate: '4deg', offset: .4 },
        { scale: '1.16 .9', rotate: '-7deg', offset: .6 }, { scale: '.9 1.14', rotate: '8deg', offset: .8 }, { scale: 1.4, rotate: '0deg' },
    ], { duration: 720, easing: 'ease-in' }).finished;
    const ecran = document.createElement('div');
    ecran.style.cssText = 'position:fixed;inset:0;z-index:9999;pointer-events:none';
    document.body.append(ecran);
    const chocolat = new ChocolatLiquide(ecran);
    // Le point de départ reste dans l'écran, sinon tout le chocolat tombe au même endroit.
    const r = img.getBoundingClientRect(), cx = Math.min(innerWidth - 40, Math.max(40, r.left + r.width / 2)), cy = Math.min(innerHeight - 120, Math.max(80, r.top + r.height / 2));
    const parti = img.animate([{ scale: 1.4, opacity: 1 }, { scale: 0, opacity: 0 }], { duration: 120, fill: 'forwards' });
    for (let i = 0; i < 80; i++) {
        const a = Math.random() * Math.PI * 2, v = (320 + Math.random() * 900) * (Math.random() < .3 ? .55 : 1), rayon = Math.random() < .25 ? 12 + Math.random() * 8 : 4 + Math.random() * 7;
        chocolat.lancer(cx + Math.cos(a) * 14, cy + Math.sin(a) * 10, Math.cos(a) * v, Math.sin(a) * v - 420, rayon, couleurs[i % couleurs.length]);
    }
    document.body.animate([{ transform: 'none' }, { transform: 'translate(-7px,4px) rotate(-.4deg)' }, { transform: 'translate(6px,-5px) rotate(.3deg)' }, { transform: 'translate(-4px,2px)' }, { transform: 'none' }], { duration: 380 });
    await new Promise((res) => { setTimeout(res, 2900); });
    parti.cancel();
    enCours.delete(img);
    img.animate([{ scale: 0, rotate: '-120deg' }, { scale: 1, rotate: '0deg' }], { duration: 900, easing: 'cubic-bezier(.34,1.56,.64,1)' });
    const attendre = () => { if (chocolat.occupe) setTimeout(attendre, 300); else { chocolat.arreter(); ecran.remove(); } };
    attendre();
}
