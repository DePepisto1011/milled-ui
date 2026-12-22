/**
 * Milled - command (Alpine-Komponente)
 */
import { overlayMatches } from '../dialog/dialog.js';
import { trapFocus } from '../../lib/focus.js';
import { lockScroll, unlockScroll } from '../../lib/scroll-lock.js';

/**
 * Command-Palette: Suchfeld + filterbare Liste, Auswahl per Pfeiltasten und Enter.
 * Einträge sind Elemente mit data-milled-command-item (Text wird durchsucht).
 * Solange sie offen ist, bleibt Tab in der Palette (Fokus-Falle) und die Seite dahinter scrollt nicht.
 *
 * @param {{name?: string}} [options]  name = Name für die Ereignisse milled-open / milled-close (Standard: command)
 */
export function command({ name = 'command' } = {}) {
    return {
        open: false,
        query: '',
        active: 0,
        empty: false,
        previous: null,
        show() {
            if (this.open) {
                return;
            }
            this.previous = document.activeElement;
            this.open = true;
            lockScroll();
            this.query = '';
            this.filter();
            this.$nextTick(() => this.$refs.input?.focus());
        },
        close() {
            if (!this.open) {
                return;
            }
            this.open = false;
            unlockScroll();
            // Fokus zurück zu dem Element, das die Palette geöffnet hat.
            this.previous?.focus?.();
        },
        destroy() {
            // Wird die Palette entfernt, während sie offen ist (z. B. Seitenwechsel), gibt sie die Seite wieder frei.
            if (this.open) {
                this.open = false;
                unlockScroll();
            }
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
            trapFocus(this.$refs.dialog, event);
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
