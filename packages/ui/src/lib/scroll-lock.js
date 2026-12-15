/**
 * Milled – Scroll-Sperre für Overlays (Modal, Drawer, Suche)
 *
 * Was: Sperrt das Scrollen der Seite, solange ein Overlay offen ist, ohne dass die Seite dabei springt.
 * Warum: Mit overflow: hidden verschwindet der Scrollbalken, die Seite wird um dessen Breite breiter und alles rutscht beim
 *        Öffnen und Schließen zur Seite. Darum merkt sich die Sperre die Breite des Balkens (innerWidth - clientWidth) und
 *        hält den Platz frei: mit scrollbar-gutter, in älteren Browsern mit einem Innenabstand rechts. Systeme mit
 *        schwebenden Balken (Mac, Handy) haben keinen und bleiben unberührt.
 *        Mehrere Overlays gleichzeitig zählen mit: erst das letzte Entsperren hebt die Sperre auf.
 */
let locks = 0;

/**
 * Sperrt das Scrollen (Aufrufe zählen mit).
 *
 * @param {Document} [doc]
 * @param {Window} [win]
 */
export function lockScroll(doc = document, win = window) {
    locks += 1;
    if (locks > 1) {
        return;
    }
    const root = doc.documentElement;
    // Breite des Scrollbalkens, bevor die Sperre ihn entfernt
    const gap = Math.max(0, win.innerWidth - root.clientWidth);
    root.style.setProperty('--milled-scrollbar-gap', `${gap}px`);
    root.classList.toggle('milled-scroll-lock--gutter', gap > 0);
    root.classList.add('milled-scroll-lock');
}

/**
 * Hebt eine Sperre auf; erst die letzte gibt die Seite wieder frei.
 *
 * @param {Document} [doc]
 */
export function unlockScroll(doc = document) {
    if (locks === 0) {
        return;
    }
    locks -= 1;
    if (locks > 0) {
        return;
    }
    const root = doc.documentElement;
    root.classList.remove('milled-scroll-lock', 'milled-scroll-lock--gutter');
    root.style.removeProperty('--milled-scrollbar-gap');
}

/** Anzahl aktiver Sperren (für Tests). */
export function activeLocks() {
    return locks;
}
