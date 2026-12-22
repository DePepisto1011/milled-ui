/**
 * Milled – nav group (Alpine-Komponente)
 */
import { SHELL_DESKTOP } from '../shell/shell.js';

/**
 * Navigationsgruppe: klappt Unterpunkte auf (open). Ist ein Unterpunkt die aktuelle Seite, ist die Gruppe beim Laden offen.
 * In einer eingeklappten Sidebar erscheinen die Unterpunkte stattdessen als Liste neben dem Symbol (flyout);
 * ein Klick daneben, Esc oder die Wahl eines Unterpunkts schließt sie.
 */
export function navGroup({ open = false } = {}) {
    return {
        open,
        flyout: false,
        init() {
            if (this.$root.querySelector('.milled-nav-group__items [aria-current="page"]')) {
                this.open = true;
            }
        },
        /** Schwebende Liste nur in der eingeklappten Sidebar am Desktop; im Off-Canvas (unter 64rem) klappt die Gruppe auf. */
        floating() {
            return !!this.$root.closest('.milled-shell[data-collapsed="true"] .milled-shell__sidebar') && window.matchMedia?.(SHELL_DESKTOP).matches !== false;
        },
        toggle() {
            if (this.floating()) {
                this.flyout = !this.flyout;
                if (this.flyout) {
                    this.$nextTick(() => this.$root.querySelector('.milled-nav-group__items a, .milled-nav-group__items button')?.focus());
                }
            } else {
                this.open = !this.open;
            }
        },
        expanded() {
            return this.floating() ? this.flyout : this.open;
        },
        closeFlyout(focusTrigger = false) {
            if (!this.flyout) {
                return;
            }
            this.flyout = false;
            if (focusTrigger) {
                this.$refs.trigger?.focus();
            }
        },
    };
}
