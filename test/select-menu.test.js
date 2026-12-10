import test from 'node:test';
import assert from 'node:assert/strict';
import { edgeActive, moveActive, typeahead, visibleOptions } from '../src/lib/select-menu.js';

const options = [
    { value: 'button', label: 'Button', group: 'Actions' },
    { value: 'dropdown', label: 'Dropdown', group: 'Actions', disabled: true },
    { value: 'kbd', label: 'Kbd', group: 'Actions' },
    { value: 'input', label: 'Input', group: 'Formulare' },
    { value: 'groesse', label: 'Größe', group: 'Formulare' },
];
const all = [0, 1, 2, 3, 4];

test('visibleOptions: findet nach Beschriftung und Gruppe, ohne Akzente, leer = alle', () => {
    assert.deepEqual(visibleOptions(options, ''), all);
    assert.deepEqual(visibleOptions(options, 'drop'), [1]);
    assert.deepEqual(visibleOptions(options, 'formulare'), [3, 4]);
    assert.deepEqual(visibleOptions(options, 'GROSSE'), [4]);
    assert.deepEqual(visibleOptions(options, 'xyz'), []);
});

test('moveActive: überspringt gesperrte, läuft im Kreis und bleibt in den sichtbaren', () => {
    assert.equal(moveActive(options, all, 0, 1), 2);
    assert.equal(moveActive(options, all, 4, 1), 0);
    assert.equal(moveActive(options, all, 0, -1), 4);
    assert.equal(moveActive(options, [3, 4], 0, 1), 3);
    assert.equal(moveActive(options, [1], 1, 1), -1);
});

test('edgeActive: erste und letzte wählbare Option', () => {
    assert.equal(edgeActive(options, all), 0);
    assert.equal(edgeActive(options, all, true), 4);
    assert.equal(edgeActive(options, [1]), -1);
});

test('typeahead: springt zur nächsten passenden Option hinter der aktuellen', () => {
    assert.equal(typeahead(options, all, 0, 'k'), 2);
    assert.equal(typeahead(options, all, 2, 'b'), 0);
    assert.equal(typeahead(options, all, 0, 'gr'), 4);
    assert.equal(typeahead(options, all, 0, 'd'), -1);
    assert.equal(typeahead(options, all, 0, ''), -1);
});
