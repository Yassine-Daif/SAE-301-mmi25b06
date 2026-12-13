import { Controller } from '@hotwired/stimulus';

/*
 * Héros de l'accueil enfants, repris du labo vol. 3 de Lilian (chouzy.html, section « haut ») :
 * nappage chocolat qui coule, titre dont les lettres sautent, toque vivante qui se penche vers le pointeur
 * et saute au clic, pâtisseries en orbite qu'on glisse dans la bouche de la toque.
 * Tout s'arrête si l'utilisateur demande moins d'animations ; le contenu reste lisible sans JavaScript.
 */
const RM = matchMedia('(prefers-reduced-motion: reduce)');
const RESSORT = 'cubic-bezier(.34, 1.56, .64, 1)';
const MIETTES = ['#EAA951', '#5B2C19', '#E5C89C', '#FFD84D', '#432617'];
// Yeux, bouche et langue de la toque, dans le repère du logo (tracés de Lilian).
const HUMEURS = {
  ravi: { eyes: ['M154.375 125L172.375 135L154.375 145M238.375 125L220.375 135L238.375 145', 'none'], mouth: ['M176.375 157C176.375 185 216.375 185 216.375 157H176.375Z', '#432617'], tongue: ['M185.375 172C189.375 168 203.375 168 207.375 172C203.375 178 189.375 178 185.375 172Z', 1], cheek: 1 },
  curieux: { eyes: ['M156 135a7.5 9 0 1 0 15 0a7.5 9 0 1 0 -15 0ZM221 135a7.5 9 0 1 0 15 0a7.5 9 0 1 0 -15 0Z', '#432617'], mouth: ['M187 167a9.5 10 0 1 0 19 0a9.5 10 0 1 0 -19 0Z', '#432617'], tongue: ['M190 172C193 170 200 170 203 172C200 176 193 176 190 172Z', 0], cheek: .8 },
  gourmand: { eyes: ['M152 140Q163 122 174 140M218 140Q229 122 240 140', 'none'], mouth: ['M172 155C172 194 220 194 220 155H172Z', '#432617'], tongue: ['M199 176C202 192 221 192 219 174C215 167 202 167 199 176Z', 1], cheek: 1.2 },
  dodo: { eyes: ['M152 133Q163 145 174 133M218 133Q229 145 240 133', 'none'], mouth: ['M186 167Q196 174 206 167', 'none'], tongue: ['M190 172C193 170 200 170 203 172C200 176 193 176 190 172Z', 0], cheek: 1.15 }
};

export default class extends Controller {
    static targets = ['toque', 'bulle', 'orbite', 'titre', 'nappe', 'scene'];
    static values = { patisseries: Array, phrases: Array };

    async connect() {
        this.tx = this.ty = this.cx = this.cy = this.t = 0;
        this.decouperTitre();
        await this.inlinerToque();
        this.creerOrbite();
        this.creerNappe();
        this.surBouge = (e) => {
            const r = this.sceneTarget.getBoundingClientRect();
            this.tx = Math.max(-1, Math.min(1, (e.clientX - r.left - r.width / 2) / r.width));
            this.ty = Math.max(-1, Math.min(1, (e.clientY - r.top - r.height / 2) / r.height));
        };
        this.surSort = () => { this.tx = this.ty = 0; };
        this.element.addEventListener('pointermove', this.surBouge);
        this.element.addEventListener('pointerleave', this.surSort);
        // La boucle ne tourne que quand le héros est à l'écran.
        this.visible = false;
        this.observateur = new IntersectionObserver(([e]) => { this.visible = e.isIntersecting; if (this.visible) this.demarrer(); });
        this.observateur.observe(this.element);
    }

    disconnect() {
        cancelAnimationFrame(this.raf);
        this.observateur?.disconnect();
        this.element.removeEventListener('pointermove', this.surBouge);
        this.element.removeEventListener('pointerleave', this.surSort);
    }

    /* Le SVG du logo est chargé puis inséré dans la page, pour animer ses yeux, sa bouche et ses tentacules. */
    async inlinerToque() {
        try {
            const reponse = await fetch(this.toqueTarget.dataset.svg);
            const svg = (await reponse.text()).replace(/^[\s\S]*?<svg/, '<svg').replace(/ width="\d+" height="\d+"/, ' role="presentation"');
            this.toqueTarget.innerHTML = svg;
        } catch {
            // L'image de départ reste en place.
        }
    }

