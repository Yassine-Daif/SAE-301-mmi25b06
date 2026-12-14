import { Controller } from '@hotwired/stimulus';

/* Réglages d'affichage : les boutons Plus petit et Plus grand cochent la taille voisine, la barre et l'exemple suivent. */
export default class extends Controller {
    static targets = ['taille', 'barre', 'exemple'];
    static values = { tailles: Array };

    connect() { this.apercu(); }
    plus() { this.decaler(1); }
    moins() { this.decaler(-1); }

    decaler(pas) {
        const i = this.tailleTargets.findIndex((t) => t.checked);
        const cible = this.tailleTargets[Math.min(this.tailleTargets.length - 1, Math.max(0, i + pas))];
        cible.checked = true;
        this.apercu();
    }

    apercu() {
        const coche = this.tailleTargets.find((t) => t.checked) ?? this.tailleTargets[0];
        const i = this.tailleTargets.indexOf(coche);
        this.barreTarget.style.width = `${((i + 1) / this.tailleTargets.length) * 100}%`;
        this.exempleTarget.textContent = `Voici un exemple de texte à ${coche.value} %.`;
        this.exempleTarget.style.fontSize = `${coche.value / 100}em`;
    }
}
