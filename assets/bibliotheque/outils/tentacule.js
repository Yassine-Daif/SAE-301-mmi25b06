/*
 * Tracé d'une tentacule de la DA en SVG (repris du labo de Lilian, h8-base.js et cz-jeux.js) :
 * une ligne qui s'enroule, lissée, puis épaissie en un contour qui s'affine vers la pointe, avec des ventouses.
 */
function catmull(pts, k = 3) {
    const out = [];
    for (let i = 0; i < pts.length - 1; i++) {
        const p0 = pts[Math.max(0, i - 1)], p1 = pts[i], p2 = pts[i + 1], p3 = pts[Math.min(pts.length - 1, i + 2)];
        for (let j = 0; j < k; j++) {
            const t = j / k, t2 = t * t, t3 = t2 * t;
            out.push([0, 1].map((c) => .5 * (2 * p1[c] + (-p0[c] + p2[c]) * t + (2 * p0[c] - 5 * p1[c] + 4 * p2[c] - p3[c]) * t2 + (-p0[c] + 3 * p1[c] - 3 * p2[c] + p3[c]) * t3)));
        }
    }
    out.push(pts[pts.length - 1]);
    return out;
}

/* Points d'une ligne qui part de (x, y) dans la direction a0 et s'enroule de « tour » radians vers la pointe. */
export function ligneEnroulee(x, y, a0, longueur, tour, n = 24, ondulation = 0, phase = 0, k = 2.6) {
    const pts = [[x, y]], pas = longueur / n;
    for (let i = 1; i <= n; i++) {
        const s = i / n, a = a0 + tour * s ** k + ondulation * Math.sin(phase + s * 5.5) * s;
        x += Math.cos(a) * pas; y += Math.sin(a) * pas;
        pts.push([x, y]);
    }
    return pts;
}

/* Renvoie [corps, ventouses] : deux attributs « d » pour des <path>. */
export function contourTentacule(points, largeur) {
    const P = catmull(points, 3), n = P.length, G = [], D = [], V = [];
    for (let i = 0; i < n; i++) {
        const a = P[Math.max(0, i - 1)], b = P[Math.min(n - 1, i + 1)];
        let dx = b[0] - a[0], dy = b[1] - a[1];
        const l = Math.hypot(dx, dy) || 1;
        dx /= l; dy /= l;
        const w = (largeur * (1 - i / (n - 1)) ** .8 + 1.6) / 2;
        G.push([P[i][0] - dy * w, P[i][1] + dx * w]);
        D.push([P[i][0] + dy * w, P[i][1] - dx * w]);
        if (i > 2 && i < n - 4 && i % 3 === 0 && w > 2.6) V.push([P[i][0] + dy * w * .4, P[i][1] - dx * w * .4, w * .28]);
    }
    const f = (p) => `${p[0].toFixed(1)} ${p[1].toFixed(1)}`;
    const corps = `M${G.map(f).join('L')}L${D.reverse().map(f).join('L')}Z`;
    const ventouses = V.map(([x, y, r]) => `M${(x - r).toFixed(1)} ${y.toFixed(1)}a${r.toFixed(1)} ${r.toFixed(1)} 0 1 0 ${(2 * r).toFixed(1)} 0a${r.toFixed(1)} ${r.toFixed(1)} 0 1 0 ${(-2 * r).toFixed(1)} 0`).join('');
    return [corps, ventouses];
}
