import { t } from './i18n.js';
/**
 * Milled – reine Hilfsfunktionen für Kalender, Datum und Uhrzeit (ohne Alpine, daher testbar)
 *
 * Wichtig: Alle Datumswerte werden als Text im Format JJJJ-MM-TT ("ISO-Datum") weitergegeben.
 * Warum: Das ist das Format von <input type="date">, vermeidet Zeitzonen-Fehler und lässt sich
 *        direkt in Formularen und Datenbanken verwenden.
 */

const pad = (n) => String(n).padStart(2, '0');

/** Wandelt ein Date (lokale Zeit) in "JJJJ-MM-TT" um. */
export function toISODate(date) {
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

/**
 * Liest "JJJJ-MM-TT" streng ein. Ungültige Werte (z. B. 2025-02-30) ergeben null.
 * @returns {Date|null}
 */
export function parseISODate(text) {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(text ?? '');
    if (!match) {
        return null;
    }
    const [year, month, day] = [Number(match[1]), Number(match[2]), Number(match[3])];
    const date = new Date(year, month - 1, day);
    const valid = date.getFullYear() === year && date.getMonth() === month - 1 && date.getDate() === day;
    return valid ? date : null;
}

/**
 * Baut die Wochen eines Monats für die Kalenderansicht (immer volle Wochen mit je 7 Tagen).
 * @param {number} year
 * @param {number} month     0 = Januar … 11 = Dezember
 * @param {number} weekStart 0 = Sonntag, 1 = Montag (Standard)
 * @returns {{iso: string, day: number, inMonth: boolean}[][]}
 */
export function buildMonth(year, month, weekStart = 1) {
    const first = new Date(year, month, 1);
    const offset = (first.getDay() - weekStart + 7) % 7;
    const start = new Date(year, month, 1 - offset);
    const weeks = [];
    const cursor = new Date(start);
    do {
        const week = [];
        for (let i = 0; i < 7; i += 1) {
            week.push({
                iso: toISODate(cursor),
                day: cursor.getDate(),
                inMonth: cursor.getMonth() === month,
            });
            cursor.setDate(cursor.getDate() + 1);
        }
        weeks.push(week);
    } while (cursor.getMonth() === month || weeks.length < 4);
    return weeks;
}

/** Prüft, ob ein Tag außerhalb von min/max liegt (beide optional, ISO-Texte vergleichen sich korrekt als Text). */
export function isOutOfRange(iso, min, max) {
    return (Boolean(min) && iso < min) || (Boolean(max) && iso > max);
}

/** Verschiebt ein ISO-Datum um eine Anzahl Tage. */
export function addDays(iso, days) {
    const date = parseISODate(iso) ?? new Date();
    date.setDate(date.getDate() + days);
    return toISODate(date);
}

/**
 * Erster bzw. letzter Tag der Woche, in der iso liegt (Pos1/Ende im Datumsraster, Audit C2-71).
 *
 * @param {string} iso
 * @param {number} weekStart 0 = Sonntag, 1 = Montag
 * @param {boolean} end true = letzter Tag der Woche
 */
export function weekEdge(iso, weekStart = 1, end = false) {
    const date = parseISODate(iso) ?? new Date();
    const offset = (date.getDay() - weekStart + 7) % 7;
    return addDays(toISODate(date), end ? 6 - offset : -offset);
}

/** Verschiebt (year, month) um eine Anzahl Monate und liefert das neue Paar. */
export function shiftMonth(year, month, delta) {
    const date = new Date(year, month + delta, 1);
    return { year: date.getFullYear(), month: date.getMonth() };
}

/** Hält ein ISO-Datum in [min, max]: davor wird es min, danach max (leere Grenze = offen). */
export function clampToRange(iso, min, max) {
    if (min && iso < min) {
        return min;
    }
    if (max && iso > max) {
        return max;
    }
    return iso;
}

/**
 * Welcher Tag hat nach einem Monatswechsel den Tastaturfokus (tabindex=0)? Derselbe Tag im Zielmonat, auf die Monatslänge
 * begrenzt (31. Januar => 28./29. Februar), ohne gültigen Ausgangstag der 1. Liegt er außerhalb von min/max, gilt der Rand.
 */
export function focusInMonth(focused, year, month, min = '', max = '') {
    const day = parseISODate(focused)?.getDate() ?? 1;
    const length = new Date(year, month + 1, 0).getDate();
    return clampToRange(toISODate(new Date(year, month, Math.min(day, length))), min, max);
}

/** Kurze Wochentagsnamen in der gewünschten Sprache, beginnend mit weekStart. */
export function weekdayLabels(locale = 'de-DE', weekStart = 1, width = 'short') {
    // width "long" liefert die vollen Namen (für aria-label der Spaltenköpfe, Audit C2-72)
    const formatter = new Intl.DateTimeFormat(locale, { weekday: width === 'long' ? 'long' : 'short' });
    // 2024-01-07 war ein Sonntag.
    return Array.from({ length: 7 }, (_, i) => formatter.format(new Date(2024, 0, 7 + ((weekStart + i) % 7))));
}

/** Monatsüberschrift, z. B. "März 2025". */
export function monthLabel(year, month, locale = 'de-DE') {
    return new Intl.DateTimeFormat(locale, { month: 'long', year: 'numeric' }).format(new Date(year, month, 1));
}

/** Menschenlesbares Datum, z. B. "14.03.2025" (leer, wenn ungültig). */
export function formatDate(iso, locale = 'de-DE') {
    const date = parseISODate(iso);
    return date ? new Intl.DateTimeFormat(locale, { day: '2-digit', month: '2-digit', year: 'numeric' }).format(date) : '';
}

/** Liefert alle wählbaren Minuten für einen Schritt (z. B. 15 => 0, 15, 30, 45). */
export function minuteOptions(step = 5) {
    const safe = Math.max(1, Math.min(60, Math.floor(step)));
    const list = [];
    for (let m = 0; m < 60; m += safe) {
        list.push(m);
    }
    return list;
}

/** Fügt Stunde und Minute zu "HH:MM" zusammen. */
export function formatTime(hour, minute) {
    return `${pad(hour)}:${pad(minute)}`;
}

/** Liest "HH:MM" ein; ungültig => null. */
export function parseTime(text) {
    const match = /^(\d{2}):(\d{2})$/.exec(text ?? '');
    if (!match) {
        return null;
    }
    const [hour, minute] = [Number(match[1]), Number(match[2])];
    return hour < 24 && minute < 60 ? { hour, minute } : null;
}

/**
 * Alle wählbaren Uhrzeiten von "min" bis "max" im Abstand von "step" Minuten.
 * Liegt max vor min, läuft der Zeitraum über Mitternacht (z. B. 22:00 bis 02:00).
 * Ungültige Angaben fallen auf 00:00 bis 23:59 zurück.
 *
 * @param {string} min   "HH:MM" (Standard 00:00)
 * @param {string} max   "HH:MM" (Standard 23:59)
 * @param {number} step  Minuten zwischen zwei Einträgen (1 bis 720)
 * @returns {string[]} z. B. ["08:00", "08:30", …]
 */
export function timeSlots(min = '00:00', max = '23:59', step = 30) {
    const from = parseTime(min) ?? { hour: 0, minute: 0 };
    const to = parseTime(max) ?? { hour: 23, minute: 59 };
    const size = Math.max(1, Math.min(720, Math.floor(Number(step)) || 30));
    const start = from.hour * 60 + from.minute;
    let end = to.hour * 60 + to.minute;
    if (end < start) {
        end += 1440;
    }
    const slots = [];
    for (let t = start; t <= end && slots.length < 1440; t += size) {
        slots.push(formatTime(Math.floor(t / 60) % 24, t % 60));
    }
    return slots;
}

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
