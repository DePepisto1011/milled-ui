// Erzeugt die Icon-Dateien des Pakets (icons/<set>/<variante>/<name>.svg) aus den npm-Paketen der Icon-Sets.
// Was: Heroicons komplett (outline, solid, mini = 20 px, micro = 16 px); von Tabler und Lucide nur die Gegenstücke zu den
//      Heroicons-Namen laut icons/map.json (für die Preset-Option "Icons"). Die SVGs werden verschlankt: nur viewBox, fill,
//      stroke … bleiben, Größe/Klassen setzt <milled:icon>.
// Warum: Das Paket soll ohne Abhängigkeit laufen. Die fertigen Dateien liegen im Repo; die Icon-Pakete braucht man nur
//        zum Neu-Erzeugen.
// Aufruf: npm run build:icons                 (liest node_modules/heroicons, node_modules/@tabler/icons, node_modules/lucide-static)
//         node tools/build-icons.mjs <ordner> (liest <ordner>/heroicons, <ordner>/tabler, <ordner>/lucide, z. B. entpackte npm-Archive)
import { existsSync, mkdirSync, readFileSync, readdirSync, rmSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('..', import.meta.url));
const quelle = process.argv[2];
const pakete = quelle
    ? { heroicons: join(quelle, 'heroicons'), tabler: join(quelle, 'tabler'), lucide: join(quelle, 'lucide') }
    : { heroicons: join(root, 'node_modules/heroicons'), tabler: join(root, 'node_modules/@tabler/icons'), lucide: join(root, 'node_modules/lucide-static') };
const ziel = join(root, 'icons');
const behalten = ['viewBox', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin'];

/** SVG verschlanken: nur Darstellungs-Attribute, ohne Kommentare, Zeilenumbrüche und den Rahmen-Pfad von Tabler. */
export function schlank(svg) {
    const text = svg.replace(/<!--[\s\S]*?-->/g, '').trim();
    const m = text.match(/^<svg([^>]*)>([\s\S]*)<\/svg>\s*$/);
    if (!m) {
        throw new Error('kein SVG');
    }
    const attrs = [...m[1].matchAll(/([a-zA-Z:-]+)="([^"]*)"/g)].filter(([, k]) => behalten.includes(k)).map(([, k, v]) => `${k}="${v}"`);
    const inhalt = m[2].replace(/<path stroke="none" d="M0 0h24v24H0z" fill="none"\s*\/>/g, '').replace(/\s*\n\s*/g, '').replace(/\s+\/>/g, '/>');
    return `<svg ${attrs.join(' ')}>${inhalt}</svg>\n`;
}

/** Alle (oder ausgewählte) SVGs eines Ordners kopieren; der Zielordner wird vorher geleert. */
function kopiere(von, nach, namen = null) {
    rmSync(nach, { recursive: true, force: true });
    mkdirSync(nach, { recursive: true });
    let anzahl = 0;
    for (const datei of readdirSync(von).filter((f) => f.endsWith('.svg'))) {
        if (namen && !namen.has(datei.slice(0, -4))) {
            continue;
        }
        writeFileSync(join(nach, datei), schlank(readFileSync(join(von, datei), 'utf8')));
        anzahl++;
    }
    return anzahl;
}

const hero = pakete.heroicons;
console.log('heroicons/outline', kopiere(join(hero, '24/outline'), join(ziel, 'heroicons/outline')));
console.log('heroicons/solid', kopiere(join(hero, '24/solid'), join(ziel, 'heroicons/solid')));
console.log('heroicons/mini', kopiere(join(hero, '20/solid'), join(ziel, 'heroicons/mini')));
console.log('heroicons/micro', kopiere(join(hero, '16/solid'), join(ziel, 'heroicons/micro')));

// Tabler und Lucide: nur die Gegenstücke laut Zuordnung (icons/map.json: heroicon => { tabler, tablerFilled, lucide })
const zuordnung = JSON.parse(readFileSync(join(ziel, 'map.json'), 'utf8'));
const werte = (feld) => new Set(Object.values(zuordnung).map((e) => e[feld]).filter(Boolean));
console.log('tabler/outline', kopiere(join(pakete.tabler, 'icons/outline'), join(ziel, 'tabler/outline'), werte('tabler')));
console.log('tabler/filled', kopiere(join(pakete.tabler, 'icons/filled'), join(ziel, 'tabler/filled'), werte('tablerFilled')));
console.log('lucide/outline', kopiere(join(pakete.lucide, 'icons'), join(ziel, 'lucide/outline'), werte('lucide')));

// Lizenztexte ins Paket (MIT/ISC verlangen, den Hinweis beizubehalten); andere Abschnitte (z. B. flag-icons) bleiben
const licenseFile = join(root, 'THIRD-PARTY-LICENSES.md');
let lizenzen = existsSync(licenseFile) ? readFileSync(licenseFile, 'utf8') : '# Lizenzen von Drittanbietern\n\n';
for (const [titel, ordner, url, teil] of [
    ['Heroicons', hero, 'https://heroicons.com', 'icons/heroicons/'],
    ['Tabler Icons', pakete.tabler, 'https://tabler.io/icons', 'icons/tabler/'],
    ['Lucide', pakete.lucide, 'https://lucide.dev', 'icons/lucide/'],
]) {
    const text = readFileSync(join(ordner, 'LICENSE'), 'utf8').trim();
    const abschnitt = `## ${titel}\n\nDie Icons unter \`${teil}\` stammen aus **${titel}** (${url}).\n\n\`\`\`\n${text}\n\`\`\`\n`;
    const muster = new RegExp(`## ${titel}\\n[\\s\\S]*?(?=\\n## |$)`);
    lizenzen = muster.test(lizenzen) ? lizenzen.replace(muster, `${abschnitt.trimEnd()}\n`) : `${lizenzen.trimEnd()}\n\n${abschnitt}`;
}
writeFileSync(licenseFile, lizenzen);
