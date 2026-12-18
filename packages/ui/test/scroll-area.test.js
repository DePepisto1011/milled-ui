import test from 'node:test';
import assert from 'node:assert/strict';
import { overflowState } from '../src/components/scroll-area/scroll-area.js';

const box = (extra) => ({ scrollTop: 0, scrollLeft: 0, scrollHeight: 400, scrollWidth: 200, clientHeight: 100, clientWidth: 200, ...extra });

test('Scroll-Area: am Anfang gibt es nur Inhalt nach unten', () => {
    assert.deepEqual(overflowState(box({})), { overflowY: true, overflowX: false, up: false, down: true, left: false, right: false });
});

test('Scroll-Area: in der Mitte wartet Inhalt oben und unten, am Ende nur oben', () => {
    assert.deepEqual([overflowState(box({ scrollTop: 100 })).up, overflowState(box({ scrollTop: 100 })).down], [true, true]);
    assert.deepEqual([overflowState(box({ scrollTop: 300 })).up, overflowState(box({ scrollTop: 300 })).down], [true, false]);
});

test('Scroll-Area: ohne Überlauf gibt es keine Schatten und keine Knöpfe; Rundungsfehler zählen nicht', () => {
    const none = overflowState(box({ scrollHeight: 100 }));
    assert.deepEqual([none.overflowY, none.up, none.down], [false, false, false]);
    assert.equal(overflowState(box({ scrollHeight: 100.6 })).overflowY, false);
    assert.equal(overflowState(box({ scrollTop: 299.5 })).down, false);
});

test('Scroll-Area: waagerecht, auch von rechts nach links (scrollLeft ist dort negativ)', () => {
    const wide = { scrollWidth: 600, clientWidth: 200 };
    assert.deepEqual([overflowState(box({ ...wide, scrollLeft: 0 })).left, overflowState(box({ ...wide, scrollLeft: 0 })).right], [false, true]);
    assert.deepEqual([overflowState(box({ ...wide, scrollLeft: 400 })).left, overflowState(box({ ...wide, scrollLeft: 400 })).right], [true, false]);
    assert.deepEqual([overflowState(box({ ...wide, scrollLeft: 0 }), true).left, overflowState(box({ ...wide, scrollLeft: 0 }), true).right], [true, false]);
    assert.deepEqual([overflowState(box({ ...wide, scrollLeft: -400 }), true).left, overflowState(box({ ...wide, scrollLeft: -400 }), true).right], [false, true]);
});