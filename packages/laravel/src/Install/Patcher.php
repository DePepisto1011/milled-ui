<?php

namespace Milled\Install;

/**
 * Milled - Einträge für die Einrichtung einer Laravel-App (reine Textfunktionen, ohne Dateizugriff, gut testbar)
 *
 * Was: Jede patch…-Funktion bekommt den Inhalt einer Datei und liefert den neuen Inhalt oder null, wenn nichts zu tun ist
 *      (Milled ist dort schon eingetragen oder die Stelle wurde nicht gefunden; dann zeigt der Befehl den Text zum Selbst-Einfügen).
 * Warum: So lässt sich jede Änderung prüfen, ohne Dateien anzufassen. Zeilenenden (\r\n oder \n) bleiben erhalten.
 *        Der ServiceProvider meldet Komponenten und Texte selbst an; dafür ist kein Eintrag im AppServiceProvider nötig.
 */
final class Patcher
{
    public const CSS_IMPORT = '@milled/ui/css';

    public const JS_IMPORT = '@milled/ui/js';

    /** Fundstelle der Blade-Komponenten für Tailwind (@source), egal ob unter vendor oder per Pfad eingebunden. */
    public const VIEWS_PATH = 'laravel/resources/views';

    public static function eolOf(string $text): string
    {
        return str_contains($text, "\r\n") ? "\r\n" : "\n";
    }

    /** Einrückung der Zeile, in der $index steht. */
    protected static function indentAt(string $text, int $index): string
    {
        $newline = strrpos(substr($text, 0, $index), "\n");
        $start = $newline === false ? 0 : $newline + 1;
        preg_match('/^[ \t]*/', substr($text, $start), $match);

        return $match[0];
    }

    /**
     * Text nach der Zeile einfügen, in der $index steht (gleiche Einrückung).
     *
     * @param  list<string>  $lines
     */
    protected static function insertAfterLine(string $text, int $index, array $lines): string
    {
        $eol = self::eolOf($text);
        $end = strpos($text, "\n", $index);
        $indent = self::indentAt($text, $index);
        $block = implode($eol, array_map(fn (string $line) => $line === '' ? '' : $indent.$line, $lines));

        if ($end === false) {
            return $text.$eol.$block.$eol;
        }

        return substr($text, 0, $end + 1).$block.$eol.substr($text, $end + 1);
    }

    /**
     * Text vor der Zeile einfügen, in der $index steht (Einrückung der Zeile plus $extraIndent).
     *
     * @param  list<string>  $lines
     */
    protected static function insertBeforeLine(string $text, int $index, array $lines, string $extraIndent = ''): string
    {
        $eol = self::eolOf($text);
        $newline = strrpos(substr($text, 0, $index), "\n");
        $start = $newline === false ? 0 : $newline + 1;
        $indent = self::indentAt($text, $index).$extraIndent;
        $block = implode($eol, array_map(fn (string $line) => $line === '' ? '' : $indent.$line, $lines));

        return substr($text, 0, $start).$block.$eol.substr($text, $start);
    }

    /** Kommt eine Milled-Komponente vor, in langer (<x-milled::name) oder kurzer Schreibweise (<milled:name)? */
    public static function usesComponent(string $html, string $name): bool
    {
        return (bool) preg_match('/<(x-milled::|milled:)'.preg_quote($name, '/').'[\s\/>]/', $html);
    }

    /**
     * Views, die den Seitenkopf enthalten: mit @vite UND (<head> in der Datei oder "head" im Dateinamen).
     * So zählen z. B. Komponenten, die nur ein eigenes Skript per @vite laden, nicht als Kopf.
     *
     * @param  list<array{file: string, content: string}>  $views
     * @return list<array{file: string, content: string}>
     */
    public static function headViews(array $views): array
    {
        return array_values(array_filter($views, fn (array $view) => preg_match('/@vite\(/', $view['content'])
            && (preg_match('/<head[\s>]/', $view['content']) || preg_match('/head[^\/]*\.blade\.php$/', $view['file']))));
    }

    /**
     * Views, in die der Toast-Container gehört: Layouts mit </body>; gibt es keine (z. B. frische App), dann Seiten mit
     * @vite und </body> (wie welcome.blade.php).
     *
     * @param  list<array{file: string, content: string}>  $views
     * @return list<array{file: string, content: string}>
     */
    public static function toastTargets(array $views): array
    {
        $layouts = array_values(array_filter($views, fn (array $view) => preg_match('/(^|\/)layouts\//', $view['file']) && str_contains($view['content'], '</body>')));

        return $layouts !== [] ? $layouts : array_values(array_filter($views, fn (array $view) => preg_match('/@vite\(/', $view['content']) && str_contains($view['content'], '</body>')));
    }

