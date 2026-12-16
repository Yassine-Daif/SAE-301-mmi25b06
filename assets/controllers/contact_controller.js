import { Controller } from '@hotwired/stimulus';
import { RM } from '../bibliotheque/outils/toque.js';

/*
 * Page Contact : l'aperçu de la lettre, la jauge de caractères, le conseil du sujet et le badge « Prêt à envoyer »
 * suivent la saisie. Rien n'est bloqué : le serveur garde la validation.
 */
const EMAIL = /^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i;
const CONSEILS = {
    reservation: "Pensez à préciser l'atelier et la date envisagée.",
    groupe: "Indiquez l'âge des enfants et le nombre de participants.",
    boutique: "Ajoutez le numéro de commande si vous en avez un.",
    autre: 'Dites-nous tout : nous vous orienterons vers la bonne personne.',
};
const CONSEIL_DEPART = 'Choisissez un sujet : je vous donne un petit conseil pour aller plus vite.';

export default class extends Controller {
    static targets = ['nom', 'email', 'sujet', 'message', 'compteur', 'jauge', 'apercu', 'apercuNom', 'apercuEmail', 'apercuSujet', 'apercuMessage', 'pret', 'indice', 'consentement'];

    connect() {
        this.maj(true);
    }

    get sujetChoisi() {
        return this.sujetTargets.find((champ) => champ.checked) ?? null;
    }

    maj(initial = false) {
        const nom = this.nomTarget.value.trim();
        const email = this.emailTarget.value.trim();
        const sujet = this.sujetChoisi;
        const message = this.messageTarget.value;
        const consentement = this.consentementTarget.checked;

        this.apercuNomTarget.textContent = nom || 'Votre nom';
        this.apercuEmailTarget.textContent = email || 'votre@email.fr';
        this.apercuMessageTarget.textContent = message.trim() || 'Votre message apparaîtra ici, au fil de votre saisie…';
        this.apercuMessageTarget.classList.toggle('est-vide', !message.trim());

        const sujetTexte = sujet ? (sujet.dataset.libelle ?? sujet.value) : 'Choisissez un sujet';
        this.apercuSujetTarget.textContent = sujetTexte;
        this.apercuSujetTarget.classList.toggle('est-vide', !sujet);
        if (this.hasIndiceTarget) this.indiceTarget.textContent = sujet ? (CONSEILS[sujet.value] ?? CONSEIL_DEPART) : CONSEIL_DEPART;

        const longueur = message.length;
        this.compteurTarget.textContent = longueur;
        this.jaugeTarget.style.width = `${Math.min(100, longueur / 10)}%`;
        this.jaugeTarget.parentElement.dataset.etat = longueur < 10 ? 'court' : 'ok';

        const pret = nom !== '' && EMAIL.test(email) && !!sujet && longueur >= 10 && consentement;
        const changement = pret !== this.etaitPret;
        this.pretTarget.hidden = !pret;
        this.apercuTarget.classList.toggle('est-pret', pret);

        if (!initial && !RM.matches) {
            if (sujet && sujet !== this.sujetPrecedent) {
                this.apercuSujetTarget.animate([
                    { transform: 'scale(.86) rotate(-2deg)' }, { transform: 'scale(1.08) rotate(1deg)', offset: .6 }, { transform: 'none' },
                ], { duration: 360, easing: 'cubic-bezier(.34,1.56,.64,1)' });
            }
            if (changement && pret) {
                this.pretTarget.animate([
                    { transform: 'scale(.4) rotate(-10deg)', opacity: 0 }, { transform: 'scale(1.12) rotate(2deg)', opacity: 1, offset: .65 }, { transform: 'none', opacity: 1 },
                ], { duration: 420, easing: 'cubic-bezier(.34,1.56,.64,1)' });
            }
        }
        this.sujetPrecedent = sujet;
        this.etaitPret = pret;
    }
}
