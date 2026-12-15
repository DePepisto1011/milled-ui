import test from 'node:test';
import assert from 'node:assert/strict';
import { pushToast, removeToast, compareValues, sortRows, matchesQuery } from '../src/lib/feedback.js';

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
