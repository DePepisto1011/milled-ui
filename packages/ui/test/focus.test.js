import test from 'node:test';
import assert from 'node:assert/strict';
import { canFocus, cycleFocus, focusAfterHide, nextFocusIndex, ROVING_ATTRIBUTE, rovingItems, rovingTabindex, stepIndex, trapFocus } from '../src/lib/focus.js';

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
/** Dokument mit body und Elementen, die man verstecken kann (versteckt = kein offsetParent). */
function fakeDocument() {
    const doc = { body: { name: 'body' }, activeElement: null };
    doc.activeElement = doc.body;
    const make = (name, children = []) => {
        const node = {
            name,
            children,
            offsetParent: {},
            focus(options) { doc.activeElement = this; this.options = options; },
            contains(other) { return other === this || this.children.some((child) => child.contains(other)); },
            hide() { this.offsetParent = null; this.children.forEach((child) => child.hide()); },
        };
        return node;
    };
    return { doc, make };
}

test('canFocus: nur sichtbare, nicht gesperrte, verbundene Elemente', () => {
    assert.equal(canFocus(null), false);
    assert.equal(canFocus({ focus() {}, offsetParent: {} }), true);
    assert.equal(canFocus({ focus() {}, offsetParent: null }), false);
    assert.equal(canFocus({ focus() {}, offsetParent: null, getClientRects: () => [1] }), true, 'position: fixed hat kein offsetParent, aber Rechtecke');
    assert.equal(canFocus({ focus() {}, offsetParent: {}, disabled: true }), false);
    assert.equal(canFocus({ focus() {}, offsetParent: {}, isConnected: false }), false);
});

test('focusAfterHide: Fokus im ausgeblendeten Bereich geht auf das erste erreichbare Ersatzziel', () => {
    const { doc, make } = fakeDocument();
    const button = make('weiter');
    const box = make('fragen', [button]);
    const hiddenTarget = make('versteckt');
    hiddenTarget.hide();
    const done = make('fertig');
    button.focus();

    const restore = focusAfterHide(box, [hiddenTarget, () => done], { doc, preventScroll: true });
    box.hide();
    doc.activeElement = doc.body;
    assert.equal(restore(), done);
    assert.equal(doc.activeElement, done);
    assert.deepEqual(done.options, { preventScroll: true });
});

test('focusAfterHide: Fokus auf einem gesperrten oder versteckten Knopf gilt als verloren', () => {
    const { doc, make } = fakeDocument();
    const send = make('senden');
    const field = make('feld');
    send.focus();
    const restore = focusAfterHide(send, field, { doc });
    send.disabled = true;
    assert.equal(restore(), field);
    assert.equal(doc.activeElement, field);
});

test('focusAfterHide: lag der Fokus woanders oder wurde er schon neu gesetzt, passiert nichts', () => {
    const { doc, make } = fakeDocument();
    const box = make('box', [make('knopf')]);
    const elsewhere = make('anderswo');
    const field = make('feld');

    elsewhere.focus();
    const untouched = focusAfterHide(box, field, { doc });
    box.hide();
    assert.equal(untouched(), null);
    assert.equal(doc.activeElement, elsewhere);

    box.children[0].offsetParent = {};
    box.offsetParent = {};
    box.children[0].focus();
    const restore = focusAfterHide(box, field, { doc });
    box.hide();
    elsewhere.focus();
    assert.equal(restore(), null, 'jemand anderes hat den Fokus schon gesetzt');
    assert.equal(doc.activeElement, elsewhere);

    // Bleibt der Knopf sichtbar und fokussiert, wird nichts verschoben
    const stay = make('bleibt');
    stay.focus();
    assert.equal(focusAfterHide(stay, field, { doc })(), null);
    assert.equal(doc.activeElement, stay);
});

/** Knopf-Attrappe mit tabIndex und setAttribute */
function rovingButton(extra = {}) {
    return { tabIndex: 0, attributes: {}, offsetParent: {}, setAttribute(name, value) { this.attributes[name] = value; }, ...extra };
}

test('rovingTabindex: genau ein Element ist Tab-Stopp, alle werden als verwaltet markiert', () => {
    const items = [rovingButton(), rovingButton(), rovingButton()];
    assert.equal(rovingTabindex(items, 1), 1);
    assert.deepEqual(items.map((item) => item.tabIndex), [-1, 0, -1]);
    assert.ok(items.every((item) => ROVING_ATTRIBUTE in item.attributes));
});

test('rovingTabindex: Index außerhalb wird in den Bereich gezogen, leere Liste ergibt -1', () => {
    const items = [rovingButton(), rovingButton()];
    assert.equal(rovingTabindex(items, 9), 1);
    assert.equal(rovingTabindex(items, -1), 0);
    assert.equal(rovingTabindex(items, undefined), 0);
    assert.equal(rovingTabindex([], 0), -1);
});

test('rovingItems: findet auch verwaltete Elemente mit tabindex -1, aber keine gesperrten oder versteckten', () => {
    const visible = rovingButton();
    const disabled = rovingButton({ disabled: true });
    const hidden = rovingButton({ offsetParent: null });
    let selector = '';
    const root = {
        querySelectorAll: (query) => {
            selector = query;
            return [visible, disabled, hidden];
        },
    };
    assert.deepEqual(rovingItems(root), [visible]);
    assert.ok(selector.includes('[' + ROVING_ATTRIBUTE + ']'));
    assert.deepEqual(rovingItems(null), []);
});
