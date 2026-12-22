/**
 * Milled - site header (Alpine-Komponente): Kopfzeile einer Webseite mit Handy-Menü
 */
import { focusables } from '../lib/focus.js';
import { createOverlay } from '../lib/overlay.js';

/** Ab dieser Breite zeigt die Kopfzeile die normale Navigation, das Handy-Menü ist dann ausgeblendet (site-header.css). */
const DESKTOP = '(min-width: 768px)';

/**
 * Kopfzeile: merkt sich, ob das Handy-Menü offen ist (open, per x-model an <milled:menu-toggle> gekoppelt) und ob die Seite
 * gescrollt ist (floating). Liegt das Handy-Menü als Overlay am Ende des body (overlay), verhält es sich beim Öffnen wie
 * ein Dialog: Fokus auf den ersten Link, Tab wandert nur zwischen Menü-Knopf und Menü, die Seite dahinter scrollt nicht.
 * Esc schließt (Kopfzeile), der Menü-Knopf holt den Fokus dabei zurück. Stapel, Sperre, Esc und Fokus-Rückgabe kommen aus
 * dem Overlay-Kern (lib/overlay.js): liegt darüber z. B. die Suche, schließt Esc zuerst nur diese.
 *
 * @param {{floating?: boolean, overlay?: boolean, menu?: string|null}} [options]  menu = id des Handy-Menüs
 */
export function siteHeader({ floating = false, overlay = false, menu = null } = {}) {
    let layer = null;

    return {
        open: false,
        scrolled: false,
        init() {
            if (floating) {
                this.scrolled = window.scrollY > 8;
            }
            if (overlay) {
                // Kein inert: der Menü-Knopf in der Leiste bleibt erreichbar (Tab wandert zwischen ihm und dem Menü)
                layer = createOverlay({
                    name: menu,
                    type: 'menu',
                    panel: () => this.panel(),
                    layer: () => null,
                    focusItems: () => [this.toggleButton(), ...focusables(this.panel())],
                    dismiss: () => (this.open = false),
                });
                this.$watch('open', (isOpen) => (isOpen ? this.opened() : this.closed()));
            }
        },
        destroy() {
            layer?.destroy();
        },
        /** Handy-Menü und Menü-Knopf; ohne Alpine-Magie, weil trap() auch aus dem Menü-Knopf (eigenes x-data) aufgerufen wird. */
        panel() {
            return menu ? document.getElementById(menu) : null;
        },
        toggleButton() {
            return menu ? document.querySelector(`[aria-controls="${menu}"]`) : null;
        },
        opened() {
            // Der Fokus geht beim Schließen immer auf den Menü-Knopf zurück (auch wenn per x-model von außen geöffnet)
            layer?.opened(this.toggleButton());
            this.$nextTick(() => {
                this.place();
                focusables(this.panel())[0]?.focus();
            });
        },
        closed() {
            // Lag der Fokus im Menü (das jetzt verschwindet), geht er zurück auf den Menü-Knopf
            layer?.closed();
        },
        /** Oberkante des Overlays = Unterkante der Leiste. */
        place() {
            const panel = this.panel();
            if (overlay && panel) {
                panel.style.setProperty('--milled-site-header-bottom', `${Math.max(0, this.$root.getBoundingClientRect().bottom)}px`);
            }
        },
        onScroll() {
            if (floating) {
                this.scrolled = window.scrollY > 8;
            }
            if (overlay && this.open) {
                this.place();
            }
        },
        /** Wird das Fenster breiter als das Handy-Layout, verschwindet das Menü: dann schließen (Sperre lösen). */
        onResize() {
            if (!this.open) {
                return;
            }
            if (window.matchMedia(DESKTOP).matches) {
                this.open = false;
                return;
            }
            this.place();
        },
        /** Tab und Shift+Tab bleiben zwischen Menü-Knopf und den Links des offenen Overlays. */
        trap(event) {
            if (!overlay || !this.open) {
                return;
            }
            layer?.trap(event);
        },
    };
}
