import test from 'node:test';
import assert from 'node:assert/strict';
import { table } from '../src/components/table/table.js';
import { kanban } from '../src/components/kanban/kanban.js';
import { chart } from '../src/components/chart.js';
import { map } from '../src/components/map/map.js';

/**
 * Nachlauf nach einem Livewire-Morph (onMorphed aus lib/livewire.js) in Tabelle, Kanban, Diagramm und Karte.
 * Livewire wird nachgebaut: window.Livewire.hook merkt sich die Hooks, morph(el) löst "morphed" aus.
 */
function withLivewire() {
    const hooks = [];
    const previous = globalThis.window;
    globalThis.window = {
        Livewire: {
            hook(name, fn) {
                const entry = { name, fn };
                hooks.push(entry);
                return () => hooks.splice(hooks.indexOf(entry), 1);
            },
        },
    };
    return {
        morph: (el) => hooks.filter((h) => h.name === 'morphed').forEach((h) => h.fn({ el })),
        // onMorphed meldet zwei Hooks an (morphed und island.morphed); gezählt werden die Komponenten
        count: () => hooks.filter((h) => h.name === 'morphed').length,
        restore: () => (globalThis.window = previous),
    };
}

/** Element, das sich selbst und seine Nachfahren (über parent) enthält */
const element = (extra = {}) => ({ parent: null, contains(other) { for (let n = other; n; n = n.parent) { if (n === this) return true; } return false; }, ...extra });

// ----- Tabelle -----

/** Tabelle mit nachgebauten Zeilen; der Körper kann Zeilen umhängen (appendChild) wie das DOM */
function mountTable(values, livewire) {
    const root = element();
    let rows = values.map((value, index) => ({ dataset: { key: String(index) }, hidden: false, textContent: value, children: [{ dataset: {}, textContent: value }] }));
    const body = {
        querySelectorAll: () => rows,
        appendChild(row) {
            rows = [...rows.filter((r) => r !== row), row];
        },
    };
    globalThis.MutationObserver = class { observe() {} disconnect() {} };
    const instance = Object.assign(table(), {
        $el: root,
        $refs: { head: { querySelectorAll: () => [{ dataset: { label: 'Name' }, textContent: 'Name' }] }, body },
        $nextTick: (fn) => fn(),
        $dispatch: () => {},
        updateScroll() {},
    });
    instance.init();
    return {
        instance,
        root,
        order: () => rows.map((row) => row.textContent),
        // Livewire stellt die Reihenfolge des Servers wieder her
        serverOrder: () => (rows = [...rows].sort((a, b) => Number(a.dataset.key) - Number(b.dataset.key))),
        livewire,
    };
}

test('table: nach einem Morph gilt die gewählte Sortierung wieder, aria-sort passt zu den Zeilen', () => {
    const livewire = withLivewire();
    try {
        const { instance, root, order, serverOrder } = mountTable(['Carla', 'Anna', 'Bert'], livewire);
        instance.sortBy(0);
        instance.sortBy(0);
        assert.deepEqual(order(), ['Carla', 'Bert', 'Anna']);
        assert.equal(instance.ariaSort(0), 'descending');

        serverOrder();
        livewire.morph(root);
        assert.deepEqual(order(), ['Carla', 'Bert', 'Anna'], 'gleiche Richtung wie vor dem Morph');
        assert.equal(instance.ariaSort(0), 'descending');
    } finally {
        livewire.restore();
    }
});

test('table: ohne Sortierung bleibt die Reihenfolge des Servers; fehlt die sortierte Spalte, wird zurückgesetzt', () => {
    const livewire = withLivewire();
    try {
        const { instance, root, order } = mountTable(['Carla', 'Anna'], livewire);
        livewire.morph(root);
        assert.deepEqual(order(), ['Carla', 'Anna']);

        instance.sortBy(0);
        instance.$refs.head = { querySelectorAll: () => [] };
        livewire.morph(root);
        assert.equal(instance.sortIndex, -1);
        assert.equal(instance.ariaSort(0), 'none');
    } finally {
        livewire.restore();
    }
});

test('table: destroy meldet den Morph-Hook ab', () => {
    const livewire = withLivewire();
    try {
        const { instance } = mountTable(['A'], livewire);
        assert.equal(livewire.count(), 1);
        instance.destroy();
        assert.equal(livewire.count(), 0);
    } finally {
        livewire.restore();
    }
});

// ----- Kanban -----

