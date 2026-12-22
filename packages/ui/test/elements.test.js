// Elemente: Prüfungen auf erzeugte bzw. globale CSS-Regeln (Befunde C1-01, C1-02 aus UI-UX-AUDIT.md).
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync, readdirSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';

const src = fileURLToPath(new URL('../src/', import.meta.url));
const read = (path) => readFileSync(join(src, path), 'utf8');

test('flags.css enthält keine nicht ausgewerteten JS-Ausdrücke (C1-01)', () => {
    const css = read('elements/flags.css');
    assert.ok(!css.includes("' + "), "flags.css enthält ' + ");
});

test('Vereinfachte Flaggen HR, MX und RS haben drei Streifen mit echten Farben (C1-01)', () => {
    const css = read('elements/flags.css');
    for (const code of ['hr', 'mx', 'rs']) {
        const rule = css.match(new RegExp(`\\.milled-flag--${code} \\{[^}]*\\}`));
        assert.ok(rule, `.milled-flag--${code} fehlt`);
        const fills = [...decodeURIComponent(rule[0]).matchAll(/fill='(#[0-9a-f]{6})'/g)].map(([, fill]) => fill);
        assert.equal(fills.length, 3, `.milled-flag--${code}: ${fills.length} Streifen`);
    }
});

test('Die Grundgröße der Icons steht nur in base.css und hat die Spezifität 0 (C1-02)', () => {
    assert.match(read('base.css'), /:where\(\.milled-icon\)\s*\{[^}]*width:\s*var\(--milled-icon-size/);
    const walk = (dir) => readdirSync(dir, { withFileTypes: true }).flatMap((entry) => (entry.isDirectory() ? walk(join(dir, entry.name)) : entry.name.endsWith('.css') ? [join(dir, entry.name)] : []));
    const offenders = walk(src).filter((path) => /(^|\})\s*\.milled-icon\s*\{/m.test(readFileSync(path, 'utf8')));
    assert.deepEqual(offenders, []);
});
