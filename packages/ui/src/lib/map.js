/**
 * Milled - Karte: reine Rechenfunktionen (ohne Browser, daher testbar)
 *
 * Ein Ausschnitt ("view") ist ein Rechteck { x, y, w, h } in den Mercator-Einheiten der Karte (siehe tools/build-maps.mjs).
 * bounds ist das Rechteck der ganzen Karte; der Ausschnitt bleibt immer darin und behält sein Seitenverhältnis.
 */

/** Ausschnitt in die Grenzen schieben (ist er breiter als die Karte, wird er mittig daraufgelegt). */
export function clampView(view, bounds) {
    const x = view.w >= bounds.w ? bounds.x + (bounds.w - view.w) / 2 : Math.min(Math.max(view.x, bounds.x), bounds.x + bounds.w - view.w);
    const y = view.h >= bounds.h ? bounds.y + (bounds.h - view.h) / 2 : Math.min(Math.max(view.y, bounds.y), bounds.y + bounds.h - view.h);
    return { x, y, w: view.w, h: view.h };
}

/**
 * Vergrößern oder verkleinern, wobei ein Punkt (focus, in Karteneinheiten) an seiner Stelle im Bild bleibt.
 *
 * @param {{x:number,y:number,w:number,h:number}} view
 * @param {number} factor  größer als 1 = hineinzoomen
 * @param {{x:number,y:number}} focus
 * @param {{x:number,y:number,w:number,h:number}} bounds
 * @param {number} minWidth  kleinste erlaubte Breite des Ausschnitts (stärkster Zoom)
 */
export function zoomView(view, factor, focus, bounds, minWidth) {
    const ratio = view.w / view.h;
    // Breiter als die Karte oder höher als die Karte geht nicht: dann ist es der ganze Ausschnitt
    const maxWidth = Math.min(bounds.w, bounds.h * ratio);
    const w = Math.min(Math.max(view.w / factor, minWidth), maxWidth);
    const scale = w / view.w;
    return clampView({ x: focus.x - (focus.x - view.x) * scale, y: focus.y - (focus.y - view.y) * scale, w, h: w / ratio }, bounds);
}

/** Verschieben um dx, dy Karteneinheiten. */
export function panView(view, dx, dy, bounds) {
    return clampView({ ...view, x: view.x + dx, y: view.y + dy }, bounds);
}

/** Lage eines Punktes im Ausschnitt in Prozent (0 bis 100; außerhalb des Bildes weniger als 0 oder mehr als 100). */
export function markerPercent(x, y, view) {
    return { left: ((x - view.x) / view.w) * 100, top: ((y - view.y) / view.h) * 100 };
}

/** Zoomstufe eines Ausschnitts: 1 zeigt die ganze Breite der Karte, jede Stufe halbiert sie. */
export function zoomLevel(view, bounds) {
    return Math.round((Math.log2(bounds.w / view.w) + 1) * 100) / 100;
}

/** Karteneinheiten zu einem Punkt auf der Karte, gegeben die Lage in Pixeln im Kartenfeld. */
export function pointAt(view, rect, clientX, clientY) {
    return { x: view.x + ((clientX - rect.left) / rect.width) * view.w, y: view.y + ((clientY - rect.top) / rect.height) * view.h };
}
