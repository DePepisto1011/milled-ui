import assert from 'node:assert/strict';
import { test } from 'node:test';
import { onDismiss } from '../src/lib/dismiss.js';

/** Minimaler Ereignis-Träger */
function target() {
    const listeners = {};
    return {
        listeners,
        addEventListener: (name, fn) => (listeners[name] ??= new Set()).add(fn),
        removeEventListener: (name, fn) => listeners[name]?.delete(fn),
        fire: (name, event) => [...(listeners[name] ?? [])].forEach((fn) => fn(event)),
    };
}

function setup(options = {}) {
    const el = Object.assign(target(), { contains: (node) => node === 'drin' });
    const doc = target();
    const win = target();
    const calls = [];
    let open = true;
    const stop = onDismiss(el, { isOpen: () => open, dismiss: (reason) => calls.push(reason), doc, win, ...options });
    return { el, doc, win, calls, stop, setOpen: (value) => (open = value) };
}

test('onDismiss: Esc am Element und Klick außerhalb melden den Grund, Klick innerhalb nicht', () => {
    const { el, doc, calls } = setup();
    el.fire('keydown', { key: 'Escape' });
    el.fire('keydown', { key: 'a' });
    doc.fire('click', { target: 'drin' });
    doc.fire('click', { target: 'draussen' });
    assert.deepEqual(calls, ['escape', 'outside']);
});

test('onDismiss: geschlossen wird nichts gemeldet und Esc nicht verschluckt', () => {
    const { el, doc, calls, setOpen } = setup({ stop: true });
    setOpen(false);
    let gestoppt = false;
    el.fire('keydown', { key: 'Escape', stopPropagation: () => (gestoppt = true) });
    doc.fire('click', { target: 'draussen' });
    assert.deepEqual(calls, []);
    assert.equal(gestoppt, false);
});

test('onDismiss: stop reicht Esc nicht weiter, wenn es etwas geschlossen hat', () => {
    const { el, calls } = setup({ stop: true });
    let gestoppt = false;
    el.fire('keydown', { key: 'Escape', stopPropagation: () => (gestoppt = true) });
    assert.equal(gestoppt, true);
    assert.deepEqual(calls, ['escape']);
});

test('onDismiss: window hört auf das Fenster, nur-outside ignoriert Esc, Aufräumen entfernt alles', () => {
    const a = setup({ window: true });
    a.win.fire('keydown', { key: 'Escape' });
    a.el.fire('keydown', { key: 'Escape' });
    assert.deepEqual(a.calls, ['escape']);

    const b = setup({ escape: false });
    b.el.fire('keydown', { key: 'Escape' });
    assert.deepEqual(b.calls, []);

    a.stop();
    a.win.fire('keydown', { key: 'Escape' });
    a.doc.fire('click', { target: 'draussen' });
    assert.deepEqual(a.calls, ['escape']);
});
