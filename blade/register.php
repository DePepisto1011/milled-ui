<?php

/*
 * Milled – Registrierung in einer Laravel-App
 *
 * Einbinden (in AppServiceProvider::boot, mit require und nicht require_once, damit es in Tests mit
 * mehreren App-Instanzen jedes Mal greift):
 *     require base_path('node_modules/@local/milled/blade/register.php');
 *
 * Was es tut:
 *   1. Blade-Komponenten aus allen Ordnern von paths.php unter dem Präfix "milled" anmelden.
 *   2. Kurze Schreibweise <milled:button> erlauben: Vor dem Kompilieren wird sie in <x-milled::button> umgeschrieben
 *      (auch schließende Tags). Beide Schreibweisen funktionieren; Slots bleiben <x-slot:name>.
 *      Unberührt bleiben @php … @endphp, @php(…), @verbatim … @endverbatim und <?php … ?>: Dort steht Text (z. B. Code-Beispiele),
 *      keine Komponenten. Außerhalb davon Code-Beispiele maskiert schreiben (&lt;milled:…).
 *   3. Texte (Deutsch und Englisch) unter __('milled::milled.…') anmelden; die Sprache folgt der App (app.locale).
 *      Eigene Anpassungen: lang/vendor/milled/{de,en}/milled.php in der App (nur die geänderten Schlüssel).
 *   4. Icons (Klasse Milled\Icons) laden. Damit die Preset-Option "Icons" greift, der App sagen, woher der Preset-Code kommt:
 *          \Milled\Icons::presetUsing(fn () => request()->cookie('milled_preset'));
 */

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Lang;

require_once __DIR__.'/Icons.php';
require_once __DIR__.'/Markdown.php';

Lang::addNamespace('milled', dirname(__DIR__).'/lang');

foreach (require __DIR__.'/paths.php' as $milledPath) {
    Blade::anonymousComponentPath($milledPath, 'milled');
}

// Muss vor dem Übersetzen der Komponenten-Tags laufen (Blade::precompiler käme zu spät).
// Teilt die Vorlage in geschützte Bereiche (PHP-Blöcke, @verbatim) und den Rest; nur der Rest wird umgeschrieben.
Blade::prepareStringsForCompilationUsing(function (string $template): string {
    $parts = preg_split('/(@verbatim.*?@endverbatim|@php(?!\s*\().*?@endphp|@php\s*\((?:[^()]++|\((?:[^()]++|\([^()]*\))*\))*\)|<\?php.*?\?>)/s', $template, -1, PREG_SPLIT_DELIM_CAPTURE);

    foreach ($parts as $index => $part) {
        // Ungerade Indizes sind die geschützten Bereiche (dank PREG_SPLIT_DELIM_CAPTURE)
        if ($index % 2 === 0) {
            $parts[$index] = preg_replace('/<(\/?)milled:([a-zA-Z0-9][\w.-]*)(?=[\s>\/])/', '<$1x-milled::$2', $part);
        }
    }

    return implode('', $parts);
});
