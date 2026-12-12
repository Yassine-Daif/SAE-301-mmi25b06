import { Controller } from '@hotwired/stimulus';

/*
 * Titre aux lettres qui sautent (concept « lettres cookies » du vol. 2 de Lilian, sans ses couleurs).
 * Les lettres arrivent une par une, puis sautent au survol. Le texte reste lisible par les lecteurs d'écran.
 */
export default class extends Controller {
    connect() {
        const texte = this.element.textContent.trim();
        this.element.setAttribute('aria-label', texte);
        let i = 0;
        this.element.innerHTML = texte.split(' ').map((mot) => `<span class="mot" aria-hidden="true">${
            [...mot].map((l) => `<span class="lettre" style="--i:${i++}">${l.replace('&', '&amp;').replace('<', '&lt;')}</span>`).join('')
        }</span>`).join(' ');
        this.element.classList.add('titre-anime');
    }
}
