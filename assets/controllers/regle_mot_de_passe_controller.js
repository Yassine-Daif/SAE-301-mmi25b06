import { Controller } from '@hotwired/stimulus';

/*
 * Nouveau mot de passe : coche les règles respectées (les mêmes que RegleMotDePasse côté serveur),
 * montre une jauge de force et prévient tout de suite si la confirmation ne correspond pas.
 */
const REGLES = {
    longueur: (m) => m.length >= 10,
    majuscule: (m) => /\p{Lu}/u.test(m),
    chiffre: (m) => /\d/.test(m),
};
const NIVEAUX = [['Faible', 25], ['Faible', 25], ['Moyen', 50], ['Bon', 75], ['Très bon', 100]];

export default class extends Controller {
    static targets = ['nouveau', 'confirmation', 'regle', 'force', 'jauge', 'niveau', 'different'];

    connect() {
        this.verifier();
    }

    verifier() {
        const mot = this.nouveauTarget.value;
        let respectees = 0;
        this.regleTargets.forEach((li) => {
            const ok = REGLES[li.dataset.regle](mot);
            li.classList.toggle('est-ok', ok);
            if (ok) respectees += 1;
        });

        this.forceTarget.hidden = mot === '';
        // Force : les 3 règles, plus un point pour 14 caractères ou un signe (!, ?, #…).
        const bonus = mot.length >= 14 || /[^\p{L}\d]/u.test(mot) ? 1 : 0;
        const [nom, largeur] = NIVEAUX[Math.min(respectees + bonus, 4)];
        this.jaugeTarget.style.width = `${largeur}%`;
        this.niveauTarget.textContent = nom;
        this.forceTarget.dataset.niveau = String(Math.min(respectees + bonus, 4));

        const confirmation = this.confirmationTarget.value;
        this.differentTarget.hidden = confirmation === '' || confirmation === mot;
    }
}
