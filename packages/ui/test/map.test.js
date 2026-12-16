import assert from 'node:assert/strict';
import { test } from 'node:test';
import { DEFAULT_STYLES, arcCoordinates, clamp, lineFeature, pickStyle, resolveTheme, toPointCollection } from '../src/lib/map.js';

const root = (attributes = {}, classes = []) => ({
    getAttribute: (name) => attributes[name] ?? null,
    classList: { contains: (name) => classes.includes(name) },
});

test('resolveTheme: erzwungene Wahl, Attribute, Klasse und System in dieser Reihenfolge', () => {
    assert.equal(resolveTheme('dark', root(), false), 'dark');
    assert.equal(resolveTheme(null, root({ 'data-milled-theme': 'light' }, ['dark']), true), 'light');
    assert.equal(resolveTheme(null, root({ 'data-theme': 'ocean-dark' }), false), 'dark');
    assert.equal(resolveTheme(null, root({ 'data-theme': 'sand-light' }), true), 'light');
    assert.equal(resolveTheme(null, root({}, ['dark']), false), 'dark');
    assert.equal(resolveTheme(null, root(), true), 'dark');
    assert.equal(resolveTheme(null, root(), false), 'light');
});

test('pickStyle: einzelner Stil gewinnt, sonst hell/dunkel, sonst OpenFreeMap', () => {
    assert.equal(pickStyle({ light: 'a', dark: 'b' }, 'eins', 'dark'), 'eins');
    assert.equal(pickStyle({ light: 'a', dark: 'b' }, null, 'dark'), 'b');
    assert.equal(pickStyle({ light: 'a' }, null, 'dark'), 'a');
    assert.equal(pickStyle(null, null, 'dark'), DEFAULT_STYLES.dark);
    assert.equal(pickStyle(null, null, 'light'), DEFAULT_STYLES.light);
    assert.match(DEFAULT_STYLES.light, /openfreemap\.org\/styles\/positron$/);
});

test('arcCoordinates: beginnt und endet an den Orten, biegt seitlich aus und nimmt den kürzeren Weg', () => {
    const arc = arcCoordinates([0, 0], [10, 0], 0.2, 10);
    assert.equal(arc.length, 11);
    assert.deepEqual(arc[0], [0, 0]);
    assert.deepEqual(arc.at(-1), [10, 0]);
    assert.ok(arc[5][1] > 0, 'positive Biegung geht nach Norden');
    assert.ok(arcCoordinates([0, 0], [10, 0], -0.2, 10)[5][1] < 0, 'negative Biegung nach Süden');
    assert.ok(arcCoordinates([0, 0], [10, 0], 0, 10).every(([, lat]) => Math.abs(lat) < 1e-9), 'ohne Biegung gerade');
    // von 170° Ost nach 170° West: über die Datumsgrenze, nicht um die halbe Welt
    const dateline = arcCoordinates([170, 0], [-170, 0], 0, 4);
    assert.ok(dateline.every(([lng]) => lng >= 170 && lng <= 190));
});

test('toPointCollection: Listen, Objekte und FeatureCollections, Ungültiges fliegt raus', () => {
    const fromPairs = toPointCollection([[13.4, 52.5], [11.6, 48.1], ['x', 1]]);
    assert.equal(fromPairs.features.length, 2);
    assert.deepEqual(fromPairs.features[0].geometry.coordinates, [13.4, 52.5]);
    const fromObjects = toPointCollection([{ longitude: 9.99, latitude: 53.55, name: 'Hamburg' }, { lng: 1, lat: 2 }]);
    assert.equal(fromObjects.features[0].properties.name, 'Hamburg');
    assert.deepEqual(fromObjects.features[1].geometry.coordinates, [1, 2]);
    const collection = { type: 'FeatureCollection', features: [] };
    assert.equal(toPointCollection(collection), collection);
    assert.deepEqual(toPointCollection(null).features, []);
});

test('lineFeature und clamp', () => {
    assert.deepEqual(lineFeature([[0, 0], [1, 1]], { id: 'a' }).geometry, { type: 'LineString', coordinates: [[0, 0], [1, 1]] });
    assert.equal(clamp(9, 0, 5), 5);
    assert.equal(clamp(-1, 0, 5), 0);
    assert.equal(clamp(3, 0, 5), 3);
});
