/**
 * Milled – Einträge für die Installation in einer Laravel-App (reine Textfunktionen, ohne Dateizugriff, testbar)
 *
 * Jede Funktion bekommt den Inhalt einer Datei und liefert den neuen Inhalt oder null, wenn nichts zu tun ist
 * (Milled ist dort schon eingetragen oder die Stelle wurde nicht gefunden – dann zeigt der Befehl den Text zum
 * Selbst-Einfügen an). Zeilenenden (\r\n oder \n) bleiben erhalten.
 */

const eolOf = (text) => (text.includes('\r\n') ? '\r\n' : '\n');

/** Einrückung der Zeile, in der index steht. */
function indentAt(text, index) {
    const start = text.lastIndexOf('\n', index - 1) + 1;
    return text.slice(start).match(/^[ \t]*/)[0];
}

/** Text nach der Zeile einfügen, in der match steht (gleiche Einrückung). */
function insertAfterLine(text, index, lines) {
    const eol = eolOf(text);
    const end = text.indexOf('\n', index);
    const indent = indentAt(text, index);
    const block = lines.map((line) => (line === '' ? '' : indent + line)).join(eol);
    if (end === -1) {
        return `${text}${eol}${block}${eol}`;
    }
    return `${text.slice(0, end + 1)}${block}${eol}${text.slice(end + 1)}`;
}

/** Text vor der Zeile einfügen, in der index steht (Einrückung der Zeile + extra). */
function insertBeforeLine(text, index, lines, extraIndent = '') {
    const eol = eolOf(text);
    const start = text.lastIndexOf('\n', index - 1) + 1;
    const indent = indentAt(text, index) + extraIndent;
    const block = lines.map((line) => (line === '' ? '' : indent + line)).join(eol);
    return `${text.slice(0, start)}${block}${eol}${text.slice(start)}`;
}

