/**
 * Milled - accordion (Alpine-Komponente)
 */
import { nextRovingIndex } from '../../lib/nav.js';

/**
 * Accordion: einzelne Einträge auf- und zuklappen (optional mehrere gleichzeitig offen).
 * open: die beim Laden offenen Einträge (sammelt accordion.blade.php aus dem Server-HTML).
 * Tastatur zwischen den Auslösern: ↑/↓ (umlaufend), Home, End (Befund C4-17).
 */
export function accordion({ multiple = false, open = [] } = {}) {
    return {
        multiple,
        opened: [...open],
        isOpen(id) {
            return this.opened.includes(id);
        },
        toggle(id) {
            if (this.isOpen(id)) {
                this.opened = this.opened.filter((x) => x !== id);
            } else {
                this.opened = this.multiple ? [...this.opened, id] : [id];
            }
        },
        onKey(event) {
            const trigger = event.target.closest?.('.milled-accordion__trigger');
            // Nur die Auslöser dieses Akkordeons (nicht die eines verschachtelten)
            if (!trigger || trigger.closest('.milled-accordion') !== this.$root) {
                return;
            }
            const triggers = Array.from(this.$root.querySelectorAll('.milled-accordion__trigger')).filter((el) => el.closest('.milled-accordion') === this.$root && !el.disabled);
            const next = nextRovingIndex(event.key, triggers.indexOf(trigger), triggers.length, 'vertical');
            if (next === null) {
                return;
            }
            event.preventDefault();
            triggers[next]?.focus();
        },
    };
}
