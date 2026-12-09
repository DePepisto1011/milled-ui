/**
 * Milled – Dropdown, Context-Menu und Command-Palette (Alpine-Komponenten)
 *
 * Was: Zustand und Tastatursteuerung für die drei Menü-Arten.
 * Warum: Das Aussehen steckt im CSS, das Verhalten (öffnen, schließen, Fokus) hier.
 */
import { menuKeyboard, menuItems } from '../lib/menu.js';

/** Dropdown: öffnet beim Klick auf den Auslöser (Slot "trigger"). */
export function dropdown() {
    return {
        open: false,
        ...menuKeyboard,
        toggle() {
            this.open ? this.close() : this.show();
        },
        show() {
            this.open = true;
            // Erst nach dem Rendern fokussieren, sonst ist der Eintrag noch unsichtbar.
            this.$nextTick(() => this.focusItem(0));
        },
        close(returnFocus = true) {
            this.open = false;
            if (returnFocus) {
                // Fokus zurück zum Auslöser, damit Tastaturnutzer nicht "verloren" gehen.
                this.$refs.trigger?.querySelector('button, a, [tabindex]')?.focus();
            }
        },
    };
}

/** Context-Menu: öffnet per Rechtsklick direkt an der Mausposition. */
export function contextMenu() {
    return {
        open: false,
        x: 0,
        y: 0,
        ...menuKeyboard,
        show(event) {
            this.x = event.clientX;
            this.y = event.clientY;
            this.open = true;
            this.$nextTick(() => {
                // Menü an den Bildschirmrand schieben, falls es sonst abgeschnitten würde.
                const rect = this.$refs.menu.getBoundingClientRect();
                this.x = Math.max(8, Math.min(this.x, window.innerWidth - rect.width - 8));
                this.y = Math.max(8, Math.min(this.y, window.innerHeight - rect.height - 8));
                this.focusItem(0);
            });
        },
        close() {
            this.open = false;
        },
    };
}

/**
 * Command-Palette: Suchfeld + filterbare Liste, Auswahl per Pfeiltasten und Enter.
 * Einträge sind Elemente mit data-milled-command-item (Text wird durchsucht).
 */
export function command() {
    return {
        open: false,
        query: '',
        active: 0,
        empty: false,
        show() {
            this.open = true;
            this.query = '';
            this.filter();
            this.$nextTick(() => this.$refs.input?.focus());
        },
        close() {
            this.open = false;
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
            this.items().forEach((el) => el.removeAttribute('aria-selected'));
            const current = visible[this.active];
            if (current) {
                current.setAttribute('aria-selected', 'true');
                current.scrollIntoView({ block: 'nearest' });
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

export { menuItems };
