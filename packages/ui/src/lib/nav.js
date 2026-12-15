/**
 * Milled – reine Hilfsfunktionen für Navigationen (ohne Alpine, daher leicht testbar)
 */

/**
 * Nächster Verlauf der Ebenen im Handy-Menü (Drill-down).
 * "open" öffnet eine Unterebene (eine schon offene wird nicht doppelt eingetragen, tiefere Ebenen fallen weg),
 * "back" geht eine Ebene zurück, "reset" springt zur obersten Ebene.
 *
 * @param {string[]} stack  Offene Ebenen von außen nach innen
 * @param {'open'|'back'|'reset'} action
 * @param {string} [name]   Name der Ebene bei "open"
 * @returns {string[]}
 */
export function nextNavStack(stack, action, name = '') {
    if (action === 'reset') {
        return [];
    }
    if (action === 'back') {
        return stack.slice(0, -1);
    }
    const index = stack.indexOf(name);
    return index === -1 ? [...stack, name] : stack.slice(0, index + 1);
}