test('kanban: nach einem Morph stimmen die Zähler, ersetzte Zieh- und Eingabe-Elemente werden vergessen', () => {
    const livewire = withLivewire();
    try {
        const root = element();
        const badge = { textContent: '0' };
        let cards = [element(), element()];
        const list = { querySelectorAll: () => cards };
        const column = { querySelector: (selector) => (selector === '[data-milled-count]' ? badge : list) };
        root.querySelectorAll = (selector) => (selector === '[data-milled-column]' ? [column] : []);
        const instance = Object.assign(kanban(), { $root: root, $watch() {}, $dispatch() {} });
        instance.init();
        assert.equal(badge.textContent, '2');

        // Der Morph hat eine Karte dazugebracht und die gezogene Karte sowie das Eingabefeld ersetzt
        cards = [...cards, element()];
        instance.dragging = { classList: { remove() {} } };
        instance.editor = { input: element() };
        livewire.morph(root);
        assert.equal(badge.textContent, '3');
        assert.equal(instance.dragging, null);
        assert.equal(instance.editor, null);

        instance.destroy();
        assert.equal(livewire.count(), 0);
    } finally {
        livewire.restore();
    }
});

// ----- Diagramm -----

test('chart: Tooltip liest data-milled-chart-tip und folgt dem Attribut nach einem Morph', () => {
    const livewire = withLivewire();
    try {
        const figure = element({ dataset: { milledChartTip: JSON.stringify({ titles: ['Jan', 'Feb'], series: [{ name: 'A', color: 'red', values: ['1', '2'] }] }) } });
        const instance = Object.assign(chart({ animate: false }), { $el: figure });
        instance.init();
        instance.active = 1;
        assert.equal(instance.title, 'Feb');
        assert.deepEqual(instance.rows, [{ name: 'A', color: 'red', value: '2' }]);

        figure.dataset.milledChartTip = JSON.stringify({ titles: ['März'], series: [{ name: 'A', color: 'red', values: ['9'] }] });
        livewire.morph(figure);
        assert.equal(instance.active, null, 'die Karte schließt, der alte Index gilt nicht mehr');
        instance.active = 0;
        assert.equal(instance.title, 'März');
        assert.deepEqual(instance.rows, [{ name: 'A', color: 'red', value: '9' }]);

        instance.destroy();
        assert.equal(livewire.count(), 0);
    } finally {
        livewire.restore();
    }
});

test('chart: runde Diagramme lesen die Segmente aus dem Attribut; ungültiges JSON zeigt keine Karte', () => {
    const figure = element({ dataset: { milledChartTip: JSON.stringify({ slices: [{ name: 'A', color: 'red', value: '3' }] }) } });
    const instance = Object.assign(chart({ animate: false }), { $el: figure });
    instance.active = 0;
    assert.deepEqual(instance.rows, [{ name: 'A', color: 'red', value: '3' }]);
    instance.active = 4;
    assert.deepEqual(instance.rows, []);

    figure.dataset.milledChartTip = '{kaputt';
    instance.active = 0;
    assert.deepEqual(instance.rows, []);
    assert.equal(instance.title, '');
});

// ----- Karte -----

test('map: nach einem Morph werden Markierungen und Fenster nur bei geänderten Vorlagen neu gesetzt, ohne popup-close', () => {
    const livewire = withLivewire();
    const previousDocument = globalThis.document;
    const previousObserver = globalThis.IntersectionObserver;
    globalThis.document = { addEventListener() {}, removeEventListener() {} };
    globalThis.IntersectionObserver = class { observe() {} disconnect() {} };
    try {
        const events = [];
        let markerItems = [{ outerHTML: '<i data-name="A">' }];
        const root = element({
            querySelectorAll: (selector) => (selector.includes('"marker"') ? markerItems : selector.includes('"popup"') ? [{ outerHTML: '<i data-name="P">' }] : []),
            dispatchEvent: (event) => events.push(event.type),
        });
        const instance = Object.assign(map(), { $el: root });
        instance.init();

        const removed = [];
        instance.addMarker = (item) => instance.markers.push({ item, remove: () => removed.push(item.outerHTML) });
        instance.addPopup = (item) => instance.popups.push({ remove: () => removed.push(item.outerHTML) });

        // Vor dem Laden: nichts tun, addItems() liest später den aktuellen Stand
        livewire.morph(root);
        assert.equal(instance.markers.length, 0);

        instance.ready = true;
        instance.instance = {};
        instance.addItems();
        livewire.morph(root);
        assert.deepEqual(removed, [], 'unveränderte Vorlagen: Markierungen bleiben');

        markerItems = [{ outerHTML: '<i data-name="B">' }];
        livewire.morph(root);
        assert.deepEqual(removed, ['<i data-name="A">', '<i data-name="P">']);
        assert.deepEqual(instance.markers.map((m) => m.item.outerHTML), ['<i data-name="B">']);
        assert.equal(instance.popups.length, 1);
        assert.equal(instance.replacing, false);
        assert.deepEqual(events, []);

        instance.instance = null;
        instance.destroy();
        assert.equal(livewire.count(), 0);
    } finally {
        livewire.restore();
        globalThis.document = previousDocument;
        globalThis.IntersectionObserver = previousObserver;
    }
});
