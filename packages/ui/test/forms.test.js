import test from 'node:test';
import assert from 'node:assert/strict';
import { t } from '../src/lib/i18n.js';
import { checkAllState, fillDigits, filterOptions, matchesSearch, normalizeSearch, sliderPercent, normalizeSuggestions, suggestionUrl, formatFileSize, validateFiles } from '../src/lib/forms.js';
import { autocomplete } from '../src/components/autocomplete.js';
import * as calendarLib from '../src/lib/calendar.js';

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

test('normalizeSuggestions: Texte und Objekte, ohne leere und doppelte Werte; Unsinn ergibt eine leere Liste', () => {
    assert.deepEqual(normalizeSuggestions(['Berlin', ' ', null, { label: 'Bonn', description: 'NRW' }, { name: 'Köln', value: 'k' }, { title: 'Essen' }, { label: 'Zweimal', value: 'Berlin' }, 7]), [
        { label: 'Berlin', description: null, value: 'Berlin' },
        { label: 'Bonn', description: 'NRW', value: 'Bonn' },
        { label: 'Köln', description: null, value: 'k' },
        { label: 'Essen', description: null, value: 'Essen' },
        { label: '7', description: null, value: '7' },
    ]);
    assert.deepEqual(normalizeSuggestions({ nicht: 'liste' }), []);
    assert.deepEqual(normalizeSuggestions(null), []);
});

test('suggestionUrl: hängt den Suchtext mit ? oder & an und kodiert ihn', () => {
    assert.equal(suggestionUrl('/orte', 'q', 'Düs'), '/orte?q=D%C3%BCs');
    assert.equal(suggestionUrl('/orte?land=de', 'suche', 'a b&c'), '/orte?land=de&suche=a%20b%26c');
});

test('autocomplete remote: wartet die Pause ab, holt die Vorschläge und verwirft eine veraltete Anfrage', async () => {
    const rendered = [];
    const fetched = [];
    globalThis.MutationObserver = class { observe() {} disconnect() {} };
    globalThis.fetch = (url, options) => {
        fetched.push(url);
        return new Promise((resolve, reject) => {
            options.signal.addEventListener('abort', () => reject(Object.assign(new Error('abgebrochen'), { name: 'AbortError' })));
            setTimeout(() => resolve({ ok: true, json: async () => [{ label: url }] }), 5);
        });
    };
    const field = { value: '', setAttribute() {} };
    const instance = Object.assign(autocomplete({ filter: 'remote', url: '/orte', minChars: 2, debounce: 10 }), {
        $refs: { input: field, list: { querySelectorAll: () => [], querySelector: () => null } },
        render: (items) => rendered.push(items),
        count() {},
    });

    instance.load('b');
    assert.deepEqual(rendered.at(-1), [], 'zu kurz: nichts holen, Liste leeren');
    assert.equal(instance.loading, false);

    instance.load('be');
    instance.load('ber');
    assert.equal(instance.loading, true);
    await new Promise((resolve) => setTimeout(resolve, 60));
    assert.deepEqual(fetched, ['/orte?q=ber'], 'nur die letzte Eingabe wird abgeschickt');
    assert.deepEqual(rendered.at(-1), [{ label: '/orte?q=ber', description: null, value: '/orte?q=ber' }]);
    assert.equal(instance.loading, false);

    // Serverfehler: leere Liste statt eines Fehlers
    globalThis.fetch = () => Promise.resolve({ ok: false, json: async () => [] });
    instance.load('ber');
    await new Promise((resolve) => setTimeout(resolve, 40));
    assert.deepEqual(rendered.at(-1), []);
    delete globalThis.fetch;
});

test('formatFileSize: Einheiten', () => {
    assert.equal(formatFileSize(0), '0 B');
    assert.equal(formatFileSize(1536, 'de-DE'), '1,5 KB');
    assert.equal(formatFileSize(5 * 1024 * 1024, 'de-DE'), '5 MB');
    assert.equal(formatFileSize(-1), '');
});

test('validateFiles: Typ, Größe und Anzahl', () => {
    const files = [
        { name: 'a.png', size: 100, type: 'image/png' },
        { name: 'b.pdf', size: 100, type: 'application/pdf' },
        { name: 'c.png', size: 9999, type: 'image/png' },
        { name: 'd.png', size: 100, type: 'image/png' },
    ];
    const r = validateFiles(files, { accept: 'image/*', maxSize: 1000, max: 1 });
    assert.deepEqual(r.ok.map((f) => f.name), ['a.png']);
    assert.equal(r.errors.length, 3);
    assert.match(r.errors[0], /Dateityp/);
    assert.match(r.errors[1], /zu groß/);
    assert.match(r.errors[2], /höchstens 1/);
});

test('validateFiles: Endung als Regel (.pdf) und ohne Regeln', () => {
    const f = [{ name: 'X.PDF', size: 1, type: '' }];
    assert.equal(validateFiles(f, { accept: '.pdf' }).ok.length, 1);
    assert.equal(validateFiles(f, {}).ok.length, 1);
});

test('formatFileSize und validateFiles: alter Import aus lib/calendar.js zeigt auf dieselben Funktionen (Befund C2-62)', () => {
    assert.equal(calendarLib.formatFileSize, formatFileSize);
    assert.equal(calendarLib.validateFiles, validateFiles);
});
