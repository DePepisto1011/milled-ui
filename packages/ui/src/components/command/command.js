/**
 * Milled - command (Alpine-Komponente)
 */
import { createOverlay, overlayMatches } from '../../lib/overlay.js';

/**
 * Command-Palette: Suchfeld + filterbare Liste, Auswahl per Pfeiltasten und Enter.
 * Einträge sind Elemente mit data-milled-command-item (Text wird durchsucht).
 * Solange sie offen ist, bleibt Tab in der Palette (Fokus-Falle) und die Seite dahinter scrollt nicht. Stapel, Esc,
 * Fokus-Rückgabe und inert kommen aus dem Overlay-Kern (lib/overlay.js): über einem offenen Modal liegt sie oben.
 *
 * @param {{name?: string}} [options]  name = Name für die Ereignisse milled-open / milled-close (Standard: command)
 */
export function command({ name = 'command' } = {}) {
    let layer = null;

    return {
        open: false,
        query: '',
        active: 0,
        empty: false,
        init() {
            layer = createOverlay({
                name,
                type: 'command',
                panel: () => this.$refs.dialog ?? null,
                layer: () => this.$refs.backdrop ?? null,
                initialFocus: () => this.$refs.input ?? null,
                dismiss: () => this.close(),
                inert: true,
            });
        },
        show() {
            if (this.open) {
                return;
            }
            this.open = true;
            layer?.opened();
            this.query = '';
            this.filter();
            this.$nextTick(() => layer?.focusFirst());
        },
        close() {
            if (!this.open) {
                return;
            }
            this.open = false;
            // Sperre lösen und den Fokus zurück zu dem Element, das die Palette geöffnet hat.
            layer?.closed();
        },
        destroy() {
            // Wird die Palette entfernt, während sie offen ist (z. B. Seitenwechsel), gibt sie die Seite wieder frei.
            this.open = false;
            layer?.destroy();
        },
        /** Klick auf den Hintergrund: schließt nur, wenn die Palette zuoberst liegt. */
        outside(event) {
            layer?.outside(event);
        },
        /** Ereignis milled-open: öffnet, wenn Name (und ggf. Art "command") passen. */
        onOpen(event) {
            if (overlayMatches(event.detail, name, 'command')) {
                this.show();
            }
        },
        /** Ereignis milled-close: schließt bei passendem Namen oder ohne Namen (dann alle Overlays). */
        onClose(event) {
            if (overlayMatches(event.detail, name, 'command', true)) {
                this.close();
            }
        },
        /** Tab und Shift+Tab bleiben in der Palette. */
        trap(event) {
            layer?.trap(event);
        },
        items() {
            return Array.from(this.$refs.list?.querySelectorAll('[data-milled-command-item]') ?? []);
        },
        visibleItems() {
            return this.items().filter((el) => !el.hidden);
        },
        filter() {
            const term = this.query.trim().toLowerCase();
            this.items().forEach((el) => {
                const text = (el.dataset.keywords ?? '') + ' ' + el.textContent;
                el.hidden = term !== '' && !text.toLowerCase().includes(term);
            });
            // Gruppen ausblenden, wenn sie keinen sichtbaren Eintrag mehr haben.
            this.$refs.list?.querySelectorAll('[data-milled-command-group]').forEach((group) => {
                group.hidden = !group.querySelector('[data-milled-command-item]:not([hidden])');
            });
            this.active = 0;
            this.empty = this.visibleItems().length === 0;
            this.mark();
        },
        mark() {
            const visible = this.visibleItems();
            // Jeder Eintrag braucht eine ID, damit das Suchfeld per aria-activedescendant auf ihn zeigen kann.
            this.items().forEach((el, i) => {
                el.id ||= `milled-command-item-${i}`;
                el.removeAttribute('aria-selected');
            });
            const current = visible[this.active];
            if (current) {
                current.setAttribute('aria-selected', 'true');
                current.scrollIntoView({ block: 'nearest' });
                this.$refs.input?.setAttribute('aria-activedescendant', current.id);
            } else {
                this.$refs.input?.removeAttribute('aria-activedescendant');
            }
        },
        move(delta) {
            const count = this.visibleItems().length;
            if (count === 0) {
                return;
            }
            this.active = (this.active + delta + count) % count;
            this.mark();
        },
        choose() {
            const current = this.visibleItems()[this.active];
            if (current) {
                current.click();
                this.close();
            }
        },
    };
}
