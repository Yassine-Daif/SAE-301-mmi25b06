import { Controller } from '@hotwired/stimulus';

/*
 * Catalogue : filtre les cartes dès qu'une case change (OU dans un groupe, ET entre les groupes), met le compteur
 * à jour, montre l'état vide et trie. Les cartes glissent à leur place avec les View Transitions quand le navigateur
 * les connaît et que l'utilisateur n'a pas demandé moins d'animations. L'adresse suit les filtres.
 */
export default class extends Controller {
    static targets = ['formulaire', 'envoyer', 'carte', 'grille', 'compte', 'pluriel', 'vide', 'tri', 'ouvrir', 'actifs'];

    connect() {
        this.envoyerTarget.hidden = true;
        this.compterActifs();
    }

    basculer() {
        const ouvert = this.ouvrirTarget.getAttribute('aria-expanded') !== 'true';
        this.ouvrirTarget.setAttribute('aria-expanded', String(ouvert));
        this.formulaireTarget.classList.toggle('est-ouvert', ouvert);
    }

    compterActifs() {
        if (!this.hasActifsTarget) return;
        const n = this.formulaireTarget.querySelectorAll('input:checked').length;
        this.actifsTarget.textContent = n ? `(${n})` : '';
    }

    filtrer() { this.animer(() => this.appliquer()); }
    trier() { this.animer(() => this.ordonner()); }

    effacer(event) {
        event.preventDefault();
        this.formulaireTarget.querySelectorAll('input:checked').forEach((c) => { c.checked = false; });
        this.filtrer();
    }

    animer(changer) {
        const calme = matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (document.startViewTransition && !calme) {
            document.startViewTransition(changer);
        } else {
            changer();
        }
    }

    appliquer() {
        const donnees = new FormData(this.formulaireTarget);
        const groupes = ['public', 'quand', 'niveau'].map((nom) => [nom, donnees.getAll(`${nom}[]`)]);
        let n = 0;
        this.carteTargets.forEach((carte) => {
            const valeurs = (nom) => carte.dataset[nom].split(' ');
            const garde = groupes.every(([nom, coches]) => !coches.length || coches.some((v) => valeurs(nom).includes(v)));
            carte.hidden = !garde;
            n += garde ? 1 : 0;
        });
        this.compteTarget.textContent = n;
        this.plurielTarget.textContent = n > 1 ? 's' : '';
        this.videTarget.hidden = n > 0;
        this.compterActifs();
        const params = new URLSearchParams(donnees);
        history.replaceState(null, '', params.toString() ? `?${params}` : location.pathname);
    }

    ordonner() {
        const cle = { date: 'ordre', prix: 'prix', duree: 'duree' }[this.triTarget.value];
        this.carteTargets
            .sort((a, b) => Number(a.dataset[cle]) - Number(b.dataset[cle]))
            .forEach((carte) => this.grilleTarget.append(carte));
    }
}
