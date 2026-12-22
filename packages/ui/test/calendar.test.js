import test from 'node:test';
import assert from 'node:assert/strict';
import {
    toISODate, parseISODate, buildMonth, isOutOfRange, addDays, shiftMonth,
    weekdayLabels, formatDate, minuteOptions, timeSlots, formatTime, parseTime, formatFileSize, validateFiles,
    clampToRange, focusInMonth,
} from '../src/lib/calendar.js';
import { calendar } from '../src/components/calendar/calendar.js';

test('toISODate / parseISODate: Hin- und Rückweg', () => {
    assert.equal(toISODate(new Date(2025, 2, 5)), '2025-03-05');
    assert.equal(toISODate(parseISODate('2024-12-31')), '2024-12-31');
});

test('parseISODate: ungültige Daten ergeben null', () => {
    assert.equal(parseISODate('2025-02-30'), null);
    assert.equal(parseISODate('2025-13-01'), null);
    assert.equal(parseISODate('hallo'), null);
    assert.equal(parseISODate(undefined), null);
});

test('buildMonth: Februar 2025 beginnt (Wochenstart Montag) mit 27. Januar', () => {
    const weeks = buildMonth(2025, 1, 1);
    assert.equal(weeks[0][0].iso, '2025-01-27');
    assert.equal(weeks[0][5].iso, '2025-02-01');
    assert.equal(weeks[0][5].inMonth, true);
    assert.equal(weeks[0][0].inMonth, false);
});

test('buildMonth: jede Woche hat 7 Tage, mindestens 4 Wochen', () => {
    for (let m = 0; m < 12; m += 1) {
        const weeks = buildMonth(2025, m, 1);
        assert.ok(weeks.length >= 4 && weeks.length <= 6);
        weeks.forEach((w) => assert.equal(w.length, 7));
    }
});

test('buildMonth: Wochenstart Sonntag verschiebt den Anfang', () => {
    const weeks = buildMonth(2025, 1, 0);
    assert.equal(weeks[0][0].iso, '2025-01-26');
});

test('isOutOfRange: min und max', () => {
    assert.equal(isOutOfRange('2025-03-01', '2025-03-05', ''), true);
    assert.equal(isOutOfRange('2025-03-10', '', '2025-03-05'), true);
    assert.equal(isOutOfRange('2025-03-05', '2025-03-05', '2025-03-05'), false);
    assert.equal(isOutOfRange('2025-03-05', '', ''), false);
});

test('addDays / shiftMonth: über Monats- und Jahresgrenzen', () => {
    assert.equal(addDays('2025-01-31', 1), '2025-02-01');
    assert.equal(addDays('2025-01-01', -1), '2024-12-31');
    assert.deepEqual(shiftMonth(2025, 11, 1), { year: 2026, month: 0 });
    assert.deepEqual(shiftMonth(2025, 0, -1), { year: 2024, month: 11 });
});

test('weekdayLabels: sieben Einträge, Montag zuerst', () => {
    const labels = weekdayLabels('de-DE', 1);
    assert.equal(labels.length, 7);
    assert.match(labels[0], /^Mo/);
});

test('formatDate: deutsches Format, leer bei ungültig', () => {
    assert.equal(formatDate('2025-03-14', 'de-DE'), '14.03.2025');
    assert.equal(formatDate('kaputt'), '');
});

test('Zeit: minuteOptions, formatTime, parseTime', () => {
    assert.deepEqual(minuteOptions(15), [0, 15, 30, 45]);
    assert.equal(minuteOptions(0)[1], 1);
    assert.equal(formatTime(7, 5), '07:05');
    assert.deepEqual(parseTime('23:59'), { hour: 23, minute: 59 });
    assert.equal(parseTime('24:00'), null);
    assert.equal(parseTime('9:00'), null);
});

test('timeSlots: Intervall und Zeitraum', () => {
    assert.deepEqual(timeSlots('08:00', '09:00', 30), ['08:00', '08:30', '09:00']);
    assert.deepEqual(timeSlots('08:00', '08:50', 20), ['08:00', '08:20', '08:40']);
    assert.equal(timeSlots('00:00', '23:59', 60).length, 24);
});

