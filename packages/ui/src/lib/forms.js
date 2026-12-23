/**
 * Milled – reine Hilfsfunktionen für Formular-Komponenten (ohne Alpine, daher leicht testbar)
 */
import { t } from './i18n.js';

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
 * Aktueller Wert eines versteckten Felds mit wire:model / x-model (Audit A-09).
 *
 * Was: Liefert den Wert der Bindung (Alpine stellt sie als el._x_model bereit; Livewire nutzt sie für wire:model) und
 *      zieht das Feld nach, falls es abweicht. Ohne Bindung gilt einfach input.value.
 * Warum: Bei <input type="hidden"> ist der Wert das value-Attribut. Ein Livewire-Morph setzt es auf das Server-HTML zurück
 *        (dort steht nur der Startwert), ohne dass die Bindung neu schreibt, denn ihre Eigenschaft hat sich nicht geändert.
 *        Wer nach dem Morph nur input.value liest, verliert den Wert.
 *
 * @param {{value?: string, _x_model?: {get: () => unknown}}|null|undefined} input
 * @returns {string}
 */
export function boundValue(input) {
    if (!input) {
        return '';
    }
    if (typeof input._x_model?.get === 'function') {
        const bound = input._x_model.get();
        const value = bound === null || bound === undefined ? '' : String(bound);
        if (input.value !== value) {
            input.value = value;
        }
        return value;
    }
    return input.value ?? '';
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

/**
 * Vorschläge vom Server vereinheitlichen: Texte oder Objekte mit label (oder name/title), optional description und value.
 * Einträge ohne Text fallen weg, doppelte Werte zählen einmal.
 *
 * @param {unknown} items  Antwort des Servers (Liste)
 * @returns {{label: string, description: string|null, value: string}[]}
 */
export function normalizeSuggestions(items) {
    if (!Array.isArray(items)) {
        return [];
    }
    const seen = new Set();
    const out = [];
    for (const item of items) {
        const object = item !== null && typeof item === 'object' ? item : null;
        const label = String(object ? (object.label ?? object.name ?? object.title ?? '') : (item ?? '')).trim();
        if (label === '') {
            continue;
        }
        const value = String(object?.value ?? label);
        if (seen.has(value)) {
            continue;
        }
        seen.add(value);
        const description = object?.description ? String(object.description) : null;
        out.push({ label, description, value });
    }
    return out;
}

/** Adresse für die Suche: hängt den Suchtext als Parameter an (mit ? oder &, je nachdem, ob die Adresse schon Parameter hat). */
export function suggestionUrl(url, param, query) {
    return `${url}${url.includes('?') ? '&' : '?'}${encodeURIComponent(param)}=${encodeURIComponent(query)}`;
}

// ---------- Datei-Upload (früher in lib/calendar.js, Befund C2-62) ----------

/** Dateigröße lesbar machen: 1536 => "1,5 KB". */
export function formatFileSize(bytes, locale = 'de-DE') {
    if (!Number.isFinite(bytes) || bytes < 0) {
        return '';
    }
    const units = ['B', 'KB', 'MB', 'GB'];
    let value = bytes;
    let unit = 0;
    while (value >= 1024 && unit < units.length - 1) {
        value /= 1024;
        unit += 1;
    }
    const text = new Intl.NumberFormat(locale, { maximumFractionDigits: unit === 0 ? 0 : 1 }).format(value);
    return `${text} ${units[unit]}`;
}

/**
 * Prüft Dateien gegen Regeln und liefert Fehlertexte.
 * @param {{name: string, size: number, type: string}[]} files
 * @param {{accept?: string, maxSize?: number, max?: number}} rules accept z. B. "image/*,.pdf"; maxSize in Bytes
 * @returns {{ok: {name: string, size: number, type: string}[], errors: string[]}}
 */
export function validateFiles(files, { accept = '', maxSize = 0, max = 0 } = {}) {
    const patterns = accept.split(',').map((p) => p.trim().toLowerCase()).filter(Boolean);
    const matches = (file) =>
        patterns.length === 0 ||
        patterns.some((pattern) => {
            if (pattern.startsWith('.')) {
                return file.name.toLowerCase().endsWith(pattern);
            }
            if (pattern.endsWith('/*')) {
                return (file.type || '').toLowerCase().startsWith(pattern.slice(0, -1));
            }
            return (file.type || '').toLowerCase() === pattern;
        });

    const ok = [];
    const errors = [];
    for (const file of files) {
        if (!matches(file)) {
            errors.push(t('upload.type', { file: file.name }));
        } else if (maxSize > 0 && file.size > maxSize) {
            errors.push(t('upload.size', { file: file.name, max: formatFileSize(maxSize) }));
        } else if (max > 0 && ok.length >= max) {
            errors.push(t('upload.count', { file: file.name, max }));
        } else {
            ok.push(file);
        }
    }
    return { ok, errors };
}
