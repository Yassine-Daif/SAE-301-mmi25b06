import { Controller } from '@hotwired/stimulus';

/*
 * Horaire en direct : dit si l'atelier répond au téléphone, à l'heure de Paris.
 * Le gabarit donne l'ouverture, la fermeture (HH:MM) et les jours ouverts (0 = dimanche … 6 = samedi).
 */
const JOURS = { Sun: 0, Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6 };

export default class extends Controller {
    static targets = ['etat'];
    static values = {
        ouverture: String,
        fermeture: String,
        jours: String,
        texteOuvert: { type: String, default: 'Ouvert maintenant' },
        texteFerme: { type: String, default: 'Fermé pour le moment' },
    };

    connect() {
        this.maj();
        this.minuteur = setInterval(() => this.maj(), 60000);
    }

    disconnect() {
        clearInterval(this.minuteur);
    }

    minutes(heure) {
        const [h, m] = heure.split(':').map(Number);
        return (h || 0) * 60 + (m || 0);
    }

    maj() {
        let jour;
        let heure;
        let minute;
        try {
            const parties = new Intl.DateTimeFormat('en-US', {
                timeZone: 'Europe/Paris', weekday: 'short', hour: '2-digit', minute: '2-digit', hour12: false,
            }).formatToParts(new Date());
            const valeur = (type) => parties.find((partie) => partie.type === type)?.value ?? '';
            jour = JOURS[valeur('weekday')] ?? new Date().getDay();
            heure = Number(valeur('hour')) % 24;
            minute = Number(valeur('minute')) || 0;
        } catch {
            const maintenant = new Date();
            jour = maintenant.getDay();
            heure = maintenant.getHours();
            minute = maintenant.getMinutes();
        }
        const journees = this.joursValue.split(',').map(Number);
        const depuisMinuit = heure * 60 + minute;
        const ouvert = journees.includes(jour) && depuisMinuit >= this.minutes(this.ouvertureValue) && depuisMinuit < this.minutes(this.fermetureValue);
        this.etatTarget.textContent = ouvert ? this.texteOuvertValue : this.texteFermeValue;
        this.element.classList.toggle('est-ouvert', ouvert);
        this.element.classList.toggle('est-ferme', !ouvert);
    }
}
