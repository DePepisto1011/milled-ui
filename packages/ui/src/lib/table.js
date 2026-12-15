/**
 * Milled – reine Hilfsfunktionen für die Tabelle (Spalten, Filter) und schwebende Menüs
 *
 * Was: Berechnungen ohne DOM-Zugriff, damit sie sich mit node:test prüfen lassen.
 */

/** Spalten-Schlüssel aus einer Beschriftung, z. B. "Erstellt am" → "erstellt-am". */
export function columnKey(label, index = 0) {
    const key = String(label ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/ß/g, 'ss')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '');
    return key || `spalte-${index + 1}`;
}

/**
 * Unterschiedliche Werte einer Spalte mit Anzahl, sprachgerecht sortiert (für automatische Filter-Optionen).
 *
 * @param {string[]} values
 * @returns {{value: string, label: string, count: number}[]}
 */
export function uniqueValues(values) {
    const counts = new Map();
    for (const value of values) {
        const text = String(value ?? '').trim();
        if (text !== '') {
            counts.set(text, (counts.get(text) ?? 0) + 1);
        }
    }
    return [...counts.entries()]
        .sort(([a], [b]) => a.localeCompare(b, 'de', { numeric: true, sensitivity: 'base' }))
        .map(([value, count]) => ({ value, label: value, count }));
}

/**
 * Passt eine Zeile zu allen aktiven Filtern? Innerhalb eines Filters gilt "oder", zwischen Filtern "und".
 *
 * @param {Record<string, string>} rowValues  Wert der Zeile je Spalten-Schlüssel
 * @param {Record<string, string[]>} filters   gewählte Werte je Spalten-Schlüssel (leer = kein Filter)
 */
export function rowMatchesFilters(rowValues, filters) {
    return Object.entries(filters).every(([key, selected]) => !selected?.length || selected.includes(rowValues[key] ?? ''));
}

/**
 * CSS, das ausgeblendete Spalten einer Tabelle versteckt. Über CSS statt am Element, damit es auch für Zeilen gilt,
 * die später dazukommen (z. B. nach einem Livewire-Update).
 *
 * @param {string} id          Wert von data-milled-table am Tabellen-Container
 * @param {number[]} indexes   Spaltennummern ab 0
 */
export function hiddenColumnsCss(id, indexes) {
    if (!indexes.length) {
        return '';
    }
    const selectors = indexes.map((i) => `[data-milled-table="${id}"] .milled-table tr > :nth-child(${i + 1})`);
    return `${selectors.join(',\n')} { display: none; }`;
}

/**
 * Position eines Menüs mit position: fixed am Auslöser (für Menüs in Bereichen, die überlaufenden Inhalt abschneiden,
 * z. B. eine horizontal scrollende Tabelle). Klappt nach oben, wenn unten kein Platz ist, und bleibt im Fenster.
 *
 * @param {{top: number, bottom: number, left: number, right: number}} trigger  Rechteck des Auslösers
 * @param {{width: number, height: number}} menu                                 Größe des Menüs
 * @param {{width: number, height: number}} viewport                             Fenstergröße
 * @param {string} placement  bottom-start | bottom-end | top-start | top-end | right-start
 * @returns {{top: number, left: number}}
 */
export function floatingPosition(trigger, menu, viewport, placement = 'bottom-start', gap = 6) {
    const margin = 8;
    const alignEnd = placement.endsWith('-end');
    let left = alignEnd ? trigger.right - menu.width : trigger.left;
    let top = placement.startsWith('top') ? trigger.top - gap - menu.height : trigger.bottom + gap;

    // Unten kein Platz, oben schon: nach oben klappen (und umgekehrt)
    if (top + menu.height > viewport.height - margin && trigger.top - gap - menu.height >= margin) {
        top = trigger.top - gap - menu.height;
    } else if (top < margin) {
        top = trigger.bottom + gap;
    }
    left = Math.max(margin, Math.min(left, viewport.width - menu.width - margin));
    top = Math.max(margin, Math.min(top, viewport.height - menu.height - margin));
    return { top: Math.round(top), left: Math.round(left) };
}

/**
 * Auswahl einer Zeile umschalten.
 *
 * @param {string[]} selected  bisher gewählte Schlüssel
 * @param {string} key         Schlüssel der Zeile
 * @param {'multiple'|'single'} mode  single = höchstens eine Zeile, ein zweiter Klick hebt sie auf
 * @returns {string[]}
 */
export function toggleSelection(selected, key, mode = 'multiple') {
    const has = selected.includes(key);
    if (mode === 'single') {
        return has ? [] : [key];
    }
    return has ? selected.filter((item) => item !== key) : [...selected, key];
}

/**
 * Zustand des Kopf-Kästchens "Alle auswählen", bezogen auf die gerade sichtbaren Zeilen (Suche und Filter blenden Zeilen aus).
 *
 * @param {string[]} visibleKeys  Schlüssel der sichtbaren Zeilen
 * @param {string[]} selected     gewählte Schlüssel
 * @returns {'all'|'some'|'none'}
 */
export function selectionState(visibleKeys, selected) {
    const picked = visibleKeys.filter((key) => selected.includes(key)).length;
    if (visibleKeys.length > 0 && picked === visibleKeys.length) {
        return 'all';
    }
    return picked > 0 ? 'some' : 'none';
}

/**
 * Kopf-Kästchen: sind alle sichtbaren Zeilen gewählt, werden sie abgewählt, sonst werden alle sichtbaren gewählt.
 * Gewählte, aber gerade ausgeblendete Zeilen bleiben unverändert.
 *
 * @param {string[]} selected
 * @param {string[]} visibleKeys
 * @returns {string[]}
 */
export function toggleVisible(selected, visibleKeys) {
    if (selectionState(visibleKeys, selected) === 'all') {
        return selected.filter((key) => !visibleKeys.includes(key));
    }
    return [...selected, ...visibleKeys.filter((key) => !selected.includes(key))];
}

/**
 * Zebra-Streifen: jede zweite sichtbare Zeile bekommt "odd". Ausgeblendete Zeilen zählen nicht mit,
 * damit die Streifen nach Suche und Filter nicht durcheinandergeraten.
 *
 * @param {boolean[]} hidden  je Zeile: ist sie ausgeblendet?
 * @returns {(null|'even'|'odd')[]}
 */
export function stripePattern(hidden) {
    let position = 0;
    return hidden.map((isHidden) => {
        if (isHidden) {
            return null;
        }
        position += 1;
        return position % 2 === 0 ? 'odd' : 'even';
    });
}
