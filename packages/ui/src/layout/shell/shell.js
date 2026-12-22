/**
 * Milled – shell (Alpine-Komponente)
 */

import { createOverlay, overlayMatches } from '../../lib/overlay.js';
import { readStored, writeStored } from '../../lib/storage.js';

/** Ab dieser Breite steht die Sidebar fest neben dem Inhalt (shell.css); darunter ist sie ein Off-Canvas-Dialog. */
export const SHELL_DESKTOP = '(min-width: 64rem)';

/**
 * Layout (Seitengerüst): merkt, ob die Sidebar am Desktop eingeklappt ist (im Browser gespeichert).
 * Ereignis "milled-sidebar-collapse" (z. B. vom Sidebar-Knopf) schaltet um.
 *
 * Die Sidebar steht nur einmal im Dokument (Befund C4-04). Unter 64rem wird dieselbe Sidebar zum Off-Canvas-Dialog
 * (compact): Stapel, Fokusfalle, Esc, Scroll-Sperre, Fokus-Rückgabe und inert kommen aus dem Overlay-Kern (lib/overlay.js).
 * Öffnen wie früher der Drawer: Knopf in der Topbar oder der Leiste, milled-open / milled-modal-open mit dem Namen.
 *
 * @param {{collapsible?: boolean, name?: string, sidebar?: string|null}} options  name = Name des Mobil-Menüs, sidebar = id der Sidebar
 */
export function shell({ collapsible = false, name = 'milled-menu', sidebar = null } = {}) {
    const key = 'milled-sidebar-collapsed';
    let layer = null;
    let media = null;
    let onMedia = null;

    return {
        collapsed: collapsible && readStored(key) === '1',
        collapsible,
        /** Unter dem Breakpoint: Sidebar als Off-Canvas */
        compact: false,
        /** Off-Canvas offen */
        menuOpen: false,
        /** id der Sidebar (für aria-controls an Topbar-Knopf) */
        sidebarId: sidebar,
        init() {
            this.$el.dataset.collapsible = collapsible ? 'true' : 'false';
            media = typeof window.matchMedia === 'function' ? window.matchMedia(SHELL_DESKTOP) : null;
            this.compact = media ? !media.matches : false;
            onMedia = () => {
                this.compact = !media.matches;
                // Breiter geworden: das Off-Canvas verschwindet, Sperre und Stapel lösen
                if (!this.compact) {
                    this.closeMenu();
                }
            };
            media?.addEventListener?.('change', onMedia);
            layer = createOverlay({
                name,
                type: 'drawer',
                panel: () => this.$refs.sidebar ?? null,
                layer: () => this.$refs.sidebar ?? null,
                dismiss: () => this.closeMenu(),
                inert: true,
            });
        },
        destroy() {
            media?.removeEventListener?.('change', onMedia);
            layer?.destroy();
        },
        toggle() {
            if (!collapsible) {
                return;
            }
            this.collapsed = !this.collapsed;
            writeStored(key, this.collapsed ? '1' : '0');
        },
        /** Off-Canvas öffnen (nur unter dem Breakpoint). */
        openMenu() {
            if (!this.compact || this.menuOpen || !this.$refs.sidebar) {
                return;
            }
            this.menuOpen = true;
            layer.opened();
            this.$nextTick(() => layer.focusFirst());
        },
        closeMenu() {
            if (!this.menuOpen) {
                return;
            }
            this.menuOpen = false;
            layer.closed();
        },
        // Knopf in der Topbar: am Desktop ein-/ausklappen, auf kleinen Bildschirmen das Mobil-Menü öffnen
        toggleSidebar() {
            if (!this.compact) {
                this.toggle();
            } else if (this.menuOpen) {
                this.closeMenu();
            } else {
                this.openMenu();
            }
        },
        /** milled-open / milled-modal-open: Name des Layouts (Art drawer, wie früher der Drawer des Mobil-Menüs). */
        onOpen(event) {
            if (overlayMatches(event.detail, name, 'drawer')) {
                this.openMenu();
            }
        },
        onClose(event) {
            if (overlayMatches(event.detail, name, 'drawer', true)) {
                this.closeMenu();
            }
        },
        /** Klick auf den Hintergrund: schließt nur, wenn das Off-Canvas zuoberst liegt. */
        outside(event) {
            layer?.outside(event);
        },
        trap(event) {
            if (this.menuOpen) {
                layer?.trap(event);
            }
        },
    };
}
