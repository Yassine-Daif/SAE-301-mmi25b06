import { Controller } from '@hotwired/stimulus';

/*
 * Pièce du héros de l'accueil : Chou'zy d'un côté (les enfants), le poulpe parent de l'autre (les grands).
 * Chaque bouton de choix retourne la pièce et ne laisse que le lien de son espace.
 */
export default class extends Controller {
    static targets = ['piece', 'choix', 'lien'];

    connect() {
        this.montrer(0);
    }

    choisir(event) {
        this.montrer(Number(event.currentTarget.dataset.index));
    }

    montrer(index) {
        this.choixTargets.forEach((bouton, i) => bouton.setAttribute('aria-pressed', String(i === index)));
        this.lienTargets.forEach((lien, i) => { lien.hidden = i !== index; });
        this.pieceTarget.classList.toggle('est-retournee', index === 1);
    }
}
