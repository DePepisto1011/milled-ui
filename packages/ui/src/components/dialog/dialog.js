/**
 * Milled – dialog (Alpine-Komponente)
 */
import { createOverlay, overlayMatches, overlayTarget } from '../../lib/overlay.js';

// Früher hier zu Hause, jetzt im Overlay-Kern; bleiben für bestehende Importe erreichbar.
export { overlayMatches, overlayTarget };

/**
 * Overlay (Modal und Drawer): öffnet per Ereignis, hält den Fokus im Dialog, schließt mit Esc.
 * Stapel, Fokusfalle, Scroll-Sperre, Fokus-Rückgabe und inert kommen aus dem Overlay-Kern (lib/overlay.js): Esc und Klick
 * auf den Hintergrund schließen nur das oberste Overlay, das zuletzt geöffnete liegt oben.
 * Öffnen:    $dispatch('milled-open', { name: 'name', type: 'modal' })  oder wie früher $dispatch('milled-modal-open', 'name')
 * Schließen: $dispatch('milled-close', { name: 'name' })  (ohne Namen = alle)
 *
 * @param {{name?: string, type?: string|null, closeable?: boolean}} [options]  closeable = false: Esc und Hintergrund schließen nicht
 */
export function overlay({ name = '', type = null, closeable = true } = {}) {
    let layer = null;

    return {
        name,
        type,
        open: false,
        init() {
            layer = createOverlay({
                name,
                type,
                panel: () => this.$refs.dialog ?? null,
                layer: () => this.$refs.backdrop ?? null,
                dismiss: () => this.hide(),
                escape: () => closeable,
                inert: true,
            });
            // Der Zustand "open" darf auch von außen gesetzt werden (x-model / wire:model); Sperre, Fokus und Rückgabe hängen daran.
            this.$watch('open', (isOpen) => (isOpen ? this.opened() : this.closed()));
            if (this.open) {
                this.opened();
            }
        },
        destroy() {
            layer?.destroy();
        },
        opened() {
            layer.opened();
            this.$nextTick(() => layer.focusFirst());
        },
        closed() {
            if (!layer.isOpen()) {
                return;
            }
            // Fokus zurück auf das Element, das den Dialog geöffnet hat; außerdem das Ereignis "close" melden
            layer.closed();
            this.$root.dispatchEvent(new CustomEvent('close'));
        },
        show() {
            this.open = true;
        },
        hide() {
            this.open = false;
        },
        onOpen(event) {
            if (overlayMatches(event.detail, this.name, this.type)) {
                this.show();
            }
        },
        onClose(event) {
            if (overlayMatches(event.detail, this.name, this.type, true)) {
                this.hide();
            }
        },
        /** Klick auf den Hintergrund: schließt nur, wenn dieses Overlay zuoberst liegt. */
        outside(event) {
            layer?.outside(event);
        },
        trap(event) {
            layer?.trap(event);
        },
    };
}
