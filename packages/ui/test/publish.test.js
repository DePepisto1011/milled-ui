import test from 'node:test';
import assert from 'node:assert/strict';
import { bindHidden, publish } from '../src/lib/publish.js';

/** Element mit Ereignissen und Elternkette */
function element(parent = null) {
    const listeners = {};
    return {
        parent,
        value: '',
        events: [],
        addEventListener(name, fn) { (listeners[name] ??= []).push(fn); },
        removeEventListener(name, fn) { listeners[name] = (listeners[name] ?? []).filter((f) => f !== fn); },
        dispatchEvent(event) { this.events.push(event.type); (listeners[event.type] ?? []).forEach((fn) => fn(event)); },
        fire(name, detail = {}) { (listeners[name] ?? []).forEach((fn) => fn({ type: name, ...detail })); },
        contains(other) { for (let n = other; n; n = n.parent) { if (n === this) return true; } return false; },
    };
}

function fakeLivewire() {
    const hooks = [];
    return {
        Livewire: { hook(name, fn) { hooks.push(fn); return () => hooks.splice(hooks.indexOf(fn), 1); } },
        morph(root) { hooks.forEach((fn) => fn({ el: root })); },
    };
}

test('publish: setzt den Wert und meldet input und change', () => {
    const input = element();
    publish(input, '2026-12-22');
    assert.equal(input.value, '2026-12-22');
    assert.deepEqual(input.events, ['input', 'change']);
});

test('bindHidden: liest den Wert beim Start und nach einem Livewire-Update', () => {
    const win = fakeLivewire();
    const root = element();
    const input = element(root);
    input.value = 'vom-server';
    const seen = [];

    bindHidden(root, input, (value) => seen.push(value), win);
    input.value = 'nach-update';
    win.morph(root);

    assert.deepEqual(seen, ['vom-server', 'nach-update']);
});

test('bindHidden: nach dem Morph zählt der Wert der Bindung, nicht der zurückgesetzte Startwert im Feld', () => {
    const win = fakeLivewire();
    const root = element();
    const input = element(root);
    let bound = 'aktuell';
    input._x_model = { get: () => bound };
    input.value = 'startwert-vom-server';
    const seen = [];

    bindHidden(root, input, (value) => seen.push(value), win);
    bound = 'nach-update';
    input.value = 'startwert-vom-server';
    win.morph(root);

    assert.deepEqual(seen, ['aktuell', 'nach-update']);
    assert.equal(input.value, 'nach-update');
});

test('bindHidden: blur am versteckten Feld erst, wenn der Fokus die Komponente verlässt', () => {
    const root = element();
    const input = element(root);
    const inside = element(root);

    bindHidden(root, input, () => {}, {});
    root.fire('focusout', { relatedTarget: inside });
    assert.deepEqual(input.events, []);

    root.fire('focusout', { relatedTarget: element() });
    root.fire('focusout', { relatedTarget: null });
    assert.deepEqual(input.events, ['blur', 'blur']);
});

test('bindHidden: Aufräumen beendet beides', () => {
    const win = fakeLivewire();
    const root = element();
    const input = element(root);
    const seen = [];

    const stop = bindHidden(root, input, (value) => seen.push(value), win);
    stop();
    win.morph(root);
    root.fire('focusout', { relatedTarget: null });

    assert.equal(seen.length, 1);
    assert.deepEqual(input.events, []);
});
