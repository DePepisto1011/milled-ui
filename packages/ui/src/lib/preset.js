/**
 * Milled – Presets (Grundton, Primärfarbe, Akzentfarbe, Radius, Dichte, Schatten, Schriften)
 *
 * Was: Liest die Optionen aus presets.json, wandelt ein Preset in einen kurzen Code (für die URL) und zurück
 *      und erzeugt das CSS, das die Theme-Variablen überschreibt.
 * Warum: Alle Komponenten lesen nur Theme-Variablen. Ein Preset setzt diese Variablen neu, für hell und dunkel.
 *        Die gleiche Datei presets.json liest auch die Blade-Komponente <milled:preset>, damit Server und Browser
 *        dasselbe Ergebnis liefern.
 *
 * Code-Aufbau: "m1" + je ein Zeichen (Index in Basis 36) für base, primary, radius, density, font, heading.
 *              Beispiel: "m1003100" = Eisblau, Blau, Rund, Normal, Inter, wie der Text.
 *              Eigene Primärfarbe: an der Primär-Stelle steht "z", danach folgen die 6 Hex-Zeichen der Farbe,
 *              z. B. "m10z3100b45309".
 *              Schatten der Flächen: nur wenn er vom Standard (soft) abweicht, am Ende "s" + Index, z. B. "m1583106s0"
 *              (aus) oder "m1583106s2" (raised). So bleiben alle älteren Codes gültig und unverändert.
 *              Icon-Set genauso mit "i" + Index (i1 = Tabler, i2 = Lucide), z. B. "m1583106s0i1"; es wirkt serverseitig
 *              (<milled:icon> liest den Code über Milled\Icons::presetUsing), nicht über CSS-Variablen.
 *              Look (flach, Glassmorphism) genauso mit "l" + Index, z. B. "m1583106l1": er setzt zusätzliche Theme-Variablen und
 *              CSS-Regeln für Flächen, Eingaben und Buttons (presets.json, Feld "look") und bringt eigene Schatten mit; die
 *              Schatten-Einstellung bleibt dann auf der Vorgabe.
 *              Akzentfarbe (sparsam eingesetzte Zusatzfarbe, Standard: wie die Primärfarbe): nur bei Abweichung, ganz am Ende
 *              "x" + Index in der Farbliste (x1 = Blau …) oder "xz" + 6 Hex-Zeichen für eine eigene Farbe, z. B. "m1583106xzf5c400".
 */
import data from '../presets.json' with { type: 'json' };
import { formatColor, hslToRgb, parseColor, rgbToHsl } from './color.js';
import { t } from './i18n.js';

/** Kennung der eigenen Primärfarbe (im Code als "z" plus Hex-Wert). */
export const CUSTOM_PRIMARY = 'eigen';

/** Kennung der eigenen Akzentfarbe (im Code als "xz" plus Hex-Wert); "primary" = wie die Primärfarbe (Standard). */
export const CUSTOM_ACCENT = 'eigen';

/** Reihenfolge der Bestandteile im Code. */
export const PRESET_KEYS = ['base', 'primary', 'radius', 'density', 'font', 'heading'];

/** Einstellungen, die nur als Anhang im Code stehen, wenn sie vom Standard abweichen: Schlüssel => Kennbuchstabe. */
export const PRESET_SUFFIXES = { shadow: 's', icons: 'i', look: 'l', accent: 'x' };

/** Alle einstellbaren Bestandteile (für Auswahllisten, Zufall und Prüfung). */
export const PRESET_ALL_KEYS = [...PRESET_KEYS, ...Object.keys(PRESET_SUFFIXES)];

/** Alle Optionen (für Auswahllisten). */
export const PRESET_OPTIONS = data;

/** Standard-Preset als Objekt { base: 'eisblau', … }. */
export function defaultPreset() {
    return { ...data.defaults };
}

/** Preset-Objekt => Code, z. B. "m1003100". Unbekannte Werte werden durch den Standard ersetzt. */
export function encodePreset(preset) {
    const full = normalizePreset(preset);
    const chars = PRESET_KEYS.map((key) => (key === 'primary' && full.primary === CUSTOM_PRIMARY ? 'z' : data[key].findIndex((o) => o.id === full[key]).toString(36)));
    const suffix = Object.entries(PRESET_SUFFIXES)
        .filter(([key]) => full[key] !== data.defaults[key])
        .map(([key, letter]) => (key === 'accent' && full.accent === CUSTOM_ACCENT ? `${letter}z${full.customAccent.slice(1)}` : letter + data[key].findIndex((o) => o.id === full[key]).toString(36)))
        .join('');
    return `m${data.version}${chars.join('')}${full.primary === CUSTOM_PRIMARY ? full.customPrimary.slice(1) : ''}${suffix}`;
}

