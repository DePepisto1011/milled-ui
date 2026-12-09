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
