/**
 * Milled – shell (Alpine-Komponente)
 */

import { readStored, writeStored } from '../../lib/storage.js';

/**
 * Layout (Seitengerüst): merkt, ob die Sidebar am Desktop eingeklappt ist (im Browser gespeichert).
 * Ereignis "milled-sidebar-collapse" (z. B. vom Sidebar-Knopf) schaltet um.
 *
 * @param {{collapsible?: boolean, name?: string}} options  name = Name des Mobil-Menüs (Drawer)
 */
export function shell({ collapsible = false, name = 'milled-menu' } = {}) {
    const key = 'milled-sidebar-collapsed';
    return {
        collapsed: collapsible && readStored(key) === '1',
        collapsible,
        init() {
            this.$el.dataset.collapsible = collapsible ? 'true' : 'false';
        },
        toggle() {
            if (!collapsible) {
                return;
            }
            this.collapsed = !this.collapsed;
            writeStored(key, this.collapsed ? '1' : '0');
        },
        // Knopf in der Topbar: am Desktop ein-/ausklappen, auf kleinen Bildschirmen das Mobil-Menü öffnen
        toggleSidebar() {
            if (window.matchMedia('(min-width: 64rem)').matches) {
                this.toggle();
            } else {
                window.dispatchEvent(new CustomEvent('milled-modal-open', { detail: name }));
            }
        },
    };
}
