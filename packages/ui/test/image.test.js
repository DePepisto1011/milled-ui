// Release-Abbild: packages/laravel/ui muss dem Stand von packages/ui entsprechen (ARCHITECTURE-CONTRACT 2.3, Befund A-18).
// Das Abbild liegt nicht im Git (tools/sync-ui-image.mjs erzeugt es); fehlt es, wird der Test übersprungen.
import test from 'node:test';
import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { existsSync, readdirSync, readFileSync } from 'node:fs';
import { join, relative, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const ui = fileURLToPath(new URL('..', import.meta.url));
const image = join(ui, '..', 'laravel', 'ui');

/** Pfad → Hash aller Dateien unter root/folder */
function hashes(root, folder) {
    const out = {};
    const walk = (dir) => {
        for (const entry of readdirSync(dir, { withFileTypes: true })) {
            const path = join(dir, entry.name);
            if (entry.isDirectory()) {
                walk(path);
            } else {
                out[relative(root, path).split(sep).join('/')] = createHash('md5').update(readFileSync(path)).digest('hex');
            }
        }
    };
    walk(join(root, folder));
    return out;
}

/** Abweichende Pfade (fehlend, überzählig, anderer Inhalt) */
export function differences(source, copy) {
    const paths = new Set([...Object.keys(source), ...Object.keys(copy)]);
    return [...paths].filter((path) => source[path] !== copy[path]).sort();
}

test('Vergleich findet fehlende, überzählige und geänderte Dateien', () => {
    assert.deepEqual(differences({ a: '1', b: '2', c: '3' }, { a: '1', b: 'x', d: '4' }), ['b', 'c', 'd']);
});

test(
    'Release-Abbild packages/laravel/ui entspricht src und icons von packages/ui (A-18)',
    { skip: !existsSync(image) && 'kein Abbild vorhanden', todo: 'Bewusst offen bis zum Release-Schritt nach Welle 7: dann node tools/sync-ui-image.mjs (Stand 23.12. nach Welle 7: 170 Abweichungen, 161 in src, 9 in icons; während des Refactorings wird das Abbild nicht nachgezogen)' },
    () => {
        for (const folder of ['src', 'icons']) {
            assert.deepEqual(differences(hashes(ui, folder), hashes(image, folder)), [], `${folder} weicht ab`);
        }
    },
);
