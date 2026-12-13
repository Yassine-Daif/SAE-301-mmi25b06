import { Controller } from '@hotwired/stimulus';

/* Encre de poulpe : un cercle d'encre chocolat s'étale depuis le clic et couvre l'écran, puis le lien s'ouvre. */
export default class extends Controller {
    static values = { naviguer: { type: Boolean, default: true } };

    lacher(e) {
        if (matchMedia('(prefers-reduced-motion: reduce)').matches || e.metaKey || e.ctrlKey) return;
        e.preventDefault();
        const encre = document.createElement('div');
        encre.className = 'anim-encre';
        encre.innerHTML = '<div class="anim-encre__gouttes"></div>';
        encre.style.setProperty('--x', `${e.clientX}px`);
        encre.style.setProperty('--y', `${e.clientY}px`);
        document.body.append(encre);
        requestAnimationFrame(() => requestAnimationFrame(() => encre.classList.add('s-etale')));
        setTimeout(() => {
            if (this.naviguerValue) {
                location.href = this.element.href;
            } else {
                encre.classList.remove('s-etale');
                setTimeout(() => encre.remove(), 900);
            }
        }, 1000);
    }
}
