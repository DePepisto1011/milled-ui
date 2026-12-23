/**
 * Milled – Lage der Tooltip-Blase (reine Rechnung, ohne DOM, daher testbar)
 *
 * Was: Prüft, ob die Blase in der gewünschten Richtung (oben oder unten) Platz im Fenster hat, und klappt sonst auf die andere
 *      Seite um. Waagerecht wird die Blase so weit verschoben, dass sie nicht über den Fensterrand ragt (Befund C1-40).
 * Warum: Die Blase sitzt per CSS mittig über dem Auslöser. Am Bildschirmrand (Knopf ganz oben oder ganz links) lief sie sonst
 *        aus dem Bild.
 */

/**
 * @param {{top: number, bottom: number, left: number, width: number}} trigger  Rechteck des Auslösers (getBoundingClientRect)
 * @param {{width: number, height: number}} bubble                              Größe der Blase
 * @param {{width: number, height: number}} viewport                            Fenstergröße
 * @param {'top'|'bottom'} placement  gewünschte Richtung
 * @param {{gap?: number, margin?: number}} [options]  gap = Abstand zum Auslöser, margin = Mindestabstand zum Fensterrand
 * @returns {{placement: 'top'|'bottom', shift: number}}  shift = waagerechte Verschiebung in px (negativ = nach links)
 */
export function tooltipPlacement(trigger, bubble, viewport, placement = 'top', { gap = 8, margin = 8 } = {}) {
    const wanted = placement === 'bottom' ? 'bottom' : 'top';
    const roomAbove = trigger.top - gap - margin;
    const roomBelow = viewport.height - trigger.bottom - gap - margin;
    let side = wanted;

    // Nur umklappen, wenn die andere Seite wirklich Platz hat; sonst bleibt die gewünschte Richtung
    if (wanted === 'top' && roomAbove < bubble.height && roomBelow >= bubble.height) {
        side = 'bottom';
    } else if (wanted === 'bottom' && roomBelow < bubble.height && roomAbove >= bubble.height) {
        side = 'top';
    }

    const left = trigger.left + trigger.width / 2 - bubble.width / 2;
    let shift = 0;
    if (left < margin) {
        shift = margin - left;
    } else if (left + bubble.width > viewport.width - margin) {
        // Breiter als das Fenster: der linke Rand hat Vorrang
        shift = Math.max(margin - left, viewport.width - margin - (left + bubble.width));
    }

    return { placement: side, shift: Math.round(shift) };
}
