// Kontrast-Pflichten aus DESIGN-GUIDELINES.md 5.3, rechnerisch nach WCAG 2.2.
// Prüft alle Presets (Basis × Primärfarbe, Basis × Akzent) in Frost (hell) und Graphite (dunkel)
// sowie die Standardwerte in theme.css ohne Preset.
import test from 'node:test';
import assert from 'node:assert/strict';
import { readdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { contrastRatio, PRESET_OPTIONS, presetVariables } from '../src/lib/preset.js';

const SURFACES = ['bg', 'surface', 'sunken'];
const MODES = ['light', 'dark'];
const color = (vars, name) => vars[`--color-milled-${name}`];

/** Liefert alle Verstöße als lesbare Zeilen (leer = bestanden) */
function violations(vars, checks) {
    const out = [];
    for (const [fg, bgs, min] of checks) {
        for (const bg of bgs) {
            const ratio = contrastRatio(color(vars, fg), color(vars, bg));
            if (ratio < min) {
                out.push(`${fg} auf ${bg}: ${ratio.toFixed(2)} < ${min}`);
            }
        }
    }
    return out;
}

const TEXT_CHECKS = [
    ['ink', SURFACES, 4.5],
    ['muted', SURFACES, 4.5],
    ['primary-text', SURFACES, 4.5],
    ['accent-text', SURFACES, 4.5],
    ['primary-contrast', ['primary'], 4.5],
    ['accent-contrast', ['accent'], 4.5],
];

// Fokus-Ring (= primary) und Akzentflächen als Bedienelement-Grenze: 3 : 1 (WCAG 1.4.11)
const UI_CHECKS = [
    ['primary', SURFACES, 3],
];

for (const base of PRESET_OPTIONS.base) {
    for (const mode of MODES) {
        test(`Preset-Basis ${base.id} (${mode}): Text- und Fokus-Kontraste für alle Primärfarben`, () => {
            const failures = PRESET_OPTIONS.primary.flatMap((primary) => {
                const vars = presetVariables({ base: base.id, primary: primary.id })[mode];
                return violations(vars, [...TEXT_CHECKS, ...UI_CHECKS]).map((line) => `${primary.id}: ${line}`);
            });
            assert.deepEqual(failures, []);
        });

        test(`Preset-Basis ${base.id} (${mode}): Text-Kontraste für alle Akzentfarben`, () => {
            const failures = PRESET_OPTIONS.accent.flatMap((accent) => {
                const vars = presetVariables({ base: base.id, accent: accent.id })[mode];
                return violations(vars, [['accent-text', SURFACES, 4.5], ['accent-contrast', ['accent'], 4.5]]).map((line) => `${accent.id}: ${line}`);
            });
            assert.deepEqual(failures, []);
        });
    }
}

/* ---------- Standardwerte in theme.css (ohne Preset-CSS) ---------- */

const theme = readFileSync(new URL('../src/theme.css', import.meta.url), 'utf8');

/** Variablen eines CSS-Blocks, dessen Selektor mit dem Muster beginnt */
function block(selectorPattern) {
    const match = theme.match(new RegExp(`${selectorPattern}[^{]*\\{([^}]*)\\}`));
    assert.ok(match, `Block ${selectorPattern} nicht gefunden`);
    return Object.fromEntries([...match[1].matchAll(/(--[\w-]+)\s*:\s*([^;]+);/g)].map(([, name, value]) => [name, value.trim()]));
}

const frost = block('@theme static');
const graphite = block("\\.dark:not");

/** Löst var(--x) und var(--x, Ersatz) innerhalb desselben Blocks auf (so, wie es an der Theme-Wurzel passiert) */
function resolve(vars) {
    const lookup = (value, depth = 0) => {
        const match = typeof value === 'string' && value.match(/^var\((--[\w-]+)\s*(?:,\s*(.+))?\)$/);
        if (!match || depth > 5) {
            return value;
        }
        const [, ref, fallback] = match;
        return ref in vars ? lookup(vars[ref], depth + 1) : lookup(fallback, depth + 1);
    };
    return Object.fromEntries(Object.keys(vars).map((name) => [name, lookup(vars[name])]));
}

const STATUS_CHECKS = ['danger', 'success', 'info', 'warning'].flatMap((status) => [
    [`${status}-text`, SURFACES, 4.5],
    [`${status}-contrast`, [status], 4.5],
]);

const CODE_CHECKS = ['text', 'string', 'comment', 'keyword', 'tag', 'attr', 'number', 'function', 'variable'].map((part) => [`code-${part}`, ['code-bg'], 4.5]);

test('theme.css: Code-Farben (Sprach-Einfärbung) erreichen 4,5 : 1 auf dem Code-Hintergrund in Frost und Graphite', () => {
    assert.deepEqual(violations(resolve(frost), CODE_CHECKS), []);
    assert.deepEqual(violations(resolve(graphite), CODE_CHECKS), []);
});

test('theme.css Frost: Text-, Status- und Fokus-Kontraste', () => {
    assert.deepEqual(violations(resolve(frost), [...TEXT_CHECKS, ...STATUS_CHECKS, ...UI_CHECKS]), []);
});

test('theme.css Graphite: Text-, Status-, Akzent- und Fokus-Kontraste der Werte im Dunkel-Block', () => {
    assert.deepEqual(violations(resolve(graphite), [...TEXT_CHECKS, ...STATUS_CHECKS, ...UI_CHECKS]), []);
});

test('theme.css: Akzent- und abgeleitete Tokens werden im Hell- und Dunkel-Block neu deklariert (A-04)', () => {
    const light = block("\\.milled-light,");
    const derived = ['accent', 'accent-hover', 'accent-contrast', 'accent-text', 'ring', 'selected-text', 'hover', 'selected', 'primary-subtle', 'danger-subtle', 'warning-line'];
    for (const vars of [light, graphite]) {
        for (const name of derived) {
            assert.ok(`--color-milled-${name}` in vars, `--color-milled-${name} fehlt`);
        }
    }
});

test('theme.css: Rahmen für Bedienelemente erreicht 3 : 1 auf allen Flächen (A-16)', () => {
    for (const vars of [resolve(frost), resolve(graphite)]) {
        assert.ok(color(vars, 'line-control'), '--color-milled-line-control fehlt');
        assert.deepEqual(violations(vars, [['line-control', [...SURFACES, 'field'], 3]]), []);
    }
});

test('Komponenten färben Text und Symbole nie mit der Warn-Grundfarbe (A-07, 2,94 : 1 auf surface)', () => {
    const offenders = cssFiles().filter(({ source }) => /(^|[\s;{])(color|fill|stroke)\s*:\s*var\(--color-milled-warning\)/m.test(source)).map(({ name }) => name);
    assert.deepEqual(offenders, []);
});

/** Alle Komponenten-CSS-Dateien (ohne theme.css) */
function cssFiles() {
    const root = fileURLToPath(new URL('../src/', import.meta.url));
    const walk = (dir) => readdirSync(dir, { withFileTypes: true }).flatMap((entry) => (entry.isDirectory() ? walk(join(dir, entry.name)) : entry.name.endsWith('.css') && entry.name !== 'theme.css' ? [join(dir, entry.name)] : []));
    return walk(root).map((path) => ({ name: path.slice(root.length), source: readFileSync(path, 'utf8') }));
}
