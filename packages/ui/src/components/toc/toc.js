/**
 * Milled - toc (Alpine-Komponente): Sprungnavigation "Auf dieser Seite"
 */
import { activeIndex, isScrolledToEnd, slugify, uniqueId } from '../../lib/toc.js';

/**
 * Liest die Überschriften im Zielbereich, baut daraus die Liste und markiert beim Scrollen den Abschnitt, in dem man
 * gerade liest. Überschriften ohne id bekommen eine aus ihrem Text (besser: ids serverseitig setzen).
 *
 * Scroll-Bereich: Liegt der Zielbereich in einer Scroll-Area (z. B. <milled:layout inset>, dort scrollt ab 64rem der
 * Inhalt statt des Fensters), misst die Liste dort (Befund C4-51); mit scroller lässt er sich ausdrücklich angeben.
 * Ändern sich die Überschriften (Livewire-Update, wire:navigate), baut sich die Liste neu (Befund C4-52).
 *
 * @param {{ target?: string, selector?: string, offset?: number, scroller?: string|null }} [options]
 *   target: CSS-Selektor des Bereichs mit den Überschriften; selector: welche Überschriften darin (CSS-Selektor);
 *   offset: Abstand der Messlinie und des Sprungziels vom oberen Rand in Pixeln (Platz für eine feste Kopfzeile);
 *   scroller: CSS-Selektor des scrollenden Elements (Standard: die umgebende Scroll-Area des Zielbereichs, sonst das Fenster)
 */
export function toc({ target = 'main', selector = 'h2[id], h3[id]', offset = 96, scroller = null } = {}) {
    let observer = null;
    let scrollTarget = null;
    let rebuildFrame = 0;

    return {
        items: [],
        active: '',
        headings: [],
        frame: 0,
        onScroll: null,
        onNavigated: null,

        init() {
            this.onScroll = () => {
                if (this.frame) {
                    return;
                }
                this.frame = requestAnimationFrame(() => {
                    this.frame = 0;
                    this.update();
                });
            };
            this.onNavigated = () => this.rebuild();
            window.addEventListener('resize', this.onScroll, { passive: true });
            window.addEventListener('livewire:navigated', this.onNavigated);
            this.rebuild();
        },

        /** Bereich, Überschriften und Scroll-Container (neu) bestimmen und die Liste aufbauen. */
        rebuild() {
            const root = document.querySelector(target);
            if (!root) {
                this.watch(null);
                this.headings = [];
                this.items = [];
                this.active = '';
                return;
            }
            const taken = new Set(Array.from(document.querySelectorAll('[id]'), (el) => el.id));
            this.headings = Array.from(root.querySelectorAll(selector)).filter((el) => (el.textContent || '').trim() !== '');
            this.watch(root);
            const items = this.headings.map((el) => {
                if (!el.id) {
                    el.id = uniqueId(slugify(el.textContent), taken);
                }
                // Beim Sprung bleibt die Überschrift unter einer festen Kopfzeile sichtbar
                el.style.scrollMarginTop = `${offset}px`;
                const level = Number(el.dataset.tocLevel) || Number((el.tagName.match(/^H([1-6])$/) || [])[1]) || 2;

                return { id: el.id, text: (el.dataset.tocLabel || el.textContent).trim().replace(/\s+/g, ' '), level };
            });
            // Nur bei echten Änderungen neu zeichnen (sonst löst das Neuzeichnen den Observer erneut aus)
            if (JSON.stringify(items) !== JSON.stringify(this.items)) {
                this.items = items;
            }
            this.update();
        },

        /** Scroll-Container und MutationObserver an den (neuen) Zielbereich hängen. */
        watch(root) {
            // Die Scroll-Area kann um den Bereich liegen oder darin (target="main" im Layout inset): maßgeblich ist die um die Überschriften
            const probe = this.headings[0] ?? root;
            const next = (scroller ? document.querySelector(scroller) : probe?.closest('.milled-scroll-area__viewport')) ?? window;
            if (next !== scrollTarget) {
                scrollTarget?.removeEventListener('scroll', this.onScroll);
                scrollTarget = next;
                scrollTarget.addEventListener('scroll', this.onScroll, { passive: true });
            }
            observer?.disconnect();
            observer = null;
            if (root && typeof MutationObserver === 'function') {
                // Nur Struktur und Text, nicht Attribute: rebuild() setzt selbst ids und Stile
                observer = new MutationObserver((mutations) => {
                    // Änderungen in der eigenen Liste (die TOC steht oft im Zielbereich) zählen nicht
                    if (rebuildFrame || mutations.every((mutation) => this.$root.contains(mutation.target))) {
                        return;
                    }
                    rebuildFrame = requestAnimationFrame(() => {
                        rebuildFrame = 0;
                        this.rebuild();
                    });
                });
                observer.observe(root, { childList: true, subtree: true, characterData: true });
            }
        },

        update() {
            if (this.headings.length === 0) {
                this.active = '';
                return;
            }
            const inWindow = scrollTarget === window || !scrollTarget;
            const metrics = inWindow
                ? { scrollTop: window.scrollY, clientHeight: window.innerHeight, scrollHeight: document.documentElement.scrollHeight }
                : { scrollTop: scrollTarget.scrollTop, clientHeight: scrollTarget.clientHeight, scrollHeight: scrollTarget.scrollHeight };
            const top = inWindow ? 0 : scrollTarget.getBoundingClientRect().top;
            const index = activeIndex(
                this.headings.map((el) => el.getBoundingClientRect().top - top),
                offset + 8,
                isScrolledToEnd(metrics),
            );
            this.active = index === -1 ? '' : this.items[index].id;
        },

        destroy() {
            scrollTarget?.removeEventListener('scroll', this.onScroll);
            window.removeEventListener('resize', this.onScroll);
            window.removeEventListener('livewire:navigated', this.onNavigated);
            observer?.disconnect();
            if (this.frame) {
                cancelAnimationFrame(this.frame);
            }
            if (rebuildFrame) {
                cancelAnimationFrame(rebuildFrame);
            }
        },
    };
}
