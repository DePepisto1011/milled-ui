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

/**
 * Roving Focus in einer Reihe gleichartiger Auslöser (Tabs, Akkordeon): Ziel-Index für eine Taste.
 * Waagerecht gelten ←/→, senkrecht ↑/↓ (beides umlaufend), dazu Home und End. Andere Tasten ergeben null.
 *
 * @param {string} key  event.key
 * @param {number} index  aktueller Index (-1 = keiner fokussiert)
 * @param {number} count  Anzahl bedienbarer Auslöser
 * @param {'horizontal'|'vertical'} [orientation]
 * @returns {number|null}
 */
export function nextRovingIndex(key, index, count, orientation = 'horizontal') {
    if (count < 1) {
        return null;
    }
    if (key === 'Home') {
        return 0;
    }
    if (key === 'End') {
        return count - 1;
    }
    const steps = orientation === 'vertical' ? { ArrowDown: 1, ArrowUp: -1 } : { ArrowRight: 1, ArrowLeft: -1 };
    if (!(key in steps)) {
        return null;
    }
    const from = index < 0 ? (steps[key] > 0 ? -1 : 0) : index;
    return (from + steps[key] + count) % count;
}

/**
 * Klick auf den Auslöser eines Nav-Menüs (Befund C4-36). Hat die Maus das Panel gerade per Überfahren geöffnet, ist der
 * Klick eine Bestätigung: das Panel bleibt offen (sonst "flackert" es sofort wieder zu). Erst der nächste Klick schließt.
 *
 * @param {{open: boolean, openedByHover: boolean}} state
 * @returns {{open: boolean, openedByHover: boolean}}
 */
export function nextNavMenuToggle({ open, openedByHover }) {
    if (open && openedByHover) {
        return { open: true, openedByHover: false };
    }
    return { open: !open, openedByHover: false };
}
