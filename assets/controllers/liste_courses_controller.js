import { Controller } from '@hotwired/stimulus';

/* Liste de courses (labo vol. 1 de Lilian) : rature en vague dessinée à la largeur du texte, compteur, barre et « Tout est prêt ! ». */
export default class extends Controller {
    static targets = ['compte', 'barre', 'pret', 'reste'];

    connect() {
        this.ratures();
        this.observateur = new ResizeObserver(() => this.ratures());
        this.observateur.observe(this.element);
        this.maj();
    }

    disconnect() {
        this.observateur.disconnect();
    }

    ratures() {
        this.element.querySelectorAll('.e-courses__texte').forEach((texte) => {
            const largeur = texte.offsetWidth + 4, svg = texte.querySelector('svg'), chemin = svg.querySelector('path');
            let d = 'M2 5';
            for (let x = 2; x < largeur - 2; x += 10) d += ' q 2.5 -4.5 5 0 t 5 0';
            svg.setAttribute('viewBox', `0 0 ${largeur} 10`);
            chemin.setAttribute('d', d);
            texte.style.setProperty('--longueur', chemin.getTotalLength());
        });
    }

    cocher() {
        this.maj();
    }

    maj() {
        const cases = [...this.element.querySelectorAll('input[type=checkbox]')], n = cases.filter((c) => c.checked).length;
        this.compteTarget.textContent = `${n} sur ${cases.length}`;
        this.barreTarget.style.width = `${(n / cases.length) * 100}%`;
        this.pretTarget.classList.toggle('est-visible', n === cases.length);
        // Bouton « C'est parti ! » de la maquette 02 : il dit ce qu'il reste à préparer, sans bloquer l'enfant.
        if (this.hasResteTarget) {
            const reste = cases.length - n;
            this.resteTarget.textContent = reste ? ` (encore ${reste} chose${reste > 1 ? 's' : ''})` : '';
        }
    }
}
