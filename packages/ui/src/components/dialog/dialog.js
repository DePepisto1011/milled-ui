/**
 * Milled – dialog (Alpine-Komponente)
 */
import { focusables, nextFocusIndex } from '../../lib/focus.js';
import { lockScroll, unlockScroll } from '../../lib/scroll-lock.js';

/**
 * Ziel eines Ereignisses milled-open / milled-close: { name, type }. Der Name steht als Text ("warenkorb"), als { name: "warenkorb" }
 * (Livewire: $this->dispatch('milled-open', name: 'warenkorb')) oder als ["warenkorb"]; type ist optional (modal | drawer | search | command)
 * und begrenzt das Ereignis auf diese Art (modal-trigger öffnet nur Modals, drawer-trigger nur Drawer).
 */
export function overlayTarget(detail) {
    if (typeof detail === 'string') {
        return { name: detail, type: null };
    }

    const name = detail?.name ?? (Array.isArray(detail) ? detail[0] : null);
    const type = detail?.type;

    return { name: typeof name === 'string' ? name : null, type: typeof type === 'string' ? type : null };
}

/**
 * Gilt ein Ereignis milled-open / milled-close für dieses Overlay? Der Name muss passen, eine angegebene Art ebenfalls.
 * Beim Schließen (closing) gilt ein Ereignis ohne Namen für alle Overlays (wie bei Modal und Drawer).
 *
 * @param {unknown} detail  event.detail
 * @param {string} name     Name des Overlays
 * @param {string|null} type Art des Overlays (modal | drawer | search | command)
 * @param {boolean} [closing]
 * @returns {boolean}
 */
export function overlayMatches(detail, name, type, closing = false) {
    const target = overlayTarget(detail);

    if (closing && target.name === null) {
        return true;
    }

    return target.name === name && (target.type === null || target.type === type);
}

/**
 * Overlay (Modal und Drawer): öffnet per Ereignis, hält den Fokus im Dialog, schließt mit Esc.
 * Öffnen:    $dispatch('milled-open', { name: 'name', type: 'modal' })  oder wie früher $dispatch('milled-modal-open', 'name')
 * Schließen: $dispatch('milled-close', { name: 'name' })  (ohne Namen = alle)
 */
export function overlay({ name = '', type = null } = {}) {
    return {
        name,
        type,
        open: false,
        previous: null,
        init() {
            // Der Zustand "open" darf auch von außen gesetzt werden (x-model / wire:model); Sperre, Fokus und Rückgabe hängen daran.
            this.$watch('open', (isOpen) => {
                if (isOpen) {
                    lockScroll();
                    this.$nextTick(() => {
                        const dialog = this.$refs.dialog;
                        (dialog.querySelector('[autofocus]') ?? focusables(dialog)[0] ?? dialog).focus();
                    });
                } else {
                    unlockScroll();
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
            const target = overlayTarget(event.detail);

            if (target.name === this.name && (target.type === null || target.type === this.type)) {
                this.show();
            }
        },
        onClose(event) {
            const target = overlayTarget(event.detail);

            if (target.name === null || (target.name === this.name && (target.type === null || target.type === this.type))) {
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
