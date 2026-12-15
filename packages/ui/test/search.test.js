import test from 'node:test';
import assert from 'node:assert/strict';
import { cleanResults, filterResults, groupResults, moveIndex } from '../src/lib/search.js';

const items = [
    { label: 'Button', href: '/docs/button', description: 'Knopf für Aktionen', group: 'Actions' },
    { label: 'Badge', href: '/docs/badge', description: 'Kleine Status-Markierung', group: 'Feedback' },
    { label: 'Command-Palette', href: '/docs/command', description: 'Suchbare Befehlsliste', group: 'Actions' },
];

test('filterResults: leere Eingabe zeigt nichts, sonst Titel, Beschreibung und Gruppe, ohne Akzente und Großschreibung', () => {
    assert.deepEqual(filterResults(items, ''), []);
    assert.deepEqual(filterResults(items, '   '), []);
    assert.deepEqual(filterResults(items, 'BUTTON').map((i) => i.label), ['Button']);
    assert.deepEqual(filterResults(items, 'markierung').map((i) => i.label), ['Badge']);
    assert.deepEqual(filterResults(items, 'actions').map((i) => i.label), ['Button', 'Command-Palette']);
    assert.deepEqual(filterResults(items, 'knopf aktion').map((i) => i.label), ['Button']);
    assert.deepEqual(filterResults(items, 'nichts davon'), []);
});

test('filterResults: begrenzt die Anzahl', () => {
    const many = Array.from({ length: 20 }, (_, i) => ({ label: `Eintrag ${i}`, href: '/x' }));
    assert.equal(filterResults(many, 'eintrag').length, 8);
    assert.equal(filterResults(many, 'eintrag', 3).length, 3);
});

test('groupResults: Gruppen in der Reihenfolge des Auftretens, Index läuft durch', () => {
    const groups = groupResults(items);
    assert.deepEqual(groups.map((g) => g.name), ['Actions', 'Feedback']);
    assert.deepEqual(groups[0].items.map((i) => i.index), [0, 2]);
    assert.deepEqual(groups[1].items.map((i) => i.index), [1]);
    assert.deepEqual(groupResults([{ label: 'A' }]).map((g) => g.name), ['']);
});

test('moveIndex: springt am Ende auf die andere Seite, ohne Treffer -1', () => {
    assert.equal(moveIndex(0, 1, 3), 1);
    assert.equal(moveIndex(2, 1, 3), 0);
    assert.equal(moveIndex(0, -1, 3), 2);
    assert.equal(moveIndex(-1, 1, 3), 0);
    assert.equal(moveIndex(0, 1, 0), -1);
});

test('cleanResults: nur Treffer mit Titel und sicherer Adresse', () => {
    const clean = cleanResults([
        { label: 'A', href: '/docs/a', description: 'x', group: 'G' },
        { label: 'B', href: 'https://example.com/b' },
        { label: 'C', href: 'javascript:alert(1)' },
        { label: 'D', href: '//evil.example/x' },
        { label: 'E' },
        { href: '/ohne-titel' },
        null,
        'text',
    ]);
    assert.deepEqual(clean.map((i) => i.label), ['A', 'B']);
    assert.equal(clean[0].group, 'G');
    assert.equal(clean[1].description, undefined);
    assert.deepEqual(cleanResults({ nicht: 'eine liste' }), []);
});
