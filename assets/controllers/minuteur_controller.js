import { Controller } from '@hotwired/stimulus';

/* Minuteur d'une étape de recette : lancer / mettre en pause, petite vibration à la fin (si la tablette le permet). */
export default class extends Controller {
    static targets = ['affichage', 'bouton'];
    static values = { secondes: Number };

    connect() {
        this.reste = this.secondesValue;
    }

    disconnect() {
        clearInterval(this.intervalle);
    }

    basculer() {
        if (this.intervalle) {
            clearInterval(this.intervalle);
            this.intervalle = null;
            this.boutonTarget.textContent = 'Reprendre';
            return;
        }
        if (this.reste <= 0) {
            this.reste = this.secondesValue;
        }
        this.boutonTarget.textContent = 'Pause';
        this.intervalle = setInterval(() => this.tic(), 1000);
    }

    tic() {
        this.reste--;
        this.afficher();
        if (this.reste <= 0) {
            clearInterval(this.intervalle);
            this.intervalle = null;
            this.affichageTarget.textContent = "C'est prêt !";
            this.boutonTarget.textContent = 'Recommencer';
            navigator.vibrate?.([300, 100, 300]);
        }
    }

    afficher() {
        const m = Math.floor(this.reste / 60);
        const s = String(this.reste % 60).padStart(2, '0');
        this.affichageTarget.textContent = `${m}:${s}`;
    }
}
