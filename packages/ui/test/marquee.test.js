import { test } from 'node:test';
import assert from 'node:assert/strict';
import { isCopyUnsafe, stripCopy } from '../src/lib/marquee.js';
import { marquee } from '../src/elements/marquee/marquee.js';

/** Element mit Attributen und Kindern, so weit stripCopy und fill() sie brauchen */
function element(attributes = {}, children = []) {
    const attrs = new Map(Object.entries(attributes));
    const node = {
        children,
        get attributes() { return [...attrs.keys()].map((name) => ({ name })); },
        has: (name) => attrs.has(name),
        removeAttribute: (name) => attrs.delete(name),
        querySelectorAll: () => children.flatMap((child) => [child, ...child.querySelectorAll('*')]),
    };
    return node;
}

test('isCopyUnsafe erkennt IDs, Feldnamen sowie wire:- und Alpine-Attribute', () => {
    for (const name of ['id', 'name', 'for', 'form', 'wire:model', 'wire:key', 'x-data', 'x-on:click', 'x:ref', ':class', '@click']) {
        assert.equal(isCopyUnsafe(name), true, name);
    }
    for (const name of ['class', 'href', 'src', 'alt', 'data-id', 'aria-label', 'title']) {
        assert.equal(isCopyUnsafe(name), false, name);
    }
});

test('stripCopy bereinigt die Kopie samt Nachfahren und lässt Optik und Inhalt stehen', () => {
    const inner = element({ id: 'logo', class: 'milled-logo', 'wire:key': 'k' });
    const field = element({ name: 'suche', 'x-model': 'q', placeholder: 'Suchen' });
    const root = element({ 'x-ref': 'source', class: 'milled-marquee__group' }, [inner, field]);

    stripCopy(root);

    assert.equal(root.has('x-ref'), false);
    assert.equal(root.has('class'), true);
    assert.equal(inner.has('id'), false);
    assert.equal(inner.has('wire:key'), false);
    assert.equal(inner.has('class'), true);
    assert.equal(field.has('name'), false);
    assert.equal(field.has('x-model'), false);
    assert.equal(field.has('placeholder'), true);
});

test('milledMarquee füllt die Kopie, beobachtet den Inhalt und räumt in destroy() auf', () => {
    const observed = [];
    let disconnected = false;
    globalThis.MutationObserver = class {
        constructor(callback) { this.callback = callback; observed.push(this); }
        observe(target, options) { this.target = target; this.options = options; }
        disconnect() { disconnected = true; }
    };
    const clone = element({ id: 'a' }, [element({ 'x-on:click': 'x' })]);
    clone.childNodes = ['eintrag'];
    const source = { cloneNode: () => clone };
    let placed = null;
    const copy = { replaceChildren: (...nodes) => (placed = nodes) };

    const instance = Object.assign(marquee(), { $refs: { source, copy } });
    instance.init();

    assert.deepEqual(placed, ['eintrag']);
    assert.equal(clone.has('id'), false);
    assert.equal(observed[0].target, source);
    assert.equal(observed[0].options.subtree, true);

    instance.toggle();
    assert.equal(instance.paused, true);

    instance.destroy();
    assert.equal(disconnected, true);
    delete globalThis.MutationObserver;
});