    /**
     * CSS: Milled importieren und Tailwind die Blade-Komponenten zeigen (@source).
     *
     * @param  string  $css  Inhalt von resources/css/app.css
     * @param  string  $viewsPath  Pfad zu den Blade-Komponenten relativ zur CSS-Datei, z. B. ../../vendor/milled/laravel/resources/views
     */
    public static function patchCss(string $css, string $viewsPath): ?string
    {
        $hasImport = str_contains($css, self::CSS_IMPORT);
        $hasSource = (bool) preg_match('/@source\s+[\'"][^\'"]*'.preg_quote(self::VIEWS_PATH, '/').'[\'"]/', $css);

        if ($hasImport && $hasSource) {
            return null;
        }

        $lines = [];
        if (! $hasImport) {
            $lines[] = "@import '".self::CSS_IMPORT."';";
        }
        if (! $hasSource) {
            array_push($lines, '', '/* Tailwind durchsucht vendor nicht von selbst: die Blade-Komponenten von Milled angeben */', "@source '{$viewsPath}';");
        }

        if ($hasImport) {
            $anchor = strpos($css, self::CSS_IMPORT);
        } else {
            $anchor = preg_match('/@import\s+[\'"]tailwindcss[\'"][^;\n]*;?/', $css, $match, PREG_OFFSET_CAPTURE) ? $match[0][1] : false;
        }

        if ($anchor === false) {
            // Kein Tailwind-Import gefunden: oben einfügen
            $eol = self::eolOf($css);

            return implode($eol, $lines).$eol.$eol.$css;
        }

        return self::insertAfterLine($css, $anchor, $lines);
    }

    /**
     * JS: Milled als Alpine-Plugin registrieren.
     *
     * @param  string  $js  Inhalt von resources/js/app.js
     * @param  bool  $livewire  true = Livewire startet Alpine selbst (Plugin über alpine:init)
     */
    public static function patchJs(string $js, bool $livewire): ?string
    {
        if (str_contains($js, self::JS_IMPORT)) {
            return null;
        }

        $eol = self::eolOf($js);
        $end = $js !== '' && ! str_ends_with($js, "\n") ? $eol : '';
        $gap = trim($js) !== '' ? $eol : '';
        $import = "import milled from '".self::JS_IMPORT."';";

        if ($livewire) {
            return $js.$end.$gap."// Milled: Alpine-Plugin (Livewire startet Alpine selbst, das Plugin hängt sich vorher ein){$eol}{$import}{$eol}{$eol}"
                ."document.addEventListener('alpine:init', () => {{$eol}    window.Alpine.plugin(milled);{$eol}});{$eol}";
        }

        if (preg_match('/import\s+Alpine\s+from\s+[\'"]alpinejs[\'"];?/', $js, $match, PREG_OFFSET_CAPTURE)) {
            $next = self::insertAfterLine($js, $match[0][1], [$import]);

            if (preg_match('/Alpine\.start\(\)/', $next, $start, PREG_OFFSET_CAPTURE)) {
                return self::insertBeforeLine($next, $start[0][1], ['Alpine.plugin(milled);']);
            }

            return $next.$eol.'Alpine.plugin(milled);'.$eol;
        }

        return $js.$end.$gap."// Milled: Alpine mit dem Milled-Plugin starten{$eol}import Alpine from 'alpinejs';{$eol}{$import}{$eol}{$eol}"
            ."Alpine.plugin(milled);{$eol}window.Alpine = Alpine;{$eol}Alpine.start();{$eol}";
    }

    /** Gültiger Preset-Code (auch mit eigener Farbe sowie Anhängen für Schatten und Icon-Set) oder "default"? */
    public static function isPresetCode(string $code): bool
    {
        return $code === 'default' || (bool) preg_match('/^m1[0-9a-z]{6}([0-9a-f]{6})?(s[0-9a-z])?(i[0-9a-z])?$/i', $code);
    }

    /** Sagt die App Milled, welches Preset gilt (für das Icon-Set des Presets)? */
    public static function providerUsesIconPreset(string $php): bool
    {
        return (bool) preg_match('/Icons::presetUsing\(/', $php);
    }

    /**
     * Preset-Code, der schon fest im <head> steht (<milled:preset code="…">), sonst null.
     *
     * @param  list<array{file: string, content: string}>  $views
     */
    public static function presetCodeFromViews(array $views): ?string
    {
        foreach ($views as $view) {
            if (preg_match('/<(?:milled:|x-milled::)preset\s[^>]*\bcode="([^"]+)"/', $view['content'], $match) && self::isPresetCode($match[1])) {
                return $match[1];
            }
        }

        return null;
    }