/** Code => Preset-Objekt. Ungültige oder fehlende Stellen fallen auf den Standard zurück. */
export function decodePreset(code) {
    const preset = defaultPreset();
    const text = String(code ?? '').trim().toLowerCase();
    if (!text.startsWith(`m${data.version}`)) {
        return preset;
    }
    let digits = text.slice(2);
    // Eigene Akzentfarbe ("xz" + 6 Hex-Zeichen) steht ganz am Ende und ist länger als die übrigen Anhänge
    const custom = digits.match(/xz([0-9a-f]{6})$/);
    if (custom && digits.length > PRESET_KEYS.length) {
        preset.accent = CUSTOM_ACCENT;
        preset.customAccent = `#${custom[1]}`;
        digits = digits.slice(0, -8);
    }
    // Anhänge wie "s2" (Schatten) vom Ende lesen; der Rest ist der bisherige Code
    for (const [key, letter] of Object.entries(PRESET_SUFFIXES).reverse()) {
        const match = digits.match(new RegExp(`${letter}([0-9a-z])$`));
        if (match && digits.length > PRESET_KEYS.length) {
            const choice = data[key][parseInt(match[1], 36)];
            if (choice) {
                preset[key] = choice.id;
            }
            digits = digits.slice(0, -2);
        }
    }
    PRESET_KEYS.forEach((key, i) => {
        if (key === 'primary' && digits[i] === 'z') {
            const hex = normalizeHex(digits.slice(PRESET_KEYS.length, PRESET_KEYS.length + 6));
            if (hex) {
                preset.primary = CUSTOM_PRIMARY;
                preset.customPrimary = hex;
            }
            return;
        }
        const index = parseInt(digits[i] ?? '', 36);
        if (!Number.isNaN(index) && data[key][index]) {
            preset[key] = data[key][index].id;
        }
    });
    return preset;
}

/** Ergänzt fehlende/unbekannte Werte mit dem Standard. Eine eigene Primärfarbe braucht einen gültigen Hex-Wert. */
export function normalizePreset(preset = {}) {
    const result = defaultPreset();
    for (const key of PRESET_ALL_KEYS) {
        if (data[key].some((o) => o.id === preset[key])) {
            result[key] = preset[key];
        }
    }
    // Ein Look bringt eigene Schatten mit: die Schatten-Einstellung bleibt dann auf der Vorgabe (und steht nicht im Code)
    if (result.look !== data.defaults.look) {
        result.shadow = data.defaults.shadow;
    }
    const hex = normalizeHex(preset.customPrimary);
    if (preset.primary === CUSTOM_PRIMARY && hex) {
        result.primary = CUSTOM_PRIMARY;
        result.customPrimary = hex;
    }
    const accentHex = normalizeHex(preset.customAccent);
    if (preset.accent === CUSTOM_ACCENT && accentHex) {
        result.accent = CUSTOM_ACCENT;
        result.customAccent = accentHex;
    }
    return result;
}

