import { Controller } from '@hotwired/stimulus';
import { RM } from '../bibliotheque/outils/toque.js';

/*
 * Présentoir à deux poulpes de l'accueil (templates/components/Bloc/Adulte/Portes.html.twig, styles blocs/portes.css).
 * Variante du carrousel présentoir : les deux poulpes sont face à face sur un plateau qui tourne. Celui qu'on
 * choisit est devant ; l'autre attend derrière, plus petit et plus haut sur le plateau, un peu décalé pour
 * rester visible. À chaque changement le plateau fait un demi-tour, toujours dans le même sens : celui de
 * devant part en arrière, celui de derrière revient en passant par le côté. Glisser (avec élan), flèches,
 * clavier, ou toucher le poulpe du fond. La carte et le bouton de l'espace suivent le poulpe de devant.
 */
const DEMI_TOUR = Math.PI;
const DECALAGE = -.45; // place du poulpe du fond, en part du rayon (vers la gauche)
const LEVE = 70; // le poulpe du fond est plus haut sur le plateau, en px

export default class extends Controller {
    static targets = ['poulpe', 'carte', 'choix'];
    static values = { actif: Number };

    connect() {
        this.scene = this.element.querySelector('.a-duo__scene');
        this.rot = this.actifValue * DEMI_TOUR; this.vit = 0; this.but = null; this.prise = null; this.t = 0; this.actif = this.actifValue;
        this.observateur = new IntersectionObserver(([e]) => { this.visible = e.isIntersecting; if (this.visible) this.demarrer(); });
        this.observateur.observe(this.element);
    }

    disconnect() {
        cancelAnimationFrame(this.raf);
        this.observateur.disconnect();
    }

    // Tourne d'un nombre de demi-tours à partir de la position de repos la plus proche.
    tourner(pas) {
        const depart = this.but ?? Math.round(this.rot / DEMI_TOUR) * DEMI_TOUR;
        this.but = depart + pas * DEMI_TOUR;
        if (RM.matches) { this.rot = this.but; this.but = null; this.poser(); }
    }

    precedent() { this.tourner(-1); }

    // Bouton « Les enfants » ou « Les grands » : un demi-tour si ce n'est pas déjà l'espace de devant.
    aller(e) {
        if (Number(e.currentTarget.dataset.index) !== this.actif) this.suivant();
    }

    suivant() { this.tourner(1); }

    clavier(e) {
        if (e.key === 'ArrowLeft') { this.precedent(); e.preventDefault(); }
        if (e.key === 'ArrowRight') { this.suivant(); e.preventDefault(); }
    }

    toucher(e) {
        const i = this.poulpeTargets.indexOf(e.currentTarget);
        if (i === this.actif) this.sauter(i); else this.suivant();
    }

    saisir(e) {
        if (e.button !== 0 || e.target.closest('.a-duo__fleche')) return;
        this.prise = { id: e.pointerId, x0: e.clientX, r0: this.rot, lx: e.clientX, lt: performance.now(), v: 0, glisse: false };
    }

    glisser(e) {
        if (!this.prise || e.pointerId !== this.prise.id) return;
        const dx = e.clientX - this.prise.x0;
        if (!this.prise.glisse) {
            if (Math.abs(dx) < 6) return;
            // On ne capture le pointeur qu'une fois le geste lancé : un simple toucher reste un clic sur le poulpe.
            this.prise.glisse = true;
            try { this.scene.setPointerCapture(e.pointerId); } catch { /* pointeur déjà relâché */ }
            this.scene.classList.add('est-saisi');
            this.but = null; this.vit = 0;
        }
        const R = this.rayon(), maintenant = performance.now();
        // glisser vers la gauche fait avancer le plateau, comme la flèche de droite
        this.rot = this.prise.r0 - (dx / R) * 1.4;
        this.prise.v = -((e.clientX - this.prise.lx) / R) * 1.4 / Math.max(.008, (maintenant - this.prise.lt) / 1000);
        this.prise.lx = e.clientX; this.prise.lt = maintenant;
    }

    lacher() {
        if (!this.prise) return;
        if (this.prise.glisse) {
            // l'élan décide du demi-tour où le plateau s'arrête
            const v = Math.max(-12, Math.min(12, this.prise.v));
            this.but = Math.round((this.rot + v * .12) / DEMI_TOUR) * DEMI_TOUR;
            this.vit = v;
            if (RM.matches) { this.rot = this.but; this.but = null; }
            this.scene.classList.remove('est-saisi');
        }
        this.prise = null;
    }

    rayon() { return Math.min(this.element.clientWidth * .38, 310); }

    choisir(i) {
        if (i === this.actif) return;
        this.actif = i;
        this.element.dataset.espace = i === 0 ? 'enfants' : 'grands';
        this.carteTargets.forEach((carte, j) => carte.classList.toggle('est-active', j === i));
        this.choixTargets.forEach((b, j) => { b.classList.toggle('est-actif', j === i); b.setAttribute('aria-pressed', String(j === i)); });
        this.sauter(i);
    }

    sauter(i) {
        if (RM.matches) return;
        this.poulpeTargets[i].querySelector('img').animate([
            { transform: 'none' },
            { transform: 'translateY(-30px) rotate(-6deg) scale(1.05, .95)', offset: .35 },
            { transform: 'scale(1.1, .88)', offset: .65 },
            { transform: 'none' },
        ], { duration: 650, delay: 80, easing: 'ease-out' });
    }

    demarrer() {
        cancelAnimationFrame(this.raf);
        if (RM.matches) { this.poser(); return; }
        let avant = performance.now();
        const pas = (maintenant) => {
            if (!this.visible) return;
            const dt = Math.min(.05, (maintenant - avant) / 1000);
            avant = maintenant;
            this.avancer(dt);
            this.raf = requestAnimationFrame(pas);
        };
        this.raf = requestAnimationFrame(pas);
    }

    avancer(dt) {
        this.t += dt;
        if (!this.prise?.glisse && this.but !== null) {
            this.vit += ((this.but - this.rot) * 38 - this.vit * 9) * dt;
            this.rot += this.vit * dt;
            if (Math.abs(this.but - this.rot) < .0008 && Math.abs(this.vit) < .01) { this.rot = this.but; this.but = null; this.vit = 0; }
        }
        this.poser();
    }

    // Écrit la place de chaque poulpe sur le plateau ; le CSS en fait la transformation.
    poser() {
        this.poulpeTargets.forEach((p, i) => {
            const a = i * DEMI_TOUR - this.rot;
            const k = (Math.cos(a) + 1) / 2; // 1 devant, 0 au fond
            const x = Math.sin(a) * .75 + (1 - k) * DECALAGE;
            const y = -(1 - k) * LEVE + (RM.matches ? 0 : Math.sin(this.t * 2.1 + i * 2) * (1.5 + 3 * k));
            p.style.setProperty('--x', x.toFixed(4));
            p.style.setProperty('--y', y.toFixed(2));
            p.style.setProperty('--s', (.55 + .45 * k).toFixed(3));
            p.style.setProperty('--r', (-Math.sin(a) * 7).toFixed(2));
            p.style.setProperty('--b', (.8 + .2 * k).toFixed(3));
            p.style.zIndex = String(30 + Math.round(k * 10));
        });
        const tour = Math.round(this.rot / DEMI_TOUR);
        this.choisir(((tour % 2) + 2) % 2);
    }
}