    /**
     * PHP: Milled den Preset-Code der App nennen, damit <milled:icon> das Icon-Set des Presets nutzt (Tabler, Lucide …).
     * Kommt an den Anfang von boot() im AppServiceProvider.
     *
     * @param  string  $php  Inhalt von app/Providers/AppServiceProvider.php
     * @param  string  $code  derselbe Preset-Code wie im <head>
     */
    public static function patchIconPreset(string $php, string $code = 'default'): ?string
    {
        if (self::providerUsesIconPreset($php)) {
            return null;
        }

        if (! preg_match('/public function boot\(\)(\s*:\s*void)?\s*\{/', $php, $match, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $brace = strpos($php, '{', $match[0][1]);

        return self::insertAfterLine($php, $brace, [
            '    // Milled: Preset-Code der App (gleicher Code wie <milled:preset> im <head>), damit Icons das Icon-Set des Presets nutzen',
            "    \\Milled\\Icons::presetUsing(fn () => '{$code}');",
            '',
        ]);
    }

    /**
     * Blade: Preset im <head> nach der @vite-Zeile.
     *
     * @param  string  $html  Inhalt einer View mit @vite(…)
     * @param  string  $code  Preset-Code oder "default"
     */
    public static function patchHead(string $html, string $code = 'default'): ?string
    {
        if (self::usesComponent($html, 'preset')) {
            return null;
        }

        if (! preg_match('/@vite\(/', $html, $match, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $vite = $match[0][1];
        $lines = ['{{-- Milled: Preset (Farben, Radien, Dichte) und Schriften --}}', "<milled:preset code=\"{$code}\" />"];

        // Steht @vite in einem @if (z. B. nur mit Build, wie in welcome.blade.php), kommt das Preset hinter das @endif:
        // es braucht kein Vite und soll immer gelten
        $lineStart = strrpos(substr($html, 0, $vite), "\n");
        if ($lineStart !== false) {
            $previousStart = strrpos(substr($html, 0, $lineStart), "\n");
            $previousLine = trim(substr($html, $previousStart === false ? 0 : $previousStart + 1, $lineStart - ($previousStart === false ? 0 : $previousStart + 1)));

            if (str_starts_with($previousLine, '@if')) {
                $endif = strpos($html, '@endif', $vite);
                if ($endif !== false) {
                    return self::insertAfterLine($html, $endif, $lines);
                }
            }
        }

        return self::insertAfterLine($html, $vite, $lines);
    }

    /** Blade: Container für Meldungen (Toasts) vor </body>. */
    public static function patchToasts(string $html): ?string
    {
        if (self::usesComponent($html, 'toast-container')) {
            return null;
        }

        $body = strpos($html, '</body>');
        if ($body === false) {
            return null;
        }

        return self::insertBeforeLine($html, $body, ['{{-- Milled: Meldungen (Toasts) --}}', '<milled:toast-container />'], '    ');
    }

    /**
     * Status: Was ist eingerichtet, was fehlt?
     *
     * @param  array{installed: bool, css: ?string, js: ?string, provider: ?string, views: list<array{file: string, content: string}>, livewire: bool, alpine: bool}  $app
     * @return list<array{label: string, ok: bool, hint: string}>
     */
    public static function checkSetup(array $app): array
    {
        $has = fn (?string $text, string $needle): bool => is_string($text) && str_contains($text, $needle);
        $heads = self::headViews($app['views']);
        $layouts = self::toastTargets($app['views']);
        $withoutToasts = array_filter($layouts, fn (array $view) => ! self::usesComponent($view['content'], 'toast-container'));

        $checks = [
            ['label' => 'Paket @milled/ui in node_modules', 'ok' => $app['installed'], 'hint' => 'npm install @milled/ui'],
            ['label' => "CSS: @import '".self::CSS_IMPORT."'", 'ok' => $has($app['css'], self::CSS_IMPORT), 'hint' => 'resources/css/app.css'],
            ['label' => 'CSS: @source auf die Blade-Komponenten', 'ok' => is_string($app['css']) && (bool) preg_match('/@source\s+[\'"][^\'"]*'.preg_quote(self::VIEWS_PATH, '/').'[\'"]/', $app['css']), 'hint' => 'sonst fehlen Tailwind-Klassen der Komponenten'],
        ];

        if (! $app['livewire']) {
            $checks[] = ['label' => 'Alpine.js installiert', 'ok' => $app['alpine'], 'hint' => 'npm install alpinejs (ohne Livewire nötig)'];
        }

        return [...$checks,
            ['label' => 'JavaScript: Alpine-Plugin '.self::JS_IMPORT, 'ok' => $has($app['js'], self::JS_IMPORT), 'hint' => 'resources/js/app.js'],
            ['label' => 'Icons: Icon-Set aus dem Preset', 'ok' => is_string($app['provider']) && self::providerUsesIconPreset($app['provider']), 'hint' => "in boot(): \\Milled\\Icons::presetUsing(fn () => '<Preset-Code>')"],
            ['label' => 'Preset im <head>', 'ok' => $heads !== [] && array_filter($heads, fn (array $view) => self::usesComponent($view['content'], 'preset')) !== [], 'hint' => $heads !== [] ? implode(', ', array_column($heads, 'file')) : 'keine View mit @vite gefunden'],
            ['label' => 'Toasts in den Layouts', 'ok' => $layouts !== [] && $withoutToasts === [], 'hint' => $withoutToasts !== [] ? implode(', ', array_column($withoutToasts, 'file')) : 'keine Seite mit </body> gefunden'],
        ];
    }
}