/** "#AbC", "aabbcc" … => "#aabbcc" oder null. */
export function normalizeHex(value) {
    const match = String(value ?? '').trim().toLowerCase().match(/^#?([0-9a-f]{3}|[0-9a-f]{6})$/);
    if (!match) {
        return null;
    }
    const digits = match[1].length === 3 ? match[1].split('').map((c) => c + c).join('') : match[1];
    return `#${digits}`;
}

/** Kontrastverhältnis zweier Farben nach WCAG (1 bis 21). */
export function contrastRatio(a, b) {
    const lum = (hex) => {
        const c = parseColor(hex);
        const channel = (v) => {
            const s = v / 255;
            return s <= 0.03928 ? s / 12.92 : ((s + 0.055) / 1.055) ** 2.4;
        };
        return 0.2126 * channel(c.r) + 0.7152 * channel(c.g) + 0.0722 * channel(c.b);
    };
    const [hi, lo] = [lum(a), lum(b)].sort((x, y) => y - x);
    return Math.round(((hi + 0.05) / (lo + 0.05)) * 100) / 100;
}

/** Helligkeit (HSL-L) um delta ändern, z. B. -0.08 = etwas dunkler. */
function shiftLightness(hex, delta) {
    const { h, s, l } = rgbToHsl(parseColor(hex));
    return formatColor({ ...hslToRgb(h, s, Math.min(1, Math.max(0, l + delta))), a: 1 }, 'hex');
}

/** Textfarbe auf einer Fläche: Weiß oder fast Schwarz, je nachdem was stärker kontrastiert. */
function textOn(hex) {
    return contrastRatio('#ffffff', hex) >= contrastRatio('#0b1220', hex) ? '#ffffff' : '#0b1220';
}

/**
 * Primärfarbe als Schrift (Links, aktive Tabs, Outline-Buttons): so weit abgedunkelt (hell) bzw. aufgehellt (dunkel),
 * bis sie auf allen Flächen des Grundtons mindestens 4,5 : 1 erreicht. Reicht sie schon, bleibt sie unverändert.
 *
 * @param {string} hex          Primärfarbe
 * @param {string[]} surfaces   Flächen, auf denen Text in Primärfarbe stehen kann (bg, surface, sunken)
 * @param {'light'|'dark'} mode hell = abdunkeln, dunkel = aufhellen
 */
export function readablePrimary(hex, surfaces, mode = 'light') {
    let color = normalizeHex(hex) ?? hex;
    const lowest = () => Math.min(...surfaces.map((surface) => contrastRatio(color, surface)));
    for (let i = 0; i < 40 && lowest() < 4.5; i++) {
        color = shiftLightness(color, mode === 'light' ? -0.02 : 0.02);
    }
    return color;
}

/**
 * Hell- und Dunkel-Werte einer eigenen Primärfarbe. Hell nimmt die Farbe so, wie sie ist; dunkel wird sie aufgehellt,
 * bis sie auf der dunklen Fläche mindestens 4,5 : 1 erreicht.
 */
export function customPrimaryValues(hex, darkSurface = '#161a21') {
    const color = normalizeHex(hex) ?? '#2563eb';
    let dark = color;
    for (let i = 0; i < 25 && contrastRatio(dark, darkSurface) < 4.5; i++) {
        dark = shiftLightness(dark, 0.04);
    }
    return {
        light: { primary: color, 'primary-hover': shiftLightness(color, -0.08), 'primary-contrast': textOn(color) },
        dark: { primary: dark, 'primary-hover': shiftLightness(dark, 0.08), 'primary-contrast': textOn(dark) },
    };
}

/**
 * Prüft eine Primär- oder Akzentfarbe gegen die Flächen des Grundtons (hell) und meldet zu wenig Kontrast.
 * Text braucht mindestens 4,5 : 1, Bedienelemente und Rahmen (Fokus, Schalter) mindestens 3 : 1.
 *
 * @param {string} hex
 * @param {string} [baseId]
 * @param {'primary'|'accent'} [role] bestimmt nur die Beschriftung der Zeilen
 * @returns {{id:string,label:string,ratio:number,min:number,ok:boolean}[]}
 */
export function primaryContrastReport(hex, baseId = data.defaults.base, role = 'primary') {
    const key = (name) => (role === 'accent' ? `contrast.accent_${name}` : `contrast.${name}`);
    const color = normalizeHex(hex);
    if (!color) {
        return [];
    }
    const base = option('base', baseId);
    const values = customPrimaryValues(color, base.dark.surface);
    const check = (id, label, a, b, min) => {
        const ratio = contrastRatio(a, b);
        return { id, label, ratio, min, ok: ratio >= min };
    };
    return [
        check('button', t(key('button')), values.light['primary-contrast'], color, 4.5),
        // Schrift in Primärfarbe wird automatisch angepasst (readablePrimary); geprüft wird der tatsächlich genutzte Wert
        check('text', t(key('text')), readablePrimary(color, [base.light.bg, base.light.surface, base.light.sunken]), base.light.bg, 4.5),
        check('ui', t(key('ui')), color, base.light.bg, 3),
    ];
}
const option = (key, id) => data[key].find((o) => o.id === id) ?? data[key][0];

/** Höhen der Bedienelemente und Zeilen mit Dichte-Schritt (gleiche Formeln wie in theme.css und preset.blade.php) */
export const DENSITY_TOKENS = {
    '--milled-control-xs': 'max(1.5rem, calc(1.5rem + var(--milled-density-step)))',
    '--milled-control-sm': 'calc(2rem + var(--milled-density-step))',
    '--milled-control-md': 'calc(2.5rem + var(--milled-density-step))',
    '--milled-control-lg': 'calc(3rem + var(--milled-density-step))',
    '--milled-control-xl': 'calc(3.5rem + var(--milled-density-step))',
    '--milled-row-sm': 'calc(2rem + var(--milled-density-step))',
    '--milled-row-md': 'calc(2.5rem + var(--milled-density-step))',
    '--milled-row-lg': 'calc(3rem + var(--milled-density-step))',
};

/**
 * Theme-Variablen eines Presets.
 *
 * @returns {{shared: Object<string,string>, light: Object<string,string>, dark: Object<string,string>}}
 */
export function presetVariables(preset) {
    const p = normalizePreset(preset);
    const base = option('base', p.base);
    const primary = p.primary === CUSTOM_PRIMARY ? customPrimaryValues(p.customPrimary, option('base', p.base).dark.surface) : option('primary', p.primary);
    const radius = option('radius', p.radius).values;
    const font = option('font', p.font);
    const heading = option('heading', p.heading);
    const shadow = option('shadow', p.shadow);
    const look = option('look', p.look);
    // Akzentfarbe: ohne eigene Wahl dieselben Werte wie die Primärfarbe
    const accent = p.accent === CUSTOM_ACCENT
        ? customPrimaryValues(p.customAccent, option('base', p.base).dark.surface)
        : p.accent === 'primary' ? primary : option('accent', p.accent);

    const colors = (mode) => {
        const vars = {};
        for (const [name, value] of Object.entries({ ...base[mode], ...primary[mode] })) {
            vars[`--color-milled-${name}`] = value;
        }
        // Primärfarbe als Schrift: abgeleitet, damit Links und aktive Tabs auf jeder Fläche lesbar sind (WCAG AA)
        vars['--color-milled-primary-text'] = readablePrimary(primary[mode].primary, [base[mode].bg, base[mode].surface, base[mode].sunken], mode);
        // Akzentfarbe (sparsam eingesetzt): gleiche Ableitung wie bei der Primärfarbe; stets ausgegeben, damit auch Bereiche
        // mit eigenem Preset die Werte ihrer Primärfarbe nicht erben
        vars['--color-milled-accent'] = accent[mode].primary;
        vars['--color-milled-accent-hover'] = accent[mode]['primary-hover'];
        vars['--color-milled-accent-contrast'] = accent[mode]['primary-contrast'];
        vars['--color-milled-accent-text'] = readablePrimary(accent[mode].primary, [base[mode].bg, base[mode].surface, base[mode].sunken], mode);
        // Code-Farbe folgt der Primärfarbe, damit Beispiele zum Preset passen
        vars['--color-milled-code-text'] = primary[mode]['primary-hover'];
        // Schatten der Flächen (Karten, Kacheln …); hell und dunkel haben eigene Werte
        vars['--shadow-milled-surface'] = shadow[mode];
        // Kleine Bedienelemente (aktive Navigationspunkte, Tabs-Pillen): bei "aus" ohne, sonst zart
        vars['--shadow-milled-control'] = shadow.control?.[mode] ?? shadow[mode];
        // Look (Neumorphism, Glas …): überschreibt Flächenfarben und Schatten, hell und dunkel getrennt
        Object.assign(vars, look[mode] ?? {});
        return vars;
    };

    return {
        shared: {
            '--radius-milled-pill': radius.pill,
            '--radius-milled-card': radius.card,
            '--radius-milled-input': radius.input,
            // Schwebende Panels folgen dem Feld-Radius (eigener Token, damit Bereiche mit eigenem Preset ihn neu berechnen)
            '--radius-milled-panel': radius.panel ?? radius.input,
            '--radius-milled-small': radius.small,
            // Checkboxen: bei "rund" ein Kreis wie die Buttons; ältere Preset-Daten ohne check nutzen small
            '--radius-milled-check': radius.check ?? radius.small,
        '--radius-milled-control': radius.control ?? radius.pill,
            '--milled-density': option('density', p.density).value,
            // Dichte als Pixelschritt (−4 / 0 / +4 px): Höhen bleiben im 4-px-Raster. Die Höhen-Tokens werden hier neu
            // deklariert, damit ein Bereich mit eigenem Preset sie mit seinem Schritt berechnet (var() löst an der Deklaration auf).
            '--milled-density-step': option('density', p.density).step ?? '0px',
            ...DENSITY_TOKENS,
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
    const lookCss = option('look', normalizePreset(preset).look).css ?? '';
    const dark = '.dark, .milled-dark, [data-milled-theme="dark"]';
    const light = '.milled-light, [data-milled-theme="light"]';
    const block = (selectors, entries) => `${selectors} {\n${Object.entries(entries).map(([k, v]) => `    ${k}: ${v};`).join('\n')}\n}`;
    const s = selector;
    return [
        block(`${s}, ${s} :is(${light})`, { ...vars.shared, ...vars.light }),
        block(`${s}:is(${dark}), ${s} :is(${dark}), :is(${dark}) ${s}`, vars.dark),
        block(`${s}:is(${light}), :is(${light}) ${s}, ${s} :is(${light})`, vars.light),
        // Strukturregeln des Looks (Hintergrund, Flächen, Eingaben, Buttons); {S} ist der Bereich
        ...(lookCss ? [lookCss.split('{S}').join(s)] : []),
    ].join('\n\n');
}

/** Adresse der Schriften bei Bunny Fonts (DSGVO-freundlich) oder null, wenn keine nötig ist. */
export function presetFontUrl(preset) {
    const p = normalizePreset(preset);
    const families = [option('font', p.font).bunny, option('heading', p.heading).bunny].filter(Boolean);
    return families.length ? `https://fonts.bunny.net/css?family=${[...new Set(families)].join('|')}&display=swap` : null;
}

/** Benannte Styles (fertige Presets), z. B. "Studio" oder "Editorial". */
export function presetStyles() {
    return data.styles ?? [];
}

/** Id des Styles, dem das Preset genau entspricht, sonst null (= eigene Einstellung). */
export function matchStyle(preset) {
    const code = encodePreset(preset);
    return presetStyles().find((style) => encodePreset(style.preset) === code)?.id ?? null;
}

/**
 * Liest einen Preset-Code aus einer Eingabe: der Code selbst ("m1003100") oder ein geteilter Link mit ?preset=…
 *
 * @returns {object|null} Preset oder null, wenn kein gültiger Code gefunden wurde
 */
export function presetFromInput(text) {
    const value = String(text ?? '').trim();
    const fromUrl = value.match(/[?&]preset=([0-9a-z]+)/i);
    const code = (fromUrl ? fromUrl[1] : value).toLowerCase();
    if (!/^m1[0-9a-z]{6}([0-9a-f]{6})?(s[0-9a-z])?(i[0-9a-z])?(l[0-9a-z])?(x[0-9a-z]|xz[0-9a-f]{6})?$/.test(code)) {
        return null;
    }
    const preset = decodePreset(code);
    // Ein Code, der beim Zurücklesen anders herauskommt, enthielt ungültige Stellen
    return encodePreset(preset) === code ? preset : null;
}

/** Preset als JSON-Text (zum Speichern, Teilen oder Versionieren). */
export function presetToJson(preset, name = '') {
    const p = normalizePreset(preset);
    const body = { $type: 'milled-preset', version: data.version, name: name || undefined, code: encodePreset(p), preset: p };
    return JSON.stringify(body, null, 4);
}

/**
 * Liest ein Preset aus JSON. Akzeptiert das Format von presetToJson (Felder "preset" oder "code") und auch
 * ein reines Objekt { base, primary, … }.
 *
 * @returns {{preset: object, name: string}}
 * @throws {Error} mit verständlicher Meldung, wenn der Text kein gültiges Preset ist
 */
export function presetFromJson(text) {
    let json;
    try {
        json = JSON.parse(String(text ?? ''));
    } catch {
        throw new Error(t('preset.json'));
    }
    if (!json || typeof json !== 'object') {
        throw new Error(t('preset.json_empty'));
    }
    const name = typeof json.name === 'string' ? json.name : '';
    const source = json.preset && typeof json.preset === 'object' ? json.preset : json;
    const known = PRESET_ALL_KEYS.some((key) => key in source) || 'customPrimary' in source || 'customAccent' in source;
    if (known) {
        return { preset: normalizePreset(source), name };
    }
    if (typeof json.code === 'string') {
        const preset = presetFromInput(json.code);
        if (preset) {
            return { preset, name };
        }
    }
    throw new Error(t('preset.json_missing'));
}