// Milled – Token-Lint (Welle 0 des Design-System-Refactorings)
//
// Was: Zählt Verstöße gegen DESIGN-GUIDELINES.md und ARCHITECTURE-CONTRACT.md je Datei und Regel
//      (CSS in packages/ui/src, Blade in packages/laravel/resources).
// Warum: Die Ist-Zahlen sind die Ausgangslage (tools/lint-baseline.json). Jede Welle darf Zahlen nur senken:
//        --check schlägt fehl, sobald eine Datei bei einer Regel mehr Treffer hat als in der Ausgangslage.
//
// Aufruf (aus packages/ui):
//   node tools/lint-tokens.mjs            Übersicht je Regel
//   node tools/lint-tokens.mjs --files    zusätzlich je Datei
//   node tools/lint-tokens.mjs --check    gegen die Ausgangslage prüfen (Exit 1 bei Verschlechterung)
//   node tools/lint-tokens.mjs --update   Ausgangslage neu schreiben (nach einer Welle, wenn Zahlen gesunken sind)
//   node tools/lint-tokens.mjs --json     Rohdaten
import { readdirSync, readFileSync, writeFileSync, existsSync } from 'node:fs';
import { dirname, join, relative, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const uiRoot = join(dirname(fileURLToPath(import.meta.url)), '..');
const packagesRoot = join(uiRoot, '..');
const cssRoot = join(uiRoot, 'src');
const bladeRoot = join(packagesRoot, 'laravel', 'resources');
const baselineFile = join(uiRoot, 'tools', 'lint-baseline.json');

/** Regeln mit Kurzbeschreibung (Quelle in den Guidelines) */
export const RULES = {
    'offgrid-spacing': 'Abstand nicht im 4-px-Raster (Guidelines 1.2; 1px erlaubt, 2px nur mit /* optisch */)',
    'raw-color': 'Hex-/rgb()-/hsl()-Farbe statt Token (Guidelines 0.1)',
    'font-size-literal': 'font-size als Literal statt --text-milled-* (Guidelines 2.1)',
    'z-index-literal': 'z-index als Zahl statt --milled-z-* (Guidelines 5.2)',
    'duration-literal': 'Dauer in transition/animation als Literal statt --milled-duration-* (Guidelines 6)',
    'outline-none': 'outline: none ohne Kommentar /* Ersatz: … */ (Guidelines 7)',
    'color-mix': 'color-mix() in Komponenten statt Interaktions-/Status-Token (Guidelines 5.1)',
    'no-reduced-motion': 'Transition/Animation ohne prefers-reduced-motion in der Datei (Guidelines 6)',
    'blade-utility': 'Tailwind-Utility in Paket-Blade (Vertrag 3.2)',
    'blade-uniqid': 'uniqid() für IDs (Vertrag 5)',
    'blade-inline-style': 'style-Attribut mit Eigenschaften außer --milled-* (Vertrag 3.2)',
    'blade-x-init-aria': 'ARIA per x-init/setAttribute statt Server-HTML + x-bind (Vertrag 3.3)',
};

/** Dateien, in denen feste Farben gewollt sind (Länderfarben, Theme-Quelle) */
const RAW_COLOR_ALLOWED = new Set(['theme.css', 'elements/flags.css', 'elements/flag.css']);

const SPACING_PROPS = /^(padding|margin|gap|row-gap|column-gap|inset|top|right|bottom|left)(-[a-z-]+)?$/;

const UTILITY = /^-?(p[xytrbl]?|m[xytrbl]?|gap(-[xy])?|space-[xy]|w|h|size|min-[wh]|max-[wh]|text|font|leading|tracking|rounded(-[a-z]+)?|border(-[a-z]+)?|bg|shadow|flex|grid|items|justify|self|place|col|row|inline|block|hidden|contents|absolute|relative|fixed|sticky|inset(-[xy])?|top|left|right|bottom|z|opacity|overflow(-[xy])?|truncate|transition|duration|ease|delay|translate-[xy]|scale|rotate|list|underline|sr-only|whitespace|break|shrink|grow|order|aspect|object|pointer-events|select|cursor)(-|$)/;

/** Alle Dateien eines Ordners (rekursiv) mit Endung */
function filesIn(root, suffix) {
    if (!existsSync(root)) {
        return [];
    }
    const out = [];
    for (const entry of readdirSync(root, { withFileTypes: true })) {
        const path = join(root, entry.name);
        if (entry.isDirectory()) {
            out.push(...filesIn(path, suffix));
        } else if (entry.name.endsWith(suffix)) {
            out.push(path);
        }
    }
    return out.sort();
}

/** Länge in px (rem/em = 16 px), sonst null */
function toPx(number, unit) {
    const value = Math.abs(Number(number));
    return unit === 'px' ? value : value * 16;
}

/** Kommentare entfernen, Zeilen erhalten (für Zeilennummern) */
function stripCssComments(source) {
    return source.replace(/\/\*[\s\S]*?\*\//g, (comment) => comment.replace(/[^\n]/g, ' '));
}

/**
 * Prüft eine CSS-Datei.
 *
 * @param {string} source
 * @param {string} name Pfad relativ zu ui/src mit "/"
 * @returns {Record<string, number[]>} Regel → Zeilennummern
 */
export function lintCss(source, name) {
    const hits = {};
    const add = (rule, line) => (hits[rule] ??= []).push(line);
    const raw = source.split('\n');
    const lines = stripCssComments(source).split('\n');

    lines.forEach((line, index) => {
        const number = index + 1;
        const comment = raw[index];
        // Auch einzeilige Regeln (.a { padding: …; color: … }) enthalten mehrere Deklarationen
        for (const [, property, value] of line.matchAll(/(?:^|[{;])\s*([a-z-]+)\s*:(?!:)\s*([^;{}]+)/g)) {

            if (SPACING_PROPS.test(property)) {
                for (const [, n, unit] of value.matchAll(/(-?\d*\.?\d+)(px|rem|em)\b/g)) {
                    const px = Math.round(toPx(n, unit) * 1000) / 1000;
                    const allowed = px === 0 || px === 1 || (px === 2 && /optisch/i.test(comment)) || px % 4 === 0;
                    if (!allowed) {
                        add('offgrid-spacing', number);
                    }
                }
            }

            if (property === 'font-size' && /\d(px|rem)\b/.test(value)) {
                add('font-size-literal', number);
            }

            if (property === 'z-index' && /^\s*-?\d+\s*$/.test(value) && Number(value) !== 0) {
                add('z-index-literal', number);
            }

            if (/^(transition|transition-duration|animation|animation-duration)$/.test(property) && /(?<![\w.-])\d*\.?\d+m?s\b/.test(value.replace(/\b0m?s\b/g, ''))) {
                add('duration-literal', number);
            }

            if (property === 'outline' && /^\s*(none|0)\s*$/.test(value)) {
                const context = `${raw[index - 1] ?? ''} ${comment}`;
                if (!/Ersatz/i.test(context)) {
                    add('outline-none', number);
                }
            }
        }

        if (!RAW_COLOR_ALLOWED.has(name)) {
            const colors = line.match(/#[0-9a-fA-F]{3,8}\b|\b(rgba?|hsla?)\(\s*\d/g) ?? [];
            colors.forEach(() => add('raw-color', number));
        }

        // In theme.css entstehen die Interaktions- und Status-Tokens per color-mix: dort ist es gewollt
        if (name !== 'theme.css') {
            (line.match(/color-mix\(/g) ?? []).forEach(() => add('color-mix', number));
        }
    });

    // Bewegung ohne Abschaltung: Dauer-Tokens schalten sich bei reduzierter Bewegung zentral ab (theme.css). Ein eigener
    // Block ist nur nötig bei festen Dauern oder Endlos-Animationen (infinite laufen trotz 0ms-Token nicht stabil still).
    const stripped = lines.join('\n');
    const motion = [...stripped.matchAll(/\b(transition|animation)(-duration)?\s*:\s*([^;{}]+)/g)].map((m) => m[3]);
    const needsBlock = motion.some((value) => /(?<![\w.-])\d*\.?\d+m?s\b/.test(value.replace(/\b0m?s\b/g, '')) || /\binfinite\b/.test(value));
    if (needsBlock && !/prefers-reduced-motion/.test(stripped)) {
        add('no-reduced-motion', 1);
    }

    return hits;
}

/**
 * Prüft eine Blade-Datei.
 *
 * @param {string} source
 * @returns {Record<string, number[]>}
 */
export function lintBlade(source) {
    const hits = {};
    const add = (rule, line) => (hits[rule] ??= []).push(line);
    // Blade-Kommentare (Doku-Kopf) zählen nicht, Zeilen bleiben erhalten
    const lines = source.replace(/\{\{--[\s\S]*?--\}\}/g, (c) => c.replace(/[^\n]/g, ' ')).split('\n');

    lines.forEach((line, index) => {
        const number = index + 1;

        for (const [, classes] of line.matchAll(/\sclass="([^"]*)"/g)) {
            for (const token of classes.split(/\s+/)) {
                // Dynamische Teile ({{ }}, @if, $var) und eigene Klassen überspringen
                if (!token || token.startsWith('milled') || /[{}$@()'"]/.test(token)) {
                    continue;
                }
                const bare = token.replace(/^([a-z-]+:)+/, '');
                if (UTILITY.test(bare)) {
                    add('blade-utility', number);
                }
            }
        }

        for (const [, list] of line.matchAll(/x-transition:[\w-]+="([^"]*)"/g)) {
            list.split(/\s+/).filter((token) => token && UTILITY.test(token)).forEach(() => add('blade-utility', number));
        }

        (line.match(/\buniqid\(/g) ?? []).forEach(() => add('blade-uniqid', number));

        for (const [, css] of line.matchAll(/(?<![\w:-])style="([^"]*)"/g)) {
            const properties = css.split(';').map((part) => part.split(':')[0].trim()).filter((part) => part && !part.startsWith('{{') && !part.startsWith('@'));
            if (properties.some((property) => !property.startsWith('--'))) {
                add('blade-inline-style', number);
            }
        }

        if (/x-init="[^"]*(setAttribute\(\s*'aria-|aria-)/.test(line)) {
            add('blade-x-init-aria', number);
        }
    });

    return hits;
}

/** Alle Treffer: { "ui/src/…": { regel: [zeilen] } } */
export function collect() {
    const result = {};
    for (const file of filesIn(cssRoot, '.css')) {
        const name = relative(cssRoot, file).split(sep).join('/');
        result[`ui/src/${name}`] = lintCss(readFileSync(file, 'utf8'), name);
    }
    for (const file of filesIn(bladeRoot, '.blade.php')) {
        const name = relative(packagesRoot, file).split(sep).join('/');
        result[name] = lintBlade(readFileSync(file, 'utf8'));
    }
    return result;
}

/** Zahlen je Datei und Regel (für die Ausgangslage) */
export function counts(result) {
    const out = {};
    for (const [file, rules] of Object.entries(result)) {
        for (const [rule, lines] of Object.entries(rules)) {
            if (lines.length) {
                (out[file] ??= {})[rule] = lines.length;
            }
        }
    }
    return out;
}

/** Vergleich mit der Ausgangslage: Verschlechterungen und Verbesserungen */
export function compare(current, baseline) {
    const worse = [];
    const better = [];
    const files = new Set([...Object.keys(current), ...Object.keys(baseline)]);
    for (const file of files) {
        const rules = new Set([...Object.keys(current[file] ?? {}), ...Object.keys(baseline[file] ?? {})]);
        for (const rule of rules) {
            const now = current[file]?.[rule] ?? 0;
            const before = baseline[file]?.[rule] ?? 0;
            if (now > before) {
                worse.push({ file, rule, before, now });
            } else if (now < before) {
                better.push({ file, rule, before, now });
            }
        }
    }
    return { worse, better };
}

function totals(countsByFile) {
    const sum = Object.fromEntries(Object.keys(RULES).map((rule) => [rule, 0]));
    for (const rules of Object.values(countsByFile)) {
        for (const [rule, n] of Object.entries(rules)) {
            sum[rule] += n;
        }
    }
    return sum;
}

function main(args) {
    const result = collect();
    const current = counts(result);

    if (args.includes('--json')) {
        console.log(JSON.stringify(result, null, 2));
        return 0;
    }

    if (args.includes('--update')) {
        writeFileSync(baselineFile, JSON.stringify({ generated: new Date().toISOString().slice(0, 10), totals: totals(current), files: current }, null, 2) + '\n');
        console.log(`Ausgangslage geschrieben: ${relative(uiRoot, baselineFile)}`);
        return 0;
    }

    const sum = totals(current);
    console.log('Milled Token-Lint – Treffer je Regel');
    for (const [rule, description] of Object.entries(RULES)) {
        console.log(`  ${String(sum[rule]).padStart(5)}  ${rule.padEnd(20)} ${description}`);
    }

    if (args.includes('--files')) {
        for (const [file, rules] of Object.entries(result)) {
            for (const [rule, lines] of Object.entries(rules)) {
                console.log(`${file}:${lines.join(',')}  ${rule}`);
            }
        }
    }

    if (args.includes('--check')) {
        if (!existsSync(baselineFile)) {
            console.error('Keine Ausgangslage. Erst: node tools/lint-tokens.mjs --update');
            return 1;
        }
        const baseline = JSON.parse(readFileSync(baselineFile, 'utf8')).files;
        const { worse, better } = compare(current, baseline);
        for (const { file, rule, before, now } of worse) {
            console.error(`VERSCHLECHTERT ${file}  ${rule}: ${before} → ${now}  (${result[file]?.[rule]?.join(',') ?? ''})`);
        }
        if (better.length) {
            console.log(`${better.length} Verbesserungen gegenüber der Ausgangslage. Mit --update übernehmen.`);
        }
        return worse.length ? 1 : 0;
    }

    return 0;
}

if (process.argv[1] && fileURLToPath(import.meta.url) === process.argv[1]) {
    process.exit(main(process.argv.slice(2)));
}
