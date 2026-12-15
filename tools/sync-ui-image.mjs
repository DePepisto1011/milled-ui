// Release: legt ein Abbild von @milled/ui in packages/laravel/ui, damit milled/laravel Icons und Presets auch ohne node_modules findet.
// Aufruf: node tools/sync-ui-image.mjs   (aus dem Repository-Wurzelordner; der Zielordner ist nicht im Git)
import { cpSync, existsSync, mkdirSync, rmSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const source = join(root, 'packages', 'ui');
const target = join(root, 'packages', 'laravel', 'ui');

if (!existsSync(join(source, 'package.json'))) {
    console.error('packages/ui/package.json nicht gefunden');
    process.exit(1);
}

rmSync(target, { recursive: true, force: true });
mkdirSync(target, { recursive: true });
// Nur, was der PHP-Teil liest: Manifest, Quellen (Presets, CSS für Prüfungen) und Icons
for (const entry of ['package.json', 'src', 'icons', 'maps']) {
    cpSync(join(source, entry), join(target, entry), { recursive: true });
}
console.log('Abbild von @milled/ui liegt in packages/laravel/ui');
