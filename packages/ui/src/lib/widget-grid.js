/**
 * Milled – Widget-Raster: reine Hilfen (ohne DOM, testbar)
 *
 * Was: Breite prüfen, gespeichertes Layout lesen, Namen für neue Spalten finden, Texte mit Platzhaltern füllen.
 * Warum: Die Logik stand früher inline im x-data der Blade-Datei (Befund C5-38) und ließ sich nicht testen.
 *
 * Layout (localStorage milled-widget-grid-{name}): { columns: { id: { span, widgets: [id] } }, removed: [id], catalog: [id] }
 */

/**
 * Breite in Spalten von 12; ungültige Werte ergeben fallback.
 *
 * @param {unknown} value
 * @param {number|null} [fallback=null]
 * @returns {number|null}
 */
export function clampSpan(value, fallback = null) {
    const number = typeof value === 'number' ? value : parseInt(String(value ?? ''), 10);
    return Number.isInteger(number) && number >= 1 && number <= 12 ? number : fallback;
}

/**
 * Gespeichertes Layout lesen; null bei fehlendem oder kaputtem Wert. Unbekannte Felder fallen weg.
 *
 * @param {string|null|object} raw JSON-Text oder bereits gelesenes Objekt
 * @returns {{columns: Object<string, {span: number|null, widgets: string[]}>, removed: string[], catalog: string[]}|null}
 */
export function parseLayout(raw) {
    let data = raw;
    if (typeof raw === 'string') {
        try {
            data = JSON.parse(raw);
        } catch {
            return null;
        }
    }
    if (!data || typeof data !== 'object' || Array.isArray(data)) {
        return null;
    }
    const strings = (list) => (Array.isArray(list) ? list.filter((item) => typeof item === 'string' && item !== '') : []);
    const columns = {};
    if (data.columns && typeof data.columns === 'object' && !Array.isArray(data.columns)) {
        for (const [id, column] of Object.entries(data.columns)) {
            columns[id] = { span: clampSpan(column?.span), widgets: strings(column?.widgets) };
        }
    }
    return { columns, removed: strings(data.removed), catalog: strings(data.catalog) };
}

/**
 * Name für eine neue Spalte: spalte-{n}, der weder vorhanden noch als entfernt gemerkt ist.
 *
 * @param {string[]} existing
 * @param {string[]} [removed=[]]
 * @returns {string}
 */
export function nextColumnId(existing, removed = []) {
    const taken = new Set([...existing, ...removed]);
    let n = existing.length + 1;
    while (taken.has(`spalte-${n}`)) {
        n++;
    }
    return `spalte-${n}`;
}

/**
 * Text mit Platzhaltern (:name) füllen; unbekannte Schlüssel ergeben den Schlüssel selbst.
 *
 * @param {Object<string, string>} texts
 * @param {string} key
 * @param {Object<string, string|number>} [params]
 * @returns {string}
 */
export function message(texts, key, params = {}) {
    let text = texts?.[key] ?? key;
    for (const [name, value] of Object.entries(params)) {
        text = text.replaceAll(`:${name}`, String(value));
    }
    return text;
}
