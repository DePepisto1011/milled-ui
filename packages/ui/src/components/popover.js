/**
 * Milled – popover (Alpine-Komponente)
 */
import { focusables } from '../lib/focus.js';
import { linkTrigger } from '../lib/menu.js';
import { floatInScroll } from './dropdown/dropdown.js';

/** Popover: frei befüllbares Fenster am Auslöser (role="dialog", nicht modal). */
export function popover() {
    return {
        open: false,
        init() {
            // ARIA steht im Server-HTML am Knopf; nur ein Auslöser ohne Knopf im Server-HTML wird hier verbunden.
            const trigger = this.$refs.trigger?.querySelector('button, a[href], [tabindex]');
            if (trigger && !trigger.hasAttribute('aria-haspopup')) {
                linkTrigger(this.$refs.trigger, this.$refs.panel, 'dialog');
                this.$watch('open', (value) => trigger.setAttribute('aria-expanded', String(value)));
            }
        },
        destroy() {
            this.unfloat?.();
        },
        toggle() {
            this.open ? this.close() : this.show();
        },
        /** Öffnen und den Fokus ins Fenster setzen: erstes bedienbares Element oder die Fläche selbst (C3-35). */
        show() {
            this.open = true;
            this.$nextTick(() => {
                const panel = this.$refs.panel;
                if (!panel) {
                    return;
                }
                this.unfloat?.();
                this.unfloat = floatInScroll(this.$el, panel, this.$refs.trigger?.firstElementChild ?? this.$refs.trigger, () => this.close(false));
                (panel.querySelector('[autofocus]') ?? focusables(panel)[0] ?? panel).focus?.();
            });
        },
        close(returnFocus = false) {
            this.open = false;
            this.unfloat?.();
            this.unfloat = null;
            if (returnFocus) {
                this.$refs.trigger?.querySelector('button, a, [tabindex]')?.focus();
            }
        },
        /** Verlässt der Fokus Auslöser und Fenster (Tab), schließt das Popover, statt offen über der Seite zu stehen. */
        leave(event) {
            const next = event?.relatedTarget;
            if (!this.open || !next || this.$el.contains(next)) {
                return;
            }
            this.close(false);
        },
    };
}
