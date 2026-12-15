import { Controller } from '@hotwired/stimulus';

/*
 * Créneaux de la semaine (maquette « Créneaux V1 ») :
 * - une puce de public fait pâlir les autres créneaux, sans recharger la page (sans JavaScript, la puce est un lien qui filtre) ;
 * - un double clic met un créneau dans « Mes créneaux préférés », gardés dans le navigateur (localStorage) ;
 * - un clic simple ouvre l'atelier, un peu retardé pour laisser la place au double clic ;
 * - les flèches changent de semaine sans recharger la page ni passer par le rideau : la semaine est chargée
 *   en arrière-plan et remplace ce bloc (sans JavaScript, les flèches restent des liens).
 */
const CLE = 'chouzy-creneaux-preferes';
const DELAI_DOUBLE_CLIC = 260;

export default class extends Controller {
    static targets = ['grille', 'boutonFavoris', 'aide'];

    connect() {
        this.public = this.element.querySelector('.semaine__puce[aria-pressed="true"]')?.dataset.public ?? '';
        this.seulsPreferes = false;
        try {
            this.preferes = new Set(JSON.parse(localStorage.getItem(CLE) ?? '[]'));
        } catch {
            this.preferes = new Set();
        }
        this.boutonFavorisTarget.hidden = false;
        this.aideTarget.hidden = false;
        this.grilleTarget.querySelectorAll('.creneau').forEach((c) => {
            c.classList.toggle('est-prefere', this.preferes.has(c.dataset.cle));
            c.addEventListener('click', (e) => this.ouvrir(e, c));
        });
        this.palir();
        this.surRetour = () => this.charger(location.href, null, false);
        addEventListener('popstate', this.surRetour);
    }

    disconnect() {
        removeEventListener('popstate', this.surRetour);
    }

    changerSemaine(event) {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0) return;
        // Empêche aussi le rideau de chargement (assets/rideau.js ignore un clic déjà annulé).
        event.preventDefault();
        const url = new URL(event.currentTarget.href, location.href);
        if (this.public) url.searchParams.set('public', this.public); else url.searchParams.delete('public');
        this.charger(url.href, event.currentTarget.dataset.sens, true);
    }

    async charger(url, sens, ajouterHistorique) {
        this.grilleTarget.classList.add('est-chargement');
        let nouveau;
        try {
            const reponse = await fetch(url, { headers: { Accept: 'text/html' } });
            if (!reponse.ok) throw new Error(reponse.status);
            const page = new DOMParser().parseFromString(await reponse.text(), 'text/html');
            nouveau = page.querySelector('[data-controller~="semaine"]');
        } catch {
            nouveau = null;
        }
        if (!nouveau) {
            location.href = url;
            return;
        }
        if (ajouterHistorique) history.pushState({}, '', url);
        this.element.replaceWith(nouveau);
        // Le focus reste sur la flèche utilisée, pour enchaîner les semaines au clavier.
        if (sens) nouveau.querySelector(`[data-sens="${sens}"]`)?.focus({ preventScroll: true });
    }

    filtrer(event) {
        event.preventDefault();
        this.public = event.currentTarget.dataset.public;
        this.element.querySelectorAll('.semaine__puce').forEach((p) => p.setAttribute('aria-pressed', String(p === event.currentTarget)));
        this.palir();
    }

    favoris(event) {
        this.seulsPreferes = !this.seulsPreferes;
        event.currentTarget.setAttribute('aria-pressed', String(this.seulsPreferes));
        this.palir();
    }

    preferer(event) {
        const c = event.currentTarget;
        clearTimeout(c.attente);
        c.attente = null;
        const cle = c.dataset.cle;
        const ajoute = !this.preferes.has(cle);
        ajoute ? this.preferes.add(cle) : this.preferes.delete(cle);
        c.classList.toggle('est-prefere', ajoute);
        try {
            localStorage.setItem(CLE, JSON.stringify([...this.preferes]));
        } catch {
            // Stockage refusé (navigation privée) : le favori vaut pour cette page seulement.
        }
        if (ajoute && window.H8 && window.CZ) window.H8.burstEl(c, 12, { colors: window.CZ.CRUMBS, shape: 'crumb', power: 0.7, spread: 1 });
        this.palir();
    }

    ouvrir(event, c) {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0 || !c.href) return;
        event.preventDefault();
        if (event.detail > 1) return;
        c.attente = setTimeout(() => { if (c.attente) location.href = c.href; }, DELAI_DOUBLE_CLIC);
    }

    palir() {
        this.grilleTarget.querySelectorAll('.creneau').forEach((c) => {
            const cache = (this.public && c.dataset.public !== this.public) || (this.seulsPreferes && !c.classList.contains('est-prefere'));
            c.classList.toggle('est-pale', cache);
            if (cache) c.setAttribute('tabindex', '-1'); else c.removeAttribute('tabindex');
        });
    }
}
