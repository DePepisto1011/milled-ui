/**
 * Milled – reine Hilfsfunktionen für die Suche (ohne Alpine und ohne DOM, daher leicht testbar)
 */
import { matchesSearch } from './forms.js';

/**
 * Filtert eine feste Liste von Treffern nach der Eingabe (jedes Wort muss irgendwo vorkommen, Groß-/Kleinschreibung
 * und Akzente spielen keine Rolle). Durchsucht werden Titel, Beschreibung und Gruppe.
 *
 * @param {{label: string, href?: string, description?: string, group?: string}[]} items
 * @param {string} term
 * @param {number} [limit] höchstens so viele Treffer (Standard: 8)
 * @returns {{label: string, href?: string, description?: string, group?: string}[]}
 */
export function filterResults(items, term, limit = 8) {
    const query = String(term ?? '').trim();
    if (query === '') {
        return [];
    }
    return items.filter((item) => matchesSearch(`${item.label} ${item.description ?? ''} ${item.group ?? ''}`, query)).slice(0, limit);
}

/**
 * Teilt Treffer in Gruppen (in der Reihenfolge ihres ersten Auftretens). Treffer ohne Gruppe stehen in einer Gruppe
 * mit leerem Namen. Jeder Treffer behält seinen fortlaufenden Index, damit sich die Auswahl per Pfeiltasten
 * über Gruppen hinweg zählen lässt.
 *
 * @param {{group?: string}[]} results
 * @returns {{name: string, items: (object & {index: number})[]}[]}
 */
export function groupResults(results) {
    const groups = [];
    results.forEach((item, index) => {
        const name = item.group ?? '';
        let group = groups.find((g) => g.name === name);
        if (!group) {
            group = { name, items: [] };
            groups.push(group);
        }
        group.items.push({ ...item, index });
    });
    return groups;
}

/**
 * Nächster Index der Auswahl bei Pfeiltaste hoch/runter; springt am Ende auf die andere Seite. Ohne Treffer -1.
 *
 * @param {number} current
 * @param {number} delta  +1 oder -1
 * @param {number} count
 * @returns {number}
 */
export function moveIndex(current, delta, count) {
    if (count <= 0) {
        return -1;
    }
    return (current + delta + count) % count;
}

/**
 * Lässt nur Treffer mit einer sicheren Adresse zu (kein javascript: o. Ä.): relative Adressen, http und https.
 *
 * @param {unknown} data  Antwort einer Such-Adresse (Liste von Treffern)
 * @returns {{label: string, href: string, description?: string, group?: string}[]}
 */
export function cleanResults(data) {
    if (!Array.isArray(data)) {
        return [];
    }
    return data
        .filter((item) => item && typeof item === 'object' && typeof item.label === 'string' && typeof item.href === 'string')
        .filter((item) => /^(\/|#|\?|https?:\/\/)/i.test(item.href.trim()) && !item.href.trim().startsWith('//'))
        .map((item) => ({
            label: item.label,
            href: item.href.trim(),
            description: typeof item.description === 'string' ? item.description : undefined,
            group: typeof item.group === 'string' ? item.group : undefined,
        }));
}
