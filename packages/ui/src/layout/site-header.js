/**
 * Milled - site header (Alpine-Komponente): Kopfzeile einer Webseite mit Handy-Menü
 */
import { cycleFocus, focusables } from '../lib/focus.js';
import { lockScroll, unlockScroll } from '../lib/scroll-lock.js';

/** Ab dieser Breite zeigt die Kopfzeile die normale Navigation, das Handy-Menü ist dann ausgeblendet (site-header.css). */
const DESKTOP = '(min-width: 768px)';

/**
 * Kopfzeile: merkt sich, ob das Handy-Menü offen ist (open, per x-model an <milled:menu-toggle> gekoppelt) und ob die Seite
 * gescrollt ist (floating). Liegt das Handy-Menü als Overlay am Ende des body (overlay), verhält es sich beim Öffnen wie
 * ein Dialog: Fokus auf den ersten Link, Tab wandert nur zwischen Menü-Knopf und Menü, die Seite dahinter scrollt nicht.
 * Esc schließt (Kopfzeile), der Menü-Knopf holt den Fokus dabei zurück.
 *
 * @param {{floating?: boolean, overlay?: boolean, menu?: string|null}} [options]  menu = id des Handy-Menüs
 */
export function siteHeader({ floating = false, overlay = false, menu = null } = {}) {
    return {
        open: false,
        scrolled: false,
        locked: false,
        init() {
            if (floating) {
                this.scrolled = window.scrollY > 8;
            }
            if (overlay) {
                this.$watch('open', (isOpen) => (isOpen ? this.opened() : this.closed()));
            }
        },
        destroy() {
            this.release();
        },
        /** Handy-Menü und Menü-Knopf; ohne Alpine-Magie, weil trap() auch aus dem Menü-Knopf (eigenes x-data) aufgerufen wird. */
        panel() {
            return menu ? document.getElementById(menu) : null;
        },
        toggleButton() {
            return menu ? document.querySelector(`[aria-controls="${menu}"]`) : null;
        },
        opened() {
            if (!this.locked) {
                lockScroll();
                this.locked = true;
            }
            this.$nextTick(() => {
                this.place();
                focusables(this.panel())[0]?.focus();
            });
        },
        closed() {
            this.release();
            // Lag der Fokus im Menü (das jetzt verschwindet), geht er zurück auf den Menü-Knopf
            const panel = this.panel();
            const active = document.activeElement;
            if (!active || active === document.body || panel?.contains(active)) {
                this.toggleButton()?.focus();
            }
        },
        release() {
            if (this.locked) {
                unlockScroll();
                this.locked = false;
            }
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
            const toggle = this.toggleButton();
            cycleFocus([toggle, ...focusables(this.panel())].filter(Boolean), event, toggle);
        },
    };
}
