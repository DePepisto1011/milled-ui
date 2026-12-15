#!/usr/bin/env node
/**
 * Milled – Befehl für die Einrichtung in einer Laravel-App
 *
 * Aufruf im Projektordner (nach npm install):
 *   npx milled status               zeigt, was eingerichtet ist und was fehlt (Fehlercode 1, wenn etwas fehlt)
 *   npx milled install              zeigt den Status und richtet das Fehlende ein; fragt vor jeder Änderung nach
 *   npx milled install --yes        ohne Rückfragen
 *   npx milled install --preset=m1583106   bestimmtes Preset (sonst wird gefragt; Enter = Standard)
 *   npx milled install --dry-run    nur anzeigen, nichts ändern
 *
 * Was eingetragen wird: CSS (Import + @source), JavaScript (Alpine-Plugin), Blade-Komponenten und der Preset-Code für das
 * Icon-Set im AppServiceProvider,
 * Preset im <head> (Datei mit @vite) und der Toast-Container in den Layouts. Was schon da ist, bleibt unverändert.
 */
import { execSync } from 'node:child_process';
import { existsSync, readFileSync, readdirSync, statSync, writeFileSync } from 'node:fs';
import { dirname, join, relative, sep } from 'node:path';
import { createInterface } from 'node:readline/promises';
import { fileURLToPath } from 'node:url';
import { checkSetup, headViews, isPresetCode, presetCodeFromViews, toastTargets, patchCss, patchHead, patchIconPreset, patchJs, patchProvider, patchToasts } from './lib/patch.mjs';

const args = process.argv.slice(2);
const command = args.find((a) => !a.startsWith('-')) ?? 'help';
const yes = args.includes('--yes') || args.includes('-y');
const dryRun = args.includes('--dry-run');
const presetArg = args.find((a) => a.startsWith('--preset='))?.split('=')[1];

const color = (code) => (text) => (process.stdout.isTTY ? `\x1b[${code}m${text}\x1b[0m` : text);
const green = color(32);
const yellow = color(33);
const dim = color(2);
const bold = color(1);
const slash = (path) => path.split(sep).join('/');

const root = process.cwd();
const packageRoot = join(dirname(fileURLToPath(import.meta.url)), '..');
const packageInfo = JSON.parse(readFileSync(join(packageRoot, 'package.json'), 'utf8'));

if (command !== 'install' && command !== 'status') {
    console.log(`${bold('Milled')} ${packageInfo.version}\n\n  npx milled status                                   zeigt, was eingerichtet ist und was fehlt\n  npx milled install [--yes] [--preset=CODE] [--dry-run]  richtet das Fehlende ein\n\nIm Ordner der Laravel-App aufrufen.`);
    process.exit(command === 'help' ? 0 : 1);
}

if (!existsSync(join(root, 'artisan'))) {
    console.error(yellow('Hier liegt keine Laravel-App (artisan fehlt). Bitte im Projektordner aufrufen.'));
    process.exit(1);
}

const rl = command === 'install' && process.stdin.isTTY && !yes ? createInterface({ input: process.stdin, output: process.stdout }) : null;
if (command === 'install' && !rl && !yes && !dryRun) {
    console.error(yellow('Keine Eingabe möglich (kein Terminal). Mit --yes ohne Rückfragen ausführen oder mit --dry-run nur anzeigen.'));
    process.exit(1);
}

/** Ja/Nein-Frage; Enter = ja. */
async function confirm(question) {
    if (yes || dryRun) {
        return !dryRun;
    }
    const answer = (await rl.question(`${question} ${dim('(J/n)')} `)).trim().toLowerCase();
    return answer === '' || answer === 'j' || answer === 'ja' || answer === 'y';
}

/** Zeilen, die neu dazukommen (für die Anzeige vor dem Eintragen). */
function addedLines(before, after) {
    const counts = new Map();
    for (const line of before.split(/\r?\n/)) {
        counts.set(line, (counts.get(line) ?? 0) + 1);
    }
    return after.split(/\r?\n/).filter((line) => {
        const left = counts.get(line) ?? 0;
        if (left > 0) {
            counts.set(line, left - 1);
            return false;
        }
        return true;
    });
}

