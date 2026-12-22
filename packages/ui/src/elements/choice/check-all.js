/**
 * Milled – "Alle auswählen" (Alpine-Komponente)
 *
 * Was: Eine Checkbox, die alle Checkboxen ihrer Gruppe (nächstes [data-milled-check-group]) an- oder abhakt.
 *      Sie zeigt "teilweise" (Strich), wenn nur einige angehakt sind.
 * Warum: Typisch für Tabellen und lange Listen. Geänderte Einträge lösen input/change aus,
 *        damit wire:model und x-model den neuen Zustand mitbekommen.
 */
import { checkAllState } from '../../lib/forms.js';
import { onMorphed } from '../../lib/livewire.js';

export function checkAll() {
    return {
        group: null,

        init() {
            this.group = this.$el.closest('[data-milled-check-group]') ?? this.$el.parentElement;
            this.listener = (event) => {
                if (event.target !== this.$refs.box) {
                    this.sync();
                }
            };
            this.group.addEventListener('change', this.listener);
            this.sync();
            // Livewire tauscht Zeilen aus (Paginierung) oder setzt "checked" vom Server zurück, ohne change auszulösen (Audit C2-14)
            this.stopMorph = onMorphed(this.$el, () => this.sync());
        },

        destroy() {
            this.group?.removeEventListener('change', this.listener);
            this.stopMorph?.();
        },

        /** Alle bedienbaren Einträge der Gruppe (ohne diese Checkbox und ohne gesperrte). */
        items() {
            return [...this.group.querySelectorAll('input[type="checkbox"]:not([data-milled-check-all]):not(:disabled)')];
        },

        /** Zustand aus den Einträgen übernehmen. */
        sync() {
            const items = this.items();
            const state = checkAllState(items.filter((item) => item.checked).length, items.length);
            this.$refs.box.checked = state.checked;
            this.$refs.box.indeterminate = state.indeterminate;
        },

        /** Klick auf "Alle": bei an alle anhaken, sonst alle abhaken. */
        toggleAll() {
            const target = this.$refs.box.checked;
            for (const item of this.items()) {
                if (item.checked !== target) {
                    item.checked = target;
                    item.dispatchEvent(new Event('input', { bubbles: true }));
                    item.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
            this.sync();
        },
    };
}
