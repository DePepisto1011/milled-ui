import test from 'node:test';
import assert from 'node:assert/strict';
import { once, reinsert } from '../src/lib/undo.js';

/** Liste mit den drei Methoden, die reinsert braucht */
function fakeList(...items) {
    const children = [...items];
    return {
        children,
        contains: (node) => children.includes(node),
        appendChild: (node) => children.push(node),
        insertBefore: (node, reference) => children.splice(children.indexOf(reference), 0, node),
    };
}

test('reinsert: setzt das Element vor seinen alten Nachfolger zurück', () => {
    const list = fakeList('a', 'c');
    reinsert(list, 'b', 'c');
    assert.deepEqual(list.children, ['a', 'b', 'c']);
});

test('reinsert: ohne Nachfolger oder wenn er nicht mehr in der Liste steht, ans Ende', () => {
    const list = fakeList('a');
    reinsert(list, 'b', null);
    reinsert(list, 'c', 'weg');
    assert.deepEqual(list.children, ['a', 'b', 'c']);
});

test('once: wirkt nur beim ersten erfolgreichen Aufruf', () => {
    let calls = 0;
    const undo = once(() => {
        calls += 1;
    });
    assert.equal(undo(), true);
    assert.equal(undo(), false);
    assert.equal(calls, 1);
});

test('once: liefert restore false, bleibt die Funktion für einen weiteren Versuch offen', () => {
    let ready = false;
    const undo = once(() => ready);
    assert.equal(undo(), false);
    ready = true;
    assert.equal(undo(), true);
    assert.equal(undo(), false);
});
