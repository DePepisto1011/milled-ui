/**
 * Milled - tabs (Alpine-Komponente)
 */
import { nextRovingIndex } from '../../lib/nav.js';

/**
 * Tabs: ein aktiver Reiter. Pfeiltasten wechseln zwischen den Reitern (waagerecht ←/→, senkrecht ↑/↓), Home/End springen
 * an den Anfang bzw. das Ende. activation "auto" wählt beim Fokussieren aus, "manual" nur per Enter/Leertaste (Klick).
 * Den Startzustand (aria-selected, tabindex, sichtbares Panel) liefert schon das Server-HTML; Alpine übernimmt ihn per x-bind.
 * Ereignis milled-tabs-change { name } bei jedem Wechsel; x-modelable="active" erlaubt wire:model / x-model am Wurzelelement.
 *
 * @param {{active?: string, orientation?: 'horizontal'|'vertical', activation?: 'auto'|'manual'}} options
 */
export function tabs({ active = '', orientation = 'horizontal', activation = 'auto' } = {}) {
    return {
        active,
        init() {
            // Ohne Startwert: der erste bedienbare Reiter (Befund C4-07)
            if (!this.active) {
                this.active = this.$refs.list?.querySelector('[role="tab"]:not([disabled])')?.dataset.milledTab ?? '';
            }
        },
        select(name) {
            if (this.active === name) {
                return;
            }
            this.active = name;
            this.$root.dispatchEvent(new CustomEvent('milled-tabs-change', { bubbles: true, detail: { name } }));
        },
        onKey(event) {
            const buttons = Array.from(this.$refs.list.querySelectorAll('[role="tab"]:not([disabled])'));
            const next = nextRovingIndex(event.key, buttons.indexOf(document.activeElement), buttons.length, orientation);
            if (next === null) {
                return;
            }
            event.preventDefault();
            buttons[next]?.focus();
            if (activation !== 'manual') {
                buttons[next]?.click();
            }
        },
    };
}
