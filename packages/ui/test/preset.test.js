import test from 'node:test';
import assert from 'node:assert/strict';
import { matchStyle, presetFromInput, presetFromJson, presetStyles, presetToJson, primaryContrastReport, contrastRatio, customPrimaryValues, decodePreset, defaultPreset, encodePreset, normalizePreset, presetCss, presetFontUrl, presetVariables, readablePrimary } from '../src/lib/preset.js';

test('Standard-Preset hat einen festen Code und lässt sich zurücklesen', () => {
    assert.equal(encodePreset(defaultPreset()), 'm1583106');
    assert.deepEqual(decodePreset('m1583106'), defaultPreset());
    // Alte Codes bleiben gültig (neue Optionen werden nur hinten angehängt)
    assert.equal(decodePreset('m1003100').base, 'eisblau');
    assert.equal(decodePreset('m1003100').primary, 'blau');
});

test('Code hin und zurück', () => {
    const preset = { base: 'stein', primary: 'rose', accent: 'primary', radius: 'klein', density: 'kompakt', shadow: 'raised', icons: 'lucide', font: 'geist', heading: 'source-serif', look: 'flach' };
    assert.deepEqual(decodePreset(encodePreset(preset)), preset);
});

test('Ungültige Codes und Werte fallen auf den Standard zurück', () => {
    assert.deepEqual(decodePreset('quatsch'), defaultPreset());
    assert.deepEqual(decodePreset(''), defaultPreset());
    assert.equal(decodePreset('m1z').base, 'graphit');
    assert.equal(encodePreset({ base: 'gibtsnicht' }), 'm1583106');
});

test('Variablen: Radius, Dichte, Schriften und Farben für hell und dunkel', () => {
    const vars = presetVariables({ radius: 'eckig', density: 'luftig', font: 'system', primary: 'gruen', heading: 'gleich' });
    assert.equal(vars.shared['--radius-milled-pill'], '0px');
    assert.equal(vars.shared['--milled-density'], '1.15');
    assert.match(vars.shared['--font-milled-sans'], /system-ui/);
    assert.equal(vars.shared['--font-milled-heading'], 'var(--font-milled-sans)');
    assert.equal(vars.light['--color-milled-primary'], '#15803d');
    assert.equal(vars.dark['--color-milled-primary'], '#4ade80');
    assert.equal(vars.light['--color-milled-code-text'], '#166534');
});

