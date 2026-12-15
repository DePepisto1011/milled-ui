/**
 * Milled – toc (Alpine-Komponente): Sprungnavigation "Auf dieser Seite"
 */
import { activeIndex, slugify, uniqueId } from '../../lib/toc.js';

/**
 * Liest beim Start die Überschriften im Zielbereich, baut daraus die Liste und markiert beim Scrollen den
 * Abschnitt, in dem man gerade liest. Überschriften ohne id bekommen eine aus ihrem Text.
 *
 * @param {{ target?: string, selector?: string, offset?: number }} [options]
 *   target: CSS-Selektor des Bereichs mit den Überschriften; selector: welche Überschriften darin (CSS-Selektor);
 *   offset: Abstand der Messlinie und des Sprungziels vom oberen Rand in Pixeln (Platz für eine feste Kopfzeile)
 */
export function toc({ target = 'main', selector = 'h2[id], h3[id]', offset = 96 } = {}) {
    return {
        items: [],
        active: '',
        headings: [],
        frame: 0,
        onScroll: null,

        init() {
            const root = document.querySelector(target);
            if (!root) {
                return;
            }
            const taken = new Set(Array.from(document.querySelectorAll('[id]'), (el) => el.id));
            this.headings = Array.from(root.querySelectorAll(selector)).filter((el) => (el.textContent || '').trim() !== '');
            this.items = this.headings.map((el) => {
                if (!el.id) {
                    el.id = uniqueId(slugify(el.textContent), taken);
                }
                // Beim Sprung bleibt die Überschrift unter einer festen Kopfzeile sichtbar
                el.style.scrollMarginTop = `${offset}px`;
                const level = Number(el.dataset.tocLevel) || Number((el.tagName.match(/^H([1-6])$/) || [])[1]) || 2;

                return { id: el.id, text: (el.dataset.tocLabel || el.textContent).trim().replace(/\s+/g, ' '), level };
            });

            this.onScroll = () => {
                if (this.frame) {
                    return;
                }
                this.frame = requestAnimationFrame(() => {
                    this.frame = 0;
                    this.update();
                });
            };
            window.addEventListener('scroll', this.onScroll, { passive: true });
            window.addEventListener('resize', this.onScroll, { passive: true });
            this.update();
        },

        update() {
            const atEnd = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2;
            const index = activeIndex(
                this.headings.map((el) => el.getBoundingClientRect().top),
                offset + 8,
                atEnd && window.scrollY > 0,
            );
            this.active = index === -1 ? '' : this.items[index].id;
        },

        destroy() {
            if (this.onScroll) {
                window.removeEventListener('scroll', this.onScroll);
                window.removeEventListener('resize', this.onScroll);
            }
            if (this.frame) {
                cancelAnimationFrame(this.frame);
            }
        },
    };
}
