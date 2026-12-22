import test from 'node:test';
import assert from 'node:assert/strict';
import { cycleFocus, nextFocusIndex, stepIndex, trapFocus } from '../src/lib/focus.js';

/** Minimaler Container mit fokussierbaren Elementen; merkt sich, welches den Fokus bekommt. */
function fakeRoot(count) {
    const doc = { activeElement: null };
    const make = (name) => ({ name, offsetParent: {}, focus() { doc.activeElement = this; } });
    const items = Array.from({ length: count }, (_, i) => make(`item-${i}`));
    const root = { ...make('root'), querySelectorAll: () => items };
    return { doc, items, root };
}

/** Tastendruck mit Merker für preventDefault. */
function key(name, shiftKey = false) {
    return { key: name, shiftKey, prevented: false, preventDefault() { this.prevented = true; } };
}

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

test('trapFocus: Tab springt vom letzten zum ersten Element, Shift+Tab vom ersten zum letzten', () => {
    const { doc, items, root } = fakeRoot(3);
    doc.activeElement = items[2];
    const tab = key('Tab');
    trapFocus(root, tab, doc);
    assert.equal(doc.activeElement, items[0]);
    assert.ok(tab.prevented);

    trapFocus(root, key('Tab', true), doc);
    assert.equal(doc.activeElement, items[2]);
});

test('trapFocus: Fokus außerhalb wird hineingeholt, ohne Fokussierbares bekommt der Container den Fokus', () => {
    const outside = fakeRoot(2);
    outside.doc.activeElement = { name: 'seite' };
    trapFocus(outside.root, key('Tab'), outside.doc);
    assert.equal(outside.doc.activeElement, outside.items[0]);

    const empty = fakeRoot(0);
    trapFocus(empty.root, key('Tab'), empty.doc);
    assert.equal(empty.doc.activeElement, empty.root);
});

test('cycleFocus: Tab wandert nur zwischen Menü-Knopf und Menü (auch wenn das Menü woanders im Dokument liegt)', () => {
    const { doc, items } = fakeRoot(2);
    const toggle = { name: 'knopf', focus() { doc.activeElement = this; } };
    const list = [toggle, ...items];

    doc.activeElement = toggle;
    cycleFocus(list, key('Tab'), toggle, doc);
    assert.equal(doc.activeElement, items[0]);

    doc.activeElement = items[1];
    cycleFocus(list, key('Tab'), toggle, doc);
    assert.equal(doc.activeElement, toggle);

    cycleFocus(list, key('Tab', true), toggle, doc);
    assert.equal(doc.activeElement, items[1]);

    // Leere Liste: der Ersatz bekommt den Fokus
    doc.activeElement = null;
    cycleFocus([], key('Tab'), toggle, doc);
    assert.equal(doc.activeElement, toggle);
});

test('trapFocus: andere Tasten bleiben unberührt', () => {
    const { doc, items, root } = fakeRoot(2);
    doc.activeElement = items[1];
    const enter = key('Enter');
    trapFocus(root, enter, doc);
    assert.equal(doc.activeElement, items[1]);
    assert.equal(enter.prevented, false);
});

test('stepIndex: Pfeile gehen mit Umbruch weiter, Pos1 und Ende springen an die Enden', () => {
    assert.equal(stepIndex(0, 1, 3), 1);
    assert.equal(stepIndex(2, 1, 3), 0);
    assert.equal(stepIndex(0, -1, 3), 2);
    assert.equal(stepIndex(-1, 1, 3), 0);
    assert.equal(stepIndex(1, 'first', 3), 0);
    assert.equal(stepIndex(1, 'last', 3), 2);
    assert.equal(stepIndex(0, 1, 0), -1);
});