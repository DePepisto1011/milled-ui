// Kontrast-Pflichten aus DESIGN-GUIDELINES.md 5.3, rechnerisch nach WCAG 2.2.
// Prüft alle Presets (Basis × Primärfarbe, Basis × Akzent) in Frost (hell) und Graphite (dunkel)
// sowie die Standardwerte in theme.css ohne Preset.
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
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

/** Löst var(--x) innerhalb desselben Blocks auf (so, wie es an :root passiert) */
function resolve(vars, fallback = {}) {
    const out = {};
    for (const name of Object.keys({ ...fallback, ...vars })) {
        let value = vars[name] ?? fallback[name];
        for (let i = 0; i < 5 && /^var\(/.test(value); i++) {
            const ref = value.match(/^var\((--[\w-]+)\)/)[1];
            value = vars[ref] ?? fallback[ref];
        }
        out[name] = value;
    }
    return out;
}

const STATUS_CHECKS = ['danger', 'success', 'info', 'warning'].flatMap((status) => [
    [`${status}-text`, SURFACES, 4.5],
    [`${status}-contrast`, [status], 4.5],
]);

test('theme.css Frost: Text-, Status- und Fokus-Kontraste', () => {
    assert.deepEqual(violations(resolve(frost), [...TEXT_CHECKS, ...STATUS_CHECKS, ...UI_CHECKS]), []);
});

test('theme.css Graphite: Text-, Status- und Fokus-Kontraste der Werte im Dunkel-Block', () => {
    const checks = [...TEXT_CHECKS, ...STATUS_CHECKS, ...UI_CHECKS].filter(([fg]) => !fg.startsWith('accent'));
    assert.deepEqual(violations(resolve(graphite), checks), []);
});

// Bekannte Befunde aus UI-UX-AUDIT.md. Sie laufen mit und melden "todo", bis die Welle sie behebt.

test('theme.css Graphite: abgeleitete Akzent-Tokens werden im Dunkel-Block neu deklariert (A-04)', { todo: 'Welle 1: accent erbt sonst Frost-Werte, accent-text 3,04 : 1' }, () => {
    for (const name of ['--color-milled-accent', '--color-milled-accent-text', '--color-milled-accent-contrast']) {
        assert.ok(name in graphite, `${name} fehlt im Dunkel-Block`);
    }
});

test('theme.css: Rahmen für Bedienelemente erreicht 3 : 1 auf allen Flächen (A-16)', { todo: 'Welle 1: Token --color-milled-line-control fehlt, line-strong 1,98 / 1,63 : 1' }, () => {
    for (const vars of [resolve(frost), resolve(graphite)]) {
        assert.ok(color(vars, 'line-control'), '--color-milled-line-control fehlt');
        assert.deepEqual(violations(vars, [['line-control', SURFACES, 3]]), []);
    }
});

test('theme.css Frost: Warnfarbe als Symbol erreicht 3 : 1 (A-07)', { todo: 'Welle 1/2: Symbole auf warning-text umstellen, warning auf surface 2,94 : 1' }, () => {
    assert.deepEqual(violations(resolve(frost), [['warning', SURFACES, 3]]), []);
});