const summary = [];

/** Eine Datei ändern: zeigen, fragen, schreiben. */
async function apply(file, patch, manual) {
    const path = join(root, file);
    if (!existsSync(path)) {
        console.log(`\n${yellow('•')} ${file} ${dim('gibt es nicht – bitte selbst eintragen:')}\n${manual}`);
        summary.push([file, 'fehlt']);
        return;
    }
    const before = readFileSync(path, 'utf8');
    const after = patch(before);
    if (after === null) {
        const done = manual === null || before.includes('milled');
        console.log(`\n${green('✓')} ${file} ${dim(done ? 'ist schon eingerichtet' : 'Stelle nicht gefunden – bitte selbst eintragen:')}`);
        if (!done) {
            console.log(manual);
        }
        summary.push([file, done ? 'schon da' : 'von Hand']);
        return;
    }
    console.log(`\n${bold(file)} ${dim('– wird ergänzt:')}`);
    for (const line of addedLines(before, after).filter((l) => l.trim() !== '')) {
        console.log(green(`  + ${line}`));
    }
    if (await confirm('Eintragen?')) {
        writeFileSync(path, after, 'utf8');
        summary.push([file, 'eingetragen']);
    } else {
        summary.push([file, dryRun ? 'nur angezeigt' : 'übersprungen']);
    }
}

/** Alle .blade.php-Dateien unter einem Ordner. */
function bladeFiles(dir) {
    const full = join(root, dir);
    if (!existsSync(full)) {
        return [];
    }
    return readdirSync(full).flatMap((name) => {
        const path = join(full, name);
        if (statSync(path).isDirectory()) {
            return bladeFiles(join(dir, name));
        }
        return name.endsWith('.blade.php') ? [slash(join(dir, name))] : [];
    });
}

// Ein BOM am Anfang (z. B. von Windows-Editoren) wird ignoriert, sonst scheitert JSON.parse
const readJson = (file) => (existsSync(join(root, file)) ? JSON.parse(readFileSync(join(root, file), 'utf8').replace(/^﻿/, '')) : {});
const composer = readJson('composer.json');
const npm = readJson('package.json');
const livewire = Boolean(composer.require?.['livewire/livewire']);
const hasAlpine = Boolean(npm.dependencies?.alpinejs || npm.devDependencies?.alpinejs);

// Wo liegt Milled? Bevorzugt node_modules/@local/milled (auch wenn das ein Verweis auf einen Ordner ist)
const installed = join(root, 'node_modules', '@local', 'milled');
const milledDir = existsSync(installed) ? installed : packageRoot;
const bladeFromCss = slash(relative(join(root, 'resources', 'css'), join(milledDir, 'blade')));
const registerFile = slash(relative(root, join(milledDir, 'blade', 'register.php')));

// ----- Status -----
const readOrNull = (file) => (existsSync(join(root, file)) ? readFileSync(join(root, file), 'utf8') : null);
const status = () => checkSetup({
    installed: existsSync(installed),
    css: readOrNull('resources/css/app.css'),
    js: readOrNull('resources/js/app.js'),
    provider: readOrNull('app/Providers/AppServiceProvider.php'),
    views: bladeFiles('resources/views').map((file) => ({ file, content: readFileSync(join(root, file), 'utf8') })),
    livewire,
    alpine: hasAlpine || existsSync(join(root, 'node_modules', 'alpinejs')),
});
const printStatus = (checks) => {
    for (const check of checks) {
        console.log(`  ${check.ok ? green('✓') : yellow('✗')} ${check.label}${check.ok ? '' : dim(`  → ${check.hint}`)}`);
    }
};

console.log(`${bold('Milled')} ${packageInfo.version} · ${dim(root)}`);
console.log(dim(`Livewire: ${livewire ? 'ja' : 'nein'} · Registrierung: ${registerFile}`));
console.log(`\n${bold('Status')}`);
const before = status();
printStatus(before);
const missing = before.filter((check) => !check.ok).length;

