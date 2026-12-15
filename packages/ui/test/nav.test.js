import test from 'node:test';
import assert from 'node:assert/strict';
import { nextNavStack } from '../src/lib/nav.js';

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
