/**
 * Milled – Hilfsfunktionen für Drag & Drop (Kanban, Sortierliste)
 */

/**
 * Bestimmt, an welcher Position ein gezogenes Element eingefügt wird.
 * Es kommt vor das erste Element, dessen Mitte unterhalb der Mausposition liegt.
 *
 * @param {{top: number, height: number}[]} rects Rechtecke der bereits vorhandenen Elemente (ohne das gezogene)
 * @param {number} pointerY Mausposition (gleiches Koordinatensystem wie top)
 * @returns {number} Einfügeposition (0 = ganz oben, rects.length = ganz unten)
 */
export function insertionIndex(rects, pointerY) {
    for (let i = 0; i < rects.length; i += 1) {
        if (pointerY < rects[i].top + rects[i].height / 2) {
            return i;
        }
    }
    return rects.length;
}

/**
 * Verschiebt ein Element in einer Liste von einer Position an eine andere (ohne das Original zu verändern).
 * @template T
 * @param {T[]} list
 * @param {number} from
 * @param {number} to  Zielposition in der Liste NACH dem Entfernen des Elements
 * @returns {T[]}
 */
export function moveItem(list, from, to) {
    if (from < 0 || from >= list.length) {
        return [...list];
    }
    const copy = [...list];
    const [item] = copy.splice(from, 1);
    copy.splice(Math.max(0, Math.min(to, copy.length)), 0, item);
    return copy;
}
