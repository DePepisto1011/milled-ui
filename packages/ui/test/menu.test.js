// Tests für die gemeinsame Menü-Logik (laufen mit dem eingebauten Node-Test-Runner: npm test)
import test from 'node:test';
import assert from 'node:assert/strict';
import { linkTrigger, menuKeyboard, nextIndex, typeaheadIndex } from '../src/lib/menu.js';

test('nextIndex: ohne Einträge gibt es keinen Fokus', () => {
    assert.equal(nextIndex(-1, 1, 0), -1);
});

test('nextIndex: Pfeil runter ohne aktuellen Fokus springt zum ersten Eintrag', () => {
    assert.equal(nextIndex(-1, 1, 4), 0);
});

test('nextIndex: Pfeil hoch ohne aktuellen Fokus springt zum letzten Eintrag', () => {
    assert.equal(nextIndex(-1, -1, 4), 3);
});

test('nextIndex: am Ende geht es wieder von vorn los', () => {
    assert.equal(nextIndex(3, 1, 4), 0);
});

test('nextIndex: am Anfang geht es nach hinten zum letzten Eintrag', () => {
    assert.equal(nextIndex(0, -1, 4), 3);
});

test('typeaheadIndex: ein Buchstabe springt zum nächsten Eintrag mit diesem Anfang und am Ende wieder nach vorn', () => {
    const labels = ['bearbeiten', 'duplizieren', 'bewegen', 'löschen'];
    assert.equal(typeaheadIndex(labels, 'b', -1), 0);
    assert.equal(typeaheadIndex(labels, 'b', 0), 2);
    assert.equal(typeaheadIndex(labels, 'b', 2), 0);
    assert.equal(typeaheadIndex(labels, 'L', 0), 3);
});

test('typeaheadIndex: ein Suchwort sucht ab dem aktuellen Eintrag, derselbe Buchstabe mehrfach wechselt weiter', () => {
    const labels = ['bearbeiten', 'duplizieren', 'bewegen'];
    assert.equal(typeaheadIndex(labels, 'bew', 0), 2);
    assert.equal(typeaheadIndex(labels, 'bea', 0), 0);
    assert.equal(typeaheadIndex(labels, 'bb', 0), 2);
    assert.equal(typeaheadIndex(labels, 'x', 0), -1);
    assert.equal(typeaheadIndex([], 'a', -1), -1);
    assert.equal(typeaheadIndex(labels, '', 0), -1);
});

test('menuKeyboard.typeahead: fokussiert den Treffer, sammelt Buchstaben und lässt Kürzel mit Strg sowie Leertaste durch', () => {
    const focused = [];
    const item = (text) => ({ textContent: text, focus() { focused.push(text); globalThis.document.activeElement = this; }, querySelector: () => null });
    const items = [item('Bearbeiten'), item('Duplizieren'), item('Bewegen')];
    const previous = globalThis.document;
    globalThis.document = { activeElement: null };
    try {
        const menu = { ...menuKeyboard, $refs: { menu: { querySelectorAll: () => items } } };
        let prevented = 0;
        const key = (k, extra = {}) => menu.typeahead({ key: k, preventDefault: () => (prevented += 1), ...extra });
        key('d');
        key('b', { ctrlKey: true });
        key(' ');
        assert.deepEqual(focused, ['Duplizieren']);
        assert.equal(prevented, 1);
        menu.milledTypeaheadAt = 0;
        globalThis.document.activeElement = null;
        key('b');
        key('e');
        key('w');
        assert.deepEqual(focused, ['Duplizieren', 'Bearbeiten', 'Bearbeiten', 'Bewegen']);
    } finally {
        globalThis.document = previous;
    }
});

test('linkTrigger: ARIA aus dem Server-HTML bleibt unverändert, sonst feste ID aus dem Menü statt Zufall', () => {
    const attrs = (initial = {}) => {
        const map = new Map(Object.entries(initial));
        return { hasAttribute: (n) => map.has(n), getAttribute: (n) => map.get(n) ?? null, setAttribute: (n, v) => map.set(n, String(v)), map };
    };
    const server = { id: 'menu-1-trigger', ...attrs({ 'aria-haspopup': 'menu', 'aria-expanded': 'true' }) };
    const popup = { id: 'menu-1', ...attrs({ 'aria-labelledby': 'eigener-name' }) };
    linkTrigger({ querySelector: () => server }, popup, 'menu');
    assert.equal(server.map.get('aria-expanded'), 'true');
    assert.equal(popup.map.get('aria-labelledby'), 'eigener-name');

    const bare = { id: '', ...attrs() };
    const panel = { id: 'pop-2', ...attrs() };
    linkTrigger({ querySelector: () => bare }, panel, 'dialog');
    assert.equal(bare.id, 'pop-2-trigger');
    assert.equal(bare.map.get('aria-haspopup'), 'dialog');
    assert.equal(panel.map.get('aria-labelledby'), 'pop-2-trigger');
});