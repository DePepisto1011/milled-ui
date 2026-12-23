import test from 'node:test';
import assert from 'node:assert/strict';
import { pushToast, removeToast, compareValues, sortRows, matchesQuery, toastTimeout, toastTimer, toastTone, TOAST_TIMEOUT, TOAST_RESUME_MIN } from '../src/lib/feedback.js';

test('pushToast: hängt an und begrenzt die Anzahl (älteste fliegt raus)', () => {
    let items = [];
    for (let i = 1; i <= 5; i += 1) {
        items = pushToast(items, { id: i }, 3);
    }
    assert.deepEqual(items.map((t) => t.id), [3, 4, 5]);
});

test('pushToast: verändert das Original nicht', () => {
    const original = [{ id: 1 }];
    pushToast(original, { id: 2 });
    assert.equal(original.length, 1);
});

test('removeToast: entfernt per ID', () => {
    assert.deepEqual(removeToast([{ id: 1 }, { id: 2 }], 1), [{ id: 2 }]);
});

test('compareValues: Zahlen werden numerisch verglichen', () => {
    assert.ok(compareValues('9', '10') < 0);
    assert.ok(compareValues('1,5', '1,25') > 0);
});

test('compareValues: Text sprachgerecht, Groß-/Kleinschreibung egal', () => {
    assert.ok(compareValues('apfel', 'Birne') < 0);
    assert.ok(compareValues('Ärger', 'Zebra') < 0);
});

test('compareValues: absteigend dreht um, leere Werte bleiben hinten', () => {
    assert.ok(compareValues('a', 'b', 'desc') > 0);
    assert.ok(compareValues('', 'b', 'asc') > 0);
    assert.ok(compareValues('', 'b', 'desc') > 0);
    assert.equal(compareValues('', ''), 0);
});

test('sortRows: sortiert stabil bei gleichen Werten', () => {
    const rows = [{ value: '2', n: 'a' }, { value: '1', n: 'b' }, { value: '2', n: 'c' }];
    assert.deepEqual(sortRows(rows).map((r) => r.n), ['b', 'a', 'c']);
    assert.deepEqual(sortRows(rows, 'desc').map((r) => r.n), ['a', 'c', 'b']);
});

test('matchesQuery: Teilwort, leer = Treffer', () => {
    assert.equal(matchesQuery('Max Mustermann', 'MUSTER'), true);
    assert.equal(matchesQuery('Max', 'x y'), false);
    assert.equal(matchesQuery('Max', ''), true);
});

test('toastTimeout: eigene Zahl gilt, sonst danger bleibt stehen und alle anderen 5 s', () => {
    assert.equal(toastTimeout('info', undefined), TOAST_TIMEOUT);
    assert.equal(toastTimeout('danger', undefined), 0);
    assert.equal(toastTimeout('danger', 8000), 8000);
    assert.equal(toastTimeout('success', 0), 0);
    assert.equal(toastTimeout('info', -5), 0);
});

test('toastTone: tone gewinnt, variant gilt als alter Name, Unbekanntes wird info', () => {
    assert.equal(toastTone({ tone: 'success' }), 'success');
    assert.equal(toastTone({ variant: 'danger' }), 'danger');
    assert.equal(toastTone({ tone: 'neutral', variant: 'danger' }), 'neutral');
    assert.equal(toastTone({ tone: 'gibt-es-nicht' }), 'info');
    assert.equal(toastTone({}), 'info');
    assert.equal(toastTone(), 'info');
});

/** Uhr zum Mitschreiben: set/clear/now ohne echte Zeit */
function fakeClock() {
    let time = 0;
    let nextHandle = 1;
    const pending = new Map();
    return {
        set: (fn, ms) => { const handle = nextHandle++; pending.set(handle, { fn, at: time + ms }); return handle; },
        clear: (handle) => pending.delete(handle),
        now: () => time,
        advance(ms) {
            time += ms;
            for (const [handle, entry] of [...pending]) {
                if (entry.at <= time) { pending.delete(handle); entry.fn(); }
            }
        },
    };
}

test('toastTimer: läuft ab, hält bei Hover und Fokus an und läuft erst weiter, wenn beides vorbei ist (WCAG 2.2.1)', () => {
    const clock = fakeClock();
    let expired = 0;
    const timer = toastTimer(5000, () => (expired += 1), clock);
    clock.advance(4000);
    timer.pause('hover');
    timer.pause('focus');
    clock.advance(60000);
    assert.equal(expired, 0);
    timer.resume('hover');
    clock.advance(60000);
    assert.equal(expired, 0, 'Fokus hält die Zeit weiter an');
    timer.resume('focus');
    // Restzeit 1 s, nach einer Pause aber mindestens TOAST_RESUME_MIN
    clock.advance(TOAST_RESUME_MIN - 1);
    assert.equal(expired, 0);
    clock.advance(1);
    assert.equal(expired, 1);
});

test('toastTimer: timeout 0 läuft nie ab, cancel verhindert den Ablauf', () => {
    const clock = fakeClock();
    let expired = 0;
    toastTimer(0, () => (expired += 1), clock);
    const cancelled = toastTimer(1000, () => (expired += 1), clock);
    cancelled.cancel();
    clock.advance(10000);
    assert.equal(expired, 0);
});