import test from 'node:test';
import assert from 'node:assert/strict';
import { insertionIndex, moveItem } from '../src/lib/sort.js';

const rects = [
    { top: 0, height: 40 },
    { top: 50, height: 40 },
    { top: 100, height: 40 },
];

test('insertionIndex: ganz oben, mittendrin und ganz unten', () => {
    assert.equal(insertionIndex(rects, 5), 0);
    assert.equal(insertionIndex(rects, 60), 1);
    assert.equal(insertionIndex(rects, 75), 2);
    assert.equal(insertionIndex(rects, 500), 3);
});

test('insertionIndex: leere Liste', () => {
    assert.equal(insertionIndex([], 10), 0);
});

test('moveItem: verschiebt nach hinten und nach vorn', () => {
    assert.deepEqual(moveItem(['a', 'b', 'c'], 0, 2), ['b', 'c', 'a']);
    assert.deepEqual(moveItem(['a', 'b', 'c'], 2, 0), ['c', 'a', 'b']);
});

test('moveItem: ungültige Positionen verändern nichts, Original bleibt unberührt', () => {
    const list = ['a', 'b'];
    assert.deepEqual(moveItem(list, 5, 0), ['a', 'b']);
    assert.deepEqual(moveItem(list, 0, 99), ['b', 'a']);
    assert.deepEqual(list, ['a', 'b']);
});
