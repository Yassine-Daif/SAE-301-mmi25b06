import { Controller } from '@hotwired/stimulus';

/* Galerie d'une fiche produit : la vignette cliquée devient la grande image. */
export default class extends Controller {
    static targets = ['grande', 'vignette'];

    choisir(event) {
        event.preventDefault();
        const vignette = event.currentTarget;
        this.grandeTarget.src = vignette.href;
        this.vignetteTargets.forEach((v) => v.removeAttribute('aria-current'));
        vignette.setAttribute('aria-current', 'true');
    }
}
