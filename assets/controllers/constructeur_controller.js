import { Controller } from '@hotwired/stimulus';

/*
 * Constructeur de pages. L'état de la page est une liste de blocs : [{code, reglages: {champ: valeur}}].
 * Chaque bloc s'affiche replié ; ouvert, il montre ses champs, tirés du schéma (SchemaBlocs.php).
 * Tant que la page n'a pas de bloc, l'aperçu montre la page actuelle du site qu'elle refait (champ « refait »).
 * À chaque saisie, la liste part en JSON dans le champ caché « blocs » et l'aperçu se recharge (après une courte pause).
 */
export default class extends Controller {
    static values = { blocs: Array, champs: Object, catalogue: Array, images: Array };
    static targets = ['liste', 'donnees', 'choixBloc', 'formulaire', 'formApercu', 'cadre', 'refait'];

    connect() {
        this.blocs = this.blocsValue.map((b) => ({ code: b.code, reglages: { ...b.reglages } }));
        this.ouvert = null;
        this.noms = Object.fromEntries(this.catalogueValue.map((b) => [b.code, b.nom]));
        this.dessiner();
        this.rafraichir(0);
    }

    ajouter() {
        const code = this.choixBlocTarget.value;
        const reglages = Object.fromEntries(Object.entries(this.champsValue[code]).map(([nom, champ]) => [nom, champ.defaut]));
        this.blocs.push({ code, reglages });
        this.ouvert = this.blocs.length - 1;
        this.dessiner();
        this.rafraichir(0);
    }

    deplacer(index, sens) {
        const cible = index + sens;
        if (cible < 0 || cible >= this.blocs.length) return;
        [this.blocs[index], this.blocs[cible]] = [this.blocs[cible], this.blocs[index]];
        if (this.ouvert === index) this.ouvert = cible;
        this.dessiner();
        this.rafraichir(0);
        this.listeTarget.children[cible]?.querySelector(sens < 0 ? '[data-role="monter"]' : '[data-role="descendre"]')?.focus();
    }

    /* Glisser-déposer : on prend un bloc par sa poignée et on le lâche sur un autre ; ↑ et ↓ restent pour le clavier. */
    glisserDe(index, e) {
        this.glisse = index;
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', String(index));
        requestAnimationFrame(() => this.listeTarget.children[index]?.classList.add('est-glisse'));
    }

    survoler(index, e) {
        if (this.glisse === undefined) return;
        e.preventDefault();
        const item = this.listeTarget.children[index];
        const apres = e.clientY > item.getBoundingClientRect().top + item.offsetHeight / 2;
        this.listeTarget.querySelectorAll('.cst-bloc').forEach((li) => li.classList.remove('cible-avant', 'cible-apres'));
        if (index !== this.glisse) item.classList.add(apres ? 'cible-apres' : 'cible-avant');
        this.cible = apres ? index + 1 : index;
    }

    lacher(e) {
        e.preventDefault();
        const de = this.glisse;
        let vers = this.cible ?? de;
        this.finGlisse();
        if (de === undefined || vers === de || vers === de + 1) return;
        const [bloc] = this.blocs.splice(de, 1);
        if (vers > de) vers -= 1;
        this.blocs.splice(vers, 0, bloc);
        if (this.ouvert === de) this.ouvert = vers;
        this.dessiner();
        this.rafraichir(0);
    }

    finGlisse() {
        this.glisse = undefined;
        this.cible = undefined;
        this.listeTarget.querySelectorAll('.cst-bloc').forEach((li) => li.classList.remove('est-glisse', 'cible-avant', 'cible-apres'));
    }

    retirer(index) {
        if (!confirm(`Retirer le bloc « ${this.noms[this.blocs[index].code]} » ?`)) return;
        this.blocs.splice(index, 1);
        this.ouvert = null;
        this.dessiner();
        this.rafraichir(0);
    }

    surSaisie(e) {
        const champ = e.target.closest('[data-champ]');
        if (champ) {
            const index = Number(champ.closest('[data-index]').dataset.index);
            this.blocs[index].reglages[champ.dataset.champ] = champ.type === 'checkbox' ? champ.checked : champ.value;
        }
        this.rafraichir(e.type === 'change' ? 0 : 500);
    }

