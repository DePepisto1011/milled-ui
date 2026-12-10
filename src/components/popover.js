/**
 * Milled – popover (Alpine-Komponente)
 */
import { linkTrigger } from '../lib/menu.js';

/** Popover: frei befüllbares Fenster am Auslöser. */
export function popover() {
    return {
        open: false,
        init() {
            const trigger = linkTrigger(this.$refs.trigger, this.$refs.panel, 'dialog');
            this.$watch('open', (value) => trigger?.setAttribute('aria-expanded', String(value)));
        },
        toggle() {
            this.open = !this.open;
        },
        close(returnFocus = false) {
            this.open = false;
            if (returnFocus) {
                this.$refs.trigger?.querySelector('button, a, [tabindex]')?.focus();
            }
        },
    };
}
