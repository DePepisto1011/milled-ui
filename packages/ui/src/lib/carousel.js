/**
 * Milled – Autoplay im Carousel (Zustände ohne DOM, testbar)
 *
 * Zwei getrennte Gründe zum Anhalten: userPaused (Knopf "Anhalten" oder eigene Bedienung, bleibt bestehen) und die
 * vorübergehende Pause, solange Maus (hovered) oder Fokus (focused) im Carousel liegen. Der Timer wechselt die Folie
 * nur, wenn keiner der beiden Gründe gilt (WCAG 2.2.2).
 */

/**
 * @typedef {{userPaused: boolean, hovered: boolean, focused: boolean}} AutoplayState
 */

/**
 * Darf der Timer jetzt zur nächsten Folie wechseln?
 *
 * @param {AutoplayState} state
 * @returns {boolean}
 */
export function autoplayRuns({ userPaused, hovered, focused }) {
    return !userPaused && !hovered && !focused;
}

/**
 * Zustand nach einem Klick auf den Knopf Anhalten/Abspielen. Abspielen ist eine ausdrückliche Bitte: es hebt auch die
 * Pause durch Maus und Fokus auf (der Knopf selbst liegt ja im Carousel). Betritt man das Carousel danach erneut, gilt sie wieder.
 *
 * @param {AutoplayState} state
 * @returns {AutoplayState}
 */
export function toggleAutoplay(state) {
    if (state.userPaused) {
        return { userPaused: false, hovered: false, focused: false };
    }
    return { ...state, userPaused: true };
}

/**
 * Ansage der Position, z. B. „Folie 3 von 8“ (Vorlage aus milled::milled.carousel.slide_of mit :current und :total).
 *
 * @param {string} template
 * @param {number} index Index der aktuellen Folie ab 0
 * @param {number} total Anzahl der Folien
 * @returns {string} leer ohne Folien
 */
export function slideAnnouncement(template, index, total) {
    if (!(total > 0)) {
        return '';
    }
    return String(template).replaceAll(':current', String(index + 1)).replaceAll(':total', String(total));
}
