/**
 * Milled – shell (Alpine-Komponente)
 */

/**
 * Layout (Seitengerüst): merkt, ob die Sidebar am Desktop eingeklappt ist (im Browser gespeichert).
 * Ereignis "milled-sidebar-collapse" (z. B. vom Sidebar-Knopf) schaltet um.
 */
export function shell({ collapsible = false } = {}) {
    const key = 'milled-sidebar-collapsed';
    return {
        collapsed: collapsible && localStorage.getItem(key) === '1',
        collapsible,
        init() {
            this.$el.dataset.collapsible = collapsible ? 'true' : 'false';
        },
        toggle() {
            if (!collapsible) {
                return;
            }
            this.collapsed = !this.collapsed;
            localStorage.setItem(key, this.collapsed ? '1' : '0');
        },
    };
}
