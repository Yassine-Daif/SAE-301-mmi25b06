import { RM } from './bibliotheque/outils/toque.js';
import { RemplissageToque } from './bibliotheque/outils/remplissage-toque.js';

/*
 * Rideau entre deux pages (templates/partials/_rideau.html.twig, styles dans blocs/rideau.css).
 *
 * Chargé à part par le partial, sans Stimulus : il ne dépend que de deux petits fichiers. Il démarre donc
 * avant le reste du JavaScript du site, et un clic rapide sur une porte passe quand même par le rideau.
 *
 * Départ : un clic sur un lien vers une autre page du site ferme le rideau, puis la page change. Le pourcentage
 * atteint est gardé dans sessionStorage avec l'heure du départ. Pas de rideau pour une ancre de la même page,
 * un fichier, un nouvel onglet, l'administration, la barre de débogage, ni un lien marqué data-rideau="non".
 * Les formulaires ne passent pas par le rideau : retarder un envoi (réservation, paiement) serait risqué.
 * Arrivée : le script du <head> a déjà affiché le rideau fermé (classe rideau-arrivee sur <html>). La toque
 * reprend à ce pourcentage, monte à 100 % quand la page a fini de charger, puis le rideau s'ouvre.
 * Si l'on réduit les animations, les liens partent tout de suite et le rideau ne s'affiche jamais.
 */
const CLE = 'cz-rideau';
// Durées réglées sur le site en ligne (mesure du 15/12) : une page complète charge en 0,1 à 0,4 s.
// La fermeture (450 ms) couvre ce chargement grâce au préchargement ; tout le rideau dure environ 1,3 s.
const ATTENTE_ECLABOUSSURE = 120; // laisse voir l'éclaboussure du bouton nappage avant de fermer
const FERMETURE = 450;
const PLEIN = 180; // la toque reste pleine un instant avant l'ouverture
const OUVERTURE = 650;
const ATTENTE_MAX = 2500;
const SECOURS_CSS = 4000; // blocs/rideau.css efface le rideau 4 s après son premier affichage si ce script ne tourne pas
const FICHIER = /\.(pdf|zip|jpe?g|png|webp|gif|svg|ics|csv|txt|mp4)$/i;

// L'adresse vers laquelle le lien part avec le rideau, ou null s'il part sans.
function destination(lien) {
    if (lien.hasAttribute('download') || lien.closest('[data-rideau="non"], .sf-toolbar')) return null;
    if (lien.target && lien.target !== '_self') return null;
    const url = new URL(lien.href, location.href);
    if (url.origin !== location.origin || FICHIER.test(url.pathname)) return null;
    if (url.pathname.startsWith('/_') || url.pathname === '/admin' || url.pathname.startsWith('/admin/')) return null;
    if (url.pathname === location.pathname && url.search === location.search) return null; // ancre ou même page
    return url;
}

class Rideau {
    constructor(element) {
        this.element = element;
        this.toque = new RemplissageToque(element.querySelector('.rideau__toque'), element.querySelector('.rideau__pourcent-valeur'));
        this.toque.vitesse = 10; // le rideau est court : la toque doit suivre vite
        this.pret = this.toque.charger(element.dataset.svg).catch(() => null);

        document.addEventListener('click', (e) => this.partir(e));
        // Retour arrière : le navigateur peut ressortir la page de son cache avec le rideau fermé.
        addEventListener('pageshow', (e) => { if (e.persisted) this.reinitialiser(); });

        if (document.documentElement.classList.contains('rideau-arrivee')) this.arriver();
    }

    partir(e) {
        const lien = e.target.closest?.('a[href]');
        if (!lien || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (RM.matches || this.element.classList.contains('est-actif')) return;
        const url = destination(lien);
        if (!url) return;
        e.preventDefault();

        // La page suivante se charge pendant que le rideau se ferme.
        const prechargement = document.createElement('link');
        prechargement.rel = 'prefetch';
        prechargement.href = url.href;
        document.head.append(prechargement);

        this.element.hidden = false;
        this.element.classList.add('est-actif');
        this.toque.p = 0;
        this.toque.but = 0;
        this.pret.then(() => this.toque.demarrer(() => this.element.classList.contains('est-actif')));
        this.minuterie = setTimeout(() => {
            this.element.classList.add('est-ferme');
            this.toque.but = 60;
            this.minuterie = setTimeout(() => {
                // Tant que la page suivante n'arrive pas, la toque continue de monter doucement, sans dépasser 90 %.
                this.attente = setInterval(() => { this.toque.but = Math.min(90, this.toque.but + 2); }, 250);
                const garder = () => { try { sessionStorage.setItem(CLE, JSON.stringify({ p: Math.round(this.toque.p), t: Date.now() })); } catch { /* navigation privée */ } };
                garder();
                addEventListener('pagehide', garder, { once: true });
                location.assign(url.href);
            }, FERMETURE);
        }, ATTENTE_ECLABOUSSURE);
    }

    async arriver() {
        let depart = 0;
        try { depart = Number(JSON.parse(sessionStorage.getItem(CLE))?.p) || 0; sessionStorage.removeItem(CLE); } catch { /* navigation privée */ }
        this.toque.p = this.toque.but = depart;
        await this.pret;
        this.toque.demarrer();
        // On attend la fin du chargement (images, polices), mais jamais plus de quelques secondes.
        if (document.readyState !== 'complete') {
            this.toque.but = Math.max(depart, 85);
            await Promise.race([
                new Promise((r) => addEventListener('load', r, { once: true })),
                new Promise((r) => setTimeout(r, ATTENTE_MAX)),
            ]);
        }
        this.toque.but = 100;
        // Le temps de voir la toque se remplir jusqu'au bout.
        await new Promise((r) => { this.minuterie = setTimeout(r, PLEIN); });
        // Le secours CSS a déjà effacé le rideau : ne pas le rouvrir une seconde fois.
        if (performance.now() - (window.czRideauDebut ?? 0) > SECOURS_CSS - 300) return this.reinitialiser();
        this.element.classList.add('est-ouvert');
        this.minuterie = setTimeout(() => this.reinitialiser(), OUVERTURE);
    }

    reinitialiser() {
        clearTimeout(this.minuterie);
        clearInterval(this.attente);
        this.toque.arreter();
        document.documentElement.classList.remove('rideau-arrivee');
        this.element.classList.remove('est-actif', 'est-ferme', 'est-ouvert');
        this.element.hidden = true;
    }
}

const element = document.querySelector('.rideau');
if (element) new Rideau(element);
