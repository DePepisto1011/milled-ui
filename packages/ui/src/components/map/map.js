/**
 * Milled - map (Alpine-Komponente)
 */
import { clampView, markerPercent, panView, pointAt, zoomLevel, zoomView } from '../../lib/map.js';

/**
 * Karte: Ziehen verschiebt, Knöpfe, Tasten (Pfeile, + und -, 0) und Strg + Mausrad zoomen, Doppelklick vergrößert. Markierungen
 * (.milled-map__marker mit data-x und data-y) folgen dem Ausschnitt und öffnen auf Klick oder Enter ihr Fenster.
 * Meldet jede Bewegung als milled-map-move { zoom, view } an window.
 *
 * @param {{view: {x:number,y:number,w:number,h:number}, bounds: {x:number,y:number,w:number,h:number}, maxZoom?: number, interactive?: boolean}} options
 */
export function map({ view, bounds, maxZoom = 6, interactive = true } = {}) {
    const home = { ...view };
    const minWidth = bounds.w / 2 ** (maxZoom - 1);
    return {
        view: { ...view },
        zoom: zoomLevel(view, bounds),
        dragging: false,
        fullscreen: false,
        drag: null,
        // Die Karte selbst: In Methoden, die ein Knopf auslöst, ist $el der Knopf, deshalb merken wir uns das Wurzelelement
        root: null,

        init() {
            this.root = this.$el;
            this.apply(false);
            document.addEventListener('fullscreenchange', () => {
                this.fullscreen = document.fullscreenElement === this.root;
            });
        },

        /** Ausschnitt auf alle Ebenen (Land, Linien) und Markierungen anwenden. */
        apply(announce = true) {
            const box = `${this.view.x} ${this.view.y} ${this.view.w} ${this.view.h}`;
            this.root.querySelectorAll('svg[data-milled-layer]').forEach((svg) => svg.setAttribute('viewBox', box));
            this.root.querySelectorAll('.milled-map__marker').forEach((marker) => {
                const position = markerPercent(Number(marker.dataset.x), Number(marker.dataset.y), this.view);
                marker.style.left = `${position.left}%`;
                marker.style.top = `${position.top}%`;
                // Außerhalb des Bildes ausblenden (und aus der Tab-Reihenfolge nehmen)
                const outside = position.left < -2 || position.left > 102 || position.top < -2 || position.top > 102;
                marker.hidden = outside;
            });
            this.zoom = zoomLevel(this.view, bounds);
            if (announce) {
                this.root.dispatchEvent(new CustomEvent('milled-map-move', { bubbles: true, detail: { zoom: this.zoom, view: { ...this.view } } }));
            }
        },

        zoomBy(factor, focus = null) {
            const at = focus ?? { x: this.view.x + this.view.w / 2, y: this.view.y + this.view.h / 2 };
            this.view = zoomView(this.view, factor, at, bounds, minWidth);
            this.apply();
        },
        zoomIn() { this.zoomBy(2); },
        zoomOut() { this.zoomBy(0.5); },
        get canZoomIn() { return this.view.w > minWidth * 1.001; },
        get canZoomOut() { return this.view.w < Math.min(bounds.w, bounds.h * (this.view.w / this.view.h)) * 0.999; },

        reset() {
            this.view = clampView({ ...home }, bounds);
            this.apply();
        },

        async toggleFullscreen() {
            if (document.fullscreenElement === this.root) {
                await document.exitFullscreen();
            } else {
                await this.root.requestFullscreen?.();
            }
        },

        // ----- Bedienung -----
        rect() {
            return this.$refs.land.getBoundingClientRect();
        },

        onPointerDown(event) {
            if (!interactive || event.button !== 0 || event.target.closest('.milled-map__marker, .milled-map__controls')) {
                return;
            }
            this.drag = { x: event.clientX, y: event.clientY, view: { ...this.view }, moved: false };
            this.root.setPointerCapture?.(event.pointerId);
        },

        onPointerMove(event) {
            if (!this.drag) {
                return;
            }
            const rect = this.rect();
            const dx = event.clientX - this.drag.x;
            const dy = event.clientY - this.drag.y;
            if (!this.drag.moved && Math.hypot(dx, dy) < 4) {
                return;
            }
            this.drag.moved = true;
            this.dragging = true;
            this.view = panView(this.drag.view, (-dx / rect.width) * this.drag.view.w, (-dy / rect.height) * this.drag.view.h, bounds);
            this.apply();
        },

        onPointerUp() {
            this.drag = null;
            this.dragging = false;
        },

        onWheel(event) {
            // Nur mit Strg/Cmd: gewöhnliches Scrollen der Seite soll nicht gefangen werden
            if (!interactive || !(event.ctrlKey || event.metaKey)) {
                return;
            }
            event.preventDefault();
            this.zoomBy(event.deltaY < 0 ? 1.4 : 1 / 1.4, pointAt(this.view, this.rect(), event.clientX, event.clientY));
        },

        onDoubleClick(event) {
            if (interactive && !event.target.closest('.milled-map__marker, .milled-map__controls')) {
                this.zoomBy(2, pointAt(this.view, this.rect(), event.clientX, event.clientY));
            }
        },

        onKey(event) {
            if (!interactive || event.target !== this.root) {
                return;
            }
            const step = 0.15;
            const moves = { ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step] };
            if (moves[event.key]) {
                event.preventDefault();
                this.view = panView(this.view, moves[event.key][0] * this.view.w, moves[event.key][1] * this.view.h, bounds);
                this.apply();
            } else if (event.key === '+' || event.key === '=') {
                event.preventDefault();
                this.zoomIn();
            } else if (event.key === '-') {
                event.preventDefault();
                this.zoomOut();
            } else if (event.key === '0') {
                event.preventDefault();
                this.reset();
            }
        },

        // ----- Fenster an Markierungen -----
        togglePopup(marker) {
            const open = marker.dataset.open !== 'true';
            this.closePopups();
            marker.dataset.open = open ? 'true' : 'false';
            marker.querySelector('.milled-map__pin')?.setAttribute('aria-expanded', open ? 'true' : 'false');
        },

        closePopups() {
            this.root.querySelectorAll('.milled-map__marker[data-open="true"]').forEach((marker) => {
                marker.dataset.open = 'false';
                marker.querySelector('.milled-map__pin')?.setAttribute('aria-expanded', 'false');
            });
        },
    };
}
