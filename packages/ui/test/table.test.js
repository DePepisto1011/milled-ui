import test from 'node:test';
import assert from 'node:assert/strict';
import { columnKey, floatingPosition, hiddenColumnsCss, rowMatchesFilters, uniqueValues, selectionState, stripePattern, toggleSelection, toggleVisible } from '../src/lib/table.js';
import { table } from '../src/components/table/table.js';
import { actionBar } from '../src/components/action-bar/action-bar.js';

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

test('toggleSelection: mehrere Zeilen schalten um, bei single bleibt höchstens eine, ein zweiter Klick hebt auf', () => {
    assert.deepEqual(toggleSelection([], 'a'), ['a']);
    assert.deepEqual(toggleSelection(['a'], 'b'), ['a', 'b']);
    assert.deepEqual(toggleSelection(['a', 'b'], 'a'), ['b']);
    assert.deepEqual(toggleSelection(['a'], 'b', 'single'), ['b']);
    assert.deepEqual(toggleSelection(['b'], 'b', 'single'), []);
});

test('selectionState und toggleVisible: Kopf-Kästchen bezieht sich nur auf sichtbare Zeilen', () => {
    assert.equal(selectionState([], []), 'none', 'ohne sichtbare Zeilen nie "alle"');
    assert.equal(selectionState(['a', 'b'], []), 'none');
    assert.equal(selectionState(['a', 'b'], ['a']), 'some');
    assert.equal(selectionState(['a', 'b'], ['a', 'b', 'x']), 'all');
    assert.equal(selectionState(['a', 'b'], ['x']), 'none', 'Gewähltes, das ausgeblendet ist, zählt nicht');

    assert.deepEqual(toggleVisible([], ['a', 'b']), ['a', 'b']);
    assert.deepEqual(toggleVisible(['a'], ['a', 'b']), ['a', 'b']);
    assert.deepEqual(toggleVisible(['a', 'b', 'x'], ['a', 'b']), ['x'], 'alle sichtbaren gewählt: abwählen, ausgeblendete bleiben');
    assert.deepEqual(toggleVisible(['x'], ['a']), ['x', 'a']);
});

test('stripePattern: ausgeblendete Zeilen zählen nicht, die Streifen bleiben regelmäßig', () => {
    assert.deepEqual(stripePattern([false, false, false, false]), ['even', 'odd', 'even', 'odd']);
    assert.deepEqual(stripePattern([false, true, false, true, false]), ['even', null, 'odd', null, 'even']);
    assert.deepEqual(stripePattern([]), []);
});

/** Tabelle mit nachgebauten Zeilen, Ereignisse werden gesammelt */
function mountTable(options, keys = ['1', '2', '3']) {
    const events = [];
    const rows = keys.map((key) => ({ dataset: key === null ? {} : { key }, hidden: false, textContent: key }));
    globalThis.MutationObserver = class { observe() {} disconnect() {} };
    const instance = Object.assign(table(options), {
        $refs: { head: { querySelectorAll: () => [] }, body: { querySelectorAll: () => rows } },
        $nextTick: (fn) => fn(),
        $dispatch: (name, detail) => events.push({ name, detail }),
        updateScroll() {},
    });
    instance.init();
    return { instance, events, rows };
}

test('table: Auswahl meldet jede Änderung mit id, Schlüsseln und Anzahl; Kopf folgt den sichtbaren Zeilen', () => {
    const { instance, events, rows } = mountTable({ selectable: 'multiple', id: 'kunden' });
    assert.equal(instance.headState, 'none');
    instance.toggleRow('1');
    assert.deepEqual(events.at(-1), { name: 'milled-table-selection', detail: { id: 'kunden', keys: ['1'], count: 1 } });
    assert.equal(instance.headState, 'some');

    instance.toggleAll();
    assert.equal(instance.selectedCount, 3);
    assert.equal(instance.headState, 'all');

    rows[2].hidden = true;
    assert.deepEqual(instance.visibleKeys(), ['1', '2']);
    instance.toggleAll();
    assert.deepEqual(instance.selected, ['3'], 'nur die sichtbaren werden abgewählt');

    instance.clearSelection();
    assert.deepEqual(events.at(-1).detail, { id: 'kunden', keys: [], count: 0 });
    const before = events.length;
    instance.clearSelection();
    assert.equal(events.length, before, 'nichts zu melden, wenn schon leer');
});

test('table: single wählt höchstens eine Zeile; onClear reagiert nur auf die eigene id', () => {
    const { instance } = mountTable({ selectable: 'single', id: 'a' });
    instance.toggleRow('1');
    instance.toggleRow('2');
    assert.deepEqual(instance.selected, ['2']);
    instance.onClear({ id: 'andere' });
    assert.deepEqual(instance.selected, ['2']);
    instance.onClear({ id: 'a' });
    assert.deepEqual(instance.selected, []);
});

test('table: Zeilen ohne Schlüssel bekommen einen aus ihrer Reihenfolge; verschwundene Zeilen fliegen aus der Auswahl', () => {
    const { instance, rows } = mountTable({ selectable: 'multiple' }, [null, '7']);
    assert.equal(rows[0].dataset.key, 'r0');
    instance.toggleRow('r0');
    instance.toggleRow('7');
    rows.pop();
    instance.pruneSelection();
    assert.deepEqual(instance.selected, ['r0']);
});

test('table: Zebra setzt data-stripe nur ohne ausgeblendete Zeilen mitzuzählen', () => {
    const { instance, rows } = mountTable({ striped: true }, ['1', '2', '3', '4']);
    assert.deepEqual(rows.map((row) => row.dataset.stripe), ['even', 'odd', 'even', 'odd']);
    rows[1].hidden = true;
    instance.restripe();
    assert.deepEqual(rows.map((row) => row.dataset.stripe), ['even', undefined, 'odd', 'even']);
});

test('actionBar: mit forTable folgt sie der Auswahl dieser Tabelle, Aufheben meldet milled-table-clear', () => {
    const events = [];
    const bar = Object.assign(actionBar({ table: 'kunden' }), { $dispatch: (name, detail) => events.push({ name, detail }) });
    assert.equal(bar.open, false);
    bar.onSelection({ id: 'andere', count: 5 });
    assert.equal(bar.open, false, 'andere Tabelle');
    bar.onSelection({ id: 'kunden', count: 3 });
    assert.deepEqual([bar.open, bar.count], [true, 3]);
    bar.onSelection({ id: 'kunden', count: 0 });
    assert.equal(bar.open, false);

    bar.clear();
    assert.deepEqual(events.at(-1), { name: 'milled-table-clear', detail: { id: 'kunden' } });
});

test('actionBar: ohne Tabelle bestimmen open und das Ereignis milled-action-bar', () => {
    const bar = actionBar({ name: 'fotos', open: true });
    assert.equal(bar.open, true);
    bar.onToggle({ name: 'andere', open: false });
    assert.equal(bar.open, true);
    bar.onToggle({ name: 'fotos', open: false });
    assert.equal(bar.open, false);
    bar.onToggle({ name: 'fotos' });
    assert.equal(bar.open, true, 'ohne open wird umgeschaltet');
    bar.clear();
    assert.equal(bar.open, false);
});
