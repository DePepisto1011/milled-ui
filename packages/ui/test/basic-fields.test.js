import test from 'node:test';
import assert from 'node:assert/strict';
import { toggleGroup } from '../src/elements/toggle/toggle.js';
import { checkAll } from '../src/elements/choice/check-all.js';
import { slider, sliderValueText } from '../src/elements/slider.js';

/**
 * Grundfelder (Welle 4): Toggle-Gruppe, "Alle auswählen" und Slider nach einem Livewire-Morph.
 */

/** Element mit Ereignissen und Elternkette */
function element(parent = null, extra = {}) {
    const listeners = {};
    return {
        parent,
        value: '',
        addEventListener(name, fn) { (listeners[name] ??= []).push(fn); },
        removeEventListener(name, fn) { listeners[name] = (listeners[name] ?? []).filter((f) => f !== fn); },
        dispatchEvent(event) { (listeners[event.type] ?? []).forEach((fn) => fn(event)); },
        contains(other) { for (let n = other; n; n = n.parent) { if (n === this) return true; } return false; },
        querySelector() { return null; },
        querySelectorAll() { return []; },
        ...extra,
    };
}

/** Livewire-Ersatz am globalen window: morph(root) löst den Hook "morphed" aus */
function withLivewire(run) {
    const hooks = [];
    const previous = globalThis.window;
    globalThis.window = { Livewire: { hook(name, fn) { if (name === 'morphed') { hooks.push(fn); } return () => hooks.splice(hooks.indexOf(fn), 1); } } };
    try {
        return run((root) => [...hooks].forEach((fn) => fn({ el: root })), hooks);
    } finally {
        globalThis.window = previous;
    }
}

test('toggleGroup: das versteckte name-Feld folgt nach einem Morph wieder dem Zustand', () => {
    withLivewire((morph, hooks) => {
        const root = element();
        const hidden = element(root, { value: 'a' });
        root.querySelector = (selector) => (selector.includes('data-milled-toggle-hidden') ? hidden : null);
        const instance = Object.assign(toggleGroup({ type: 'single', value: 'a' }), { $root: root });
        // Alpine stellt die x-model-Bindung am Feld bereit
        hidden._x_model = { get: () => instance.value };
        instance.init();

        instance.press('b');
        assert.equal(instance.value, 'b');

        // Livewire setzt das value-Attribut auf den Startwert vom Server zurück
        hidden.value = 'a';
        morph(root);
        assert.equal(hidden.value, 'b', 'Feld wird aus der Bindung nachgezogen');
        assert.equal(instance.value, 'b', 'Zustand bleibt führend');

        instance.press('b');
        hidden.value = 'a';
        morph(root);
        assert.equal(hidden.value, '', 'abgewählt = leerer Wert');

        instance.destroy();
        assert.equal(hooks.length, 0, 'destroy() meldet den Hook ab');
    });
});

test('toggleGroup: ohne name-Feld (oder ohne Livewire) läuft init() ohne Fehler', () => {
    const instance = Object.assign(toggleGroup({ type: 'multiple', value: ['x'] }), { $root: element() });
    instance.init();
    instance.press('y');
    assert.deepEqual(instance.value, ['x', 'y']);
    instance.destroy();
});

test('checkAll: Haken und Strich stimmen nach einem Morph ohne change-Ereignis (C2-14)', () => {
    withLivewire((morph) => {
        const group = element();
        const items = [element(group, { checked: true }), element(group, { checked: false })];
        group.querySelectorAll = () => items;
        const box = element(group, { checked: false, indeterminate: false });
        const label = element(group, { closest: () => group });
        const instance = Object.assign(checkAll(), { $el: label, $refs: { box } });
        instance.init();
        assert.equal(box.indeterminate, true);

        // Server setzt alle Haken (z. B. neue Seite), ohne change auszulösen
        items.forEach((item) => { item.checked = true; });
        morph(group);
        assert.equal(box.checked, true);
        assert.equal(box.indeterminate, false);

        instance.destroy();
    });
});

test('sliderValueText: ersetzt {value}, ohne Vorlage bleibt die Zahl (C2-20)', () => {
    assert.equal(sliderValueText('{value} %', 50), '50 %');
    assert.equal(sliderValueText('{value} bis {value}', 3), '3 bis 3');
    assert.equal(sliderValueText(null, 7.5), '7.5');
    assert.equal(sliderValueText('', 2), '2');
});

test('slider: text folgt dem Wert mit Einheit', () => {
    const range = { value: '20' };
    const instance = Object.assign(slider({ value: 50, valueText: '{value} %' }), { $root: element(), $refs: { range }, $nextTick: (fn) => fn() });
    instance.init();
    assert.equal(instance.text, '20 %');
    instance.onInput({ target: { value: '35' } });
    assert.equal(instance.text, '35 %');
});
