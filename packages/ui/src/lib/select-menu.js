/**
 * Milled – reine Hilfsfunktionen für das Select Menu (eigene Selectbox)
 *
 * Was: Filtern nach Suchtext, Weiterspringen mit den Pfeiltasten und Springen per Tippen (ohne DOM, testbar).
 * Optionen: { value, label, disabled?, group? }
 */

/** Text für den Vergleich: klein, ohne Akzente, ß als ss. */
function normalize(text) {
    return String(text ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/ß/g, 'ss')
        .trim();
}

/**
 * Nummern der Optionen, die zum Suchtext passen (Beschriftung oder Gruppe enthält ihn). Leerer Suchtext = alle.
 *
 * @param {{label: string, group?: string|null}[]} options
 * @returns {number[]}
 */
export function visibleOptions(options, query = '') {
    const term = normalize(query);
    return options
        .map((option, index) => ({ option, index }))
        .filter(({ option }) => term === '' || normalize(`${option.label} ${option.group ?? ''}`).includes(term))
        .map(({ index }) => index);
}

/**
 * Nächste wählbare Option in Richtung delta (+1/-1) unter den sichtbaren; gesperrte werden übersprungen,
 * am Ende geht es vorne weiter.
 *
 * @returns {number} Nummer der Option oder -1, wenn keine wählbar ist
 */
export function moveActive(options, visible, current, delta) {
    const enabled = visible.filter((index) => !options[index]?.disabled);
    if (!enabled.length) {
        return -1;
    }
    const position = enabled.indexOf(current);
    if (position === -1) {
        return delta > 0 ? enabled[0] : enabled[enabled.length - 1];
    }
    return enabled[(position + delta + enabled.length) % enabled.length];
}

/** Erste bzw. letzte wählbare sichtbare Option (Home/Ende). */
export function edgeActive(options, visible, last = false) {
    const enabled = visible.filter((index) => !options[index]?.disabled);
    if (!enabled.length) {
        return -1;
    }
    return last ? enabled[enabled.length - 1] : enabled[0];
}

/**
 * Springen per Tippen: nächste wählbare Option, deren Beschriftung mit dem getippten Text beginnt
 * (Suche startet hinter der aktuellen Option).
 *
 * @returns {number} Nummer der Option oder -1
 */
export function typeahead(options, visible, current, typed) {
    const term = normalize(typed);
    if (term === '') {
        return -1;
    }
    const enabled = visible.filter((index) => !options[index]?.disabled);
    const start = enabled.indexOf(current);
    const ordered = [...enabled.slice(start + 1), ...enabled.slice(0, start + 1)];
    return ordered.find((index) => normalize(options[index].label).startsWith(term)) ?? -1;
}

/**
 * Text für die Statusansage einer Vorschlagsliste (Audit C2-29): "3 Vorschläge", "1 Vorschlag" oder der Leer-Hinweis.
 * Geschlossen oder während des Ladens bleibt die Ansage leer, damit nichts Veraltetes vorgelesen wird.
 *
 * @param {{open: boolean, loading?: boolean, count: number, messages?: {empty?: string, one?: string, many?: string}}} state
 * @returns {string}
 */
export function listboxStatus({ open, loading = false, count, messages = {} }) {
    if (!open || loading) {
        return '';
    }
    if (count === 0) {
        return messages.empty ?? '';
    }
    const text = count === 1 ? (messages.one ?? messages.many ?? '') : (messages.many ?? '');
    return text.replace(':count', String(count));
}

/**
 * Optionen aus den gerenderten Listeneinträgen lesen (Audit C2-35).
 *
 * Was: Baut die Optionsliste aus data-index, data-value, data-label, data-group, data-href und aria-disabled der <li>.
 * Warum: Ändert Livewire die Optionen (z. B. Land -> Stadt), morpht es die Einträge, aber die Liste in x-data bliebe alt.
 *        Die Einträge im DOM sind nach dem Morph aktuell; so passen Wert, Anzeige und Tastatur wieder zusammen.
 *
 * @param {Iterable<{dataset: Record<string, string|undefined>, getAttribute: (name: string) => string|null}>} elements
 * @returns {{value: string, label: string, disabled: boolean, group: string|null, href: string|null}[]}
 */
export function optionsFromElements(elements) {
    const options = [];
    for (const el of elements) {
        const index = Number(el.dataset.index);
        if (!Number.isInteger(index) || index < 0) {
            continue;
        }
        options[index] = {
            value: el.dataset.value ?? '',
            label: el.dataset.label ?? '',
            disabled: el.getAttribute('aria-disabled') === 'true',
            group: el.dataset.group ?? null,
            href: el.dataset.href ?? null,
        };
    }
    // Lücken (fehlende Nummern) schließen, damit Nummer und Position übereinstimmen
    return Array.from(options, (option) => option ?? { value: '', label: '', disabled: true, group: null, href: null });
}