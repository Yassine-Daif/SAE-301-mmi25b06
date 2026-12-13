import { Controller } from '@hotwired/stimulus';

/* Présentoir : flèches qui avancent d'un article, et repère de l'article au centre (classe « est-centre »). */
export default class extends Controller {
    static targets = ['piste', 'article'];

    connect() {
        this.observateur = new IntersectionObserver((entrees) => {
            entrees.forEach((e) => e.target.classList.toggle('est-centre', e.isIntersecting));
        }, { root: this.pisteTarget, rootMargin: '0px -45% 0px -45%' });
        this.articleTargets.forEach((a) => this.observateur.observe(a));
    }

    disconnect() {
        this.observateur.disconnect();
    }

    precedent() {
        this.avancer(-1);
    }

    suivant() {
        this.avancer(1);
    }

    avancer(sens) {
        const pas = this.articleTargets[0]?.getBoundingClientRect().width ?? 200;
        this.pisteTarget.scrollBy({ left: sens * (pas + 24), behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    }
}
