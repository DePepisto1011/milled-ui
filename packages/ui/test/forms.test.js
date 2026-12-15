import test from 'node:test';
import assert from 'node:assert/strict';
import { t } from '../src/lib/i18n.js';
import { checkAllState, fillDigits, filterOptions, matchesSearch, normalizeSearch, sliderPercent } from '../src/lib/forms.js';

test('fillDigits: einzelne Ziffer wird gesetzt und Fokus rückt vor', () => {
    const r = fillDigits(['', '', '', ''], 0, '7');
    assert.deepEqual(r.digits, ['7', '', '', '']);
    assert.equal(r.next, 1);
});

test('fillDigits: eingefügter Code verteilt sich auf mehrere Zellen', () => {
    const r = fillDigits(['', '', '', '', '', ''], 0, '123456');
    assert.deepEqual(r.digits, ['1', '2', '3', '4', '5', '6']);
    assert.equal(r.next, 5);
});

test('fillDigits: Nicht-Ziffern werden bei numeric ignoriert', () => {
    const r = fillDigits(['', '', '', ''], 0, '1a-2 3');
    assert.deepEqual(r.digits, ['1', '2', '3', '']);
});

test('fillDigits: zu langer Text wird abgeschnitten', () => {
    const r = fillDigits(['', '', ''], 1, '9876');
    assert.deepEqual(r.digits, ['', '9', '8']);
});

test('filterOptions: leerer Suchbegriff liefert alles', () => {
    const o = [{ value: 'a', label: 'Apfel' }, { value: 'b', label: 'Birne' }];
    assert.equal(filterOptions(o, '  ').length, 2);
});

test('filterOptions: Teilwort, Groß-/Kleinschreibung egal', () => {
    const o = [{ value: 'a', label: 'Apfel' }, { value: 'b', label: 'Birne' }];
    assert.deepEqual(filterOptions(o, 'IRN'), [{ value: 'b', label: 'Birne' }]);
});

test('sliderPercent: berechnet und begrenzt auf 0 bis 100', () => {
    assert.equal(sliderPercent(50, 0, 100), 50);
    assert.equal(sliderPercent(150, 0, 100), 100);
    assert.equal(sliderPercent(-5, 0, 100), 0);
    assert.equal(sliderPercent(5, 10, 10), 0);
});

test('checkAllState: keiner, einige, alle und leere Gruppe', () => {
    assert.deepEqual(checkAllState(0, 3), { checked: false, indeterminate: false });
    assert.deepEqual(checkAllState(2, 3), { checked: false, indeterminate: true });
    assert.deepEqual(checkAllState(3, 3), { checked: true, indeterminate: false });
    assert.deepEqual(checkAllState(0, 0), { checked: false, indeterminate: false });
});

test('matchesSearch: ohne Groß-/Kleinschreibung und Akzente, jedes Wort muss vorkommen', () => {
    assert.equal(normalizeSearch('  Österreich  Süd '), 'osterreich sud');
    assert.ok(matchesSearch('Österreich', 'osterr'));
    assert.ok(matchesSearch('Freiburg im Breisgau', 'frei br'));
    assert.ok(!matchesSearch('Freiburg im Breisgau', 'frei köln'));
    assert.ok(matchesSearch('Berlin', '   '));
});

test('i18n: Texte auf Deutsch und Englisch mit Platzhaltern, unbekannte Sprache wird Englisch', () => {
    assert.equal(t('upload.count', { file: 'a.pdf', max: 3 }, 'de'), 'a.pdf: es sind höchstens 3 Dateien erlaubt.');
    assert.equal(t('upload.count', { file: 'a.pdf', max: 3 }, 'en'), 'a.pdf: at most 3 files are allowed.');
    assert.equal(t('preset.loaded', {}, 'fr'), 'Preset geladen.', 'ohne eigene Übersetzung gilt Deutsch als Rückfall');
    assert.equal(t('gibt.es.nicht', {}, 'en'), 'gibt.es.nicht');
});
