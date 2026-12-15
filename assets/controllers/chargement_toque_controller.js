import { Controller } from '@hotwired/stimulus';
import { RM } from '../bibliotheque/outils/toque.js';
import { RemplissageToque } from '../bibliotheque/outils/remplissage-toque.js';

/*
 * Écran de chargement du jeu : la toque se remplit de chocolat (bibliotheque/outils/remplissage-toque.js).
 * Le pourcentage avance tout seul jusqu'à 90 %, puis passe à 100 % quand le jeu a fini de charger.
 */
export default class extends Controller {
    static targets = ['toile', 'pourcent', 'ecran', 'jeu'];
    static values = { svg: String };

    async connect() {
        this.toque = new RemplissageToque(this.toileTarget, this.pourcentTarget);
        await this.toque.charger(this.svgValue);
        this.avancer();
        if (this.jeuTarget.contentDocument?.readyState === 'complete' && this.jeuTarget.contentDocument.URL !== 'about:blank') this.fini();
        this.toque.demarrer(() => !this.termine);
    }

    disconnect() {
        this.toque?.arreter();
        clearTimeout(this.minuterie);
    }

    avancer() {
        if (this.charge || this.toque.but >= 90) return;
        this.toque.but = Math.min(90, this.toque.but + 6 + Math.random() * 16);
        this.minuterie = setTimeout(() => this.avancer(), 120 + Math.random() * 300);
    }

    fini() {
        this.charge = true;
        if (this.toque) this.toque.but = 100;
        setTimeout(() => {
            this.ecranTarget.classList.add('est-fini');
            setTimeout(() => { this.termine = true; this.ecranTarget.hidden = true; }, RM.matches ? 0 : 600);
        }, RM.matches ? 0 : 700);
    }
}
