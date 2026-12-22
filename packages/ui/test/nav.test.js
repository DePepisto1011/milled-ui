import test from 'node:test';
import assert from 'node:assert/strict';
import { nextNavMenuToggle, nextNavStack, nextRovingIndex } from '../src/lib/nav.js';

test('nextNavStack: Unterebenen öffnen, zurück und zur obersten Ebene', () => {
    let stack = nextNavStack([], 'open', 'produkte');
    assert.deepEqual(stack, ['produkte']);
    stack = nextNavStack(stack, 'open', 'holz');
    assert.deepEqual(stack, ['produkte', 'holz']);
    assert.deepEqual(nextNavStack(stack, 'back'), ['produkte']);
    assert.deepEqual(nextNavStack(stack, 'reset'), []);
    assert.deepEqual(nextNavStack([], 'back'), []);
});

test('nextNavStack: eine schon offene Ebene wird nicht doppelt eingetragen', () => {
    assert.deepEqual(nextNavStack(['produkte', 'holz'], 'open', 'produkte'), ['produkte']);
});

test('nextNavMenuToggle: Klick nach Öffnen per Überfahren lässt das Panel offen, der nächste schließt', () => {
    let state = nextNavMenuToggle({ open: true, openedByHover: true });
    assert.deepEqual(state, { open: true, openedByHover: false });
    state = nextNavMenuToggle(state);
    assert.deepEqual(state, { open: false, openedByHover: false });
    assert.deepEqual(nextNavMenuToggle(state), { open: true, openedByHover: false });
});
test('nextRovingIndex: waagerecht ←/→ umlaufend, Home/End, andere Tasten null', () => {
    assert.equal(nextRovingIndex('ArrowRight', 0, 3), 1);
    assert.equal(nextRovingIndex('ArrowRight', 2, 3), 0);
    assert.equal(nextRovingIndex('ArrowLeft', 0, 3), 2);
    assert.equal(nextRovingIndex('Home', 2, 3), 0);
    assert.equal(nextRovingIndex('End', 0, 3), 2);
    assert.equal(nextRovingIndex('ArrowDown', 0, 3), null);
    assert.equal(nextRovingIndex('Enter', 0, 3), null);
    assert.equal(nextRovingIndex('ArrowRight', 0, 0), null);
});

test('nextRovingIndex: senkrecht ↑/↓; ohne Fokus führt ↓ zum ersten und ↑ zum letzten', () => {
    assert.equal(nextRovingIndex('ArrowDown', 1, 3, 'vertical'), 2);
    assert.equal(nextRovingIndex('ArrowUp', 0, 3, 'vertical'), 2);
    assert.equal(nextRovingIndex('ArrowRight', 0, 3, 'vertical'), null);
    assert.equal(nextRovingIndex('ArrowDown', -1, 3, 'vertical'), 0);
    assert.equal(nextRovingIndex('ArrowUp', -1, 3, 'vertical'), 2);
});