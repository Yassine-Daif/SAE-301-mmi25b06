import { Controller } from '@hotwired/stimulus';

/*
 * Éditeur de pages, sur le modèle de l'éditeur de blocs de WordPress.
 *
 * La page est un arbre : [{id, code, reglages, enfants?}] (enfants seulement pour les conteneurs).
 * Le cadre affiche la vraie page en mode édition (?constructeur=<id>) : chaque bloc y est entouré d'un repère
 * .czc-noeud et chaque liste de blocs d'une zone [data-czc-zone]. Le cadre est sur le même site, donc l'éditeur
 * y ajoute lui-même contours, barre d'outils, boutons « + » et glisser-déposer.
 * À chaque changement, le serveur rend à nouveau les blocs (route fragment) et l'éditeur les remplace dans le cadre.
 * Le contenu calculé par le site (nœud « contenu ») n'est jamais rendu à nouveau : l'éditeur garde l'élément
 * d'origine et le remet à sa place.
 */
const STYLE = `
.czc-noeud { position: relative; }
.czc-noeud.est-survole { outline: 2px dashed #c98a3d; outline-offset: -2px; }
.czc-noeud.est-choisi { outline: 3px solid #c98a3d; outline-offset: -3px; }
.czc-outil { position: absolute; z-index: 2147483000; font: 600 13px/1 system-ui, sans-serif; }
.czc-barre { display: none; align-items: center; gap: 2px; padding: 3px; border-radius: 8px; background: #432617; color: #fff; box-shadow: 0 4px 14px rgba(0,0,0,.25); white-space: nowrap; }
.czc-barre button { all: unset; box-sizing: border-box; min-width: 30px; padding: 7px 8px; border-radius: 6px; color: #fff; text-align: center; cursor: pointer; }
.czc-barre button:hover, .czc-barre button:focus-visible { background: #6b3d24; }
.czc-barre .czc-poignee { cursor: grab; }
.czc-barre button[hidden] { display: none; }
.czc-barre .czc-nom { padding: 7px 8px; opacity: .85; }
.czc-plus { all: unset; display: none; width: 30px; height: 30px; border-radius: 50%; background: #432617; color: #fff; font-size: 22px; line-height: 30px; text-align: center; cursor: pointer; box-shadow: 0 2px 8px rgba(0,0,0,.3); transform: translate(-50%, -50%); }
.czc-plus:hover, .czc-plus:focus-visible { background: #c98a3d; }
.czc-ligne { display: none; border-radius: 3px; background: #2f7de1; pointer-events: none; }
.czc-vide { margin: 8px 0; padding: 22px; border: 2px dashed #c98a3d; border-radius: 12px; color: #8a5a2b; font: 600 14px system-ui, sans-serif; text-align: center; cursor: pointer; }
.sf-toolbar, .sf-minitoolbar { display: none !important; }
[data-czc-zone="racine"]:empty { min-height: 50vh; }
[data-czc-zone="racine"]:empty::after { content: "Page vide : ajoutez un bloc depuis la colonne de gauche."; display: block; padding: 80px 20px; color: #8a5a2b; font: 600 16px system-ui, sans-serif; text-align: center; }
`;

