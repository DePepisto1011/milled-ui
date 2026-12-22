import { test } from 'node:test';
import assert from 'node:assert/strict';
import { clampSpan, message, nextColumnId, parseLayout } from '../src/lib/widget-grid.js';
import { widget, widgetGrid } from '../src/components/widget/widget-grid.js';

test('clampSpan nimmt nur Breiten von 1 bis 12', () => {
    assert.equal(clampSpan(4), 4);
    assert.equal(clampSpan('8'), 8);
    assert.equal(clampSpan(0, 12), 12);
    assert.equal(clampSpan(13), null);
    assert.equal(clampSpan('abc', 6), 6);
    assert.equal(clampSpan(null), null);
});

test('parseLayout liest gespeicherte Layouts und verwirft Kaputtes', () => {
    assert.equal(parseLayout(null), null);
    assert.equal(parseLayout('{kaputt'), null);
    assert.equal(parseLayout('[1,2]'), null);
    assert.deepEqual(parseLayout('{"columns":{"a":{"span":8,"widgets":["w1",3,""]},"b":{"span":99}},"removed":["x"],"catalog":"nein"}'), {
        columns: { a: { span: 8, widgets: ['w1'] }, b: { span: null, widgets: [] } },
        removed: ['x'],
        catalog: [],
    });
    // auch ein bereits gelesenes Objekt (Layout im Speicher ohne name)
    assert.deepEqual(parseLayout({ columns: {}, removed: [], catalog: ['w2'] }), { columns: {}, removed: [], catalog: ['w2'] });
});

test('nextColumnId überspringt vorhandene und entfernte Spalten', () => {
    assert.equal(nextColumnId(['a', 'b']), 'spalte-3');
    assert.equal(nextColumnId(['a', 'spalte-2'], ['spalte-3']), 'spalte-4');
});

test('message füllt Platzhalter und fällt auf den Schlüssel zurück', () => {
    assert.equal(message({ widget_position: ':title: Spalte :column, Position :position' }, 'widget_position', { title: 'A', column: 2, position: 1 }), 'A: Spalte 2, Position 1');
    assert.equal(message({}, 'saved'), 'saved');
});

/** localStorage, der beim Schreiben wirft (privates Fenster, voller Speicher) */
function lockedStorage() {
    const previous = Object.getOwnPropertyDescriptor(globalThis, 'localStorage');
    Object.defineProperty(globalThis, 'localStorage', {
        configurable: true,
        value: { getItem: () => null, setItem: () => { throw new Error('voll'); }, removeItem: () => {} },
    });
    return () => (previous ? Object.defineProperty(globalThis, 'localStorage', previous) : delete globalThis.localStorage);
}

test('milledWidget liest und merkt die Breite, auch wenn der Speicher gesperrt ist', () => {
    const store = new Map([['milled-widget-a', '6']]);
    globalThis.localStorage = { getItem: (k) => store.get(k) ?? null, setItem: (k, v) => store.set(k, v) };
    const instance = widget({ span: 8, name: 'a' });
    instance.init();
    assert.equal(instance.span, 6);
    instance.set(4);
    assert.equal(store.get('milled-widget-a'), '4');
    instance.set(20);
    assert.equal(instance.span, 4, 'ungültige Breite wird ignoriert');
    delete globalThis.localStorage;

    const restore = lockedStorage();
    try {
        const locked = widget({ span: 3, name: 'b' });
        locked.init();
        assert.doesNotThrow(() => locked.set(9));
        assert.equal(locked.span, 9);
    } finally {
        restore();
    }
});

/** Raster ohne Spalten und Widgets: genügt für Speichern, Meldungen und den Morph-Nachlauf */
function mountGrid(options, win) {
    const empty = { querySelectorAll: () => [] };
    const root = { contains: () => true, querySelectorAll: () => [] };
    const instance = Object.assign(widgetGrid(options), {
        $root: root,
        $refs: { grid: empty, catalog: empty },
        $watch: () => {},
        $nextTick: (fn) => fn(),
    });
    const previous = globalThis.window;
    globalThis.window = win;
    try {
        instance.init();
    } finally {
        globalThis.window = previous;
    }
    return { instance, root };
}

test('milledWidgetGrid speichert ohne Abbruch bei gesperrtem Speicher und meldet übersetzt', () => {
    const restore = lockedStorage();
    try {
        const { instance } = mountGrid({ name: 'board', texts: { saved: 'Anordnung gespeichert' } });
        instance.dragging = { removeAttribute() {} };
        assert.doesNotThrow(() => instance.end());
        assert.equal(instance.status, 'Anordnung gespeichert');
        assert.deepEqual(instance.memory, { columns: {}, removed: [], catalog: [] });
    } finally {
        restore();
    }
});

test('milledWidgetGrid wendet das gemerkte Layout nach einem Livewire-Morph erneut an und räumt auf', () => {
    const hooks = [];
    const win = { Livewire: { hook(name, fn) { const entry = { name, fn }; hooks.push(entry); return () => hooks.splice(hooks.indexOf(entry), 1); } } };
    const { instance, root } = mountGrid({}, win);
    let applied = 0;
    instance.applyLayout = () => applied++;
    hooks.filter((h) => h.name === 'morphed').forEach((h) => h.fn({ el: root }));
    assert.equal(applied, 1);
    instance.destroy();
    assert.equal(hooks.length, 0, 'destroy() meldet die Hooks ab');
});
