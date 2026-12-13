import { Controller } from '@hotwired/stimulus';

/* Créneau qui se réserve : une place se remplit, le compteur descend, le bouton devient « Réservé ». */
export default class extends Controller {
    static values = { restantes: Number };
    static targets = ['place', 'compteur', 'pluriel', 'bouton', 'annonce'];

    reserver(e) {
        if (this.element.classList.contains('est-reserve')) return;
        e.preventDefault();
        const libre = this.placeTargets.find((p) => !p.classList.contains('anim-reserve__place--prise'));
        libre?.classList.add('anim-reserve__place--prise', 'anim-reserve__place--mienne');
        this.restantesValue -= 1;
        this.compteurTarget.textContent = this.restantesValue;
        this.plurielTarget.textContent = this.restantesValue > 1 ? 's' : '';
        this.compteurTarget.classList.remove('vient-de-changer');
        void this.compteurTarget.offsetWidth;
        this.compteurTarget.classList.add('vient-de-changer');
        this.element.classList.add('est-reserve');
        this.boutonTarget.querySelector('span').textContent = 'Réservé';
        this.annonceTarget.textContent = 'Place réservée.';
        const formulaire = this.element.closest('form');
        if (formulaire) setTimeout(() => formulaire.submit(), 700);
    }
}