const nouvelId = () => 'n' + Math.random().toString(36).slice(2, 10);
const texteCourt = (t) => String(t ?? '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 40);

export default class extends Controller {
    static targets = ['cadre', 'boite', 'calques', 'reglages', 'pagePanneau', 'insertion', 'onglet', 'panneau', 'etat', 'annuler', 'retablir', 'titreAffiche', 'jeton', 'champBlocs'];
    static values = { arbre: Array, schema: Object, noms: Object, conteneurs: Array, images: Array, urlFragment: String };

    connect() {
        this.arbre = this.normaliser(this.arbreValue);
        this.passe = [];
        this.futur = [];
        this.choisi = null;
        this.insertion = null;
        this.glisse = null;
        this.numero = 0;
        this.replies = new Set();
        this.surCharge = () => this.brancherCadre();
        this.cadreTarget.addEventListener('load', this.surCharge);
        this.brancherCadre();
        this.surClavier = (e) => this.clavier(e);
        document.addEventListener('keydown', this.surClavier);
        this.surDepart = (e) => { if (this.modifie) e.preventDefault(); };
        addEventListener('beforeunload', this.surDepart);
        this.dessinerCalques();
        this.dessinerReglages();
    }

    disconnect() {
        this.cadreTarget.removeEventListener('load', this.surCharge);
        document.removeEventListener('keydown', this.surClavier);
        removeEventListener('beforeunload', this.surDepart);
    }

    // ── L'arbre ────────────────────────────────────────────────────────────

    normaliser(noeuds) {
        return (Array.isArray(noeuds) ? noeuds : []).map((n) => ({
            id: /^[a-z0-9]{1,20}$/.test(n.id ?? '') ? n.id : nouvelId(),
            code: n.code,
            reglages: n.reglages && typeof n.reglages === 'object' && !Array.isArray(n.reglages) ? n.reglages : {},
            ...(this.conteneursValue.includes(n.code) ? { enfants: this.normaliser(n.enfants) } : {}),
        }));
    }

    trouver(id, liste = this.arbre, parent = null) {
        for (const [i, n] of liste.entries()) {
            if (n.id === id) return { n, liste, i, parent };
            if (n.enfants) {
                const r = this.trouver(id, n.enfants, n);
                if (r) return r;
            }
        }
        return null;
    }

    listeDe(zone) {
        return zone === 'racine' ? this.arbre : this.trouver(zone)?.n.enfants;
    }

    contient(n, id) {
        return n.id === id || (n.enfants ?? []).some((e) => this.contient(e, id));
    }

    aContenu(liste = this.arbre) {
        return liste.some((n) => n.code === 'contenu' || this.aContenu(n.enfants ?? []));
    }

    nouveau(code) {
        const reglages = {};
        for (const [cle, champ] of Object.entries(this.schemaValue[code] ?? {})) reglages[cle] = champ.defaut;
        return { id: code === 'contenu' ? 'contenu' : nouvelId(), code, reglages, ...(this.conteneursValue.includes(code) ? { enfants: [] } : {}) };
    }

    copie(n) {
        return { ...structuredClone(n), id: nouvelId(), ...(n.enfants ? { enfants: n.enfants.map((e) => this.copie(e)) } : {}) };
    }

    // Toute modification passe par ici : une étape d'annulation, puis calques, champ caché et cadre à jour.
    modifier(fn) {
        this.passe.push(JSON.stringify(this.arbre));
        if (this.passe.length > 100) this.passe.shift();
        this.futur = [];
        this.saisie = null;
        fn();
        this.apres();
    }

    apres() {
        this.modifie = true;
        this.etatTarget.textContent = 'Modifications non enregistrées';
        this.champBlocsTarget.value = JSON.stringify(this.arbre);
        this.annulerTarget.disabled = !this.passe.length;
        this.retablirTarget.disabled = !this.futur.length;
        if (this.choisi && !this.trouver(this.choisi)) this.choisi = null;
        this.dessinerCalques();
        this.rendre();
    }

    annuler() {
        if (!this.passe.length) return;
        this.futur.push(JSON.stringify(this.arbre));
        this.arbre = JSON.parse(this.passe.pop());
        this.saisie = null;
        this.apres();
        this.dessinerReglages();
    }

    retablir() {
        if (!this.futur.length) return;
        this.passe.push(JSON.stringify(this.arbre));
        this.arbre = JSON.parse(this.futur.pop());
        this.saisie = null;
        this.apres();
        this.dessinerReglages();
    }

    inserer(code, zone, index) {
        if (code === 'contenu' && this.aContenu()) return this.dire('Le contenu de la page est déjà placé.');
        const liste = this.listeDe(zone);
        if (!liste) return;
        const n = this.nouveau(code);
        this.modifier(() => liste.splice(Math.min(index, liste.length), 0, n));
        this.choisir(n.id, 'reglages');
    }

    deplacer(id, zone, index) {
        const source = this.trouver(id);
        if (!source || (zone !== 'racine' && this.contient(source.n, zone))) return;
        const destination = this.listeDe(zone);
        if (!destination) return;
        if (destination === source.liste && (index === source.i || index === source.i + 1)) return;
        this.modifier(() => {
            source.liste.splice(source.i, 1);
            destination.splice(destination === source.liste && index > source.i ? index - 1 : index, 0, source.n);
        });
    }

    // Où insérer un bloc ajouté sans « + » : dans le conteneur choisi, après le bloc choisi, sinon à la fin de la page.
    placeParDefaut() {
        const t = this.choisi && this.trouver(this.choisi);
        if (!t) return { zone: 'racine', index: this.arbre.length };
        if (t.n.enfants) return { zone: t.n.id, index: t.n.enfants.length };
        return { zone: t.parent ? t.parent.id : 'racine', index: t.i + 1 };
    }

    // ── Colonne de gauche et barre du haut ─────────────────────────────────

    onglet(event) {
        this.montrerOnglet(event.currentTarget.dataset.onglet);
    }

    montrerOnglet(nom) {
        this.ongletTargets.forEach((o) => o.setAttribute('aria-selected', String(o.dataset.onglet === nom)));
        this.panneauTargets.forEach((p) => { p.hidden = p.dataset.onglet !== nom; });
    }

    chercher(event) {
        const mot = event.target.value.trim().toLowerCase();
        this.element.querySelectorAll('.cze-bloc').forEach((b) => { b.parentElement.hidden = !!mot && !b.dataset.nom.includes(mot); });
        this.element.querySelectorAll('.cze-palette').forEach((ul) => {
            const vide = [...ul.children].every((li) => li.hidden);
            ul.hidden = vide;
            ul.previousElementSibling.hidden = vide;
        });
    }

    ajouter(event) {
        const { zone, index } = this.insertion ?? this.placeParDefaut();
        this.fermerInsertion();
        this.inserer(event.currentTarget.dataset.code, zone, index);
    }

    glisserPalette(event) {
        this.glisse = { code: event.currentTarget.dataset.code };
        event.dataTransfer.effectAllowed = 'copy';
        event.dataTransfer.setData('text/plain', event.currentTarget.dataset.code);
    }

    finGlisse() {
        this.glisse = null;
        this.cacherLigne();
    }

    ouvrirInsertion(zone, index, libelle) {
        this.insertion = { zone, index };
        this.insertionTarget.hidden = false;
        this.insertionTarget.textContent = `Ajouter ${libelle}`;
        const fermer = Object.assign(document.createElement('button'), { type: 'button', textContent: '×', title: 'Annuler l\'insertion' });
        fermer.addEventListener('click', () => this.fermerInsertion());
        this.insertionTarget.append(fermer);
        this.montrerOnglet('ajouter');
        this.element.querySelector('.cze-recherche').focus();
    }

    fermerInsertion() {
        this.insertion = null;
        this.insertionTarget.hidden = true;
    }

    taille(event) {
        this.element.querySelectorAll('.cze-taille').forEach((b) => b.setAttribute('aria-pressed', String(b === event.currentTarget)));
        this.boiteTarget.style.width = event.currentTarget.dataset.largeur;
        setTimeout(() => this.placerOutils(), 350);
    }

    surPage(event) {
        if (!event.target.closest('.cze-page')) return;
        this.modifie = true;
        this.etatTarget.textContent = 'Modifications non enregistrées';
        if (event.target.name === 'titre') this.titreAfficheTarget.textContent = event.target.value;
    }

    async enregistrer(event) {
        event.preventDefault();
        this.champBlocsTarget.value = JSON.stringify(this.arbre);
        this.etatTarget.textContent = 'Enregistrement…';
        try {
            const reponse = await fetch(this.element.action, { method: 'POST', body: new FormData(this.element), headers: { Accept: 'application/json' } });
            const donnees = await reponse.json();
            this.etatTarget.textContent = donnees.message;
            if (donnees.ok) this.modifie = false;
        } catch {
            this.etatTarget.textContent = 'Échec de l\'enregistrement, réessayez.';
        }
    }

    dire(message) {
        this.etatTarget.textContent = message;
    }

    clavier(e) {
        const saisie = e.target.closest?.('input, textarea, select, [contenteditable]');
        const ctrl = e.ctrlKey || e.metaKey;
        const touche = e.key.toLowerCase();
        if (ctrl && touche === 'z' && !saisie) { e.preventDefault(); e.shiftKey ? this.retablir() : this.annuler(); }
        else if (ctrl && touche === 'y' && !saisie) { e.preventDefault(); this.retablir(); }
        else if (ctrl && touche === 's') { e.preventDefault(); this.element.requestSubmit(); }
        else if (e.key === 'Delete' && !saisie && this.choisi) { e.preventDefault(); this.outil('supprimer'); }
        else if (e.key === 'Escape') { this.fermerInsertion(); this.choisir(null); }
    }

    // ── Outils d'un bloc (barre du cadre, réglages) ────────────────────────

    outil(action, id = this.choisi) {
        const t = id && this.trouver(id);
        if (!t) return;
        const zone = t.parent ? t.parent.id : 'racine';
        if (action === 'monter' && t.i > 0) this.deplacer(id, zone, t.i - 1);
        else if (action === 'descendre' && t.i < t.liste.length - 1) this.deplacer(id, zone, t.i + 2);
        else if (action === 'dupliquer' && t.n.code !== 'contenu') { const c = this.copie(t.n); this.modifier(() => t.liste.splice(t.i + 1, 0, c)); this.choisir(c.id); }
        else if (action === 'supprimer') { this.modifier(() => t.liste.splice(t.i, 1)); this.choisir(null); }
        else if (action === 'parent' && t.parent) this.choisir(t.parent.id);
    }

    choisir(id, onglet = null) {
        this.choisi = id;
        this.saisie = null;
        this.marquerChoix();
        this.dessinerCalques();
        this.dessinerReglages();
        if (onglet) this.montrerOnglet(onglet);
        const el = id && this.doc?.querySelector(`[data-czc-id="${id}"]`);
        if (el) {
            const r = el.getBoundingClientRect();
            const vue = this.doc.defaultView;
            if (r.bottom < 0 || r.top > vue.innerHeight) vue.scrollTo({ top: r.top + vue.scrollY - vue.innerHeight / 3, behavior: 'smooth' });
        }
    }

    // ── Calques ────────────────────────────────────────────────────────────

    dessinerCalques() {
        const remplir = (ul, liste, niveau) => {
            for (const n of liste) {
                const li = document.createElement('li');
                li.className = 'cze-calque' + (n.id === this.choisi ? ' est-choisi' : '');
                li.setAttribute('role', 'treeitem');
                li.setAttribute('aria-level', niveau);
                li.setAttribute('aria-selected', String(n.id === this.choisi));
                const ligne = document.createElement('div');
                ligne.className = 'cze-calque__ligne';
                ligne.draggable = true;
                ligne.tabIndex = 0;
                if (n.enfants) {
                    li.setAttribute('aria-expanded', String(!this.replies.has(n.id)));
                    const plier = Object.assign(document.createElement('button'), { type: 'button', className: 'cze-calque__plier', textContent: this.replies.has(n.id) ? '▸' : '▾', title: 'Replier ou déplier' });
                    plier.addEventListener('click', (e) => { e.stopPropagation(); this.replies.has(n.id) ? this.replies.delete(n.id) : this.replies.add(n.id); this.dessinerCalques(); });
                    ligne.append(plier);
                } else {
                    ligne.append(Object.assign(document.createElement('span'), { className: 'cze-calque__plier' }));
                }
                const nom = Object.assign(document.createElement('span'), { className: 'cze-calque__nom', textContent: this.nomsValue[n.code] ?? n.code });
                const resume = Object.assign(document.createElement('small'), { textContent: texteCourt(n.reglages.titre ?? n.reglages.texte ?? n.reglages.html ?? '') });
                ligne.append(nom, resume);
                ligne.addEventListener('click', () => this.choisir(n.id));
                ligne.addEventListener('keydown', (e) => { if (e.key === 'Enter') this.choisir(n.id, 'reglages'); });
                ligne.addEventListener('dragstart', (e) => { e.stopPropagation(); this.glisse = { id: n.id }; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', n.id); });
                ligne.addEventListener('dragend', () => this.finGlisse());
                ligne.addEventListener('dragover', (e) => this.survolCalque(e, n, ligne));
                ligne.addEventListener('dragleave', () => ligne.removeAttribute('data-depot'));
                ligne.addEventListener('drop', (e) => this.deposerCalque(e, n, ligne));
                li.append(ligne);
                if (n.enfants && !this.replies.has(n.id)) {
                    const sous = document.createElement('ul');
                    sous.setAttribute('role', 'group');
                    remplir(sous, n.enfants, niveau + 1);
                    li.append(sous);
                }
                ul.append(li);
            }
        };
        this.calquesTarget.replaceChildren();
        remplir(this.calquesTarget, this.arbre, 1);
        if (!this.arbre.length) this.calquesTarget.append(Object.assign(document.createElement('li'), { className: 'cze-aide', textContent: 'La page est vide.' }));
    }

    // Sur une ligne : moitié haute = avant, moitié basse = après ; sur un conteneur, le milieu = dedans.
    positionCalque(e, n, ligne) {
        const r = ligne.getBoundingClientRect();
        const y = (e.clientY - r.top) / r.height;
        if (n.enfants && y > 0.25 && y < 0.75) return 'dedans';
        return y < 0.5 ? 'avant' : 'apres';
    }

    survolCalque(e, n, ligne) {
        if (!this.glisse || (this.glisse.id && this.contient(this.trouver(this.glisse.id).n, n.id))) return;
        e.preventDefault();
        ligne.dataset.depot = this.positionCalque(e, n, ligne);
    }

    deposerCalque(e, n, ligne) {
        e.preventDefault();
        e.stopPropagation();
        ligne.removeAttribute('data-depot');
        if (!this.glisse) return;
        const position = this.positionCalque(e, n, ligne);
        const t = this.trouver(n.id);
        this.deposer(position === 'dedans'
            ? { zone: n.id, index: n.enfants.length }
            : { zone: t.parent ? t.parent.id : 'racine', index: t.i + (position === 'apres' ? 1 : 0) });
    }

    deposer({ zone, index }) {
        const glisse = this.glisse;
        this.finGlisse();
        if (glisse?.id) this.deplacer(glisse.id, zone, index);
        else if (glisse?.code) this.inserer(glisse.code, zone, index);
    }

    // ── Réglages du bloc choisi ────────────────────────────────────────────

    dessinerReglages() {
        const t = this.choisi && this.trouver(this.choisi);
        this.pagePanneauTarget.hidden = !!t;
        this.reglagesTarget.replaceChildren();
        if (!t) return;
        const n = t.n;
        const retour = Object.assign(document.createElement('button'), { type: 'button', className: 'cze-lien-page', textContent: '← Réglages de la page' });
        retour.addEventListener('click', () => this.choisir(null));
        const titre = Object.assign(document.createElement('h2'), { className: 'cze-panneau__titre', textContent: this.nomsValue[n.code] ?? n.code });
        const actions = document.createElement('div');
        actions.className = 'cze-actions';
        for (const [action, libelle] of [['monter', '↑ Monter'], ['descendre', '↓ Descendre'], ['dupliquer', '⧉ Dupliquer'], ['supprimer', '✕ Supprimer']]) {
            if (action === 'dupliquer' && n.code === 'contenu') continue;
            const b = Object.assign(document.createElement('button'), { type: 'button', textContent: libelle });
            b.addEventListener('click', () => this.outil(action, n.id));
            actions.append(b);
        }
        this.reglagesTarget.append(retour, titre, actions);
        if (n.code === 'contenu') {
            this.reglagesTarget.append(Object.assign(document.createElement('p'), { className: 'cze-aide', textContent: 'Le contenu que le site calcule pour cette page (ateliers, créneaux, panier…). Il se met à jour tout seul. Ajoutez des blocs au-dessus ou en dessous, ou déplacez-le.' }));
            return;
        }
        for (const [cle, champ] of Object.entries(this.schemaValue[n.code] ?? {})) this.reglagesTarget.append(this.champ(n, cle, champ));
    }

    champ(n, cle, champ) {
        const id = `reglage-${n.id}-${cle}`;
        const valeur = n.reglages[cle] ?? champ.defaut;
        const bloc = document.createElement('div');
        bloc.className = champ.type === 'case' ? 'cst-case' : 'cst-champ';
        const etiquette = Object.assign(document.createElement('label'), { htmlFor: id, textContent: champ.libelle });
        let saisie;
        if (champ.type === 'choix' || champ.type === 'image') {
            saisie = document.createElement('select');
            const options = champ.type === 'image'
                ? [['', 'Aucune'], ...this.imagesValue.map((i) => [i.chemin, i.chemin.replace('images/cz/', '')])]
                : Object.entries(champ.options);
            for (const [v, libelle] of options) saisie.append(new Option(libelle, v, false, String(valeur ?? '') === v));
        } else if (['long', 'html', 'lignes'].includes(champ.type)) {
            saisie = document.createElement('textarea');
            saisie.rows = champ.type === 'long' ? 4 : 6;
            saisie.value = valeur ?? '';
        } else {
            saisie = document.createElement('input');
            saisie.type = { nombre: 'number', case: 'checkbox' }[champ.type] ?? 'text';
            if (champ.type === 'case') saisie.checked = !!valeur;
            else saisie.value = valeur ?? '';
            if (champ.type === 'nombre') Object.assign(saisie, { min: 0, max: 24 });
        }
        saisie.id = id;
        if (champ.type !== 'case') saisie.className = 'b-champ__saisie';
        const lire = () => (champ.type === 'case' ? saisie.checked : saisie.value);
        saisie.addEventListener('input', () => this.regler(n.id, cle, lire()));
        saisie.addEventListener('change', () => this.regler(n.id, cle, lire()));
        if (champ.type === 'case') bloc.append(saisie, etiquette);
        else bloc.append(etiquette, saisie);
        if (champ.type === 'lignes') bloc.append(Object.assign(document.createElement('small'), { className: 'cze-aide', textContent: 'Une ligne par élément ; les parties séparées par « | ».' }));
        if (champ.type === 'image') {
            const apercu = Object.assign(document.createElement('img'), { className: 'cst-champ__vignette', alt: '' });
            const maj = () => { const i = this.imagesValue.find((x) => x.chemin === saisie.value); apercu.hidden = !i; if (i) apercu.src = i.url; };
            saisie.addEventListener('change', maj);
            maj();
            bloc.append(apercu);
        }
        return bloc;
    }

    // Une suite de frappes dans le même champ ne fait qu'une étape d'annulation.
    regler(id, cle, valeur) {
        const t = this.trouver(id);
        if (!t || t.n.reglages[cle] === valeur) return;
        if (this.saisie !== id + cle) {
            this.passe.push(JSON.stringify(this.arbre));
            this.futur = [];
            this.saisie = id + cle;
        }
        this.trouver(id).n.reglages[cle] = valeur;
        this.apres();
    }

    // ── Le cadre ───────────────────────────────────────────────────────────

    brancherCadre() {
        const doc = this.cadreTarget.contentDocument;
        if (!doc?.querySelector('[data-czc-zone="racine"]') || doc === this.doc) return;
        this.doc = doc;
        this.original = doc.querySelector('[data-czc-contenu]');
        doc.head.append(Object.assign(doc.createElement('style'), { textContent: STYLE }));

        this.barre = doc.createElement('div');
        this.barre.className = 'czc-outil czc-barre';
        this.barre.innerHTML = '<button type="button" class="czc-poignee" draggable="true" title="Glisser pour déplacer">⠿</button><span class="czc-nom"></span>'
            + '<button type="button" data-outil="parent" title="Choisir le bloc parent">↰</button><button type="button" data-outil="monter" title="Monter">↑</button>'
            + '<button type="button" data-outil="descendre" title="Descendre">↓</button><button type="button" data-outil="dupliquer" title="Dupliquer">⧉</button>'
            + '<button type="button" data-outil="supprimer" title="Supprimer">✕</button>';
        this.plusHaut = this.bouton(doc, 'Ajouter un bloc au-dessus');
        this.plusBas = this.bouton(doc, 'Ajouter un bloc en dessous');
        this.ligne = Object.assign(doc.createElement('div'), { className: 'czc-outil czc-ligne' });
        doc.body.append(this.barre, this.plusHaut, this.plusBas, this.ligne);

        this.barre.addEventListener('click', (e) => { const b = e.target.closest('[data-outil]'); if (b) this.outil(b.dataset.outil); });
        const poignee = this.barre.querySelector('.czc-poignee');
        poignee.addEventListener('dragstart', (e) => {
            this.glisse = { id: this.choisi };
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', this.choisi);
            const el = doc.querySelector(`[data-czc-id="${this.choisi}"]`);
            if (el) e.dataTransfer.setDragImage(el, 20, 20);
        });
        poignee.addEventListener('dragend', () => this.finGlisse());
        for (const [bouton, decalage] of [[this.plusHaut, 0], [this.plusBas, 1]]) {
            bouton.addEventListener('click', () => {
                const t = this.survol && this.trouver(this.survol.dataset.czcId);
                if (!t) return;
                this.ouvrirInsertion(t.parent ? t.parent.id : 'racine', t.i + decalage, `${decalage ? 'après' : 'avant'} « ${this.nomsValue[t.n.code] ?? t.n.code} »`);
            });
        }

        doc.addEventListener('mouseover', (e) => {
            if (e.target.closest?.('.czc-outil')) return;
            this.survoler(e.target.closest?.('.czc-noeud') ?? null);
        });
        // Dans le cadre, un clic choisit un bloc : les liens, boutons et formulaires de la page ne réagissent pas.
        doc.addEventListener('click', (e) => {
            if (e.target.closest?.('.czc-outil')) return;
            e.preventDefault();
            e.stopPropagation();
            const vide = e.target.closest?.('.czc-vide');
            if (vide) {
                const zone = vide.closest('[data-czc-zone]').dataset.czcZone;
                return this.ouvrirInsertion(zone, 0, `dans « ${this.nomsValue[this.trouver(zone)?.n.code] ?? 'le groupe'} »`);
            }
            const el = e.target.closest?.('.czc-noeud');
            this.choisir(el ? el.dataset.czcId : null, el ? 'reglages' : null);
        }, true);
        doc.addEventListener('submit', (e) => e.preventDefault(), true);
        doc.addEventListener('keydown', (e) => this.clavier(e));
        doc.addEventListener('dragover', (e) => {
            if (!this.glisse) return;
            const cible = this.cibleDepot(e);
            if (!cible) return this.cacherLigne();
            e.preventDefault();
            this.montrerLigne(cible);
        });
        doc.addEventListener('drop', (e) => {
            if (!this.glisse) return;
            e.preventDefault();
            const cible = this.cibleDepot(e);
            if (cible) this.deposer(cible);
            else this.finGlisse();
        });
        doc.defaultView.addEventListener('resize', () => this.placerOutils());
        doc.defaultView.addEventListener('scroll', () => this.placerOutils(), { passive: true });
        this.marquerChoix();
        if (this.modifie) this.rendre();
    }

    bouton(doc, titre) {
        return Object.assign(doc.createElement('button'), { type: 'button', className: 'czc-outil czc-plus', textContent: '+', title: titre });
    }

    rendre() {
        clearTimeout(this.minuterie);
        this.minuterie = setTimeout(async () => {
            const numero = ++this.numero;
            const corps = new FormData();
            corps.set('blocs', JSON.stringify(this.arbre));
            corps.set('_token', this.jetonTarget.value);
            try {
                const reponse = await fetch(this.urlFragmentValue, { method: 'POST', body: corps });
                if (numero !== this.numero) return;
                if (!reponse.ok) throw new Error(String(reponse.status));
                this.poser(await reponse.text());
            } catch {
                if (numero === this.numero) this.dire('Aperçu pas à jour (session expirée ?) : enregistrez, puis rechargez la page.');
            }
        }, 150);
    }

    poser(html) {
        const zone = this.doc?.querySelector('[data-czc-zone="racine"]');
        if (!zone) return;
        const y = this.doc.defaultView.scrollY;
        this.original?.remove();
        zone.innerHTML = html;
        const place = zone.querySelector('[data-czc-contenu]');
        if (place && this.original) place.replaceWith(this.original);
        this.survol = null;
        this.marquerChoix();
        this.doc.defaultView.scrollTo(0, y);
    }

    survoler(el) {
        if (this.survol === el) return;
        this.survol?.classList.remove('est-survole');
        this.survol = el;
        el?.classList.add('est-survole');
        this.placerOutils();
    }

    marquerChoix() {
        if (!this.doc) return;
        this.doc.querySelectorAll('.czc-noeud.est-choisi').forEach((el) => el.classList.remove('est-choisi'));
        const el = this.choisi && this.doc.querySelector(`[data-czc-id="${this.choisi}"]`);
        el?.classList.add('est-choisi');
        if (el) {
            this.barre.querySelector('.czc-nom').textContent = el.dataset.czcNom;
            this.barre.querySelector('[data-outil="dupliquer"]').hidden = el.dataset.czcCode === 'contenu';
        }
        this.placerOutils();
    }

    // La barre d'outils se pose au-dessus du bloc choisi ; les « + » au milieu des bords haut et bas du bloc survolé.
    placerOutils() {
        if (!this.doc || !this.barre) return;
        const vue = this.doc.defaultView;
        const choisi = this.choisi && this.doc.querySelector(`[data-czc-id="${this.choisi}"]`);
        this.barre.style.display = choisi ? 'flex' : 'none';
        if (choisi) {
            const r = choisi.getBoundingClientRect();
            this.barre.style.top = `${Math.max(r.top - 40, 8) + vue.scrollY}px`;
            this.barre.style.left = `${Math.max(r.left + 8, 8) + vue.scrollX}px`;
        }
        for (const [bouton, bord] of [[this.plusHaut, 'top'], [this.plusBas, 'bottom']]) {
            bouton.style.display = this.survol ? 'block' : 'none';
            if (!this.survol) continue;
            const r = this.survol.getBoundingClientRect();
            bouton.style.top = `${r[bord] + vue.scrollY + (bord === 'top' ? 14 : -14)}px`;
            bouton.style.left = `${r.left + r.width / 2 + vue.scrollX}px`;
        }
    }

    // La place de dépôt sous le pointeur : avant ou après le bloc survolé (à gauche ou à droite dans des colonnes),
    // ou dans un conteneur vide. Jamais dans le bloc qu'on déplace.
    cibleDepot(e) {
        const el = e.target.nodeType === 1 ? e.target : e.target.parentElement;
        const deplace = this.glisse.id && this.trouver(this.glisse.id);
        const vide = el?.closest('.czc-vide');
        if (vide) {
            const zone = vide.closest('[data-czc-zone]').dataset.czcZone;
            if (deplace && this.contient(deplace.n, zone)) return null;
            return { zone, index: 0, rect: vide.getBoundingClientRect(), apres: false, cote: false };
        }
        let noeud = el?.closest('.czc-noeud');
        while (noeud && deplace && noeud.dataset.czcId !== deplace.n.id && this.contient(deplace.n, noeud.dataset.czcId)) noeud = noeud.parentElement.closest('.czc-noeud');
        if (!noeud) {
            const racine = this.doc.querySelector('[data-czc-zone="racine"]');
            const dernier = racine.lastElementChild;
            return { zone: 'racine', index: this.arbre.length, rect: (dernier ?? racine).getBoundingClientRect(), apres: !!dernier, cote: false };
        }
        const t = this.trouver(noeud.dataset.czcId);
        if (!t) return null;
        const zone = noeud.parentElement.closest('[data-czc-zone]');
        const cote = zone.classList.contains('cz-colonnes') && getComputedStyle(zone).gridTemplateColumns.split(' ').length > 1;
        const r = noeud.getBoundingClientRect();
        const apres = cote ? e.clientX > r.left + r.width / 2 : e.clientY > r.top + r.height / 2;
        return { zone: zone.dataset.czcZone, index: t.i + (apres ? 1 : 0), rect: r, apres, cote };
    }

    montrerLigne({ rect: r, apres, cote }) {
        const vue = this.doc.defaultView;
        Object.assign(this.ligne.style, cote
            ? { display: 'block', top: `${r.top + vue.scrollY}px`, left: `${(apres ? r.right : r.left) + vue.scrollX - 2}px`, width: '4px', height: `${r.height}px` }
            : { display: 'block', top: `${(apres ? r.bottom : r.top) + vue.scrollY - 2}px`, left: `${r.left + vue.scrollX}px`, width: `${r.width}px`, height: '4px' });
    }

    cacherLigne() {
        if (this.ligne) this.ligne.style.display = 'none';
        this.calquesTarget.querySelectorAll('[data-depot]').forEach((l) => l.removeAttribute('data-depot'));
    }
}
