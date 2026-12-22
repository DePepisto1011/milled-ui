/**
 * Milled – Fokus-Hilfen für Modal, Drawer und andere Overlays
 *
 * Was: Findet fokussierbare Elemente und berechnet, wohin die Tab-Taste springen soll.
 * Warum: In einem offenen Dialog darf der Fokus nicht nach hinten auf die Seite wandern ("Fokus-Falle"),
 *        sonst verlieren Tastatur- und Screenreader-Nutzer die Orientierung.
 */

/** Selektor für alles, was per Tastatur erreichbar ist. */
export const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
    '[contenteditable="true"]',
].join(',');

/**
 * Alle sichtbaren, fokussierbaren Elemente innerhalb eines Containers.
 * @param {HTMLElement|null} root
 * @returns {HTMLElement[]}
 */
export function focusables(root) {
    if (!root) {
        return [];
    }
    return Array.from(root.querySelectorAll(FOCUSABLE_SELECTOR)).filter((el) => el.offsetParent !== null);
}

/**
 * Berechnet das nächste Fokusziel bei Tab / Shift+Tab (mit Umbruch an den Enden).
 * @param {number} current   Index des aktuell fokussierten Elements (-1 = keines davon)
 * @param {number} length    Anzahl fokussierbarer Elemente
 * @param {boolean} backwards true bei Shift+Tab
 * @returns {number} Index oder -1, wenn es nichts zu fokussieren gibt
 */
export function nextFocusIndex(current, length, backwards = false) {
    if (length === 0) {
        return -1;
    }
    if (current < 0) {
        return backwards ? length - 1 : 0;
    }
    return (current + (backwards ? -1 : 1) + length) % length;
}

/**
 * Fokus-Falle: hält Tab und Shift+Tab innerhalb von root (mit Umbruch an den Enden). Andere Tasten bleiben unberührt.
 * Gibt es in root nichts Fokussierbares, bekommt root selbst den Fokus (braucht dann tabindex="-1").
 *
 * @param {HTMLElement|null} root
 * @param {KeyboardEvent} event
 * @param {Document} [doc]
 */
export function trapFocus(root, event, doc = globalThis.document) {
    if (!root) {
        return;
    }
    cycleFocus(focusables(root), event, root, doc);
}

/**
 * Fokus-Falle über eine feste Liste: Tab und Shift+Tab wandern nur zwischen items (mit Umbruch an den Enden), z. B. zwischen
 * dem Menü-Knopf in der Kopfzeile und den Links eines Handy-Menüs, das am Ende des body liegt.
 *
 * @param {HTMLElement[]} items     fokussierbare Elemente in Tab-Reihenfolge
 * @param {KeyboardEvent} event
 * @param {HTMLElement|null} [fallback] bekommt den Fokus, wenn items leer ist
 * @param {Document} [doc]
 */
export function cycleFocus(items, event, fallback = null, doc = globalThis.document) {
    if (event.key !== 'Tab') {
        return;
    }
    event.preventDefault();
    const next = nextFocusIndex(items.indexOf(doc.activeElement), items.length, event.shiftKey);
    (items[next] ?? fallback)?.focus();
}

/**
 * Ziel für Pfeiltasten in einer Gruppe von Knöpfen (z. B. Action Bar): Schritt vor/zurück mit Umbruch, 'first'/'last' für Pos1/Ende.
 * @param {number} current  Index des aktuell fokussierten Elements (-1 = keines davon)
 * @param {number|'first'|'last'} direction
 * @param {number} length
 * @returns {number} Index oder -1, wenn es nichts zu fokussieren gibt
 */
export function stepIndex(current, direction, length) {
    if (length === 0) {
        return -1;
    }
    if (direction === 'first') {
        return 0;
    }
    if (direction === 'last') {
        return length - 1;
    }
    return nextFocusIndex(current, length, Number(direction) < 0);
}
