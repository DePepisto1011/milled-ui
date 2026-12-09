/**
 * Milled – reine Hilfsfunktionen für Toast und Tabelle (ohne Alpine, daher testbar)
 */

/**
 * Fügt eine Meldung zur Toast-Liste hinzu. Ist die Liste voll, fliegt die älteste raus.
 * @param {object[]} items  Aktuelle Meldungen
 * @param {object} toast    Neue Meldung (title, message, variant, timeout …)
 * @param {number} max      Höchstzahl gleichzeitig sichtbarer Meldungen
 * @returns {object[]} Neue Liste (Original bleibt unverändert)
 */
export function pushToast(items, toast, max = 4) {
    const next = [...items, toast];
    return next.length > max ? next.slice(next.length - max) : next;
}

/** Entfernt eine Meldung anhand ihrer ID. */
export function removeToast(items, id) {
    return items.filter((item) => item.id !== id);
}

const NUMBER_LIKE = /^-?\d+([.,]\d+)?$/;

/**
 * Vergleicht zwei Zellwerte für die Sortierung.
 * Zahlen werden als Zahlen verglichen ("10" nach "9"), Text sprachgerecht, leere Werte kommen immer zuletzt.
 * @returns {number} negativ, 0 oder positiv
 */
export function compareValues(a, b, direction = 'asc') {
    const x = String(a ?? '').trim();
    const y = String(b ?? '').trim();
    if (x === '' && y === '') {
        return 0;
    }
    // Leere Werte stehen unabhängig von der Richtung am Ende.
    if (x === '') {
        return 1;
    }
    if (y === '') {
        return -1;
    }
    let result;
    if (NUMBER_LIKE.test(x) && NUMBER_LIKE.test(y)) {
        result = parseFloat(x.replace(',', '.')) - parseFloat(y.replace(',', '.'));
    } else {
        result = x.localeCompare(y, 'de', { numeric: true, sensitivity: 'base' });
    }
    return direction === 'desc' ? -result : result;
}

/**
 * Sortiert Einträge der Form {value, ...} stabil nach value.
 * @returns {object[]} Neue, sortierte Liste
 */
export function sortRows(rows, direction = 'asc') {
    return rows
        .map((row, index) => ({ row, index }))
        .sort((p, q) => compareValues(p.row.value, q.row.value, direction) || p.index - q.index)
        .map((entry) => entry.row);
}

/** Prüft, ob Text einen Suchbegriff enthält (Groß-/Kleinschreibung egal, leerer Begriff = immer ja). */
export function matchesQuery(text, query) {
    const term = String(query ?? '').trim().toLowerCase();
    return term === '' || String(text ?? '').toLowerCase().includes(term);
}
