import test from 'node:test';
import assert from 'node:assert/strict';
import { activeIndex, isScrolledToEnd, slugify, uniqueId } from '../src/lib/toc.js';

test('slugify: Umlaute, Sonderzeichen und leere Texte', () => {
    assert.equal(slugify('Mit Bild, Kategorie und Autor'), 'mit-bild-kategorie-und-autor');
    assert.equal(slugify('Größen & Übergänge'), 'groessen-uebergaenge');
    assert.equal(slugify('  1. Pakete installieren  '), '1-pakete-installieren');
    assert.equal(slugify('???'), 'abschnitt');
});

test('uniqueId: doppelte Überschriften bekommen eine Nummer', () => {
    const taken = new Set(['varianten']);
    assert.equal(uniqueId('varianten', taken), 'varianten-2');
    assert.equal(uniqueId('varianten', taken), 'varianten-3');
    assert.equal(uniqueId('klein', taken), 'klein');
    assert.ok(taken.has('klein'));
});

test('activeIndex: letzte Überschrift über der Messlinie, sonst die erste', () => {
    assert.equal(activeIndex([], 96), -1);
    assert.equal(activeIndex([300, 700, 1200], 96), 0);
    assert.equal(activeIndex([-400, 50, 700], 96), 1);
    assert.equal(activeIndex([-900, -400, -50], 96), 2);
});

test('activeIndex: am Seitenende gilt die letzte Überschrift', () => {
    assert.equal(activeIndex([-400, 50, 500], 96, true), 2);
});

test('isScrolledToEnd: erst nach dem ersten Scrollen und mit 2 px Toleranz', () => {
    assert.equal(isScrolledToEnd({ scrollTop: 0, clientHeight: 500, scrollHeight: 500 }), false);
    assert.equal(isScrolledToEnd({ scrollTop: 499, clientHeight: 500, scrollHeight: 1000 }), true);
    assert.equal(isScrolledToEnd({ scrollTop: 400, clientHeight: 500, scrollHeight: 1000 }), false);
});