    largeur(e) {
        const l = e.currentTarget.dataset.largeur;
        this.cadreTarget.style.width = l ? `${l}px` : '';
        e.currentTarget.parentElement.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(b === e.currentTarget)));
    }

    rafraichir(delai) {
        const json = JSON.stringify(this.blocs);
        this.donneesTarget.value = json;
        clearTimeout(this.minuteur);
        this.minuteur = setTimeout(() => {
            // Page encore vide : on montre la page actuelle du site qu'elle va refaire, comme point de départ.
            const actuelle = this.refaitTarget.selectedOptions[0]?.dataset.url;
            if (!this.blocs.length && actuelle) {
                if (this.cadreTarget.dataset.actuelle !== actuelle) this.cadreTarget.src = actuelle;
                this.cadreTarget.dataset.actuelle = actuelle;
                return;
            }
            delete this.cadreTarget.dataset.actuelle;
            const f = this.formApercuTarget;
            f.elements.blocs.value = json;
            f.elements.univers.value = this.formulaireTarget.elements.univers.value;
            f.submit();
        }, delai);
    }

    dessiner() {
        const liste = this.listeTarget;
        liste.replaceChildren();
        if (!this.blocs.length) {
            liste.append(this.el('li', { class: 'cst-blocs__vide' }, 'Pas encore de bloc. Choisissez-en un ci-dessous.'));
        }
        this.blocs.forEach((bloc, index) => {
            const item = this.el('li', { class: 'cst-bloc', 'data-index': index });
            item.addEventListener('dragover', (e) => this.survoler(index, e));
            item.addEventListener('drop', (e) => this.lacher(e));
            const poignee = this.el('span', { class: 'cst-bloc__poignee', draggable: 'true', title: 'Glisser pour déplacer', 'aria-hidden': 'true' }, '⠿');
            poignee.addEventListener('dragstart', (e) => { e.dataTransfer.setDragImage(item, 20, 20); this.glisserDe(index, e); });
            poignee.addEventListener('dragend', () => this.finGlisse());
            const details = this.el('details', index === this.ouvert ? { open: '' } : {});
            details.addEventListener('toggle', () => { if (details.open) this.ouvert = index; });
            details.append(this.el('summary', {}, this.el('span', { class: 'cst-bloc__numero' }, String(index + 1)), this.noms[bloc.code] ?? bloc.code));
            const champs = this.el('div', { class: 'cst-bloc__champs' });
            Object.entries(this.champsValue[bloc.code] ?? {}).forEach(([nom, champ]) => champs.append(this.champ(index, nom, champ, bloc.reglages[nom] ?? champ.defaut)));
            details.append(champs);

            const outils = this.el('div', { class: 'cst-bloc__outils' });
            [['monter', 'Monter', '↑', () => this.deplacer(index, -1), index === 0],
             ['descendre', 'Descendre', '↓', () => this.deplacer(index, 1), index === this.blocs.length - 1],
             ['retirer', 'Retirer', '✕', () => this.retirer(index), false]].forEach(([role, libelle, signe, action, inactif]) => {
                const b = this.el('button', { type: 'button', 'data-role': role, 'aria-label': `${libelle} le bloc ${index + 1}`, title: libelle }, signe);
                b.disabled = inactif;
                b.addEventListener('click', action);
                outils.append(b);
            });
            item.append(poignee, details, outils);
            liste.append(item);
        });
    }

    champ(index, nom, champ, valeur) {
        const id = `cst-${index}-${nom}`;
        const attrs = { id, class: 'b-champ__saisie', 'data-champ': nom };
        let saisie;
        if (champ.type === 'case') {
            saisie = this.el('input', { ...attrs, type: 'checkbox', class: '' });
            saisie.checked = Boolean(valeur);
            return this.el('label', { class: 'cst-case', for: id }, saisie, ` ${champ.libelle}`);
        }
        if (champ.type === 'long' || champ.type === 'html' || champ.type === 'lignes') {
            saisie = this.el('textarea', { ...attrs, rows: champ.type === 'texte' ? 2 : 4 });
            saisie.value = valeur ?? '';
        } else if (champ.type === 'choix' || champ.type === 'image') {
            saisie = this.el('select', attrs);
            const options = champ.type === 'image'
                ? [['', '(aucune)'], ...this.imagesValue.map((i) => [i.chemin, i.chemin.replace('images/cz/', '')])]
                : Object.entries(champ.options);
            options.forEach(([v, texte]) => saisie.append(this.el('option', { value: v }, texte)));
            saisie.value = valeur ?? '';
        } else {
            saisie = this.el('input', { ...attrs, type: champ.type === 'nombre' ? 'number' : 'text', ...(champ.type === 'nombre' ? { min: 0, max: 24 } : {}) });
            saisie.value = valeur ?? '';
        }
        const bloc = this.el('div', { class: 'cst-champ' }, this.el('label', { for: id }, champ.libelle), saisie);
        if (champ.type === 'image' && valeur) {
            const image = this.imagesValue.find((i) => i.chemin === valeur);
            if (image) bloc.append(this.el('img', { src: image.url, alt: '', class: 'cst-champ__vignette' }));
        }
        return bloc;
    }

    el(balise, attributs = {}, ...enfants) {
        const e = document.createElement(balise);
        Object.entries(attributs).forEach(([k, v]) => e.setAttribute(k, v));
        e.append(...enfants);
        return e;
    }
}
