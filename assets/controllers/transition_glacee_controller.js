import { Controller } from '@hotwired/stimulus';

/*
 * Rideau de glaçage entre deux pages. Un clic sur un lien [data-glacage] fait descendre le rideau, puis ouvre le lien.
 * Sur la page suivante, le rideau part fermé et remonte. L'événement « glacage:rejouer » sert à la démonstration du labo.
 */
const CLE = 'cz-glacage';

export default class extends Controller {
    connect() {
        this.reduit = matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (sessionStorage.getItem(CLE)) {
            sessionStorage.removeItem(CLE);
            this.element.style.transition = 'none';
            this.element.classList.add('descend');
            requestAnimationFrame(() => requestAnimationFrame(() => this.remonter()));
        }
        this.surClic = (e) => {
            const lien = e.target.closest('a[data-glacage]');
            if (!lien || this.reduit || e.metaKey || e.ctrlKey) return;
            e.preventDefault();
            this.descendre().then(() => { sessionStorage.setItem(CLE, '1'); location.href = lien.href; });
        };
        document.addEventListener('click', this.surClic);
        this.surRejouer = () => this.rejouer();
        document.addEventListener('glacage:rejouer', this.surRejouer);
    }

    disconnect() {
        document.removeEventListener('click', this.surClic);
        document.removeEventListener('glacage:rejouer', this.surRejouer);
    }

    descendre() {
        this.element.style.transition = '';
        this.element.classList.remove('remonte');
        this.element.classList.add('descend');
        return new Promise((fin) => setTimeout(fin, 560));
    }

    remonter() {
        this.element.style.transition = '';
        this.element.classList.remove('descend');
        this.element.classList.add('remonte');
    }

    async rejouer() {
        await this.descendre();
        setTimeout(() => this.remonter(), 300);
    }
}