test('CSS enthält Bereich, Dunkel- und Hell-Regeln', () => {
    const css = presetCss({ primary: 'violett' }, '[data-preview]');
    assert.match(css, /\[data-preview\], \[data-preview\] :is/);
    assert.match(css, /:is\(\.dark, \.milled-dark, \[data-milled-theme="dark"\]\) \[data-preview\]/);
    assert.match(css, /--color-milled-primary: #7c3aed;/);
    assert.match(css, /--color-milled-primary: #a78bfa;/);
});

test('Schriften kommen von Bunny Fonts, Systemschrift braucht keine', () => {
    assert.equal(presetFontUrl({ font: 'system', heading: 'gleich' }), null);
    assert.equal(presetFontUrl({ font: 'inter', heading: 'source-serif' }), 'https://fonts.bunny.net/css?family=inter:400,500,600,700|source-serif-4:500,600,700&display=swap');
});
test('Eigene Primärfarbe: Code hin und zurück, ungültige Farbe fällt zurück', () => {
    const preset = { base: 'stein', primary: 'eigen', customPrimary: '#B45309', accent: 'primary', radius: 'rund', density: 'normal', shadow: 'soft', icons: 'heroicons', font: 'inter', heading: 'gleich', look: 'flach' };
    assert.equal(encodePreset(preset), 'm13z3100b45309');
    assert.deepEqual(decodePreset('m13z3100b45309'), { ...preset, customPrimary: '#b45309' });
    assert.equal(decodePreset('m13z3100zzzzzz').primary, defaultPreset().primary);
    assert.equal(encodePreset({ primary: 'eigen', customPrimary: 'kaputt' }), 'm1583106');
});

test('Eigene Primärfarbe: Dunkel-Variante wird lesbar aufgehellt', () => {
    const values = customPrimaryValues('#b45309', '#1c1917');
    assert.deepEqual(values.light, { primary: '#b45309', 'primary-hover': '#8d4107', 'primary-contrast': '#ffffff' });
    assert.deepEqual(values.dark, { primary: '#da650b', 'primary-hover': '#f3781a', 'primary-contrast': '#0b1220' });
    assert.ok(contrastRatio(values.dark.primary, '#1c1917') >= 4.5);
    assert.equal(presetVariables({ primary: 'eigen', customPrimary: '#b45309', base: 'stein' }).dark['--color-milled-primary'], '#da650b');
});

test('Kontrastprüfung meldet zu helle Farben', () => {
    assert.equal(contrastRatio('#ffffff', '#000000'), 21);
    const hell = primaryContrastReport('#f59e0b');
    // Schrift in Primärfarbe wird automatisch abgedunkelt (readablePrimary); zu hell bleibt die Farbe für Rahmen und Schalter
    assert.equal(hell.find((r) => r.id === 'text').ok, true);
    assert.equal(hell.find((r) => r.id === 'ui').ok, false);
    assert.equal(hell.find((r) => r.id === 'button').ok, true);
    assert.ok(primaryContrastReport('#1d4ed8').every((r) => r.ok));
    assert.deepEqual(primaryContrastReport('nix'), []);
});

test('Primärfarbe als Schrift erreicht auf allen Flächen 4,5 : 1, ohne unnötig zu verändern', () => {
    const flaechen = ['#f4f3ef', '#ffffff', '#ebe9e3'];
    const text = readablePrimary('#2f7f73', flaechen, 'light');
    assert.ok(flaechen.every((f) => contrastRatio(text, f) >= 4.5));
    assert.equal(readablePrimary('#1d4ed8', flaechen, 'light'), '#1d4ed8');
    const dunkel = readablePrimary('#2f7f73', ['#111114', '#19191d', '#202025'], 'dark');
    assert.ok(contrastRatio(dunkel, '#202025') >= 4.5);
    assert.equal(presetVariables({}).light['--color-milled-primary-text'], '#297166');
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
    assert.equal(matchStyle({ ...defaultPreset(), primary: 'rose' }), null);
});

test('Code-Eingabe: Code oder geteilter Link, ungültiges wird abgelehnt', () => {
    assert.equal(presetFromInput('m1361021').base, 'stein');
    assert.equal(presetFromInput('  M1361021 ').primary, 'rose');
    assert.equal(presetFromInput('http://app.test/dashboard/presets?preset=m13z3100b45309').customPrimary, '#b45309');
    assert.equal(presetFromInput('hallo'), null);
    assert.equal(presetFromInput('m19z9999'), null);
});

test('JSON: Export und Import ergeben dasselbe Preset', () => {
    const preset = { base: 'stein', primary: 'eigen', customPrimary: '#b45309', accent: 'primary', radius: 'klein', density: 'kompakt', shadow: 'aus', icons: 'heroicons', font: 'geist', heading: 'source-serif', look: 'flach' };
    const json = presetToJson(preset, 'Mein Style');
    assert.match(json, /"\$type": "milled-preset"/);
    assert.match(json, /"code": "m13z1021b45309s0"/);
    assert.deepEqual(presetFromJson(json), { preset, name: 'Mein Style' });
});

test('JSON: einfache Objekte und reine Codes gehen auch, Fehler werden verständlich gemeldet', () => {
    assert.equal(presetFromJson('{"base":"zink","primary":"schwarz"}').preset.base, 'zink');
    assert.equal(presetFromJson('{"code":"m1361021"}').preset.primary, 'rose');
    assert.throws(() => presetFromJson('kein json'), /kein gültiges JSON/);
    assert.throws(() => presetFromJson('{"foo":1}'), /kein Preset gefunden/);
});

test('Schatten: nur bei Abweichung als Anhang im Code, alte Codes bleiben gleich', () => {
    assert.equal(defaultPreset().shadow, 'soft');
    assert.equal(encodePreset({ ...defaultPreset(), shadow: 'aus' }), 'm1583106s0');
    assert.equal(encodePreset({ ...defaultPreset(), shadow: 'raised' }), 'm1583106s2');
    assert.equal(decodePreset('m1583106s2').shadow, 'raised');
    assert.equal(decodePreset('m1583106').shadow, 'soft');
    // mit eigener Primärfarbe: Hex-Wert und Schatten lassen sich beide zurücklesen
    const eigen = decodePreset('m15z3106b45309s0');
    assert.equal(eigen.customPrimary, '#b45309');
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
    assert.equal(beides.customPrimary, '#b45309');
    assert.equal(beides.shadow, 'raised');
    assert.equal(beides.icons, 'tabler');
    assert.equal(encodePreset(beides), 'm15z3106b45309s2i1');
    assert.equal(presetFromInput('m1583106i2')?.icons, 'lucide');
    assert.equal(presetFromInput('m1583106i9'), null);
});

test('Akzentfarbe: Standard ist wie die Primärfarbe und ändert den Code nicht', () => {
    assert.equal(defaultPreset().accent, 'primary');
    assert.equal(encodePreset({ ...defaultPreset(), accent: 'primary' }), 'm1583106');
    const vars = presetVariables(defaultPreset());
    assert.equal(vars.light['--color-milled-accent'], vars.light['--color-milled-primary']);
    assert.equal(vars.dark['--color-milled-accent'], vars.dark['--color-milled-primary']);
    assert.equal(vars.light['--color-milled-accent-text'], vars.light['--color-milled-primary-text']);
    assert.equal(vars.light['--color-milled-accent-contrast'], vars.light['--color-milled-primary-contrast']);
});

test('Akzentfarbe aus der Liste: Anhang x, Code hin und zurück, eigene Variablen', () => {
    const preset = { ...defaultPreset(), accent: 'orange' };
    const code = encodePreset(preset);
    assert.match(code, /^m1583106x[0-9a-z]$/);
    assert.deepEqual(decodePreset(code), preset);
    assert.equal(presetFromInput(code)?.accent, 'orange');

    const vars = presetVariables(preset);
    assert.notEqual(vars.light['--color-milled-accent'], vars.light['--color-milled-primary']);
    // Die Primärfarbe bleibt unberührt
    assert.equal(vars.light['--color-milled-primary'], presetVariables(defaultPreset()).light['--color-milled-primary']);
});

test('Eigene Akzentfarbe: Anhang xz + Hex, zusammen mit eigener Primärfarbe und Schatten', () => {
    const preset = { ...defaultPreset(), shadow: 'aus', accent: 'eigen', customAccent: '#F5C400' };
    const code = encodePreset(preset);
    assert.equal(code, 'm1583106s0xzf5c400');
    assert.deepEqual(decodePreset(code), { ...preset, customAccent: '#f5c400' });
    assert.deepEqual(presetFromInput(code), { ...preset, customAccent: '#f5c400' });

    const both = { ...defaultPreset(), primary: 'eigen', customPrimary: '#1d4ed8', accent: 'eigen', customAccent: '#f5c400' };
    assert.match(encodePreset(both), /^m1[0-9a-z]z[0-9a-z]{4}1d4ed8xzf5c400$/);
    assert.deepEqual(decodePreset(encodePreset(both)), both);

    const vars = presetVariables(preset);
    assert.equal(vars.light['--color-milled-accent'], '#f5c400');
    assert.equal(vars.light['--color-milled-accent-contrast'], '#0b1220');
    // Ungültige eigene Farbe: zurück auf "wie die Primärfarbe"
    assert.equal(encodePreset({ accent: 'eigen', customAccent: 'kaputt' }), 'm1583106');
});

test('Akzentfarbe: JSON-Export und -Import bleiben gleich', () => {
    const preset = { ...defaultPreset(), accent: 'eigen', customAccent: '#f5c400' };
    assert.deepEqual(presetFromJson(presetToJson(preset)).preset, preset);
});

test('Look: Code-Anhang "l", Rundreise und Vorgabe flach', () => {
    assert.equal(defaultPreset().look, 'flach');
    assert.equal(encodePreset({ ...defaultPreset(), look: 'neumorph' }), 'm1583106l1');
    assert.equal(encodePreset({ ...defaultPreset(), look: 'liquid' }), 'm1583106l3');
    assert.equal(decodePreset('m1583106l2').look, 'glas');
    assert.equal(decodePreset('m1583106').look, 'flach');
    // zusammen mit Schatten, Icons und eigener Akzentfarbe
    const preset = { ...defaultPreset(), shadow: 'aus', icons: 'tabler', look: 'glas', accent: 'eigen', customAccent: '#f5c400' };
    const code = encodePreset(preset);
    assert.equal(code, 'm1583106s0i1l2xzf5c400');
    assert.deepEqual(decodePreset(code), preset);
    assert.equal(presetFromInput(`https://x.test/presets?preset=${code}`)?.look, 'glas');
});

test('Look: setzt Variablen für hell und dunkel und hängt Strukturregeln an den Bereich', () => {
    const vars = presetVariables({ ...defaultPreset(), look: 'neumorph' });
    assert.match(vars.light['--shadow-milled-surface'], /var\(--milled-look-lo\)/);
    assert.equal(vars.light['--color-milled-surface'], 'var(--color-milled-bg)');
    assert.notEqual(vars.light['--milled-look-lo'], vars.dark['--milled-look-lo']);

    const css = presetCss({ ...defaultPreset(), look: 'glas' }, '[data-preset-vorschau]');
    assert.match(css, /\[data-preset-vorschau\] \.milled-card:not\(\.milled-card--primary\)/);
    assert.match(css, /backdrop-filter: blur\(20px\)/);
    assert.ok(!css.includes('{S}'));

    // flach: keine Zusatzregeln
    assert.ok(!presetCss(defaultPreset()).includes('backdrop-filter'));
    assert.ok(!presetCss(defaultPreset()).includes('--milled-look'));
});

test('Styles: Neumorphism, Glassmorphism und Liquid Glass sind Premium und tragen ihren Look', () => {
    for (const [id, look] of [['neumorph', 'neumorph'], ['glas', 'glas'], ['liquid', 'liquid']]) {
        const style = presetStyles().find((s) => s.id === id);
        assert.ok(style?.premium, `${id} ist Premium`);
        assert.equal(normalizePreset(style.preset).look, look);
        assert.equal(matchStyle(style.preset), id);
    }
    assert.ok(!presetStyles().find((s) => s.id === 'milled').premium);
});