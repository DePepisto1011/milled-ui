/**
 * Milled – tooltip (Alpine-Komponente "milledTooltip")
 *
 * Was: Die Blase erscheint per CSS bei Hover und Fokus. Diese Komponente ergänzt nur zwei Dinge:
 *      - Escape blendet die Blase aus, bis Zeiger oder Fokus neu hineinkommen (WCAG 1.4.13, Befund C1-04).
 *      - Beim Einblenden wird gemessen: Ohne Platz in der gewünschten Richtung klappt die Blase auf die andere Seite, am
 *        Fensterrand rückt sie waagerecht nach innen (Befund C1-40, Rechnung in lib/tooltip.js).
 * Ohne JavaScript bleibt der Tooltip ein reiner CSS-Tooltip in der Richtung aus dem Server-HTML.
 */
import { tooltipPlacement } from '../lib/tooltip.js';

/**
 * @param {'top'|'bottom'} placement  gewünschte Richtung (Prop placement)
 */
export function tooltip(placement = 'top') {
    return {
        dismissed: false,
        wanted: placement === 'bottom' ? 'bottom' : 'top',
        placement: placement === 'bottom' ? 'bottom' : 'top',
        shift: 0,
        frame: null,

        /** Zeiger oder Fokus kommen hinein: wieder zeigen und die Lage für die jetzt sichtbare Blase berechnen. */
        show() {
            this.dismissed = false;
            cancelAnimationFrame(this.frame);
            // Erst im nächsten Bild ist die Blase per :hover bzw. :focus-within sichtbar und messbar
            this.frame = requestAnimationFrame(() => this.place());
        },

        place() {
            const bubble = this.$root.querySelector('.milled-tooltip__bubble');
            if (!bubble || !bubble.offsetWidth) {
                return;
            }
            const result = tooltipPlacement(
                this.$root.getBoundingClientRect(),
                { width: bubble.offsetWidth, height: bubble.offsetHeight },
                { width: document.documentElement.clientWidth, height: window.innerHeight },
                this.wanted,
            );
            this.placement = result.placement;
            this.shift = result.shift;
        },

        destroy() {
            cancelAnimationFrame(this.frame);
        },
    };
}
