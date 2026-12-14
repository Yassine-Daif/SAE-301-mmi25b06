import { Controller } from '@hotwired/stimulus';
import { RM } from '../bibliotheque/outils/toque.js';

/* Lettres en pâte (labo vol. 3 de Lilian) : on attrape une lettre et on tire, elle s'étire comme une pâte à choux, entraîne ses voisines et revient en rebondissant. */
export default class extends Controller {
    connect() {
        if (RM.matches) return;
        const texte = this.element.textContent;
        this.element.setAttribute('aria-label', texte);
        this.element.textContent = '';
        // Les lettres d'un même mot restent dans un bloc insécable : le titre ne se coupe jamais au milieu d'un mot.
        this.lettres = [];
        texte.trim().split(/\s+/).forEach((mot, n) => {
            if (n) this.element.append(' ');
            const bloc = document.createElement('span');
            bloc.className = 'lettres-pate__mot';
            bloc.setAttribute('aria-hidden', 'true');
            for (const c of mot) {
                const s = document.createElement('span');
                s.className = 'lettres-pate__lettre';
                s.textContent = c;
                bloc.append(s);
                this.lettres.push({ el: s, x: 0, y: 0, vx: 0, vy: 0, w: 30, repos: true });
            }
            this.element.append(bloc);
        });
        this.prise = null;
        this.lettres.forEach((L, i) => {
            if (L.el.className !== 'lettres-pate__lettre') return;
            L.el.addEventListener('pointerdown', (e) => { e.preventDefault(); L.w = L.el.offsetWidth || 30; this.prise = { i, sx: e.clientX - L.x, sy: e.clientY - L.y }; L.el.setPointerCapture(e.pointerId); L.el.classList.add('est-prise'); this.demarrer(); });
            L.el.addEventListener('pointermove', (e) => {
                if (this.prise?.i !== i) return;
                const dx = e.clientX - this.prise.sx, dy = e.clientY - this.prise.sy, d = Math.hypot(dx, dy) || 1, f = (120 * Math.tanh(d / 120)) / d;
                L.x = dx * f; L.y = dy * f; L.vx = L.vy = 0;
            });
            const lacher = () => { if (this.prise?.i === i) { this.prise = null; L.el.classList.remove('est-prise'); } };
            L.el.addEventListener('pointerup', lacher);
            L.el.addEventListener('pointercancel', lacher);
        });
    }

    disconnect() {
        cancelAnimationFrame(this.raf);
    }

    demarrer() {
        cancelAnimationFrame(this.raf);
        let avant = performance.now();
        const pas = (maintenant) => {
            const h = Math.min(1 / 30, (maintenant - avant) / 1000);
            avant = maintenant;
            let bouge = !!this.prise;
            this.lettres.forEach((L, i) => {
                if (this.prise?.i !== i) {
                    let tx = 0, ty = 0;
                    if (this.prise) { const k = [0, .34, .13][Math.abs(i - this.prise.i)] || 0; tx = this.lettres[this.prise.i].x * k; ty = this.lettres[this.prise.i].y * k; }
                    L.vx += ((tx - L.x) * 260 - L.vx * 8) * h; L.vy += ((ty - L.y) * 260 - L.vy * 8) * h;
                    L.x += L.vx * h; L.y += L.vy * h;
                }
                const long = Math.hypot(L.x, L.y);
                if (long < .05 && Math.abs(L.vx) + Math.abs(L.vy) < .05) { if (!L.repos) { L.el.style.transform = ''; L.repos = true; } return; }
                L.repos = false; bouge = true;
                const s = 1 + long / (L.w * 1.15), th = Math.atan2(L.y, L.x);
                L.el.style.transform = `translate(${L.x * .42}px,${L.y * .42}px) rotate(${th}rad) scale(${s},${1 / s ** .33}) rotate(${-th}rad)`;
            });
            if (bouge) this.raf = requestAnimationFrame(pas);
        };
        this.raf = requestAnimationFrame(pas);
    }
}
