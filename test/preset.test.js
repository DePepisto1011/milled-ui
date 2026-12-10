import test from 'node:test';
import assert from 'node:assert/strict';
import { decodePreset, defaultPreset, encodePreset, presetCss, presetFontUrl, presetVariables } from '../src/lib/preset.js';

test('Standard-Preset hat einen festen Code und lässt sich zurücklesen', () => {
    assert.equal(encodePreset(defaultPreset()), 'm1003100');
    assert.deepEqual(decodePreset('m1003100'), defaultPreset());
});

test('Code hin und zurück', () => {
    const preset = { base: 'stein', accent: 'rose', radius: 'klein', density: 'kompakt', font: 'geist', heading: 'source-serif' };
    assert.deepEqual(decodePreset(encodePreset(preset)), preset);
});

test('Ungültige Codes und Werte fallen auf den Standard zurück', () => {
    assert.deepEqual(decodePreset('quatsch'), defaultPreset());
    assert.deepEqual(decodePreset(''), defaultPreset());
    assert.equal(decodePreset('m1z').base, 'eisblau');
    assert.equal(encodePreset({ base: 'gibtsnicht' }), 'm1003100');
});

test('Variablen: Radius, Dichte, Schriften und Farben für hell und dunkel', () => {
    const vars = presetVariables({ radius: 'eckig', density: 'luftig', font: 'system', accent: 'gruen', heading: 'gleich' });
    assert.equal(vars.shared['--radius-milled-pill'], '0px');
    assert.equal(vars.shared['--milled-density'], '1.15');
    assert.match(vars.shared['--font-milled-sans'], /system-ui/);
    assert.equal(vars.shared['--font-milled-heading'], 'var(--font-milled-sans)');
    assert.equal(vars.light['--color-milled-accent'], '#15803d');
    assert.equal(vars.dark['--color-milled-accent'], '#4ade80');
    assert.equal(vars.light['--color-milled-code-text'], '#166534');
});

test('CSS enthält Bereich, Dunkel- und Hell-Regeln', () => {
    const css = presetCss({ accent: 'violett' }, '[data-preview]');
    assert.match(css, /\[data-preview\], \[data-preview\] :is/);
    assert.match(css, /:is\(\.dark, \.milled-dark, \[data-milled-theme="dark"\]\) \[data-preview\]/);
    assert.match(css, /--color-milled-accent: #7c3aed;/);
    assert.match(css, /--color-milled-accent: #a78bfa;/);
});

test('Schriften kommen von Bunny Fonts, Systemschrift braucht keine', () => {
    assert.equal(presetFontUrl({ font: 'system' }), null);
    assert.equal(presetFontUrl({ font: 'inter', heading: 'source-serif' }), 'https://fonts.bunny.net/css?family=inter:400,500,600,700|source-serif-4:500,600,700&display=swap');
});