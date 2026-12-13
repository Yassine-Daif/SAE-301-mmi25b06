import { Controller } from '@hotwired/stimulus';
import { RM } from '../bibliotheque/outils/toque.js';

/* Carrousel présentoir (labo vol. 3 de Lilian, cz-ui.js) : anneau en perspective, inertie au lâcher puis aimant sur la pâtisserie la plus proche. */
export default class extends Controller {
    static targets = ['anneau', 'piece', 'nom', 'texte'];

    connect() {
        this.element.classList.add('est-anime');
        this.N = this.pieceTargets.length; this.PAS = (Math.PI * 2) / this.N;
        this.rot = 0; this.vit = 0; this.but = null; this.prise = null; this.actif = -1; this.repos = 0; this.survole = false; this.t = 0;
        this.observateur = new IntersectionObserver(([e]) => { this.visible = e.isIntersecting; if (this.visible) this.demarrer(); });
        this.observateur.observe(this.element);
    }

    disconnect() {
        cancelAnimationFrame(this.raf);
        this.observateur.disconnect();
    }

    index(r) { return ((Math.round(r / this.PAS) % this.N) + this.N) % this.N; }

    aller(i) {
        let d = (((i - this.rot / this.PAS) % this.N) + this.N) % this.N;
        if (d > this.N / 2) d -= this.N;
        this.but = this.rot + d * this.PAS; this.repos = 0;
    }

    precedent() { this.aller(this.actif - 1); }

    suivant() { this.aller(this.actif + 1); }

    clavier(e) {
        if (e.key === 'ArrowLeft') { this.precedent(); e.preventDefault(); }
        if (e.key === 'ArrowRight') { this.suivant(); e.preventDefault(); }
    }

    survol() { this.survole = true; }

    quitter() { this.survole = false; }

    saisir(e) {
        if (e.target.closest('button')) return;
        this.prise = { x0: e.clientX, r0: this.rot, lx: e.clientX, lt: performance.now(), v: 0, bouge: 0, sur: e.target.closest('li') };
        this.element.setPointerCapture(e.pointerId);
        this.but = null; this.vit = 0;
    }

    glisser(e) {
        if (!this.prise) return;
        const R = Math.min(this.element.clientWidth * .38, 380), maintenant = performance.now();
        this.rot = this.prise.r0 - ((e.clientX - this.prise.x0) / R) * 1.1;
        this.prise.v = -((e.clientX - this.prise.lx) / R) * 1.1 / Math.max(.008, (maintenant - this.prise.lt) / 1000);
        this.prise.lx = e.clientX; this.prise.lt = maintenant;
        this.prise.bouge = Math.max(this.prise.bouge, Math.abs(e.clientX - this.prise.x0));
    }

    lacher() {
        if (!this.prise) return;
        if (this.prise.bouge < 6 && this.prise.sur) this.aller(this.pieceTargets.indexOf(this.prise.sur));
        else this.vit = Math.max(-14, Math.min(14, this.prise.v));
        this.prise = null; this.repos = 0;
    }

    choisir(i) {
        if (i === this.actif) return;
        this.actif = i;
        const piece = this.pieceTargets[i];
        this.nomTarget.textContent = piece.dataset.nom;
        this.texteTarget.textContent = piece.dataset.texte;
        if (RM.matches) return;
        this.nomTarget.animate([{ transform: 'translateY(14px) rotate(-3deg)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 520, easing: 'cubic-bezier(.34,1.56,.64,1)' });
        piece.querySelector('img').animate([{ transform: 'none' }, { transform: 'translateY(-26px) rotate(-8deg) scale(1.05,.95)', offset: .35 }, { transform: 'scale(1.1,.88)', offset: .65 }, { transform: 'none' }], { duration: 650, delay: 120, easing: 'ease-out' });
    }

    demarrer() {
        cancelAnimationFrame(this.raf);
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
        if (!this.prise) {
            if (this.but !== null) {
                this.vit += ((this.but - this.rot) * 46 - this.vit * 10) * dt;
                if (Math.abs(this.but - this.rot) < .0008 && Math.abs(this.vit) < .01) { this.rot = this.but; this.but = null; this.vit = 0; }
            } else if (Math.abs(this.vit) > .6) this.vit *= .18 ** dt;
            else this.vit += ((Math.round(this.rot / this.PAS) * this.PAS - this.rot) * 40 - this.vit * 9) * dt;
            this.rot += this.vit * dt;
            if (!this.survole && !RM.matches && document.activeElement !== this.element) { this.repos += dt; if (this.repos > 3.4) this.suivant(); }
        }
        const w = this.element.clientWidth, h = this.element.clientHeight, R = Math.min(w * .38, 380), cy = h - 150, ry = Math.min(46, R * .14);
        const bw = this.pieceTargets[0].offsetWidth || 150;
        this.pieceTargets.forEach((li, i) => {
            const a = i * this.PAS - this.rot, x = Math.sin(a) * R, z = Math.cos(a), k = (z + 1) / 2;
            const s = .42 + (1.08 - .42) * k * k, y = cy + z * ry - bw + Math.sin(this.t * 2 + i) * 3 * k;
            li.style.transform = `translate(${(x - bw / 2).toFixed(1)}px,${y.toFixed(1)}px) scale(${s.toFixed(3)}) rotate(${((-x / R) * 10).toFixed(2)}deg)`;
            li.style.zIndex = Math.round(k * 40);
            li.style.filter = `brightness(${(.72 + .28 * k).toFixed(3)})`;
        });
        this.choisir(this.index(this.rot));
    }
}
