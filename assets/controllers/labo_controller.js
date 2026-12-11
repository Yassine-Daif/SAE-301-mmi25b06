import { Controller } from '@hotwired/stimulus';

/*
 * Labo du sucre : on ajoute des ingrédients au bol par glisser-déposer ou par clic
 * (le clic marche aussi au clavier et pour qui ne peut pas glisser). La jauge suit le sucre total.
 */
export default class extends Controller {
    static targets = ['bol', 'contenu', 'total', 'jauge', 'message'];
    static values = { max: Number };

    connect() {
        this.sucre = 0;
        this.sucreAjoute = false;
    }

    prendre(event) {
        event.dataTransfer.setData('text/plain', event.currentTarget.dataset.nom);
        this.enCours = event.currentTarget;
    }

    survol(event) {
        event.preventDefault();
        this.bolTarget.classList.add('survol');
    }

    sortie() {
        this.bolTarget.classList.remove('survol');
    }

    deposer(event) {
        event.preventDefault();
        this.sortie();
        if (this.enCours) {
            this.mettre(this.enCours);
            this.enCours = null;
        }
    }

    ajouter(event) {
        this.mettre(event.currentTarget);
    }

    mettre(bouton) {
        const li = document.createElement('li');
        li.textContent = bouton.textContent.trim();
        this.contenuTarget.append(li);
        this.sucre += Number(bouton.dataset.sucre);
        this.sucreAjoute ||= bouton.dataset.ajoute === '1';
        this.mettreAJour();
    }

    vider() {
        this.contenuTarget.replaceChildren();
        this.sucre = 0;
        this.sucreAjoute = false;
        this.mettreAJour();
    }

    mettreAJour() {
        const pourcent = Math.min(100, Math.round(this.sucre / this.maxValue * 100));
        this.totalTarget.textContent = this.sucre;
        this.jaugeTarget.setAttribute('aria-valuenow', Math.min(this.sucre, this.maxValue));
        const barre = this.jaugeTarget.querySelector('span');
        barre.style.width = `${pourcent}%`;
        barre.style.background = pourcent > 66 ? '#c0392b' : pourcent > 40 ? '#e0a100' : '#2e8b57';

        if (this.sucre === 0 && !this.contenuTarget.children.length) {
            this.messageTarget.textContent = 'Le bol est vide.';
        } else if (pourcent > 66) {
            this.messageTarget.textContent = 'Oh là, beaucoup trop de sucre ! Retire le sucre blanc et essaie la banane.';
        } else if (this.sucreAjoute) {
            this.messageTarget.textContent = 'Pas mal ! Et si tu remplaçais le sucre ajouté par un fruit ?';
        } else {
            this.messageTarget.textContent = 'Bravo, un vrai chef healthy ! Le sucre vient des fruits.';
        }
    }
}
