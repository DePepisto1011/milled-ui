import assert from 'node:assert/strict';
import { test } from 'node:test';
import { readStored, writeStored } from '../src/lib/storage.js';

test('Speicher gesperrt: lesen liefert null, schreiben false', () => {
    const alt = Object.getOwnPropertyDescriptor(globalThis, 'localStorage');
    Object.defineProperty(globalThis, 'localStorage', { configurable: true, get() { throw new Error('gesperrt'); } });
    assert.equal(readStored('a'), null);
    assert.equal(writeStored('a', '1'), false);
    if (alt) { Object.defineProperty(globalThis, 'localStorage', alt); } else { delete globalThis.localStorage; }
});

test('Speicher erreichbar: Wert wird geschrieben und gelesen', () => {
    const daten = new Map();
    globalThis.localStorage = { getItem: (k) => daten.get(k) ?? null, setItem: (k, v) => daten.set(k, v) };
    assert.equal(writeStored('a', '1'), true);
    assert.equal(readStored('a'), '1');
    assert.equal(readStored('b'), null);
    delete globalThis.localStorage;
});