test('timeSlots: über Mitternacht und Rückfall bei ungültigen Werten', () => {
    assert.deepEqual(timeSlots('22:00', '01:00', 60), ['22:00', '23:00', '00:00', '01:00']);
    assert.equal(timeSlots('kaputt', 'auch', 60).length, 24);
    assert.ok(timeSlots('00:00', '23:59', 0).length > 1);
});

test('formatFileSize: Einheiten', () => {
    assert.equal(formatFileSize(0), '0 B');
    assert.equal(formatFileSize(1536, 'de-DE'), '1,5 KB');
    assert.equal(formatFileSize(5 * 1024 * 1024, 'de-DE'), '5 MB');
    assert.equal(formatFileSize(-1), '');
});

test('validateFiles: Typ, Größe und Anzahl', () => {
    const files = [
        { name: 'a.png', size: 100, type: 'image/png' },
        { name: 'b.pdf', size: 100, type: 'application/pdf' },
        { name: 'c.png', size: 9999, type: 'image/png' },
        { name: 'd.png', size: 100, type: 'image/png' },
    ];
    const r = validateFiles(files, { accept: 'image/*', maxSize: 1000, max: 1 });
    assert.deepEqual(r.ok.map((f) => f.name), ['a.png']);
    assert.equal(r.errors.length, 3);
    assert.match(r.errors[0], /Dateityp/);
    assert.match(r.errors[1], /zu groß/);
    assert.match(r.errors[2], /höchstens 1/);
});

test('validateFiles: Endung als Regel (.pdf) und ohne Regeln', () => {
    const f = [{ name: 'X.PDF', size: 1, type: '' }];
    assert.equal(validateFiles(f, { accept: '.pdf' }).ok.length, 1);
    assert.equal(validateFiles(f, {}).ok.length, 1);
});

test('clampToRange / focusInMonth: gleicher Tag im Zielmonat, auf Monatslänge und min/max begrenzt', () => {
    assert.equal(clampToRange('2025-03-01', '2025-03-05', ''), '2025-03-05');
    assert.equal(clampToRange('2025-03-10', '', '2025-03-05'), '2025-03-05');
    assert.equal(clampToRange('2025-03-03', '', ''), '2025-03-03');
    assert.equal(focusInMonth('2025-03-14', 2025, 3), '2025-04-14');
    assert.equal(focusInMonth('2025-01-31', 2025, 1), '2025-02-28');
    assert.equal(focusInMonth('2024-01-31', 2024, 1), '2024-02-29');
    assert.equal(focusInMonth('kaputt', 2025, 5), '2025-06-01');
    assert.equal(focusInMonth('2025-03-14', 2025, 3, '', '2025-04-10'), '2025-04-10');
});

test('calendar: nach Monatswechsel liegt der Fokus-Tag (tabindex=0) im neuen Monat', () => {
    const inMonth = (c) => c.weeks().flat().some((day) => day.inMonth && day.iso === c.focused);
    const c = calendar({ value: '2025-01-31' });
    c.nextMonth();
    assert.equal(c.focused, '2025-02-28');
    assert.ok(inMonth(c));
    c.prevMonth();
    c.prevMonth();
    assert.equal(c.focused, '2024-12-28');
    assert.ok(inMonth(c));
});

test('calendar: Fokus springt nie auf gesperrte Tage, sondern bleibt an min/max stehen', () => {
    const c = Object.assign(calendar({ value: '2025-03-10', min: '2025-03-05', max: '2025-03-20' }), { $nextTick: () => {}, $root: null });
    c.focusDay('2025-03-01');
    assert.equal(c.focused, '2025-03-05');
    c.focusDay('2025-04-02');
    assert.equal(c.focused, '2025-03-20');
    assert.equal(c.month, 2, 'kein Sprung in einen Monat außerhalb der Grenzen');
    const ohneWert = calendar({ min: '2999-01-10' });
    assert.equal(ohneWert.focused, '2999-01-10', 'heute liegt vor min: Fokus auf min');
    assert.equal(ohneWert.year, 2999);
});