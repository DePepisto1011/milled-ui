import test from 'node:test';
import assert from 'node:assert/strict';
import { matchStyle, presetFromInput, presetFromJson, presetStyles, presetToJson, accentContrastReport, contrastRatio, customAccentValues, decodePreset, defaultPreset, encodePreset, presetCss, presetFontUrl, presetVariables, readableAccent } from '../src/lib/preset.js';

test('Standard-Preset hat einen festen Code und lässt sich zurücklesen', () => {
    assert.equal(encodePreset(defaultPreset()), 'm1583106');
    assert.deepEqual(decodePreset('m1583106'), defaultPreset());
    // Alte Codes bleiben gültig (neue Optionen werden nur hinten angehängt)
    assert.equal(decodePreset('m1003100').base, 'eisblau');
    assert.equal(decodePreset('m1003100').accent, 'blau');
});

test('Code hin und zurück', () => {
    const preset = { base: 'stein', accent: 'rose', radius: 'klein', density: 'kompakt', shadow: 'raised', icons: 'lucide', font: 'geist', heading: 'source-serif' };
    assert.deepEqual(decodePreset(encodePreset(preset)), preset);
});

test('Ungültige Codes und Werte fallen auf den Standard zurück', () => {
    assert.deepEqual(decodePreset('quatsch'), defaultPreset());
    assert.deepEqual(decodePreset(''), defaultPreset());
    assert.equal(decodePreset('m1z').base, 'graphit');
    assert.equal(encodePreset({ base: 'gibtsnicht' }), 'm1583106');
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
    assert.equal(presetFontUrl({ font: 'system', heading: 'gleich' }), null);
    assert.equal(presetFontUrl({ font: 'inter', heading: 'source-serif' }), 'https://fonts.bunny.net/css?family=inter:400,500,600,700|source-serif-4:500,600,700&display=swap');
});
test('Eigene Akzentfarbe: Code hin und zurück, ungültige Farbe fällt zurück', () => {
    const preset = { base: 'stein', accent: 'eigen', customAccent: '#B45309', radius: 'rund', density: 'normal', shadow: 'soft', icons: 'heroicons', font: 'inter', heading: 'gleich' };
    assert.equal(encodePreset(preset), 'm13z3100b45309');
    assert.deepEqual(decodePreset('m13z3100b45309'), { ...preset, customAccent: '#b45309' });
    assert.equal(decodePreset('m13z3100zzzzzz').accent, defaultPreset().accent);
    assert.equal(encodePreset({ accent: 'eigen', customAccent: 'kaputt' }), 'm1583106');
});

test('Eigene Akzentfarbe: Dunkel-Variante wird lesbar aufgehellt', () => {
    const values = customAccentValues('#b45309', '#1c1917');
    assert.deepEqual(values.light, { accent: '#b45309', 'accent-hover': '#8d4107', 'accent-contrast': '#ffffff' });
    assert.deepEqual(values.dark, { accent: '#da650b', 'accent-hover': '#f3781a', 'accent-contrast': '#0b1220' });
    assert.ok(contrastRatio(values.dark.accent, '#1c1917') >= 4.5);
    assert.equal(presetVariables({ accent: 'eigen', customAccent: '#b45309', base: 'stein' }).dark['--color-milled-accent'], '#da650b');
});

test('Kontrastprüfung meldet zu helle Farben', () => {
    assert.equal(contrastRatio('#ffffff', '#000000'), 21);
    const hell = accentContrastReport('#f59e0b');
    // Schrift in Akzentfarbe wird automatisch abgedunkelt (readableAccent); zu hell bleibt die Farbe für Rahmen und Schalter
    assert.equal(hell.find((r) => r.id === 'text').ok, true);
    assert.equal(hell.find((r) => r.id === 'ui').ok, false);
    assert.equal(hell.find((r) => r.id === 'button').ok, true);
    assert.ok(accentContrastReport('#1d4ed8').every((r) => r.ok));
    assert.deepEqual(accentContrastReport('nix'), []);
});

test('Akzent als Schrift erreicht auf allen Flächen 4,5 : 1, ohne unnötig zu verändern', () => {
    const flaechen = ['#f4f3ef', '#ffffff', '#ebe9e3'];
    const text = readableAccent('#2f7f73', flaechen, 'light');
    assert.ok(flaechen.every((f) => contrastRatio(text, f) >= 4.5));
    assert.equal(readableAccent('#1d4ed8', flaechen, 'light'), '#1d4ed8');
    const dunkel = readableAccent('#2f7f73', ['#111114', '#19191d', '#202025'], 'dark');
    assert.ok(contrastRatio(dunkel, '#202025') >= 4.5);
    assert.equal(presetVariables({}).light['--color-milled-accent-text'], '#297166');
});

test('Checkboxen sind bei Radius rund ein Kreis, sonst wie small', () => {
    assert.equal(presetVariables({ radius: 'rund' }).shared['--radius-milled-check'], '999px');
    assert.equal(presetVariables({ radius: 'mittel' }).shared['--radius-milled-check'], '6px');
    assert.equal(presetVariables({ radius: 'eckig' }).shared['--radius-milled-check'], '0px');
});

