/**
 * Milled – dialog (Alpine-Komponente)
 */
import { focusables, nextFocusIndex } from '../../lib/focus.js';

/**
 * Overlay (Modal und Drawer): öffnet per Ereignis, hält den Fokus im Dialog, schließt mit Esc.
 * Öffnen:   $dispatch('milled-modal-open', 'name')
 * Schließen: $dispatch('milled-modal-close', 'name')  (ohne Namen = alle)
 */
export function overlay({ name = '' } = {}) {
    return {
        name,
        open: false,
        previous: null,
        init() {
            // Der Zustand "open" darf auch von außen gesetzt werden (x-model / wire:model); Sperre, Fokus und Rückgabe hängen daran.
            this.$watch('open', (isOpen) => {
                if (isOpen) {
                    document.documentElement.classList.add('milled-scroll-lock');
                    this.$nextTick(() => {
                        const dialog = this.$refs.dialog;
                        (dialog.querySelector('[autofocus]') ?? focusables(dialog)[0] ?? dialog).focus();
                    });
                } else {
                    document.documentElement.classList.remove('milled-scroll-lock');
                    // Fokus zurück auf das Element, das den Dialog geöffnet hat; außerdem das Ereignis "close" melden
                    this.previous?.focus?.();
                    this.$root.dispatchEvent(new CustomEvent('close'));
                }
            });
        },
        show() {
            this.previous = document.activeElement;
            this.open = true;
        },
        hide() {
            this.open = false;
        },        onOpen(event) {
            if (event.detail === this.name) {
                this.show();
            }
        },
        onClose(event) {
            if (!event.detail || event.detail === this.name) {
                this.hide();
            }
        },
        trap(event) {
            if (event.key !== 'Tab') {
                return;
            }
            const items = focusables(this.$refs.dialog);
            event.preventDefault();
            const next = nextFocusIndex(items.indexOf(document.activeElement), items.length, event.shiftKey);
            (items[next] ?? this.$refs.dialog).focus();
        },
    };
}
