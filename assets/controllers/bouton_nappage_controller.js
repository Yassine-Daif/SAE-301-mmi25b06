import { Controller } from '@hotwired/stimulus';
import { RM } from '../bibliotheque/outils/toque.js';

/* Bouton nappage (labo vol. 3 de Lilian) : des gouttes de chocolat descendent du haut au survol ; au clic, une onde et des éclaboussures. */
export default class extends Controller {
    connect() {
        this.svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        this.svg.classList.add('e-bouton__nappage');
        this.svg.setAttribute('aria-hidden', 'true');
        this.chemin = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        this.svg.append(this.chemin);
        this.element.prepend(this.svg);
        this.gouttes = Array.from({ length: 6 }, (_, i) => ({ f: (i + .5) / 6 + (Math.random() - .5) * .08, w: 10 + Math.random() * 6, L: 8 + Math.random() * 14, ph: Math.random() * 6 }));
        this.g = 0; this.cible = 0;
    }

    disconnect() {
        cancelAnimationFrame(this.raf);
        this.svg.remove();
    }

    couler() { this.animer(1); }

    secher() { this.animer(0); }

    animer(v) {
        if (RM.matches) return;
        this.cible = v;
        cancelAnimationFrame(this.raf);
        const pas = (maintenant) => {
            this.g += (this.cible - this.g) * .12;
            this.dessiner(maintenant / 1000);
            if (Math.abs(this.cible - this.g) > .002 || this.cible) this.raf = requestAnimationFrame(pas);
        };
        this.raf = requestAnimationFrame(pas);
    }

    dessiner(t) {
        const W = this.element.offsetWidth + 6, g = this.g, bande = 8 * g;
        this.svg.setAttribute('viewBox', `0 0 ${W} 60`);
        if (g < .01) { this.chemin.setAttribute('d', ''); return; }
        let d = `M0 0H${W}V${bande}`;
        for (let i = this.gouttes.length - 1; i >= 0; i--) {
            const q = this.gouttes[i], x = q.f * W, r = (q.w / 2) * Math.min(1, g * 1.4), L = (q.L + 3 * Math.sin(t * 2 + q.ph)) * (1 - (1 - g) ** 3);
            d += `L${(x + r + 5).toFixed(1)} ${bande}Q${(x + r).toFixed(1)} ${bande} ${(x + r).toFixed(1)} ${(bande + 5).toFixed(1)}V${(bande + L).toFixed(1)}a${r} ${r} 0 0 1 ${-2 * r} 0V${(bande + 5).toFixed(1)}Q${(x - r).toFixed(1)} ${bande} ${(x - r - 5).toFixed(1)} ${bande}`;
        }
        this.chemin.setAttribute('d', `${d}L0 ${bande}Z`);
    }

    eclabousser(e) {
        if (RM.matches) return;
        const r = this.element.getBoundingClientRect();
        const onde = document.createElement('span');
        onde.className = 'e-bouton__onde';
        onde.style.left = `${(e.clientX || r.left + r.width / 2) - r.left}px`;
        onde.style.top = `${(e.clientY || r.top + r.height / 2) - r.top}px`;
        this.element.append(onde);
        onde.animate([{ transform: 'scale(0)', opacity: 1 }, { transform: 'scale(22)', opacity: 0 }], { duration: 650, easing: 'cubic-bezier(.2,.7,.3,1)' }).finished.then(() => onde.remove());
        for (let i = 0; i < 14; i++) {
            const m = document.createElement('span');
            m.className = 'e-heros__miette';
            m.style.cssText = `left:${(e.clientX || r.left + r.width / 2) + (Math.random() - .5) * 40}px;top:${r.top}px;background:${['#5B2C19', '#432617', '#EAA951'][i % 3]}`;
            document.body.append(m);
            const a = -Math.PI / 2 + (Math.random() - .5) * 2, v = 50 + Math.random() * 90;
            m.animate([{ transform: 'translate(-50%,-50%)' }, { transform: `translate(calc(-50% + ${Math.cos(a) * v}px), calc(-50% + ${Math.sin(a) * v + 70}px)) scale(.4)`, opacity: 0 }], { duration: 700, easing: 'cubic-bezier(.2,.6,.4,1)' }).finished.then(() => m.remove());
        }
    }
}
