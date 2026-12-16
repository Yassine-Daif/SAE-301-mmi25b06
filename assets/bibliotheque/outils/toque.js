/*
 * La toque vivante (logo de la DA, repris du labo vol. 3 de Lilian) : le SVG est inséré dans la page
 * pour animer ses yeux, sa bouche et ses joues. Utilisée par le héros enfants et la page Bravo.
 */
export const RM = matchMedia('(prefers-reduced-motion: reduce)');
export const RESSORT = 'cubic-bezier(.34, 1.56, .64, 1)';

// Yeux, bouche et langue de chaque humeur, dans le repère du logo (tracés de Lilian).
const HUMEURS = {
  ravi: { eyes: ['M154.375 125L172.375 135L154.375 145M238.375 125L220.375 135L238.375 145', 'none'], mouth: ['M176.375 157C176.375 185 216.375 185 216.375 157H176.375Z', '#432617'], tongue: ['M185.375 172C189.375 168 203.375 168 207.375 172C203.375 178 189.375 178 185.375 172Z', 1], cheek: 1 },
  curieux: { eyes: ['M156 135a7.5 9 0 1 0 15 0a7.5 9 0 1 0 -15 0ZM221 135a7.5 9 0 1 0 15 0a7.5 9 0 1 0 -15 0Z', '#432617'], mouth: ['M187 167a9.5 10 0 1 0 19 0a9.5 10 0 1 0 -19 0Z', '#432617'], tongue: ['M190 172C193 170 200 170 203 172C200 176 193 176 190 172Z', 0], cheek: .8 },
  gourmand: { eyes: ['M152 140Q163 122 174 140M218 140Q229 122 240 140', 'none'], mouth: ['M172 155C172 194 220 194 220 155H172Z', '#432617'], tongue: ['M199 176C202 192 221 192 219 174C215 167 202 167 199 176Z', 1], cheek: 1.2 },
  dodo: { eyes: ['M152 133Q163 145 174 133M218 133Q229 145 240 133', 'none'], mouth: ['M186 167Q196 174 206 167', 'none'], tongue: ['M190 172C193 170 200 170 203 172C200 176 193 176 190 172Z', 0], cheek: 1.15 }
};

export async function inlinerToque(el, url) {
    try {
        const svg = await (await fetch(url)).text();
        el.innerHTML = svg.replace(/^[\s\S]*?<svg/, '<svg').replace(/ width="\d+" height="\d+"/, ' role="presentation"');
    } catch {
        // L'image de départ reste en place.
    }
}

export async function humeur(el, nom) {
    const h = HUMEURS[nom];
    if (!h) return;
    // Retenu pour être appliqué dès que le SVG est inséré : le fetch peut finir après la première saisie.
    el.dataset.humeurVoulue = nom;
    const yeux = el.querySelector('.eyes');
    if (!yeux || el.dataset.humeur === nom) return;
    const bouche = el.querySelector('.mouth');
    const langue = el.querySelector('.tongue');
    el.dataset.humeur = nom;
    const appliquer = () => {
        yeux.setAttribute('d', h.eyes[0]); yeux.setAttribute('fill', h.eyes[1]);
        bouche.setAttribute('d', h.mouth[0]); bouche.setAttribute('fill', h.mouth[1]);
        langue.setAttribute('d', h.tongue[0]); langue.style.opacity = h.tongue[1];
        el.querySelectorAll('.cheek').forEach((c) => { c.style.scale = h.cheek; });
    };
    if (RM.matches) {
        appliquer();
        return;
    }
    const fermer = [yeux, bouche, langue].map((p) => p.animate([{ transform: 'none' }, { transform: 'scale(1,.08)' }], { duration: 110, easing: 'ease-in', fill: 'forwards' }));
    await fermer[0].finished;
    appliquer();
    fermer.forEach((a) => a.cancel());
    [yeux, bouche, langue].forEach((p, i) => p.animate([{ transform: 'scale(1,.08)' }, { transform: 'none' }], { duration: 520, delay: i * 40, easing: RESSORT }));
}

export function sauter(el) {
    if (RM.matches) return;
    el.classList.remove('est-saut');
    void el.offsetWidth;
    el.classList.add('est-saut');
}

/* Clignement de temps en temps, seulement quand la toque a les yeux ouverts (humeur « curieux »). */
export function cligner(el, actif) {
    const suivant = () => setTimeout(async () => {
        if (!actif()) return;
        const yeux = el.querySelector('.eyes');
        if (yeux && el.dataset.humeur === 'curieux' && !RM.matches) await yeux.animate([{ transform: 'none' }, { transform: 'scale(1,.1)', offset: .5 }, { transform: 'none' }], { duration: 220 }).finished;
        suivant();
    }, 2200 + Math.random() * 3000);
    suivant();
}
