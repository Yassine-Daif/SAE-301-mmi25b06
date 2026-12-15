import { Controller } from '@hotwired/stimulus';

/*
    Assistant Chou'zy (templates/partials/_assistant.html.twig) : ouvre et ferme la fenêtre,
    envoie les questions à /assistant et affiche les réponses. Les textes reçus sont posés avec
    textContent, jamais comme du HTML. La conversation reste dans l'onglet (sessionStorage) le temps de la visite.
*/
const MAX_MEMOIRE = 20;

export default class extends Controller {
    static targets = ['fenetre', 'bouton', 'fil', 'champ', 'saisie', 'info', 'modeleChouzy', 'modeleVisiteur'];
    static values = { url: String, univers: String };

    connect() {
        this.cle = `cz-assistant-${this.universValue}`;
        this.historique = this.lire();
        for (const m of this.historique) this.afficher(m.role, m.texte, m.lien);
        this.voix = 'speechSynthesis' in window;
        this.montrerEcouter(this.element);
        this.echap = (e) => { if (e.key === 'Escape' && !this.fenetreTarget.hidden) this.fermer(); };
        document.addEventListener('keydown', this.echap);
    }

    disconnect() {
        document.removeEventListener('keydown', this.echap);
        if (this.voix) speechSynthesis.cancel();
    }

    basculer() {
        this.fenetreTarget.hidden ? this.ouvrir() : this.fermer();
    }

    ouvrir() {
        this.fenetreTarget.hidden = false;
        this.element.classList.add('assistant--ouvert');
        this.boutonTarget.setAttribute('aria-expanded', 'true');
        if (this.hasInfoTarget) this.infoTarget.hidden = true;
        this.defiler();
        this.champTarget.focus();
    }

    fermer() {
        this.fenetreTarget.hidden = true;
        this.element.classList.remove('assistant--ouvert');
        this.boutonTarget.setAttribute('aria-expanded', 'false');
        if (this.voix) speechSynthesis.cancel();
        this.boutonTarget.focus();
    }

    suggerer(e) {
        this.poser(e.currentTarget.dataset.question);
    }

    envoyer(e) {
        e.preventDefault();
        const question = this.champTarget.value.trim();
        if (!question) return;
        this.champTarget.value = '';
        this.poser(question);
    }

    effacer() {
        this.historique = [];
        sessionStorage.removeItem(this.cle);
        this.filTarget.querySelectorAll('.assistant__message:not([data-accueil])').forEach((m) => m.remove());
        if (this.voix) speechSynthesis.cancel();
        this.champTarget.focus();
    }

    ecouter(e) {
        const texte = e.currentTarget.closest('.assistant__message').querySelector('.assistant__texte').textContent;
        speechSynthesis.cancel();
        const phrase = new SpeechSynthesisUtterance(texte);
        phrase.lang = 'fr-FR';
        phrase.rate = 0.95;
        speechSynthesis.speak(phrase);
    }

    async poser(question) {
        if (this.occupe) return;
        this.occupe = true;
        this.saisieTarget.setAttribute('aria-busy', 'true');
        const anterieur = this.historique.slice(-6).map(({ role, texte }) => ({ role, texte }));
        this.afficher('visiteur', question);
        const attente = this.attente();

        let reponse = this.universValue === 'enfants'
            ? "Oups, Chou'zy n'a pas entendu. Tu peux réessayer ?"
            : 'La réponse n\'est pas arrivée. Vérifiez votre connexion et réessayez.';
        let lien = null;
        let retenir = false;
        try {
            const r = await fetch(this.urlValue, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ question, univers: this.universValue, historique: anterieur }),
            });
            const donnees = await r.json().catch(() => null);
            if (donnees && typeof donnees.reponse === 'string') {
                reponse = donnees.reponse;
                lien = donnees.lien ?? null;
                retenir = r.ok;
            } else if (r.status === 422) {
                reponse = this.universValue === 'enfants' ? 'Ta question est trop longue, essaie plus court !' : 'Votre question est trop longue (300 caractères au plus).';
            }
        } catch {
            // Hors ligne : le message par défaut reste.
        }

        attente.remove();
        this.afficher('chouzy', reponse, lien);
        if (retenir) {
            this.historique.push({ role: 'visiteur', texte: question }, { role: 'chouzy', texte: reponse, lien });
            this.ecrire();
        }
        this.occupe = false;
        this.saisieTarget.removeAttribute('aria-busy');
    }

    afficher(role, texte, lien = null) {
        const modele = role === 'chouzy' ? this.modeleChouzyTarget : this.modeleVisiteurTarget;
        const message = modele.content.firstElementChild.cloneNode(true);
        message.querySelector('.assistant__texte').textContent = texte;
        // Un lien ne sort jamais du site : le serveur ne renvoie que des adresses de sa liste.
        if (lien && typeof lien.url === 'string' && lien.url.startsWith('/') && !lien.url.startsWith('//')) {
            const a = document.createElement('a');
            a.className = 'assistant__lien';
            a.href = lien.url;
            a.textContent = lien.texte;
            message.querySelector('.assistant__texte').after(a);
        }
        this.montrerEcouter(message);
        this.filTarget.append(message);
        this.defiler();
        return message;
    }

    attente() {
        const message = this.modeleChouzyTarget.content.firstElementChild.cloneNode(true);
        message.classList.add('assistant__message--attente');
        message.querySelector('.assistant__ecouter')?.remove();
        const texte = message.querySelector('.assistant__texte');
        texte.innerHTML = '<span></span><span></span><span></span>';
        texte.setAttribute('aria-label', this.universValue === 'enfants' ? "Chou'zy réfléchit" : 'Réponse en cours');
        this.filTarget.append(message);
        this.defiler();
        return message;
    }

    montrerEcouter(racine) {
        if (!this.voix) return;
        racine.querySelectorAll('.assistant__ecouter').forEach((b) => { b.hidden = false; });
    }

    defiler() {
        this.filTarget.scrollTop = this.filTarget.scrollHeight;
    }

    lire() {
        try {
            const liste = JSON.parse(sessionStorage.getItem(this.cle) ?? '[]');
            return Array.isArray(liste) ? liste.filter((m) => m && typeof m.texte === 'string' && ['visiteur', 'chouzy'].includes(m.role)) : [];
        } catch {
            return [];
        }
    }

    ecrire() {
        this.historique = this.historique.slice(-MAX_MEMOIRE);
        try {
            sessionStorage.setItem(this.cle, JSON.stringify(this.historique));
        } catch {
            // Stockage plein ou interdit : la conversation reste seulement à l'écran.
        }
    }
}
