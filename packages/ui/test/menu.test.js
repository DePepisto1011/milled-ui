// Tests für die gemeinsame Menü-Logik (laufen mit dem eingebauten Node-Test-Runner: npm test)
import test from 'node:test';
import assert from 'node:assert/strict';
import { nextIndex } from '../src/lib/menu.js';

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
