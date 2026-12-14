import { Controller } from '@hotwired/stimulus';

/*
 * Ajouter un membre : met à jour l'aperçu (avatar, prénom, type), calcule l'âge
 * à partir de la date de naissance et ne marque la date obligatoire que pour un enfant.
 */
export default class extends Controller {
    static targets = ['prenom', 'type', 'avatar', 'date', 'etoileDate', 'age', 'apercuAvatar', 'apercuPrenom', 'apercuType'];

    connect() {
        this.maj();
    }

    maj() {
        const type = this.typeTargets.find((r) => r.checked);
        const avatar = this.avatarTargets.find((r) => r.checked);
        this.apercuPrenomTarget.textContent = this.prenomTarget.value.trim() || 'Prénom';
        this.apercuAvatarTarget.textContent = avatar ? avatar.value : '🙂';
        this.apercuTypeTarget.textContent = type ? type.dataset.libelle : '';
        this.apercuTypeTarget.hidden = !type;
        this.etoileDateTarget.hidden = type?.value !== 'enfant';

        const age = this.age(this.dateTarget.value);
        this.ageTarget.hidden = age === null;
        if (age !== null) {
            this.ageTarget.querySelector('span').textContent = `Âge calculé : ${age} an${age > 1 ? 's' : ''}`;
        }
    }

    age(valeur) {
        const naissance = valeur ? new Date(`${valeur}T00:00:00`) : null;
        if (!naissance || Number.isNaN(naissance.getTime())) return null;
        const auj = new Date();
        let age = auj.getFullYear() - naissance.getFullYear();
        if (auj.getMonth() < naissance.getMonth() || (auj.getMonth() === naissance.getMonth() && auj.getDate() < naissance.getDate())) age -= 1;
        return age >= 0 && age < 120 ? age : null;
    }
}
