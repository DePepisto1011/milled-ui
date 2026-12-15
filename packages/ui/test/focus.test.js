import test from 'node:test';
import assert from 'node:assert/strict';
import { nextFocusIndex } from '../src/lib/focus.js';

test('nextFocusIndex: nichts fokussierbar', () => {
    assert.equal(nextFocusIndex(0, 0), -1);
});

test('nextFocusIndex: Tab geht eins weiter und springt am Ende nach vorn', () => {
    assert.equal(nextFocusIndex(0, 3), 1);
    assert.equal(nextFocusIndex(2, 3), 0);
});

test('nextFocusIndex: Shift+Tab geht zurück und springt am Anfang nach hinten', () => {
    assert.equal(nextFocusIndex(2, 3, true), 1);
    assert.equal(nextFocusIndex(0, 3, true), 2);
});

test('nextFocusIndex: Fokus außerhalb des Dialogs holt ihn hinein', () => {
    assert.equal(nextFocusIndex(-1, 3), 0);
    assert.equal(nextFocusIndex(-1, 3, true), 2);
});
