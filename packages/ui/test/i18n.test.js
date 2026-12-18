import test from 'node:test';
import assert from 'node:assert/strict';
import { t } from '../src/lib/i18n.js';
import { readFileSync } from 'node:fs';

// Die Schlüssel von Deutsch und Englisch müssen übereinstimmen: sonst fehlt in einer Sprache ein Text
function keysOf(language) {
    const source = readFileSync(new URL('../src/lib/i18n.js', import.meta.url), 'utf8');
    const start = source.indexOf(`    ${language}: {`);
    const end = source.indexOf('\n    },', start);

    return [...source.slice(start, end).matchAll(/^\s{8}'([a-z_.]+)':/gm)].map((match) => match[1]);
}

test('Texte im Browser: Deutsch und Englisch haben dieselben Schlüssel', () => {
    assert.deepEqual(keysOf('en'), keysOf('de'));
    assert.ok(keysOf('de').length > 30);
});

test('Texte im Browser: Platzhalter werden in beiden Sprachen ersetzt', () => {
    assert.equal(t('kanban.column_deleted', { count: 3, target: 'Done' }, 'de'), 'Spalte gelöscht, 3 Karten nach Done verschoben');
    assert.equal(t('kanban.column_deleted', { count: 3, target: 'Done' }, 'en'), 'Column deleted, 3 cards moved to Done');
    assert.equal(t('kanban.card_added', { title: 'Task', column: 'Todo' }, 'en'), 'Task added to Todo');
    assert.equal(t('kanban.gibt_es_nicht', {}, 'en'), 'kanban.gibt_es_nicht');
});
