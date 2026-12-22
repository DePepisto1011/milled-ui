/**
 * Milled – Hilfen für Diagramme (ohne DOM, testbar)
 *
 * Was: (1) Maßstab zwischen gezeichneter Breite und viewBox-Breite, damit Achsenbeschriftungen im SVG immer
 *          ungefähr in der Schriftstufe 2xs (11 px) erscheinen, egal wie breit das Diagramm ist (Befund C5-15).
 *      (2) Tastatur: welcher Wert nach einem Tastendruck aktiv ist (Pfeile, Home, End, Esc; Befunde C5-16, C5-20, C5-22).
 */

/**
 * Maßstab gezeichnete Breite / viewBox-Breite. Nach unten begrenzt, damit die Schrift in sehr schmalen Diagrammen
 * nicht so groß wird, dass sie den Rand (Platz der y-Achse) sprengt; dann wird sie etwas kleiner als 11 px.
 *
 * @param {number} renderedWidth Breite des SVG auf dem Bildschirm in px
 * @param {number} viewBoxWidth  Breite der viewBox (Einheiten der Zeichenfläche)
 * @param {number} [min=0.6]     kleinster Maßstab
 * @returns {number} 1 bei fehlenden Angaben
 */
export function chartScale(renderedWidth, viewBoxWidth, min = 0.6) {
    if (!(renderedWidth > 0) || !(viewBoxWidth > 0)) {
        return 1;
    }
    return Math.round(Math.max(min, renderedWidth / viewBoxWidth) * 1000) / 1000;
}

/**
 * Nächster aktiver Wert nach einem Tastendruck.
 *
 * @param {number|null} current aktiver Index (null = keiner)
 * @param {string} key          KeyboardEvent.key
 * @param {number} count        Anzahl der Werte
 * @param {boolean} [wrap=false] true = am Ende wieder vorn beginnen (Radar und runde Diagramme sind ein Kreis)
 * @returns {number|null|undefined} neuer Index, null = schließen (Esc), undefined = Taste nicht zuständig
 */
export function stepIndex(current, key, count, wrap = false) {
    if (!(count > 0)) {
        return undefined;
    }
    switch (key) {
        case 'ArrowRight':
        case 'ArrowDown':
            if (current === null) {
                return 0;
            }
            return wrap ? (current + 1) % count : Math.min(count - 1, current + 1);
        case 'ArrowLeft':
        case 'ArrowUp':
            if (current === null) {
                return count - 1;
            }
            return wrap ? (current - 1 + count) % count : Math.max(0, current - 1);
        case 'Home':
            return 0;
        case 'End':
            return count - 1;
        case 'Escape':
            return current === null ? undefined : null;
        default:
            return undefined;
    }
}
