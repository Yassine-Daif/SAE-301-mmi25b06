import { Controller } from '@hotwired/stimulus';

/*
 * Page Offrir : l'aperçu de la carte, le récapitulatif « Votre sélection » et les étapes suivent la saisie.
 * Chaque formule porte son prix et son nom (data-prix, data-libelle), posés par le gabarit.
 */
export default class extends Controller {
    static targets = ['montant', 'prenom', 'message', 'libelle', 'prix', 'beneficiaire', 'envoi', 'compteur', 'etape'];

    connect() {
        this.maj();
    }

    champ(nom) {
        return this.element.querySelector(`[name$="[${nom}]"]:not([type="radio"])`);
    }

    coche(nom) {
        return this.element.querySelector(`input[type="radio"][name$="[${nom}]"]:checked`);
    }

    maj() {
        const formule = this.coche('tarif');
        // Montant libre : des chiffres seulement, 500 € au plus (le serveur vérifie aussi de 10 à 500 €).
        const champLibre = this.champ('montantLibre');
        if (champLibre) {
            const propre = champLibre.value.replace(/\D/g, '').slice(0, 3);
            const borne = propre && Number(propre) > 500 ? '500' : propre;
            if (borne !== champLibre.value) champLibre.value = borne;
        }
        const libre = champLibre?.value.trim();
        const montant = formule?.dataset.prix || (libre ? `${libre} €` : '– – €');
        const prenom = this.champ('destinataire')?.value.trim() ?? '';
        const message = this.champ('message')?.value ?? '';
        const envoi = this.coche('envoi');
        const email = this.champ('emailDestinataire')?.value.trim();

        this.montantTarget.textContent = montant;
        this.prixTarget.textContent = montant;
        this.libelleTarget.textContent = formule?.dataset.libelle ?? '–';
        this.prenomTarget.textContent = prenom || 'Sacha';
        this.beneficiaireTarget.textContent = prenom || '–';
        this.messageTarget.textContent = message.trim() || 'Pour mon petit chef préféré. Bisous, Mamie.';
        this.compteurTarget.textContent = message.length;
        this.envoiTarget.textContent = envoi?.dataset.libelle ?? '–';
        this.element.querySelector('.offrir__email').hidden = envoi?.value !== 'email';

        // Une étape est faite quand ses champs obligatoires sont remplis ; la première qui ne l'est pas est l'étape en cours.
        const faites = [!!formule && (formule.value !== '' || !!libre), prenom !== '', !!envoi && (envoi.value !== 'email' || !!email)];
        const enCours = faites.indexOf(false);
        this.etapeTargets.forEach((etape, i) => {
            etape.classList.toggle('est-faite', faites[i]);
            if (i === enCours) etape.setAttribute('aria-current', 'step');
            else etape.removeAttribute('aria-current');
        });
    }
}