test('Radius setzt auch kleine Rundungen (Checkbox, Icon-Knöpfe)', () => {
    assert.equal(presetVariables({ radius: 'eckig' }).shared['--radius-milled-small'], '0px');
    assert.equal(presetVariables({ radius: 'rund' }).shared['--radius-milled-small'], '8px');
});
test('Styles: jeder Style hat ein gültiges Preset und wird wiedererkannt', () => {
    assert.ok(presetStyles().length >= 4);
    for (const style of presetStyles()) {
        assert.equal(matchStyle(style.preset), style.id);
    }
    assert.equal(matchStyle(defaultPreset()), 'milled');
    assert.equal(matchStyle({ ...defaultPreset(), accent: 'rose' }), null);
});

test('Code-Eingabe: Code oder geteilter Link, ungültiges wird abgelehnt', () => {
    assert.equal(presetFromInput('m1361021').base, 'stein');
    assert.equal(presetFromInput('  M1361021 ').accent, 'rose');
    assert.equal(presetFromInput('http://app.test/dashboard/presets?preset=m13z3100b45309').customAccent, '#b45309');
    assert.equal(presetFromInput('hallo'), null);
    assert.equal(presetFromInput('m19z9999'), null);
});

test('JSON: Export und Import ergeben dasselbe Preset', () => {
    const preset = { base: 'stein', accent: 'eigen', customAccent: '#b45309', radius: 'klein', density: 'kompakt', shadow: 'aus', icons: 'heroicons', font: 'geist', heading: 'source-serif' };
    const json = presetToJson(preset, 'Mein Style');
    assert.match(json, /"\$type": "milled-preset"/);
    assert.match(json, /"code": "m13z1021b45309s0"/);
    assert.deepEqual(presetFromJson(json), { preset, name: 'Mein Style' });
});

test('JSON: einfache Objekte und reine Codes gehen auch, Fehler werden verständlich gemeldet', () => {
    assert.equal(presetFromJson('{"base":"zink","accent":"schwarz"}').preset.base, 'zink');
    assert.equal(presetFromJson('{"code":"m1361021"}').preset.accent, 'rose');
    assert.throws(() => presetFromJson('kein json'), /kein gültiges JSON/);
    assert.throws(() => presetFromJson('{"foo":1}'), /kein Preset gefunden/);
});

test('Schatten: nur bei Abweichung als Anhang im Code, alte Codes bleiben gleich', () => {
    assert.equal(defaultPreset().shadow, 'soft');
    assert.equal(encodePreset({ ...defaultPreset(), shadow: 'aus' }), 'm1583106s0');
    assert.equal(encodePreset({ ...defaultPreset(), shadow: 'raised' }), 'm1583106s2');
    assert.equal(decodePreset('m1583106s2').shadow, 'raised');
    assert.equal(decodePreset('m1583106').shadow, 'soft');
    // mit eigener Akzentfarbe: Hex-Wert und Schatten lassen sich beide zurücklesen
    const eigen = decodePreset('m15z3106b45309s0');
    assert.equal(eigen.customAccent, '#b45309');
    assert.equal(eigen.shadow, 'aus');
    assert.equal(encodePreset(eigen), 'm15z3106b45309s0');
    assert.equal(presetFromInput('https://x.test/presets?preset=m1583106s2')?.shadow, 'raised');
    assert.equal(presetFromInput('m1583106s9'), null, 'unbekannter Schatten ist kein gültiger Code');
});

test('Schatten: CSS setzt --shadow-milled-surface getrennt für hell und dunkel', () => {
    const vars = presetVariables({ ...defaultPreset(), shadow: 'aus' });
    assert.equal(vars.light['--shadow-milled-surface'], 'none');
    assert.equal(vars.dark['--shadow-milled-surface'], 'none');
    // aus: auch aktive Navigationspunkte und Tabs-Pillen ohne Schatten
    assert.equal(vars.light['--shadow-milled-control'], 'none');
    assert.equal(vars.dark['--shadow-milled-control'], 'none');
    const raised = presetVariables({ ...defaultPreset(), shadow: 'raised' });
    assert.match(raised.light['--shadow-milled-surface'], /28px/);
    assert.notEqual(raised.light['--shadow-milled-surface'], raised.dark['--shadow-milled-surface']);
    // raised: kleine Bedienelemente bleiben beim zarten Schatten
    assert.equal(raised.light['--shadow-milled-control'], presetVariables(defaultPreset()).light['--shadow-milled-surface']);
});

test('Icon-Set: Anhang i nur bei Abweichung, zusammen mit Schatten und eigener Farbe', () => {
    assert.equal(defaultPreset().icons, 'heroicons');
    assert.equal(encodePreset({ ...defaultPreset(), icons: 'tabler' }), 'm1583106i1');
    assert.equal(encodePreset({ ...defaultPreset(), shadow: 'aus', icons: 'lucide' }), 'm1583106s0i2');
    const beides = decodePreset('m15z3106b45309s2i1');
    assert.equal(beides.customAccent, '#b45309');
    assert.equal(beides.shadow, 'raised');
    assert.equal(beides.icons, 'tabler');
    assert.equal(encodePreset(beides), 'm15z3106b45309s2i1');
    assert.equal(presetFromInput('m1583106i2')?.icons, 'lucide');
    assert.equal(presetFromInput('m1583106i9'), null);
});
