import test from 'node:test';
import assert from 'node:assert/strict';
import { columnKey, floatingPosition, hiddenColumnsCss, rowMatchesFilters, uniqueValues } from '../src/lib/table.js';

test('columnKey: Beschriftung wird zum Schlüssel, leere bekommen eine Nummer', () => {
    assert.equal(columnKey('Erstellt am'), 'erstellt-am');
    assert.equal(columnKey('Größe (MB)'), 'grosse-mb');
    assert.equal(columnKey('', 3), 'spalte-4');
});

test('uniqueValues: jeder Wert einmal, mit Anzahl, sortiert, leere fallen weg', () => {
    assert.deepEqual(uniqueValues(['Entwickler', 'Admin', ' Entwickler ', '', 'Design']), [
        { value: 'Admin', label: 'Admin', count: 1 },
        { value: 'Design', label: 'Design', count: 1 },
        { value: 'Entwickler', label: 'Entwickler', count: 2 },
    ]);
});

test('rowMatchesFilters: oder innerhalb eines Filters, und zwischen Filtern', () => {
    const row = { rolle: 'Admin', status: 'Aktiv' };
    assert.equal(rowMatchesFilters(row, {}), true);
    assert.equal(rowMatchesFilters(row, { rolle: [] }), true);
    assert.equal(rowMatchesFilters(row, { rolle: ['Admin', 'Design'] }), true);
    assert.equal(rowMatchesFilters(row, { rolle: ['Admin'], status: ['Gesperrt'] }), false);
    assert.equal(rowMatchesFilters(row, { team: ['Nord'] }), false);
});

test('hiddenColumnsCss: versteckt die Spalten per nth-child, ohne Spalten kein CSS', () => {
    assert.equal(hiddenColumnsCss('t1', []), '');
    const css = hiddenColumnsCss('t1', [0, 2]);
    assert.match(css, /\[data-milled-table="t1"\] \.milled-table tr > :nth-child\(1\)/);
    assert.match(css, /:nth-child\(3\) \{ display: none; \}/);
});

test('floatingPosition: unter dem Auslöser, rechtsbündig, klappt nach oben und bleibt im Fenster', () => {
    const viewport = { width: 1000, height: 800 };
    const menu = { width: 200, height: 150 };
    const trigger = { top: 100, bottom: 130, left: 700, right: 730 };
    assert.deepEqual(floatingPosition(trigger, menu, viewport, 'bottom-start'), { top: 136, left: 700 });
    assert.deepEqual(floatingPosition(trigger, menu, viewport, 'bottom-end'), { top: 136, left: 530 });
    // unten am Fenster: nach oben
    assert.deepEqual(floatingPosition({ top: 700, bottom: 730, left: 10, right: 40 }, menu, viewport), { top: 544, left: 10 });
    // rechts am Rand: nach links geschoben
    assert.equal(floatingPosition({ top: 100, bottom: 130, left: 950, right: 980 }, menu, viewport).left, 792);
});
