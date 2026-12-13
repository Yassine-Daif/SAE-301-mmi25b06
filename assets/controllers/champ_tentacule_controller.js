import { Controller } from '@hotwired/stimulus';

/* Champ à tentacule : « est-saisie » pendant que l'adresse s'écrit, « est-valide » quand elle a la forme d'un e-mail. Rien n'est bloqué : le serveur valide. */
export default class extends Controller {
    verifier() {
        const champ = this.element.querySelector('input');
        const valeur = champ.value.trim(), valide = /^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i.test(valeur);
        const actif = document.activeElement === champ;
        this.element.classList.toggle('est-valide', valide);
        this.element.classList.toggle('est-saisie', !valide && (valeur.length > 0 || actif));
    }
}
