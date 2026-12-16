import { Controller } from '@hotwired/stimulus';
import { humeur, RM, sauter } from '../bibliotheque/outils/toque.js';

/*
 * Écrans Connexion et Inscription : la toque Chou'zy commente la saisie dans sa bulle et change d'humeur.
 * Un avertissement s'affiche aussi quand les majuscules sont activées dans un champ mot de passe.
 */
const REGLES = {
    longueur: (mot) => mot.length >= 10,
    majuscule: (mot) => /\p{Lu}/u.test(mot),
    chiffre: (mot) => /\d/.test(mot),
};
const EMAIL = /^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i;
const BIENVENUE = "Bienvenue chez Chou'zy !";

export default class extends Controller {
    static targets = ['bulle', 'mascotte'];
    static values = { mode: { type: String, default: 'connexion' } };

    connect() {
        this.dernier = this.hasBulleTarget ? this.bulleTarget.textContent.trim() : '';
    }

    get champs() {
        return {
            email: this.element.querySelector('input[type="email"]'),
            prenom: this.element.querySelector('input[name$="[prenom]"]'),
            nom: this.element.querySelector('input[name$="[nom]"]'),
            telephone: this.element.querySelector('input[type="tel"]'),
            confort: this.element.querySelector('input[name$="[modeConfort]"]'),
            motDePasse: this.element.querySelector('input[name$="[motDePasse][first]"]'),
            confirmation: this.element.querySelector('input[name$="[motDePasse][second]"]'),
            connexionMdp: this.element.querySelector('input[name="motDePasse"]'),
        };
    }

    dire(texte, humeurNom = 'ravi', bondir = false) {
        const change = texte !== this.dernier;
        if (this.hasBulleTarget && change) {
            this.dernier = texte;
            this.bulleTarget.textContent = texte;
            if (!RM.matches) {
                this.bulleTarget.animate([
                    { transform: 'translateY(7px) scale(.88) rotate(-2deg)', opacity: .35 },
                    { transform: 'translateY(-2px) scale(1.04) rotate(1deg)', opacity: 1, offset: .6 },
                    { transform: 'none', opacity: 1 },
                ], { duration: 360, easing: 'cubic-bezier(.34,1.56,.64,1)' });
            }
        }
        if (this.hasMascotteTarget) {
            humeur(this.mascotteTarget, humeurNom);
            if (bondir && change) sauter(this.mascotteTarget);
        }
    }

    focusin(event) {
        const champ = event.target;
        if (!(champ instanceof HTMLInputElement)) return;
        const champs = this.champs;
        if (champ.type === 'password') this.dire('Chut ! Je ne regarde pas votre mot de passe.', 'curieux');
        else if (champ === champs.email) this.dire('Tapez votre e-mail, je vérifie tout de suite…', 'curieux');
        else if (champ === champs.prenom) this.dire(champ.value.trim() ? `Bonjour ${champ.value.trim()} ! Ravi de vous rencontrer.` : 'Comment vous appelez-vous ?', 'curieux');
        else if (champ === champs.nom) this.dire('Et votre nom de famille ?', 'curieux');
        else if (champ.type === 'tel') this.dire('Un numéro pour vous joindre, si vous voulez.', 'curieux');
    }

    input(event) {
        const champ = event.target;
        if (champ instanceof HTMLInputElement && champ.type !== 'checkbox') this.analyser(champ);
    }

    analyser(champ) {
        const champs = this.champs;
        const email = champs.email?.value.trim() ?? '';
        const emailOk = EMAIL.test(email);
        if (this.modeValue === 'connexion') {
            if (champ !== champs.email && champ !== champs.connexionMdp) return;
            const mot = champs.connexionMdp?.value ?? '';
            if (email && !emailOk) this.dire('Hmm… vérifiez votre adresse e-mail.', 'curieux');
            else if (emailOk && mot) this.dire('Tout est prêt : à vous de jouer !', 'gourmand', true);
            else if (emailOk) this.dire('Adresse e-mail vérifiée !', 'ravi', true);
            else if (mot) this.dire('Chut ! Je ne regarde pas votre mot de passe.', 'curieux');
            else this.dire(BIENVENUE, 'ravi');
            return;
        }
        if (champ === champs.email) {
            if (!email) this.dire("Votre e-mail, s'il vous plaît…", 'curieux');
            else this.dire(emailOk ? 'Adresse e-mail vérifiée !' : 'Hmm… vérifiez votre adresse e-mail.', emailOk ? 'ravi' : 'curieux', emailOk);
            return;
        }
        if (champ === champs.prenom) {
            const prenom = champ.value.trim();
            this.dire(prenom ? `Bonjour ${prenom} ! Ravi de vous rencontrer.` : 'Comment vous appelez-vous ?', prenom ? 'ravi' : 'curieux', !!prenom);
            return;
        }
        if (champ === champs.motDePasse || champ === champs.confirmation) {
            const mot = champs.motDePasse?.value ?? '';
            const confirmation = champs.confirmation?.value ?? '';
            const solide = Object.values(REGLES).every((regle) => regle(mot));
            if (confirmation && mot !== confirmation) this.dire('Oups, les deux mots de passe ne se ressemblent pas.', 'curieux');
            else if (solide && confirmation && mot === confirmation) this.dire("Beau mot de passe ! C'est tout bon.", 'gourmand', true);
            else if (solide) this.dire("Beau mot de passe ! Plus qu'à le confirmer.", 'gourmand', true);
            else if (mot) this.dire('Encore un petit effort pour le mot de passe…', 'curieux');
            else this.dire('Chut ! Je ne regarde pas votre mot de passe.', 'curieux');
        }
    }

    change(event) {
        const champ = event.target;
        if (champ instanceof HTMLInputElement && champ === this.champs.confort) {
            this.dire(champ.checked ? 'Encore plus grand, encore plus lisible !' : BIENVENUE, champ.checked ? 'gourmand' : 'ravi', champ.checked);
        }
    }

    flou(event) {
        const champ = event.target;
        if (champ instanceof HTMLInputElement && champ.type === 'password') {
            const alerte = champ.closest('.acces__champ')?.querySelector('.acces__majuscules');
            if (alerte) alerte.hidden = true;
        }
    }

    majuscules(event) {
        const champ = event.target;
        if (!(champ instanceof HTMLInputElement) || champ.type !== 'password') return;
        const alerte = champ.closest('.acces__champ')?.querySelector('.acces__majuscules');
        if (alerte) alerte.hidden = !(event.getModifierState && event.getModifierState('CapsLock'));
    }

    envoi() {
        this.dire(this.modeValue === 'connexion' ? 'On ouvre la porte…' : 'Bienvenue dans la famille Chou\'zy !', 'gourmand', true);
    }
}
