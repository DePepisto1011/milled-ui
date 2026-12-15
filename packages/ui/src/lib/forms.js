/**
 * Milled – reine Hilfsfunktionen für Formular-Komponenten (ohne Alpine, daher leicht testbar)
 */

/**
 * Füllt die Ziffern eines OTP-Feldes ab einer Position mit eingegebenem/eingefügtem Text.
 * @param {string[]} digits  Aktuelle Zeichen (leerer String = leere Zelle)
 * @param {number} index     Startposition
 * @param {string} text      Eingegebener oder eingefügter Text
 * @param {boolean} numeric  true = nur Ziffern erlauben
 * @returns {{digits: string[], next: number}} Neue Zeichen und die Zelle, die als nächstes den Fokus bekommt
 */
export function fillDigits(digits, index, text, numeric = true) {
    const clean = Array.from(numeric ? text.replace(/\D/g, '') : text.replace(/\s/g, ''));
    const result = [...digits];
    let position = index;
    for (const char of clean) {
        if (position >= result.length) {
            break;
        }
        result[position] = char;
        position += 1;
    }
    return { digits: result, next: Math.min(position, result.length - 1) };
}

/**
 * Filtert Optionen nach einem Suchbegriff (Groß-/Kleinschreibung egal, auch Teilwörter).
 * @param {{value: string, label: string}[]} options
 * @param {string} query
 * @returns {{value: string, label: string}[]}
 */
export function filterOptions(options, query) {
    const term = query.trim().toLowerCase();
    if (term === '') {
        return options;
    }
    return options.filter((option) => option.label.toLowerCase().includes(term));
}

/**
 * Berechnet die Füllung eines Sliders in Prozent (für die farbige Spur).
 * @returns {number} 0 bis 100
 */
export function sliderPercent(value, min, max) {
    if (max <= min) {
        return 0;
    }
    const percent = ((value - min) / (max - min)) * 100;
    return Math.max(0, Math.min(100, percent));
}

/**
 * Zustand einer "Alle auswählen"-Checkbox aus der Zahl der angehakten Einträge.
 * Keiner = aus, alle = an, einige = teilweise (Strich). Ohne Einträge bleibt sie aus.
 * @param {number} checked Zahl der angehakten Einträge
 * @param {number} total   Zahl aller (nicht gesperrten) Einträge
 * @returns {{checked: boolean, indeterminate: boolean}}
 */
export function checkAllState(checked, total) {
    return {
        checked: total > 0 && checked === total,
        indeterminate: checked > 0 && checked < total,
    };
}

/** Text für die Suche vergleichbar machen: klein, ohne Akzente und Umlaut-Punkte (ö → o), Leerraum zusammengefasst. */
export function normalizeSearch(text) {
    return String(text ?? '')
        .normalize('NFD')
        .replace(/\p{Diacritic}/gu, '')
        .toLowerCase()
        .replace(/\s+/g, ' ')
        .trim();
}

/**
 * Passt ein Vorschlag zur Eingabe? Jedes eingegebene Wort muss irgendwo im Text vorkommen,
 * z. B. findet "frei br" den Eintrag "Freiburg im Breisgau". Leere Eingabe passt immer.
 */
export function matchesSearch(text, query) {
    const haystack = normalizeSearch(text);
    return normalizeSearch(query)
        .split(' ')
        .filter(Boolean)
        .every((word) => haystack.includes(word));
}