if (command === 'status') {
    console.log(missing ? `\n${yellow(`Es fehlen ${missing} Punkt(e).`)} Mit ${bold('npx milled install')} einrichten.` : `\n${green('Alles eingerichtet.')}`);
    process.exit(missing ? 1 : 0);
}
if (!missing) {
    console.log(`\n${green('Alles eingerichtet, es gibt nichts zu tun.')}`);
    process.exit(0);
}
console.log(`\n${bold('Einrichten')} ${dim('(was schon da ist, bleibt unverändert)')}`);

// Preset wählen
let preset = presetArg ?? 'default';
if (!presetArg && rl) {
    const answer = (await rl.question(`\nPreset-Code von der Preset-Seite ${dim('(Enter = Standard „Milled“)')}: `)).trim();
    preset = answer || 'default';
}
if (!isPresetCode(preset)) {
    console.log(yellow(`„${preset}“ ist kein gültiger Preset-Code, es gilt der Standard.`));
    preset = 'default';
}

const isMissing = (label) => before.some((check) => check.label.startsWith(label) && !check.ok);

// 1. CSS
if (isMissing('CSS')) await apply('resources/css/app.css', (css) => patchCss(css, bladeFromCss), `  @import '@local/milled/css';\n  @source '${bladeFromCss}';`);

// 2. JavaScript (ohne Livewire braucht es Alpine)
if (isMissing('Alpine') && !dryRun && (await confirm(`\nAlpine.js fehlt (Milled braucht es, Livewire ist nicht installiert). ${bold('npm install alpinejs')} ausführen?`))) {
    execSync('npm install alpinejs', { cwd: root, stdio: 'inherit' });
}
if (isMissing('JavaScript')) await apply('resources/js/app.js', (js) => patchJs(js, livewire), "  import milled from '@local/milled/js';  (siehe Docs: Installation)");

// 3. Blade-Komponenten
if (isMissing('Blade')) await apply('app/Providers/AppServiceProvider.php', (php) => patchProvider(php, registerFile), `  // in boot():\n  require base_path('${registerFile}');`);

const allViews = bladeFiles('resources/views').map((file) => ({ file, content: readFileSync(join(root, file), 'utf8') }));

// 3b. Icon-Set aus dem Preset: derselbe Code wie im <head> (steht dort schon einer, gilt der)
if (isMissing('Icons')) {
    const iconCode = presetCodeFromViews(allViews) ?? preset;
    await apply('app/Providers/AppServiceProvider.php', (php) => patchIconPreset(php, iconCode), `  // in boot(), nach der Zeile mit register.php:\n  \\Milled\\Icons::presetUsing(fn () => '${iconCode}');`);
}

// 4. Preset im <head> (Dateien mit @vite)
const heads = isMissing('Preset') ? headViews(allViews).map((v) => v.file) : [];
if (isMissing('Preset') && heads.length === 0) {
    console.log(`\n${yellow('•')} Keine View mit @vite gefunden – Preset bitte selbst in den <head>: <milled:preset code="${preset}" />`);
}
for (const file of heads) {
    await apply(file, (html) => patchHead(html, preset), null);
}

// 5. Toasts in den Layouts (gibt es keine, in die Seiten mit @vite)
for (const { file } of isMissing('Toasts') ? toastTargets(allViews) : []) {
    await apply(file, patchToasts, null);
}

rl?.close();

console.log(`\n${bold('Zusammenfassung')}`);
for (const [file, state] of summary) {
    const mark = state === 'eingetragen' || state === 'schon da' ? green('✓') : yellow('•');
    console.log(`  ${mark} ${file} ${dim(state)}`);
}
if (!dryRun) {
    console.log(`\n${bold('Status danach')}`);
    printStatus(status());
}
console.log(`\nFertig. Jetzt ${bold('npm run dev')} (oder ${bold('npm run build')}) starten; danach steht z. B. ${bold('<milled:button>')} bereit.`);