    decouperTitre() {
        const titre = this.titreTarget;
        const texte = titre.textContent.trim();
        titre.setAttribute('aria-label', texte);
        titre.textContent = '';
        let i = 0;
        texte.split(' ').forEach((mot, n) => {
            if (n) titre.append(' ');
            const groupe = document.createElement('span');
            groupe.className = 'e-heros__mot';
            groupe.setAttribute('aria-hidden', 'true');
            for (const lettre of mot) {
                const s = document.createElement('span');
                s.className = 'e-heros__lettre';
                s.textContent = lettre;
                if (!RM.matches) s.animate([{ transform: 'translateY(40px) scale(.6)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 700, delay: 200 + i * 35, easing: RESSORT, fill: 'backwards' });
                s.addEventListener('pointerenter', () => {
                    if (RM.matches || s.getAnimations().some((a) => a.playState === 'running')) return;
                    s.animate([{ transform: 'none' }, { transform: 'translateY(-16px) rotate(-8deg) scale(1.08,.94)', offset: .35 }, { transform: 'translateY(3px) scale(1.06,.92)', offset: .7 }, { transform: 'none' }], { duration: 650, easing: 'ease-out' });
                });
                groupe.append(s);
                i++;
            }
            titre.append(groupe);
        });
    }

    sauter() {
        const toque = this.toqueTarget;
        toque.classList.remove('est-saut');
        void toque.offsetWidth;
        toque.classList.add('est-saut');
        const r = toque.getBoundingClientRect();
        this.miettes(r.left + r.width / 2, r.top + r.height * .3, 22, ['#FFD84D', '#EAA951', '#FFD84D']);
        this.dire(this.hasard(this.phrasesValue));
    }

    dire(texte) {
        const bulle = this.bulleTarget;
        bulle.textContent = texte;
        if (RM.matches) { bulle.style.opacity = 1; return; }
        bulle.animate([
            { transform: 'translateY(10px) scale(0) rotate(-12deg)', opacity: 1 },
            { transform: 'scale(1) rotate(-5deg)', opacity: 1, offset: .2 },
            { transform: 'translateY(-6px) scale(1) rotate(-5deg)', opacity: 1, offset: .82 },
            { transform: 'translateY(-14px) scale(.9) rotate(-5deg)', opacity: 0 },
        ], { duration: 2200, easing: 'ease-out', fill: 'forwards' });
    }

    async humeur(nom) {
        const h = HUMEURS[nom];
        const [yeux, bouche, langue] = ['.eyes', '.mouth', '.tongue'].map((s) => this.toqueTarget.querySelector(s));
        if (!h || !yeux) return;
        const fermer = [yeux, bouche, langue].map((p) => p.animate([{ transform: 'none' }, { transform: 'scale(1,.08)' }], { duration: 110, easing: 'ease-in', fill: 'forwards' }));
        await fermer[0].finished;
        yeux.setAttribute('d', h.eyes[0]); yeux.setAttribute('fill', h.eyes[1]);
        bouche.setAttribute('d', h.mouth[0]); bouche.setAttribute('fill', h.mouth[1]);
        langue.setAttribute('d', h.tongue[0]); langue.style.opacity = h.tongue[1];
        this.toqueTarget.querySelectorAll('.cheek').forEach((c) => { c.style.scale = h.cheek; });
        fermer.forEach((a) => a.cancel());
        [yeux, bouche, langue].forEach((p, i) => p.animate([{ transform: 'scale(1,.08)' }, { transform: 'none' }], { duration: 520, delay: i * 40, easing: RESSORT }));
    }

    /* Pâtisseries en orbite autour de la toque ; on peut en glisser une dans sa bouche. */
    creerOrbite() {
        const angles = [-78, -38, 4, 44, 86, 128, 206, 244];
        this.patisseries = this.patisseriesValue.map((src, i) => {
            const img = document.createElement('img');
            img.src = src; img.alt = ''; img.draggable = false;
            const largeur = i % 3 ? 64 : 78;
            img.style.width = `${largeur}px`;
            this.orbiteTarget.append(img);
            const p = { img, a: angles[i % angles.length] * Math.PI / 180, x: 0, y: 0, vx: 0, vy: 0, prise: null, mangee: false, ph: Math.random() * 6, w: largeur };
            img.addEventListener('pointerdown', (e) => {
                if (p.mangee) return;
                e.preventDefault(); img.setPointerCapture(e.pointerId);
                p.prise = { dx: e.clientX - p.x, dy: e.clientY - p.y };
            });
            img.addEventListener('pointermove', (e) => { if (p.prise) { p.x = e.clientX - p.prise.dx; p.y = e.clientY - p.prise.dy; } });
            const lacher = () => {
                if (!p.prise) return;
                p.prise = null;
                const h = this.element.getBoundingClientRect(), t = this.toqueTarget.getBoundingClientRect();
                const mx = t.left - h.left + t.width * .52, my = t.top - h.top + t.height * .55;
                if (Math.hypot(p.x + p.w / 2 - mx, p.y + p.w / 2 - my) < t.width * .3) this.manger(p, mx, my);
            };
            img.addEventListener('pointerup', lacher);
            img.addEventListener('pointercancel', lacher);
            return p;
        });
    }

    async manger(p, mx, my) {
        p.mangee = true;
        await this.humeur('gourmand');
        await p.img.animate([{ transform: `translate(${p.x}px,${p.y}px)` }, { transform: `translate(${mx - p.w / 2}px,${my - p.w / 2}px) scale(.2)`, opacity: .3 }], { duration: 260, easing: 'ease-in', fill: 'forwards' }).finished;
        p.img.style.opacity = 0;
        const h = this.element.getBoundingClientRect();
        this.miettes(h.left + mx, h.top + my, 20, MIETTES);
        this.sauterSeul();
        this.dire(this.hasard(['Miam !', 'Trop bon !', 'Slurp !']));
        await this.attendre(1400);
        this.humeur('ravi');
        await this.attendre(1200);
        p.img.getAnimations().forEach((a) => a.cancel());
        p.mangee = false; p.img.style.opacity = ''; p.vx = p.vy = 0;
        const c = this.centre(); p.x = c.x; p.y = c.y;
        p.img.animate([{ scale: 0 }, { scale: 1 }], { duration: 600, easing: RESSORT });
    }

    sauterSeul() {
        this.toqueTarget.classList.remove('est-saut');
        void this.toqueTarget.offsetWidth;
        this.toqueTarget.classList.add('est-saut');
    }

    centre() {
        const h = this.element.getBoundingClientRect(), r = this.sceneTarget.getBoundingClientRect();
        return { x: r.left - h.left + r.width / 2, y: r.top - h.top + r.height / 2 - 10 };
    }

    /* Nappage chocolat en haut du héros : deux vagues et des gouttes qui s'allongent puis tombent. */
    creerNappe() {
        const el = this.nappeTarget;
        const NS = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(NS, 'svg');
        svg.setAttribute('preserveAspectRatio', 'none');
        svg.innerHTML = '<path opacity=".5"/><path/><path/><g></g>';
        el.append(svg);
        this.nappe = { svg, chemins: [...svg.children], W: 1, H: 1, gouttes: [], chutes: [], ph: Math.random() * 6 };
        new ResizeObserver(() => {
            const n = this.nappe;
            n.W = el.clientWidth; n.H = el.clientHeight;
            svg.setAttribute('viewBox', `0 0 ${n.W} ${n.H}`);
            n.gouttes = [];
            for (let x = 30 + Math.random() * 60; x < n.W - 20; x += 90 + Math.random() * 100) n.gouttes.push({ x, w: 12 + Math.random() * 8, L0: 10 + Math.random() * 20, sp: .5 + Math.random() * .6, ph: Math.random() * 6, avant: 0 });
        }).observe(el);
    }

    dessinerNappe(dt) {
        const n = this.nappe, t = this.t, k = 1;
        const vague = (x) => 44 + k * (9 * Math.sin(x * .0105 + t * .7 + n.ph) + 5 * Math.sin(x * .023 - t * 1.1 + n.ph * 2) + 2.5 * Math.sin(x * .05 + t * 1.7));
        const fond = (x) => 60 + k * (10 * Math.sin(x * .009 - t * .55 + n.ph + 1) + 6 * Math.sin(x * .02 + t * .9));
        let d1 = `M0 -2H${n.W}`, d2 = d1;
        for (let x = n.W; x >= -10; x -= 12) { d1 += `L${x} ${fond(Math.max(0, x)).toFixed(1)}`; d2 += `L${x} ${vague(Math.max(0, x)).toFixed(1)}`; }
        n.chemins[0].setAttribute('d', `${d1}Z`);
        n.chemins[1].setAttribute('d', `${d2}Z`);
        let dd = '';
        for (const q of n.gouttes) {
            const y = vague(q.x) - 3, s = Math.sin(t * q.sp + q.ph), L = q.L0 + 12 + 12 * s, r = q.w / 2;
            dd += `M${q.x - r - 7} ${y - 6}Q${q.x - r} ${y - 4} ${q.x - r} ${y + 4}V${y + L}a${r} ${r} 0 0 0 ${q.w} 0V${y + 4}Q${q.x + r} ${y - 4} ${q.x + r + 7} ${y - 6}Z`;
            if (q.avant < .97 && s >= .97 && !RM.matches) n.chutes.push({ x: q.x, y: y + L + r * .6, vy: 30, r: r * .62 });
            q.avant = s;
        }
        n.chemins[2].setAttribute('d', dd);
        n.chutes = n.chutes.filter((f) => { f.vy += 900 * dt; f.y += f.vy * dt; return f.y < n.H + 20; });
        n.chemins[3].innerHTML = n.chutes.map((f) => `<ellipse cx="${f.x}" cy="${f.y.toFixed(1)}" rx="${f.r.toFixed(1)}" ry="${(f.r * (1 + Math.min(.6, f.vy / 900))).toFixed(1)}"/>`).join('');
    }

    demarrer() {
        cancelAnimationFrame(this.raf);
        let avant = performance.now();
        const pas = (maintenant) => {
            if (!this.visible) return;
            const dt = Math.min(.05, (maintenant - avant) / 1000);
            avant = maintenant;
            if (!RM.matches) this.t += dt;
            this.cx += (this.tx - this.cx) * Math.min(1, dt * 4);
            this.cy += (this.ty - this.cy) * Math.min(1, dt * 4);
            this.toqueTarget.style.transform = `rotate(${(this.cx * 7).toFixed(2)}deg) translate(${(this.cx * 10).toFixed(1)}px,${(this.cy * 8).toFixed(1)}px)`;
            this.dessinerNappe(dt);
            this.bougerOrbite(dt);
            this.raf = requestAnimationFrame(pas);
        };
        this.raf = requestAnimationFrame(pas);
    }

    bougerOrbite(dt) {
        const c = this.centre(), petit = innerWidth < 860, R = petit ? Math.min(innerWidth * .4, 170) : 250, RY = petit ? 160 : 210, hw = this.element.clientWidth;
        for (const p of this.patisseries) {
            if (p.mangee) continue;
            if (p.prise) { p.img.style.transform = `translate(${p.x}px,${p.y}px) rotate(-8deg) scale(1.12)`; continue; }
            const a = p.a + this.t * .05;
            const gx = Math.max(4, Math.min(hw - p.w - 4, c.x + Math.cos(a) * R - p.w / 2)), gy = c.y + Math.sin(a) * RY - p.w / 2 + Math.sin(this.t * 1.3 + p.ph) * 8;
            if (!p.x && !p.y) { p.x = gx; p.y = gy; }
            p.vx += ((gx - p.x) * 40 - p.vx * 7) * dt; p.vy += ((gy - p.y) * 40 - p.vy * 7) * dt;
            p.x += p.vx * dt; p.y += p.vy * dt;
            p.img.style.transform = `translate(${p.x.toFixed(1)}px,${p.y.toFixed(1)}px) rotate(${(Math.sin(this.t * .9 + p.ph) * 10).toFixed(1)}deg)`;
        }
    }

    miettes(x, y, nombre, couleurs) {
        if (RM.matches) return;
        for (let i = 0; i < nombre; i++) {
            const m = document.createElement('span');
            m.className = 'e-heros__miette';
            m.style.cssText = `left:${x}px;top:${y}px;background:${couleurs[i % couleurs.length]}`;
            document.body.append(m);
            const a = Math.random() * Math.PI * 2, v = 60 + Math.random() * 120;
            m.animate([{ transform: 'translate(-50%,-50%) scale(1)' }, { transform: `translate(calc(-50% + ${Math.cos(a) * v}px), calc(-50% + ${Math.sin(a) * v + 80}px)) scale(.3) rotate(${Math.random() * 360}deg)`, opacity: 0 }], { duration: 700 + Math.random() * 300, easing: 'cubic-bezier(.2,.6,.4,1)' }).finished.then(() => m.remove());
        }
    }

    hasard(liste) { return liste[Math.floor(Math.random() * liste.length)]; }

    attendre(ms) { return new Promise((r) => { setTimeout(r, ms); }); }
}
