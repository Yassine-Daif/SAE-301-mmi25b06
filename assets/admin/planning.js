/*
 * Planning des créneaux du back-office (templates/admin/planning.html.twig).
 * - Glisser un créneau le déplace : il s'aimante au quart d'heure, et le serveur vérifie qu'il ne chevauche rien.
 * - Le + d'un jour, ou un clic dans une zone vide, ouvre le formulaire d'ajout à cette heure.
 * - La poubelle supprime un créneau sans réservation.
 * Après chaque changement, seule la grille est rechargée. Les gestionnaires sont posés sur le document,
 * pour continuer à marcher quand la grille est remplacée.
 */
const PAS = 15; // minutes
const SEUIL_GLISSER = 5; // pixels avant qu'un appui devienne un glisser

const planning = () => document.getElementById('planning');

function minutesVersHeure(minutes) {
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;
    return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`;
}

// Minute (depuis l'ouverture) sous le pointeur, dans une colonne.
function minuteSous(colonne, y, dureeBloc = 0) {
    const p = planning();
    const amplitude = Number(getComputedStyle(p).getPropertyValue('--amplitude'));
    const rect = colonne.getBoundingClientRect();
    let minute = Math.round(((y - rect.top) / rect.height) * amplitude / PAS) * PAS;
    return Math.max(0, Math.min(amplitude - dureeBloc, minute));
}

function annoncer(texte, erreur = false) {
    const toast = planning()?.querySelector('.planning__toast');
    if (!toast) return;
    toast.textContent = texte;
    toast.classList.toggle('est-erreur', erreur);
    toast.hidden = false;
    clearTimeout(annoncer.minuteur);
    annoncer.minuteur = setTimeout(() => { toast.hidden = true; }, erreur ? 6000 : 2500);
}

async function envoyer(url, donnees) {
    const reponse = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Jeton': planning().dataset.jeton },
        body: JSON.stringify(donnees),
    });
    const corps = await reponse.json().catch(() => ({}));
    if (!reponse.ok) throw new Error(corps.erreur ?? 'Le changement n\'a pas été enregistré.');
    return corps;
}

async function recharger(url = location.href, ajouterHistorique = false) {
    const reponse = await fetch(url);
    const page = new DOMParser().parseFromString(await reponse.text(), 'text/html');
    const nouveau = page.getElementById('planning');
    if (!nouveau) { location.href = url; return; }
    if (ajouterHistorique) history.pushState({}, '', url);
    planning().replaceWith(nouveau);
}

const urlAvecId = (modele, id) => modele.replace('/0/', `/${id}/`);

// --- Ajouter -------------------------------------------------------------------------------------------
function ouvrirAjout(jour, heure) {
    const dialogue = document.getElementById('planning-ajout');
    const form = dialogue.querySelector('form');
    form.dataset.jour = jour;
    if (heure) form.heure.value = heure;
    const date = new Date(`${jour}T12:00`);
    dialogue.querySelector('[data-libelle]').textContent = date.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
    dialogue.querySelector('[data-erreur]').hidden = true;
    dialogue.showModal();
}

document.addEventListener('submit', async (e) => {
    const form = e.target.closest('.planning__form');
    if (!form) return;
    e.preventDefault();
    const erreur = form.querySelector('[data-erreur]');
    try {
        const r = await envoyer(planning().dataset.urlAjouter, {
            activite: form.activite.value,
            debut: `${form.dataset.jour} ${form.heure.value}`,
            capacite: form.capacite.value,
        });
        form.closest('dialog').close();
        await recharger();
        annoncer(r.message);
    } catch (err) {
        erreur.textContent = err.message;
        erreur.hidden = false;
    }
});

// --- Clics : +, poubelle, fermer, semaine, zone vide ------------------------------------------------------
document.addEventListener('click', async (e) => {
    const p = planning();
    if (!p || !p.contains(e.target) || performance.now() < ignorerClicJusqua) return;

    const plus = e.target.closest('[data-ajouter-jour]');
    if (plus) { ouvrirAjout(plus.dataset.ajouterJour); return; }

    if (e.target.closest('[data-fermer]')) { e.target.closest('dialog').close(); return; }

    const poubelle = e.target.closest('[data-supprimer]');
    if (poubelle) {
        e.stopPropagation();
        const titre = poubelle.closest('.planning__bloc').querySelector('strong').textContent;
        if (!confirm(`Supprimer le créneau « ${titre} » ?`)) return;
        try {
            const r = await envoyer(urlAvecId(p.dataset.urlSupprimer, poubelle.dataset.supprimer), {});
            await recharger();
            annoncer(r.message);
        } catch (err) { annoncer(err.message, true); }
        return;
    }

    const semaine = e.target.closest('[data-semaine]');
    if (semaine) {
        if (e.ctrlKey || e.metaKey || e.shiftKey) return;
        e.preventDefault();
        recharger(semaine.href, true);
        return;
    }

    const colonne = e.target.closest('.planning__colonne');
    if (colonne && !e.target.closest('.planning__bloc') && !colonne.closest('.planning__jour--ferme')) {
        const ouverture = Number(p.dataset.ouverture);
        ouvrirAjout(colonne.closest('[data-jour]').dataset.jour, minutesVersHeure(ouverture + minuteSous(colonne, e.clientY)));
    }
});

document.addEventListener('keydown', (e) => {
    const bloc = e.target.closest?.('.planning__bloc');
    if (bloc && e.key === 'Enter') location.href = bloc.dataset.fiche;
});

addEventListener('popstate', () => recharger());

// --- Glisser-déposer --------------------------------------------------------------------------------------
let glisse = null;
// Après un glisser, le navigateur envoie un clic là où le pointeur est relâché : on l'ignore.
let ignorerClicJusqua = 0;

document.addEventListener('pointerdown', (e) => {
    const bloc = e.target.closest('.planning__bloc');
    if (!bloc || e.button !== 0 || e.target.closest('button')) return;
    glisse = { bloc, x: e.clientX, y: e.clientY, actif: false, decalage: e.clientY - bloc.getBoundingClientRect().top };
});

document.addEventListener('pointermove', (e) => {
    if (!glisse) return;
    const { bloc } = glisse;
    if (!glisse.actif) {
        if (Math.hypot(e.clientX - glisse.x, e.clientY - glisse.y) < SEUIL_GLISSER) return;
        if (!bloc.classList.contains('est-mobile')) {
            annoncer(bloc.querySelector('.planning__reserve')
                ? 'Ce créneau a des réservations : il ne se déplace pas. Ouvrez sa fiche pour l\'annuler.'
                : 'Ce créneau ne se déplace pas ici : ouvrez sa fiche.', true);
            glisse = null;
            return;
        }
        glisse.actif = true;
        glisse.fantome = bloc.cloneNode(true);
        glisse.fantome.classList.add('est-fantome');
        bloc.classList.add('est-deplace');
        document.body.classList.add('planning-glisse');
    }
    const sous = document.elementsFromPoint(e.clientX, e.clientY).find((el) => el.classList?.contains('planning__colonne'));
    const jour = sous?.closest('.planning__jour');
    if (!sous || jour.classList.contains('planning__jour--ferme')) {
        glisse.fantome.remove();
        glisse.cible = null;
        return;
    }
    const duree = Number(bloc.dataset.duree);
    const minute = minuteSous(sous, e.clientY - glisse.decalage, duree);
    glisse.fantome.style.setProperty('--haut', minute);
    glisse.fantome.querySelector('.planning__heure').textContent = `${minutesVersHeure(Number(planning().dataset.ouverture) + minute).replace(':', ' h ')}`;
    if (glisse.fantome.parentElement !== sous) sous.append(glisse.fantome);
    glisse.cible = { jour: jour.dataset.jour, minute };
});

document.addEventListener('pointerup', async () => {
    if (!glisse) return;
    const { bloc, actif, cible, fantome } = glisse;
    glisse = null;
    document.body.classList.remove('planning-glisse');
    if (!actif) { location.href = bloc.dataset.fiche; return; }
    ignorerClicJusqua = performance.now() + 300;
    if (!cible) { fantome?.remove(); bloc.classList.remove('est-deplace'); return; }
    const debut = `${cible.jour} ${minutesVersHeure(Number(planning().dataset.ouverture) + cible.minute)}`;
    try {
        const r = await envoyer(urlAvecId(planning().dataset.urlDeplacer, bloc.dataset.id), { debut });
        await recharger();
        annoncer(r.message);
    } catch (err) {
        fantome.remove();
        bloc.classList.remove('est-deplace');
        annoncer(err.message, true);
    }
});
