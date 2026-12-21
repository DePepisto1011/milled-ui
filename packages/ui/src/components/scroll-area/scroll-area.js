/**
 * Milled – scroll-area (Alpine-Komponente)
 */

/**
 * Wo ist noch Inhalt zum Scrollen? Reine Rechnung (ohne DOM, leicht testbar).
 * Die Seiten sind körperlich gemeint (links/rechts, oben/unten); in Schreibrichtung rechts nach links (rtl) zählt scrollLeft negativ.
 *
 * @param {{ scrollTop: number, scrollLeft: number, scrollHeight: number, scrollWidth: number, clientHeight: number, clientWidth: number }} metrics
 * @param {boolean} rtl
 * @param {number} tolerance Pixel, ab denen ein Rest nicht mehr zählt (Rundungsfehler)
 * @returns {{ up: boolean, down: boolean, left: boolean, right: boolean, overflowX: boolean, overflowY: boolean }}
 */
export function overflowState(metrics, rtl = false, tolerance = 1) {
    const maxY = Math.max(0, metrics.scrollHeight - metrics.clientHeight);
    const maxX = Math.max(0, metrics.scrollWidth - metrics.clientWidth);
    const minLeft = rtl ? -maxX : 0;
    const maxLeft = rtl ? 0 : maxX;

    return {
        overflowY: maxY > tolerance,
        overflowX: maxX > tolerance,
        up: metrics.scrollTop > tolerance,
        down: metrics.scrollTop < maxY - tolerance,
        left: metrics.scrollLeft > minLeft + tolerance,
        right: metrics.scrollLeft < maxLeft - tolerance,
    };
}

/**
 * Ist eine berechnete CSS-Farbe durchsichtig (kein Hintergrund)? Reine Prüfung ohne DOM.
 *
 * @param {string} color
 * @returns {boolean}
 */
export function isTransparentColor(color) {
    const value = String(color || '').trim().toLowerCase().replace(/\s+/g, ' ');

    return value === '' || value === 'transparent' || value === 'rgba(0, 0, 0, 0)' || /\/ 0(\.0+)?\)$/.test(value) || /,\s*0(\.0+)?\)$/.test(value);
}

/**
 * Scroll-Area: ein ganz normaler, nativ scrollender Bereich. Die Komponente liest nur mit, wo noch Inhalt wartet (für Schatten und
 * Knöpfe), blendet die Leiste ein, solange gescrollt wird, und kann am unteren Ende "kleben" (Chat).
 */
export function scrollArea({ name = '', stick = false, scroll = 'smooth' } = {}) {
    return {
        name,
        up: false,
        down: false,
        left: false,
        right: false,
        overflowX: false,
        overflowY: false,
        scrolling: false,
        pinned: true,
        timer: null,
        observer: null,
        init() {
            const viewport = this.$refs.viewport;
            this.applyBackground();
            this.update();
            if (stick) {
                this.$nextTick(() => this.toEnd(true));
            }
            if ('ResizeObserver' in window) {
                this.observer = new ResizeObserver(() => {
                    this.update();
                    if (stick && this.pinned) {
                        this.toEnd(true);
                    }
                });
                this.observer.observe(viewport);
                if (this.$refs.content) {
                    this.observer.observe(this.$refs.content);
                }
            }
        },
        destroy() {
            this.observer?.disconnect();
            clearTimeout(this.timer);
        },
        // Hintergrundfarbe der Umgebung (erste nicht durchsichtige Fläche nach oben): die Flächen an den Rändern mit den Knöpfen sind in dieser Farbe
        applyBackground() {
            let element = this.$el.parentElement;
            while (element) {
                const color = getComputedStyle(element).backgroundColor;
                if (! isTransparentColor(color)) {
                    this.$el.style.setProperty('--milled-scroll-bg', color);
                    return;
                }
                element = element.parentElement;
            }
            this.$el.style.removeProperty('--milled-scroll-bg');
        },
        isRtl() {
            return getComputedStyle(this.$refs.viewport).direction === 'rtl';
        },
        behavior() {
            return scroll === 'instant' || window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
        },
        update() {
            const state = overflowState(this.$refs.viewport, this.isRtl());
            Object.assign(this, state);
        },
        onScroll() {
            this.update();
            this.scrolling = true;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => { this.scrolling = false; }, 900);
            if (stick) {
                // Wer nach oben scrollt, löst das Kleben; wer wieder unten ankommt, klebt wieder
                this.pinned = !this.down;
            }
        },
        // Eine Seite weiter: dir = -1 (zurück: nach oben bzw. nach links) oder 1 (vor)
        page(axis, dir) {
            const viewport = this.$refs.viewport;
            const options = { behavior: this.behavior() };
            if (axis === 'y') {
                options.top = dir * viewport.clientHeight * 0.85;
            } else {
                options.left = dir * viewport.clientWidth * 0.85;
            }
            viewport.scrollBy(options);
        },
        toStart() {
            this.$refs.viewport.scrollTo({ top: 0, behavior: this.behavior() });
        },
        toEnd(instant = false) {
            const viewport = this.$refs.viewport;
            viewport.scrollTo({ top: viewport.scrollHeight, behavior: instant ? 'auto' : this.behavior() });
            this.pinned = true;
        },
        // Befehle von außen: $dispatch('milled-scroll-area-do', { name: 'chat', action: 'bottom' })
        external(event) {
            if (!name || event.detail?.name !== name) {
                return;
            }
            const viewport = this.$refs.viewport;
            const behavior = this.behavior();
            const actions = {
                top: () => viewport.scrollTo({ top: 0, behavior }),
                bottom: () => this.toEnd(),
                left: () => viewport.scrollTo({ left: this.isRtl() ? viewport.scrollWidth : 0, behavior }),
                right: () => viewport.scrollTo({ left: this.isRtl() ? 0 : viewport.scrollWidth, behavior }),
                up: () => this.page('y', -1),
                down: () => this.page('y', 1),
            };
            actions[event.detail.action]?.();
        },
    };
}

/**
 * Schatten für einen vorhandenen scrollenden Bereich, ohne Umbau: Klasse milled-scroll-fade und x-data="milledScrollFade" am Element,
 * das selbst scrollt. Es setzt data-up/-down/-left/-right (und blendet die Ränder weich aus), wo noch Inhalt wartet. So bekommen
 * Dialoge, Listen und Menüs den Schatten, ohne dass sie in eine Scroll-Area eingepackt werden müssen.
 */
export function scrollFade() {
    return {
        observer: null,
        mutations: null,
        frame: 0,
        init() {
            const el = this.$el;
            const apply = () => {
                this.frame = 0;
                const state = overflowState(el, getComputedStyle(el).direction === 'rtl');
                for (const side of ['up', 'down', 'left', 'right']) {
                    el.toggleAttribute(`data-${side}`, state[side]);
                }
            };
            this.schedule = () => {
                if (!this.frame) {
                    this.frame = requestAnimationFrame(apply);
                }
            };
            el.addEventListener('scroll', this.schedule, { passive: true });
            if ('ResizeObserver' in window) {
                this.observer = new ResizeObserver(this.schedule);
                this.observer.observe(el);
            }
            if ('MutationObserver' in window) {
                this.mutations = new MutationObserver(this.schedule);
                this.mutations.observe(el, { childList: true, subtree: true });
            }
            apply();
        },
        destroy() {
            this.observer?.disconnect();
            this.mutations?.disconnect();
            cancelAnimationFrame(this.frame);
        },
    };
}
