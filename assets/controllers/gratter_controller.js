import { Controller } from '@hotwired/stimulus';

/* Tablette à gratter : une couche chocolat dessinée sur un <canvas>, effacée au doigt ; à 50 % grattés, tout se découvre. */
export default class extends Controller {
    static targets = ['toile', 'surprise', 'bouton'];

    connect() {
        this.surprise = this.surpriseTarget.textContent.trim();
        this.surpriseTarget.setAttribute('aria-hidden', 'true');
        const toile = this.toileTarget;
        const r = toile.getBoundingClientRect();
        toile.width = r.width;
        toile.height = r.height;
        this.ctx = toile.getContext('2d');
        this.dessinerTablette(r.width, r.height);
        this.grattage = false;
        toile.addEventListener('pointerdown', (e) => { this.grattage = true; toile.setPointerCapture(e.pointerId); this.gratter(e); });
        toile.addEventListener('pointermove', (e) => this.grattage && this.gratter(e));
        toile.addEventListener('pointerup', () => { this.grattage = false; this.verifier(); });
    }

    dessinerTablette(l, h) {
        const c = this.ctx;
        c.fillStyle = '#5B2C19';
        c.fillRect(0, 0, l, h);
        c.strokeStyle = '#432617';
        c.lineWidth = 4;
        for (let x = l / 4; x < l; x += l / 4) { c.beginPath(); c.moveTo(x, 0); c.lineTo(x, h); c.stroke(); }
        for (let y = h / 3; y < h; y += h / 3) { c.beginPath(); c.moveTo(0, y); c.lineTo(l, y); c.stroke(); }
        c.fillStyle = 'rgba(255, 251, 240, .9)';
        c.font = '700 20px "Baloo 2", sans-serif';
        c.textAlign = 'center';
        c.fillText('Gratte-moi !', l / 2, h / 2 + 7);
    }

    gratter(e) {
        const r = this.toileTarget.getBoundingClientRect();
        this.ctx.globalCompositeOperation = 'destination-out';
        this.ctx.beginPath();
        this.ctx.arc(e.clientX - r.left, e.clientY - r.top, 22, 0, Math.PI * 2);
        this.ctx.fill();
    }

    verifier() {
        const { width, height } = this.toileTarget;
        const pixels = this.ctx.getImageData(0, 0, width, height).data;
        let vides = 0;
        for (let i = 3; i < pixels.length; i += 16) if (pixels[i] === 0) vides++;
        if (vides / (pixels.length / 16) > 0.5) this.toutDecouvrir();
    }

    toutDecouvrir() {
        this.element.classList.add('est-gratte');
        this.surpriseTarget.removeAttribute('aria-hidden');
        this.boutonTarget.hidden = true;
    }
}
