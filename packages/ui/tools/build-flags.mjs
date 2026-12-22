/**
 * Milled – erzeugt src/elements/flags.css aus den Flaggen des Pakets "flag-icons" (MIT-Lizenz)
 *
 * Was: Liest die SVG-Flaggen (Seitenverhältnis 4:3) der Länder aus src/lib/phone.js und schreibt je Land eine
 *      CSS-Klasse .milled-flag--xx mit der Flagge als eingebettetes Hintergrundbild.
 * Warum: Windows zeigt Flaggen-Emojis nur als Buchstaben. Echte Bilder sehen überall gleich aus, und als CSS-Klasse
 *        funktionieren sie sowohl in Blade als auch in der von Alpine erzeugten Länderliste, ohne Dateien zu veröffentlichen.
 *
 * Aufruf: node tools/build-flags.mjs <Ordner mit flag-icons, der "flags/4x3" enthält>
 *         z. B. nach: npm pack flag-icons && tar -xzf flag-icons-*.tgz   (Ordner "package")
 */
import { readFileSync, writeFileSync, existsSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { COUNTRIES } from '../src/lib/phone.js';

const source = process.argv[2];
if (!source || !existsSync(join(source, 'flags', '4x3'))) {
    console.error('Bitte den Ordner des Pakets flag-icons angeben (mit flags/4x3).');
    process.exit(1);
}

// SVG verkleinern und für eine url("data:…")-Angabe sicher schreiben
const encode = (svg) =>
    svg
        .replace(/<\?xml[^>]*\?>/g, '')
        .replace(/<!--[\s\S]*?-->/g, '')
        .replace(/\s+/g, ' ')
        .replace(/> </g, '><')
        .trim()
        .replace(/"/g, "'")
        .replace(/%/g, '%25')
        .replace(/#/g, '%23')
        .replace(/</g, '%3C')
        .replace(/>/g, '%3E');

// Flaggen mit sehr detailliertem Wappen (je 30–180 KB) werden ohne Wappen als einfache Streifen geliefert.
// Bei 20–48 px Breite ist das Wappen ohnehin kaum zu erkennen, die Datei bleibt dafür klein.
const stripes = (...bands) => {
    const [first, second, third, vertical] = [...bands, false];
    // Template-Literal mit ${…}: Position und Farbe werden wirklich eingesetzt (Befund C1-01)
    const parts = [first, second, third].map((color, i) => (vertical ? `<rect x='${i * 400}' width='400' height='800' fill='${color}'/>` : `<rect y='${i * 267}' width='1200' height='267' fill='${color}'/>`));
    return `<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1200 800'>` + parts.join('') + `</svg>`;
};
const SIMPLE = {
    ES: `<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 750 500'><rect width='750' height='500' fill='#aa151b'/><rect y='125' width='750' height='250' fill='#f1bf00'/></svg>`,
    MX: stripes('#006847', '#ffffff', '#ce1126', true),
    HR: stripes('#ff0000', '#ffffff', '#171796'),
    RS: stripes('#c6363c', '#0c4076', '#ffffff'),
};
const LIMIT = 20 * 1024;

let css = `/*
 * Milled – Länderflaggen (erzeugt mit tools/build-flags.mjs, nicht von Hand ändern)
 *
 * Quelle: flag-icons (MIT-Lizenz, © Panayiotis Lipiridis) – siehe THIRD-PARTY-LICENSES.md
 * Nutzung: <x-milled::flag country="DE" /> oder die Klasse .milled-flag--de
 */\n`;

for (const code of Object.keys(COUNTRIES).sort()) {
    const file = join(source, 'flags', '4x3', `${code.toLowerCase()}.svg`);
    if (!existsSync(file)) {
        console.warn(`Keine Flagge für ${code}`);
        continue;
    }
    let svg = readFileSync(file, 'utf8');
    if (svg.length > LIMIT && SIMPLE[code]) {
        svg = SIMPLE[code];
    }
    css += `.milled-flag--${code.toLowerCase()} { background-image: url("data:image/svg+xml,${encode(svg)}"); }\n`;
}

// Nicht ausgewertete JS-Ausdrücke im SVG machen die Flagge ungültig (Befund C1-01)
if (css.includes("' + ")) {
    console.error('flags.css enthält nicht ausgewertete Ausdrücke (\' + ) – Abbruch.');
    process.exit(1);
}

const target = join(dirname(fileURLToPath(import.meta.url)), '..', 'src', 'elements', 'flags.css');
writeFileSync(target, css);
console.log(`${target}: ${Math.round(css.length / 1024)} KB`);