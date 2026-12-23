/**
 * Milled – reine Hilfsfunktionen für Toast und Tabelle (ohne Alpine, daher testbar)
 */

/**
 * Fügt eine Meldung zur Toast-Liste hinzu. Ist die Liste voll, fliegt die älteste raus.
 * @param {object[]} items  Aktuelle Meldungen
 * @param {object} toast    Neue Meldung (title, message, tone, timeout …)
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

/** Standard-Anzeigedauer einer Meldung in ms; Fehler (danger) bleiben stehen, bis sie jemand schließt (WCAG 2.2.1). */
export const TOAST_TIMEOUT = 5000;

/** Nach einer Pause bleibt eine Meldung mindestens so lange (ms) stehen, damit sie nicht sofort verschwindet. */
export const TOAST_RESUME_MIN = 2000;

/** Töne einer Meldung (ARCHITECTURE-CONTRACT 4.1), wie Milled::TOAST_TONES in PHP. */
export const TOAST_TONES = ['neutral', 'info', 'accent', 'success', 'warning', 'danger'];

/**
 * Ton einer Meldung lesen: tone gewinnt, variant ist der alte Name (gilt noch eine Minor-Version, Vertrag 4.4).
 * Unbekannte oder fehlende Werte ergeben info.
 * @param {{tone?: unknown, variant?: unknown}} [input]
 * @returns {string}
 */
export function toastTone({ tone, variant } = {}) {
    const given = typeof tone === 'string' && tone !== '' ? tone : variant;
    return TOAST_TONES.includes(given) ? given : 'info';
}

/**
 * Anzeigedauer einer Meldung: eine angegebene Zahl gilt (0 = bleibt stehen), sonst danger 0 und alle anderen 5 s.
 * @param {string} tone
 * @param {unknown} timeout
 * @returns {number}
 */
export function toastTimeout(tone, timeout) {
    if (typeof timeout === 'number' && Number.isFinite(timeout)) {
        return Math.max(0, timeout);
    }
    return tone === 'danger' ? 0 : TOAST_TIMEOUT;
}

/**
 * Zeitgeber für eine Meldung, der pausieren kann (WCAG 2.2.1 Timing Adjustable, C3-48): Solange die Maus darüber liegt oder der
 * Fokus darin steht, läuft die Zeit nicht weiter. Jede Ursache (z. B. 'hover', 'focus') pausiert für sich; weiter geht es erst,
 * wenn keine mehr besteht, dann mit der Restzeit (mindestens TOAST_RESUME_MIN).
 *
 * @param {number} timeout  ms bis zum Ablauf (0 = nie)
 * @param {() => void} onExpire
 * @param {{set?: Function, clear?: Function, now?: () => number}} [clock]  für Tests austauschbar
 */
export function toastTimer(timeout, onExpire, { set = (fn, ms) => setTimeout(fn, ms), clear = (handle) => clearTimeout(handle), now = () => Date.now() } = {}) {
    let remaining = Math.max(0, Number(timeout) || 0);
    let handle = null;
    let startedAt = 0;
    let done = remaining === 0;
    const reasons = new Set();

    const run = () => {
        if (done || handle !== null || reasons.size > 0) {
            return;
        }
        startedAt = now();
        handle = set(() => {
            handle = null;
            done = true;
            onExpire();
        }, remaining);
    };

    run();

    return {
        pause(reason = 'hover') {
            reasons.add(reason);
            if (handle === null) {
                return;
            }
            clear(handle);
            handle = null;
            remaining = Math.max(0, remaining - (now() - startedAt));
        },
        resume(reason = 'hover') {
            reasons.delete(reason);
            if (reasons.size === 0 && handle === null && !done) {
                remaining = Math.max(remaining, TOAST_RESUME_MIN);
            }
            run();
        },
        cancel() {
            if (handle !== null) {
                clear(handle);
            }
            handle = null;
            done = true;
        },
        isPaused() {
            return reasons.size > 0;
        },
        remaining() {
            return remaining;
        },
    };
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
