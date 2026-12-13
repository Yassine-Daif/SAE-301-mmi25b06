import { Controller } from '@hotwired/stimulus';

/* Minuteur donut : le donut se vide (variable CSS --e-minuteur-reste), une annonce et une fête à la fin. */
export default class extends Controller {
    static values = { secondes: Number };
    static targets = ['donut', 'temps', 'bouton', 'annonce'];

    connect() {
        this.reste = this.secondesValue;
        this.afficher();
    }

    disconnect() {
        clearInterval(this.minuterie);
    }

    basculer() {
        if (this.minuterie) {
            this.arreter('Reprendre');
            return;
        }
        if (this.reste <= 0) this.remettre();
        this.libelle('Pause');
        this.fin = Date.now() + this.reste * 1000;
        this.minuterie = setInterval(() => this.avancer(), 250);
    }

    remettre() {
        this.arreter('Lancer');
        this.reste = this.secondesValue;
        this.element.classList.remove('e-minuteur--fini');
        this.afficher();
    }

    avancer() {
        this.reste = Math.max(0, Math.ceil((this.fin - Date.now()) / 1000));
        this.afficher();
        if (this.reste === 0) {
            this.arreter('Lancer');
            this.element.classList.add('e-minuteur--fini');
            this.annonceTarget.textContent = "C'est l'heure !";
        }
    }

    arreter(libelle) {
        clearInterval(this.minuterie);
        this.minuterie = null;
        this.libelle(libelle);
    }

    libelle(texte) {
        (this.boutonTarget.querySelector('span') ?? this.boutonTarget).textContent = texte;
    }

    afficher() {
        const m = Math.floor(this.reste / 60);
        const s = String(this.reste % 60).padStart(2, '0');
        this.tempsTarget.textContent = `${m}:${s}`;
        this.donutTarget.style.setProperty('--e-minuteur-reste', this.reste / this.secondesValue);
    }
}
