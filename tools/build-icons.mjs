// Erzeugt die Icon-Komponenten aus den Heroicons (MIT-Lizenz, Tailwind Labs).
// Was: Liest ausgewählte SVGs aus node_modules/heroicons und schreibt je Icon eine Blade-Komponente.
// Warum: Das Paket soll ohne Abhängigkeit laufen. Die fertigen Dateien liegen im Repo,
//        "heroicons" wird nur zum Neu-Erzeugen gebraucht (devDependency).
// Aufruf: npm run build:icons
import { readFileSync, writeFileSync, mkdirSync, copyFileSync, existsSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('..', import.meta.url));
const source = join(root, 'node_modules/heroicons/24/outline');
const target = join(root, 'blade/elements/icon');

// Ausgewählte Icons (Namen wie bei Heroicons). Neue Icons hier ergänzen und das Skript erneut ausführen.
const icons = [
    'sun', 'moon', 'computer-desktop',
    'chevron-down', 'chevron-up', 'chevron-left', 'chevron-right', 'chevron-up-down', 'check', 'x-mark', 'plus', 'minus',
    'magnifying-glass', 'bars-3', 'ellipsis-horizontal', 'ellipsis-vertical', 'pencil-square', 'trash', 'document-duplicate',
    'archive-box', 'share', 'arrow-down-tray', 'arrow-up-tray', 'cog-6-tooth', 'user', 'users', 'bell', 'home', 'folder',
    'document-text', 'calendar', 'clock', 'envelope', 'lock-closed', 'eye', 'eye-slash', 'star', 'heart',
    'information-circle', 'exclamation-triangle', 'exclamation-circle', 'check-circle', 'x-circle', 'arrow-right',
    'arrow-left', 'arrow-up-right', 'arrow-path', 'link', 'photo', 'cloud-arrow-up', 'command-line', 'sparkles',
    'chart-bar', 'squares-2x2', 'clipboard-document', 'credit-card', 'building-office', 'globe-alt', 'play', 'pause',
    'funnel', 'adjustments-horizontal', 'bookmark', 'tag', 'arrow-right-on-rectangle', 'question-mark-circle',
    'rocket-launch', 'bolt', 'shield-check', 'book-open', 'chat-bubble-left-right', 'ellipsis-vertical',
];

mkdirSync(target, { recursive: true });

for (const name of [...new Set(icons)]) {
    const svg = readFileSync(join(source, `${name}.svg`), 'utf8').trim();
    // Inhalt zwischen <svg …> und </svg> (die Pfade) übernehmen, den Rahmen ersetzen wir durch unseren eigenen.
    const inner = svg.replace(/^<svg[^>]*>/, '').replace(/<\/svg>$/, '').trim();
    const blade = `{{-- Milled – Icon "${name}" (Heroicons, MIT-Lizenz, © Tailwind Labs – siehe THIRD-PARTY-LICENSES.md) --}}
<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true" data-slot="icon" {{ $attributes->class('milled-icon') }}>
  ${inner}
</svg>
`;
    writeFileSync(join(target, `${name}.blade.php`), blade);
}

// Lizenztext der Heroicons mit ins Paket legen (die MIT-Lizenz verlangt, den Hinweis beizubehalten).
const license = readFileSync(join(root, 'node_modules/heroicons/LICENSE'), 'utf8');
// Nur den Heroicons-Abschnitt ersetzen; andere Abschnitte (z. B. flag-icons) bleiben erhalten
const licenseFile = join(root, 'THIRD-PARTY-LICENSES.md');
const heroicons = `## Heroicons\n\nDie Icons unter \`blade/elements/icon/\` stammen aus **Heroicons** (https://heroicons.com).\n\n\`\`\`\n${license.trim()}\n\`\`\`\n`;
const current = existsSync(licenseFile) ? readFileSync(licenseFile, 'utf8') : '# Lizenzen von Drittanbietern\n\n';
const section = /## Heroicons\n[\s\S]*?(?=\n## |$)/;
writeFileSync(licenseFile, section.test(current) ? current.replace(section, `${heroicons.trimEnd()}\n`) : `${current.trimEnd()}\n\n${heroicons}`);

console.log(`${new Set(icons).size} Icons erzeugt.`);
