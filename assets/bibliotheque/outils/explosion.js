import { RM, RESSORT } from './toque.js';

/*
 * Explosion légère : la pâtisserie gonfle à peine, éclate en quelques gouttes de chocolat autour d'elle,
 * puis réapparaît. Rien ne bouge en dehors de la pâtisserie : pas de secousse de la page, pas de débordement.
 * Utilisée par le contrôleur explosion (donut du pied enfants) et par les pâtisseries de la mer de chocolat (assets/lilian/cz-base.js).
 * Seuls scale et opacity sont animés : le transform de l'image (sa place dans la mer) n'est pas touché.
 */
const CHOCOLATS = ['#432617', '#5B2C19', '#5B2C19', '#6B3A22', '#906F4E'];
// Une pâtisserie déjà en train d'éclater attend la fin ; les autres peuvent éclater en même temps.
const enCours = new WeakSet();
const hasard = (min, max) => min + Math.random() * (max - min);

function eclabousser(cx, cy, echelle, couleurs) {
    const hote = document.createElement('div');
    hote.setAttribute('aria-hidden', 'true');
    hote.style.cssText = 'position:fixed;inset:0;z-index:9999;overflow:hidden;pointer-events:none;contain:layout paint';
    document.body.append(hote);

    // Un petit halo rond, puis des gouttes projetées autour de la pâtisserie et retombées sur place.
    const halo = document.createElement('span');
    halo.style.cssText = `position:absolute;left:${cx}px;top:${cy}px;width:24px;height:24px;margin:-12px;border:3px solid ${couleurs[0]};border-radius:50%;opacity:.5`;
    hote.append(halo);
    halo.animate([{ transform: 'scale(.35)', opacity: .55 }, { transform: `scale(${5 * echelle})`, opacity: 0 }], { duration: 380, easing: 'cubic-bezier(.2,.7,.3,1)' })
        .finished.then(() => halo.remove(), () => {});

    const nombre = Math.round(15 * echelle) + 3;
    const gouttes = [];
    for (let i = 0; i < nombre; i++) {
        const goutte = document.createElement('span');
        const taille = hasard(5, 10) * echelle;
        const angle = hasard(0, Math.PI * 2);
        const portee = hasard(24, 88) * echelle;
        const dx = Math.cos(angle) * portee;
        const dy = Math.sin(angle) * portee * .72 - hasard(6, 26);
        const couleur = couleurs[i % couleurs.length];
        const reflet = 'radial-gradient(circle at 32% 28%, rgb(255 251 240 / .38) 0 22%, transparent 28%), ';
        goutte.style.cssText = `position:absolute;left:${cx}px;top:${cy}px;width:${taille.toFixed(1)}px;height:${taille.toFixed(1)}px;margin:${(-taille / 2).toFixed(1)}px;border-radius:${Math.random() < .3 ? '42%' : '50%'};background:${reflet}${couleur}`;
        hote.append(goutte);
        gouttes.push(goutte.animate([
            { transform: 'translate(0, 0) scale(.35)', opacity: 1 },
            { transform: `translate(${dx.toFixed(1)}px, ${dy.toFixed(1)}px) scale(1)`, opacity: 1, offset: .6 },
            { transform: `translate(${(dx * 1.1).toFixed(1)}px, ${(dy + hasard(20, 40)).toFixed(1)}px) scale(.4)`, opacity: 0 },
        ], { duration: hasard(420, 620), easing: 'cubic-bezier(.2,.65,.35,1)' }).finished);
    }
    Promise.allSettled(gouttes).then(() => hote.remove());
}

export async function exploser(img, couleurs = CHOCOLATS) {
    if (enCours.has(img)) return;
    enCours.add(img);
    img.dataset.explosion = '1';
    try {
        if (RM.matches) {
            await img.animate([{ scale: 1 }, { scale: 1.05, offset: .5 }, { scale: 1 }], { duration: 240, easing: 'ease-out' }).finished;
            return;
        }
        // La pâtisserie reste à sa place : elle gonfle un peu, s'efface, puis revient sans à-coup.
        const r = img.getBoundingClientRect();
        const cx = Math.min(innerWidth - 24, Math.max(24, r.left + r.width / 2));
        const cy = Math.min(innerHeight - 24, Math.max(24, r.top + r.height / 2));
        const echelle = Math.min(1.25, Math.max(.75, r.width / 78));
        await img.animate([
            { scale: 1 }, { scale: '1.08 .92', offset: .5 }, { scale: 1.02, offset: .8 }, { scale: 1 },
        ], { duration: 260, easing: 'ease-out' }).finished;
        const fondu = img.animate([{ scale: 1, opacity: 1 }, { scale: .88, opacity: 0 }], { duration: 150, fill: 'forwards' });
        eclabousser(cx, cy, echelle, couleurs);
        await new Promise((res) => { setTimeout(res, 620); });
        fondu.cancel();
        img.animate([
            { scale: .88, opacity: 0 }, { scale: 1.06, opacity: 1, offset: .7 }, { scale: 1, opacity: 1 },
        ], { duration: 380, easing: RESSORT });
    } finally {
        delete img.dataset.explosion;
        enCours.delete(img);
    }
}
