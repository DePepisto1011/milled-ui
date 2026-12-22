import test from 'node:test';
import assert from 'node:assert/strict';
import { compare, counts, lintBlade, lintCss } from '../tools/lint-tokens.mjs';

const rules = (hits) => Object.fromEntries(Object.entries(hits).map(([rule, lines]) => [rule, lines.length]));

test('Abstände: 4-px-Raster gilt, 1 px ist erlaubt, 2 px nur mit Kommentar optisch', () => {
    const css = [
        '.a { padding: 0.5rem 1rem; }',
        '.b { padding: 0.375rem 0.625rem; }',
        '.c { margin-top: 1px; }',
        '.d { gap: 2px; }',
        '.e { gap: 0.125rem; /* optisch: Linie */ }',
        '.f { inset: -0.875rem; }',
    ].join('\n');

    assert.deepEqual(lintCss(css, 'x.css')['offgrid-spacing'], [2, 2, 4, 6]);
});

test('Farben, Schriftgrößen, Ebenen und Dauern als Literal werden gezählt', () => {
    const css = [
        '.a { color: #fff; background: rgb(0 0 0 / 0.5); }',
        '.b { font-size: 0.8125rem; }',
        '.c { font-size: var(--text-milled-sm); z-index: 0; }',
        '.d { z-index: 50; }',
        '.e { transition: color 0.15s ease; }',
        '.f { transition: color var(--milled-duration-fast) var(--ease-milled-standard); }',
        '@media (prefers-reduced-motion: reduce) { .e { transition: none; } }',
    ].join('\n');

    assert.deepEqual(rules(lintCss(css, 'x.css')), { 'raw-color': 2, 'font-size-literal': 1, 'z-index-literal': 1, 'duration-literal': 1 });
});

test('Feste Farben sind in theme.css und den Länderflaggen erlaubt', () => {
    assert.equal(lintCss('.a { color: #fff; }', 'theme.css')['raw-color'], undefined);
    assert.equal(lintCss('.a { color: #fff; }', 'elements/flags.css')['raw-color'], undefined);
});

test('outline: none braucht einen Kommentar zum Ersatz, Transition ohne reduzierte Bewegung fällt auf', () => {
    const css = ['.a { outline: none; }', '/* Ersatz: Ring per box-shadow */', '.b { outline: none; }', '.c { transition: opacity 0.2s; }'].join('\n');
    const hits = lintCss(css, 'x.css');

    assert.deepEqual(hits['outline-none'], [1]);
    assert.deepEqual(hits['no-reduced-motion'], [1]);
});

test('Transition nur über Dauer-Tokens braucht keinen eigenen Block für reduzierte Bewegung, Endlos-Animation schon', () => {
    assert.equal(lintCss('.a { transition: color var(--milled-duration-fast) var(--ease-milled-standard); }', 'x.css')['no-reduced-motion'], undefined);
    assert.deepEqual(lintCss('.a { animation: spin var(--milled-duration-loop) linear infinite; }', 'x.css')['no-reduced-motion'], [1]);
});

test('Kommentare zählen nicht als Verstoß', () => {
    assert.deepEqual(lintCss('/* padding: 0.375rem; color: #fff; */', 'x.css'), {});
});

test('Blade: Utilities, uniqid, Inline-Stile und ARIA per x-init werden gezählt', () => {
    const blade = [
        '{{-- Doku: class="size-4" zählt nicht --}}',
        '<span class="milled-icon size-4 md:hidden {{ $x }}"></span>',
        '@php $id = uniqid(); @endphp',
        '<div style="--milled-bar: {{ $p }}%"></div>',
        '<div style="display: none"></div>',
        '<div x-transition:enter="transition duration-200"></div>',
        '<input x-init="$el.setAttribute(\'aria-invalid\', \'true\')" />',
    ].join('\n');

    assert.deepEqual(rules(lintBlade(blade)), { 'blade-utility': 4, 'blade-uniqid': 1, 'blade-inline-style': 1, 'blade-x-init-aria': 1 });
});

test('Ausgangslage: nur mehr Treffer als vorher sind eine Verschlechterung', () => {
    const current = counts({ 'a.css': { 'raw-color': [1, 2, 3] }, 'b.css': { 'color-mix': [4] }, 'c.css': {} });
    const baseline = { 'a.css': { 'raw-color': 2 }, 'b.css': { 'color-mix': 2 } };
    const { worse, better } = compare(current, baseline);

    assert.deepEqual(worse, [{ file: 'a.css', rule: 'raw-color', before: 2, now: 3 }]);
    assert.deepEqual(better, [{ file: 'b.css', rule: 'color-mix', before: 2, now: 1 }]);
});