/** Ist Milled im AppServiceProvider schon registriert (paths.php oder eigener Aufruf mit Präfix "milled")? */
export function providerRegistered(php) {
    return php.includes('milled/blade/paths.php') || /anonymousComponentPath\([^)]*['"]milled['"]\)/.test(php);
}

/**
 * Views, die den Seitenkopf enthalten: mit @vite UND (<head> in der Datei oder "head" im Dateinamen).
 * So zählen z. B. Komponenten, die nur ein eigenes Skript per @vite laden, nicht als Kopf.
 *
 * @param {{file: string, content: string}[]} views
 */
export function headViews(views) {
    return views.filter((v) => /@vite\(/.test(v.content) && (/<head[\s>]/.test(v.content) || /head[^/]*\.blade\.php$/.test(v.file)));
}

/**
 * CSS: Milled importieren und Tailwind die Blade-Komponenten zeigen (@source).
 *
 * @param {string} css         Inhalt von resources/css/app.css
 * @param {string} bladePath   Pfad zu den Blade-Komponenten relativ zur CSS-Datei, z. B. ../../node_modules/@local/milled/blade
 */
export function patchCss(css, bladePath) {
    const hasImport = css.includes('@local/milled/css');
    const hasSource = css.includes(bladePath) || /@source\s+['"][^'"]*@local\/milled\/blade['"]/.test(css);
    if (hasImport && hasSource) {
        return null;
    }
    const lines = [];
    if (!hasImport) {
        lines.push("@import '@local/milled/css';");
    }
    if (!hasSource) {
        lines.push('', '/* Tailwind durchsucht node_modules nicht von selbst: die Blade-Komponenten von Milled angeben */', `@source '${bladePath}';`);
    }
    const anchor = hasImport ? css.indexOf('@local/milled/css') : css.search(/@import\s+['"]tailwindcss['"][^;\n]*;?/);
    if (anchor === -1) {
        // Kein Tailwind-Import gefunden: oben einfügen
        const eol = eolOf(css);
        return `${lines.join(eol)}${eol}${eol}${css}`;
    }
    return insertAfterLine(css, anchor, lines);
}

/**
 * JS: Milled als Alpine-Plugin registrieren.
 *
 * @param {string} js          Inhalt von resources/js/app.js
 * @param {boolean} livewire   true = Livewire startet Alpine selbst (Plugin über alpine:init)
 */
export function patchJs(js, livewire) {
    if (js.includes('@local/milled/js')) {
        return null;
    }
    const eol = eolOf(js);
    const end = js.length && !js.endsWith('\n') ? eol : '';
    if (livewire) {
        return `${js}${end}${js.trim() ? eol : ''}// Milled: Alpine-Plugin (Livewire startet Alpine selbst, das Plugin hängt sich vorher ein)${eol}import milled from '@local/milled/js';${eol}${eol}document.addEventListener('alpine:init', () => {${eol}    window.Alpine.plugin(milled);${eol}});${eol}`;
    }
    const alpineImport = js.search(/import\s+Alpine\s+from\s+['"]alpinejs['"];?/);
    if (alpineImport !== -1) {
        let next = insertAfterLine(js, alpineImport, ["import milled from '@local/milled/js';"]);
        const start = next.search(/Alpine\.start\(\)/);
        next = start !== -1 ? insertBeforeLine(next, start, ['Alpine.plugin(milled);']) : `${next}${eol}Alpine.plugin(milled);${eol}`;
        return next;
    }
    return `${js}${end}${js.trim() ? eol : ''}// Milled: Alpine mit dem Milled-Plugin starten${eol}import Alpine from 'alpinejs';${eol}import milled from '@local/milled/js';${eol}${eol}Alpine.plugin(milled);${eol}window.Alpine = Alpine;${eol}Alpine.start();${eol}`;
}

/**
 * PHP: Blade-Komponenten im AppServiceProvider registrieren (in boot()).
 *
 * @param {string} php        Inhalt von app/Providers/AppServiceProvider.php
 * @param {string} pathsFile  Pfad zu paths.php relativ zum Projekt, z. B. node_modules/@local/milled/blade/paths.php
 */
export function patchProvider(php, pathsFile) {
    if (providerRegistered(php)) {
        return null;
    }
    const boot = php.search(/public function boot\(\)(\s*:\s*void)?\s*\{/);
    if (boot === -1) {
        return null;
    }
    const brace = php.indexOf('{', boot);
    let next = insertAfterLine(php, brace, [
        '    // Milled: Blade-Komponenten als <x-milled::…> (alle Ordner aus paths.php)',
        `    foreach (require base_path('${pathsFile}') as $path) {`,
        "        Blade::anonymousComponentPath($path, 'milled');",
        '    }',
        '',
    ]);
    if (!/^use Illuminate\\Support\\Facades\\Blade;/m.test(next)) {
        const lastUse = [...next.matchAll(/^use [^;]+;/gm)].pop();
        const namespace = next.search(/^namespace [^;]+;/m);
        const anchor = lastUse ? lastUse.index : namespace;
        if (anchor !== -1) {
            next = insertAfterLine(next, anchor, lastUse ? ['use Illuminate\\Support\\Facades\\Blade;'] : ['', 'use Illuminate\\Support\\Facades\\Blade;']);
        }
    }
    return next;
}

/**
 * Blade: Preset im <head> nach der @vite-Zeile.
 *
 * @param {string} html  Inhalt einer View mit @vite(...)
 * @param {string} code  Preset-Code oder "default"
 */
export function patchHead(html, code = 'default') {
    if (html.includes('x-milled::preset')) {
        return null;
    }
    const vite = html.search(/@vite\(/);
    if (vite === -1) {
        return null;
    }
    const lines = ['{{-- Milled: Preset (Farben, Radien, Dichte) und Schriften --}}', `<x-milled::preset code="${code}" />`];
    // Steht @vite in einem @if (z. B. nur mit Build, wie in welcome.blade.php), kommt das Preset hinter das @endif:
    // es braucht kein Vite und soll immer gelten
    const lineStart = html.lastIndexOf('\n', vite - 1);
    const previousLine = html.slice(html.lastIndexOf('\n', lineStart - 1) + 1, lineStart).trim();
    if (previousLine.startsWith('@if')) {
        const endif = html.indexOf('@endif', vite);
        if (endif !== -1) {
            return insertAfterLine(html, endif, lines);
        }
    }
    return insertAfterLine(html, vite, lines);
}

/**
 * Views, in die der Toast-Container gehört: Layouts mit </body>; gibt es keine (z. B. frische App), dann Seiten mit
 * @vite und </body> (wie welcome.blade.php).
 *
 * @param {{file: string, content: string}[]} views
 */
export function toastTargets(views) {
    const layouts = views.filter((v) => /(^|\/)layouts\//.test(v.file) && /<\/body>/.test(v.content));
    return layouts.length ? layouts : views.filter((v) => /@vite\(/.test(v.content) && /<\/body>/.test(v.content));
}

/**
 * Status: Was ist eingerichtet, was fehlt? (für "npx milled status" und den Anfang von "install")
 *
 * @param {object} app
 * @param {boolean} app.installed     liegt Milled in node_modules?
 * @param {string|null} app.css       Inhalt von resources/css/app.css (null = Datei fehlt)
 * @param {string|null} app.js        Inhalt von resources/js/app.js
 * @param {string|null} app.provider  Inhalt von app/Providers/AppServiceProvider.php
 * @param {{file: string, content: string}[]} app.views  alle Blade-Views
 * @param {boolean} app.livewire      ist Livewire installiert?
 * @param {boolean} app.alpine        ist alpinejs im package.json?
 * @returns {{label: string, ok: boolean, hint: string}[]}
 */
export function checkSetup(app) {
    const has = (text, pattern) => typeof text === 'string' && (pattern instanceof RegExp ? pattern.test(text) : text.includes(pattern));
    const heads = headViews(app.views);
    const layouts = toastTargets(app.views);
    return [
        { label: 'Paket in node_modules/@local/milled', ok: app.installed, hint: 'npm install <Pfad oder Git-URL von Milled>' },
        { label: 'CSS: @import \'@local/milled/css\'', ok: has(app.css, '@local/milled/css'), hint: 'resources/css/app.css' },
        { label: 'CSS: @source auf die Blade-Komponenten', ok: has(app.css, /@source\s+['"][^'"]*milled\/blade['"]/), hint: 'sonst fehlen Tailwind-Klassen der Komponenten' },
        ...(app.livewire ? [] : [{ label: 'Alpine.js installiert', ok: app.alpine, hint: 'npm install alpinejs (ohne Livewire nötig)' }]),
        { label: 'JavaScript: Alpine-Plugin @local/milled/js', ok: has(app.js, '@local/milled/js'), hint: 'resources/js/app.js' },
        { label: 'Blade: <x-milled::…> registriert', ok: typeof app.provider === 'string' && providerRegistered(app.provider), hint: 'AppServiceProvider::boot()' },
        { label: 'Preset im <head>', ok: heads.length > 0 && heads.some((v) => v.content.includes('x-milled::preset')), hint: heads.length ? heads.map((v) => v.file).join(', ') : 'keine View mit @vite gefunden' },
        { label: 'Toasts in den Layouts', ok: layouts.length > 0 && layouts.every((v) => v.content.includes('x-milled::toast-container')), hint: layouts.filter((v) => !v.content.includes('x-milled::toast-container')).map((v) => v.file).join(', ') || 'keine Seite mit </body> gefunden' },
    ];
}

/** Blade: Container für Meldungen (Toasts) vor </body>. */
export function patchToasts(html) {
    if (html.includes('x-milled::toast-container')) {
        return null;
    }
    const body = html.search(/<\/body>/);
    if (body === -1) {
        return null;
    }
    return insertBeforeLine(html, body, ['{{-- Milled: Meldungen (Toasts) --}}', '<x-milled::toast-container />'], '    ');
}
