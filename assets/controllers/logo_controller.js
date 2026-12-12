import { Controller } from '@hotwired/stimulus';

/*
 * Logo vivant de Lilian : la toque, ses tentacules et les étoiles bougent en CSS (classes du SVG).
 * Le SVG est téléchargé une fois, puis injecté avec des identifiants de masque uniques (__U__).
 * Usage : <span class="czlogo" data-controller="logo" data-logo-url-value="{{ asset('images/cz/logo-vivant.svg') }}">
 */
const cache = new Map();
let numero = 0;

export default class extends Controller {
    static values = { url: String };

    async connect() {
        if (!cache.has(this.urlValue)) {
            cache.set(this.urlValue, fetch(this.urlValue).then((r) => r.text()));
        }
        const svg = await cache.get(this.urlValue);
        this.element.innerHTML = svg
            .replace(/^[\s\S]*?<svg/, '<svg')
            .replace(' width="377" height="310"', ' role="presentation" aria-hidden="true" focusable="false"')
            .replace(/__U__/g, `_cz${++numero}`);
    }
}
