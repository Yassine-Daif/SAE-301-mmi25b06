import { Controller } from '@hotwired/stimulus';

/* Gouttes de pâte qui jaillissent autour du bouton au clic, puis se retirent du DOM. */
const COULEURS = ['#EAA951', '#FFD84D', '#E5C89C', '#FFFBF0'];

export default class extends Controller {
    jaillir() {
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        for (let i = 0; i < 10; i++) {
            const angle = (Math.PI * 2 * i) / 10 + Math.random() * 0.5;
            const distance = 40 + Math.random() * 40;
            const goutte = document.createElement('span');
            goutte.className = 'anim-eclabousse__goutte';
            goutte.style.cssText = `--x: 50%; --y: 50%; --t: ${8 + Math.random() * 10}px; --c: ${COULEURS[i % COULEURS.length]}; --dx: ${Math.cos(angle) * distance * 1.6}px; --dy: ${Math.sin(angle) * distance}px`;
            goutte.addEventListener('animationend', () => goutte.remove());
            this.element.append(goutte);
        }
    }
}
