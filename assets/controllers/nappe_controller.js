import { Controller } from '@hotwired/stimulus';
import { clamp, loop, rnd, RM } from '../chouzy/outils.js';

/*
 * Nappage qui ondule entre deux sections (vol. 3 de Lilian, cz-base.js).
 * La couleur du haut (bloc du dessus) coule sur celle du bas ; la houle monte quand on défile.
 * Usage : <div class="nappe" data-controller="nappe" data-nappe-haut-value="var(--cz-fond)"
 *              data-nappe-bas-value="var(--cz-burlywood)" data-nappe-gouttes-value="true"></div>
 */
const NS = 'http://www.w3.org/2000/svg';
let houle = 0, dernierY = scrollY;
addEventListener('scroll', () => { houle = Math.min(2.2, houle + Math.abs(scrollY - dernierY) * 0.006); dernierY = scrollY; }, { passive: true });
setInterval(() => { houle *= 0.7; }, 250);

export default class extends Controller {
    static values = { haut: String, bas: String, gouttes: Boolean };

    connect() {
        const el = this.element, gouttes = this.gouttesValue, ph = rnd(0, 6);
        el.style.background = this.basValue;
        const svg = document.createElementNS(NS, 'svg');
        svg.setAttribute('preserveAspectRatio', 'none');
        svg.setAttribute('aria-hidden', 'true');
        svg.style.fill = this.hautValue;
        svg.innerHTML = `<path opacity=".5"/><path/>${gouttes ? '<path/><g></g>' : ''}`;
        el.appendChild(svg);
        const [po, pn, pd, gd] = svg.children;
        let W = 1, H = 1, t = rnd(0, 20), D = [], chutes = [];
        this.observateur = new ResizeObserver(() => {
            W = el.clientWidth; H = el.clientHeight;
            svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
            if (gouttes) {
                D = [];
                for (let x = rnd(30, 90); x < W - 20; x += rnd(90, 190)) D.push({ x, w: rnd(12, 20), L0: rnd(10, 30), sp: rnd(0.5, 1.1), ph: rnd(0, 6), avant: 0 });
            }
        });
        this.observateur.observe(el);
        const base = () => (gouttes ? 44 : H * 0.42);
        const n = (x, k) => base() + k * (9 * Math.sin(x * 0.0105 + t * 0.7 + ph) + 5 * Math.sin(x * 0.023 - t * 1.1 + ph * 2) + 2.5 * Math.sin(x * 0.05 + t * 1.7));
        const o = (x, k) => base() + 16 + k * (10 * Math.sin(x * 0.009 - t * 0.55 + ph + 1) + 6 * Math.sin(x * 0.02 + t * 0.9));
        this.arreter = loop(el, (dt) => {
            t += RM.matches ? 0 : dt;
            const k = 1 + houle * 0.9;
            let d1 = `M0 -2H${W}`, d2 = d1;
            for (let x = W; x >= -10; x -= 12) {
                d1 += `L${x} ${o(Math.max(0, x), k).toFixed(1)}`;
                d2 += `L${x} ${n(Math.max(0, x), k).toFixed(1)}`;
            }
            po.setAttribute('d', d1 + 'Z');
            pn.setAttribute('d', d2 + 'Z');
            if (!gouttes) return;
            let dd = '';
            for (const q of D) {
                const y = n(q.x, k) - 3, s = Math.sin(t * q.sp + q.ph), L = q.L0 + 12 + 12 * s * (1 + houle * 0.5), r = q.w / 2;
                dd += `M${q.x - r - 7} ${y - 6}Q${q.x - r} ${y - 4} ${q.x - r} ${y + 4}V${y + L}a${r} ${r} 0 0 0 ${q.w} 0V${y + 4}Q${q.x + r} ${y - 4} ${q.x + r + 7} ${y - 6}Z`;
                if (q.avant < 0.97 && s >= 0.97 && !RM.matches) chutes.push({ x: q.x, y: y + L + r * 0.6, vy: 30, r: r * 0.62 });
                q.avant = s;
            }
            pd.setAttribute('d', dd);
            chutes = chutes.filter((f) => { f.vy += 900 * dt; f.y += f.vy * dt; return f.y < H + 20; });
            gd.innerHTML = chutes.map((f) => `<ellipse cx="${f.x}" cy="${f.y.toFixed(1)}" rx="${f.r.toFixed(1)}" ry="${(f.r * (1 + Math.min(0.6, f.vy / 900))).toFixed(1)}" opacity="${clamp(1 - (f.y - 60) / (H - 40), 0, 1).toFixed(2)}"/>`).join('');
        });
    }

    disconnect() {
        this.arreter?.();
        this.observateur?.disconnect();
        this.element.querySelector('svg')?.remove();
    }
}
