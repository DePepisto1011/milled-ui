/**
 * Milled – Presets (Grundton, Akzent, Radius, Dichte, Schriften)
 *
 * Was: Liest die Optionen aus presets.json, wandelt ein Preset in einen kurzen Code (für die URL) und zurück
 *      und erzeugt das CSS, das die Theme-Variablen überschreibt.
 * Warum: Alle Komponenten lesen nur Theme-Variablen. Ein Preset setzt diese Variablen neu, für hell und dunkel.
 *        Die gleiche Datei presets.json liest auch die Blade-Komponente <x-milled::preset>, damit Server und Browser
 *        dasselbe Ergebnis liefern.
 *
 * Code-Aufbau: "m1" + je ein Zeichen (Index in Basis 36) für base, accent, radius, density, font, heading.
 *              Beispiel: "m1003100" = Eisblau, Blau, Rund, Normal, Inter, wie der Text.
 */
import data from '../presets.json' with { type: 'json' };

/** Reihenfolge der Bestandteile im Code. */
export const PRESET_KEYS = ['base', 'accent', 'radius', 'density', 'font', 'heading'];

/** Alle Optionen (für Auswahllisten). */
export const PRESET_OPTIONS = data;

/** Standard-Preset als Objekt { base: 'eisblau', … }. */
export function defaultPreset() {
    return { ...data.defaults };
}

/** Preset-Objekt => Code, z. B. "m1003100". Unbekannte Werte werden durch den Standard ersetzt. */
export function encodePreset(preset) {
    const full = normalizePreset(preset);
    return `m${data.version}` + PRESET_KEYS.map((key) => data[key].findIndex((o) => o.id === full[key]).toString(36)).join('');
}

/** Code => Preset-Objekt. Ungültige oder fehlende Stellen fallen auf den Standard zurück. */
export function decodePreset(code) {
    const preset = defaultPreset();
    const text = String(code ?? '').trim().toLowerCase();
    if (!text.startsWith(`m${data.version}`)) {
        return preset;
    }
    const digits = text.slice(2);
    PRESET_KEYS.forEach((key, i) => {
        const index = parseInt(digits[i] ?? '', 36);
        if (!Number.isNaN(index) && data[key][index]) {
            preset[key] = data[key][index].id;
        }
    });
    return preset;
}

/** Ergänzt fehlende/unbekannte Werte mit dem Standard. */
export function normalizePreset(preset = {}) {
    const result = defaultPreset();
    for (const key of PRESET_KEYS) {
        if (data[key].some((o) => o.id === preset[key])) {
            result[key] = preset[key];
        }
    }
    return result;
}

const option = (key, id) => data[key].find((o) => o.id === id) ?? data[key][0];

/**
 * Theme-Variablen eines Presets.
 *
 * @returns {{shared: Object<string,string>, light: Object<string,string>, dark: Object<string,string>}}
 */
export function presetVariables(preset) {
    const p = normalizePreset(preset);
    const base = option('base', p.base);
    const accent = option('accent', p.accent);
    const radius = option('radius', p.radius).values;
    const font = option('font', p.font);
    const heading = option('heading', p.heading);

    const colors = (mode) => {
        const vars = {};
        for (const [name, value] of Object.entries({ ...base[mode], ...accent[mode] })) {
            vars[`--color-milled-${name}`] = value;
        }
        // Code-Farbe folgt dem Akzent, damit Beispiele zum Preset passen
        vars['--color-milled-code-text'] = accent[mode]['accent-hover'];
        return vars;
    };

    return {
        shared: {
            '--radius-milled-pill': radius.pill,
            '--radius-milled-card': radius.card,
            '--radius-milled-input': radius.input,
            '--milled-density': option('density', p.density).value,
            '--font-milled-sans': font.family,
            '--font-milled-heading': heading.family ?? 'var(--font-milled-sans)',
        },
        light: colors('light'),
        dark: colors('dark'),
    };
}

/**
 * CSS für ein Preset. selector bestimmt den Bereich (":root" = ganze Seite).
 * Dunkel gilt, wenn das Element oder ein Elternelement .dark, .milled-dark oder data-milled-theme="dark" trägt;
 * erzwungenes Hell (.milled-light, data-milled-theme="light") gewinnt danach wieder.
 */
export function presetCss(preset, selector = ':root') {
    const vars = presetVariables(preset);
    const dark = '.dark, .milled-dark, [data-milled-theme="dark"]';
    const light = '.milled-light, [data-milled-theme="light"]';
    const block = (selectors, entries) => `${selectors} {\n${Object.entries(entries).map(([k, v]) => `    ${k}: ${v};`).join('\n')}\n}`;
    const s = selector;
    return [
        block(`${s}, ${s} :is(${light})`, { ...vars.shared, ...vars.light }),
        block(`${s}:is(${dark}), ${s} :is(${dark}), :is(${dark}) ${s}`, vars.dark),
        block(`${s}:is(${light}), :is(${light}) ${s}, ${s} :is(${light})`, vars.light),
    ].join('\n\n');
}

/** Adresse der Schriften bei Bunny Fonts (DSGVO-freundlich) oder null, wenn keine nötig ist. */
export function presetFontUrl(preset) {
    const p = normalizePreset(preset);
    const families = [option('font', p.font).bunny, option('heading', p.heading).bunny].filter(Boolean);
    return families.length ? `https://fonts.bunny.net/css?family=${[...new Set(families)].join('|')}&display=swap` : null;
}
