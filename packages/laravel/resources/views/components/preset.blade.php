{{--
    Milled – Preset anwenden

    Setzt Grundton, Primärfarbe, Akzentfarbe, Radius, Dichte, Schatten, Look (flach, Glassmorphism) und Schriften eines Presets für die ganze Seite oder einen Bereich.
    Den Code erzeugt die Preset-Seite (z. B. "m1003100"; mit eigener Primärfarbe z. B. "m10z3100b45309"; mit eigener Akzentfarbe
    hängt "xz" und die Farbe an, z. B. "m1583106xzf5c400"). Am besten im <head> einbinden:
        <milled:preset code="m1203100" />
    Die Schriften kommen von Bunny Fonts (DSGVO-freundlich). Ungültige Codes fallen auf das Standard-Preset zurück.
    Die Werte stehen in @milled/ui (src/presets.json) (dieselbe Datei nutzt auch der Baukasten im Browser).

    Props:
      code   Preset-Code, z. B. m1583106; "default" = Standard-Preset (lädt auch dessen Schriften); leer = nichts ausgeben
      scope  CSS-Selektor des Bereichs (Standard: :root = ganze Seite), z. B. [data-preset-vorschau]
      fonts  true = Schriften von Bunny Fonts laden (Standard: true)
--}}
@props(['code' => null, 'scope' => ':root', 'fonts' => true])

@if (filled($code))
    @php
        // presets.json liegt im Paket unter src/; vom ersten registrierten Milled-Ordner (z. B. blade/elements) aufwärts suchen
        $presetFile = \Milled\Ui::path('src/presets.json');
        $ordner = collect(app('blade.compiler')->getAnonymousComponentPaths())->firstWhere('prefix', 'milled')['path'] ?? null;
        while ($ordner && dirname($ordner) !== $ordner) {
            if (is_file($ordner.'/src/presets.json')) {
                $presetFile = $ordner.'/src/presets.json';
                break;
            }
            $ordner = dirname($ordner);
        }
        // Einmal je Datei gelesen und dekodiert (Befund C2-84)
        $data = \Milled\Ui::presets($presetFile);

        $keys = ['base', 'primary', 'radius', 'density', 'font', 'heading'];
        $preset = $data['defaults'];
        $customPrimary = null;
        $customAccent = null;
        $text = strtolower(trim((string) $code));
        // Anhänge wie s2 (Schatten) nur bei Abweichung vom Standard; gleiche Regeln wie decodePreset() in src/lib/preset.js
        $suffixes = ['shadow' => 's', 'icons' => 'i', 'look' => 'l', 'accent' => 'x'];
        foreach (array_keys($suffixes) as $key) {
            $preset[$key] ??= $data['defaults'][$key] ?? $data[$key][0]['id'];
        }
        $digits = substr($text, 2);
        if (str_starts_with($text, 'm'.$data['version'])) {
            // Eigene Akzentfarbe ("xz" + 6 Hex-Zeichen) steht ganz am Ende und ist länger als die übrigen Anhänge
            if (strlen($digits) > count($keys) && preg_match('/xz([0-9a-f]{6})$/', $digits, $match)) {
                $customAccent = '#'.$match[1];
                $digits = substr($digits, 0, -8);
            }
            foreach (array_reverse($suffixes, true) as $key => $letter) {
                if (strlen($digits) > count($keys) && preg_match('/'.$letter.'([0-9a-z])$/', $digits, $match)) {
                    if (isset($data[$key][intval($match[1], 36)])) {
                        $preset[$key] = $data[$key][intval($match[1], 36)]['id'];
                    }
                    $digits = substr($digits, 0, -2);
                }
            }
            foreach ($keys as $i => $key) {
                $char = $digits[$i] ?? '';
                // Eigene Primärfarbe: "z" an der Primär-Stelle, die Farbe folgt als 6 Hex-Zeichen am Ende
                if ($key === 'primary' && $char === 'z') {
                    $hex = substr($digits, count($keys), 6);
                    if (preg_match('/^[0-9a-f]{6}$/', $hex)) {
                        $customPrimary = '#'.$hex;
                    }

                    continue;
                }
                $index = $char !== '' && ctype_alnum($char) ? intval($char, 36) : -1;
                if (isset($data[$key][$index])) {
                    $preset[$key] = $data[$key][$index]['id'];
                }
            }
        }
        $option = fn ($key) => collect($data[$key])->firstWhere('id', $preset[$key]) ?? $data[$key][0];

        $base = $option('base');
        // Eigene Primärfarbe: gleiche Rechnung wie customPrimaryValues() in src/lib/preset.js
        $rgb = fn (string $hex) => array_map('hexdec', str_split(ltrim($hex, '#'), 2));
        $luminance = function (string $hex) use ($rgb) {
            $c = array_map(fn ($v) => ($s = $v / 255) <= 0.03928 ? $s / 12.92 : (($s + 0.055) / 1.055) ** 2.4, $rgb($hex));

            return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
        };
        $contrast = function (string $a, string $b) use ($luminance) {
            [$hi, $lo] = [max($luminance($a), $luminance($b)), min($luminance($a), $luminance($b))];

            return round(($hi + 0.05) / ($lo + 0.05), 2);
        };
        $shift = function (string $hex, float $delta) use ($rgb) {
            [$r, $g, $b] = array_map(fn ($v) => $v / 255, $rgb($hex));
            $max = max($r, $g, $b);
            $min = min($r, $g, $b);
            $l = ($max + $min) / 2;
            $d = $max - $min;
            $h = 0;
            $s = 0;
            if ($d != 0) {
                $s = $d / (1 - abs(2 * $l - 1));
                $h = $max == $r ? fmod(($g - $b) / $d, 6) : ($max == $g ? ($b - $r) / $d + 2 : ($r - $g) / $d + 4);
                $h = round(fmod($h * 60 + 360, 360));
            }
            $l = min(1, max(0, $l + $delta));
            $c = (1 - abs(2 * $l - 1)) * $s;
            $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
            $m = $l - $c / 2;
            [$r, $g, $b] = [[$c, $x, 0], [$x, $c, 0], [0, $c, $x], [0, $x, $c], [$x, 0, $c], [$c, 0, $x]][((int) floor($h / 60)) % 6];

            return '#'.implode('', array_map(fn ($v) => str_pad(dechex((int) round(($v + $m) * 255)), 2, '0', STR_PAD_LEFT), [$r, $g, $b]));
        };
        $textOn = fn (string $hex) => $contrast('#ffffff', $hex) >= $contrast('#0b1220', $hex) ? '#ffffff' : '#0b1220';

        $customValues = function (string $hex) use ($contrast, $shift, $textOn, $base) {
            $dark = $hex;
            for ($i = 0; $i < 25 && $contrast($dark, $base['dark']['surface']) < 4.5; $i++) {
                $dark = $shift($dark, 0.04);
            }

            return [
                'light' => ['primary' => $hex, 'primary-hover' => $shift($hex, -0.08), 'primary-contrast' => $textOn($hex)],
                'dark' => ['primary' => $dark, 'primary-hover' => $shift($dark, 0.08), 'primary-contrast' => $textOn($dark)],
            ];
        };
        $primary = $customPrimary ? $customValues($customPrimary) : $option('primary');
        // Akzentfarbe: ohne eigene Wahl dieselben Werte wie die Primärfarbe
        $accent = $customAccent ? $customValues($customAccent) : ($preset['accent'] === 'primary' ? $primary : $option('accent'));
        $radius = $option('radius')['values'];
        $font = $option('font');
        $heading = $option('heading');
        $shadow = $option('shadow');
        $look = $option('look');

        // Primärfarbe als Schrift: gleiche Rechnung wie readablePrimary() in src/lib/preset.js (hell abdunkeln, dunkel aufhellen,
        // bis 4,5 : 1 auf Hintergrund, Karte und eingelassener Fläche erreicht sind)
        $readablePrimary = function (string $hex, array $surfaces, string $mode) use ($contrast, $shift) {
            $lowest = fn (string $color) => min(array_map(fn (string $surface) => $contrast($color, $surface), $surfaces));
            for ($i = 0; $i < 40 && $lowest($hex) < 4.5; $i++) {
                $hex = $shift($hex, $mode === 'light' ? -0.02 : 0.02);
            }

            return $hex;
        };

        $colors = function (string $mode) use ($base, $primary, $accent, $readablePrimary, $shadow, $look) {
            $vars = [];
            foreach (array_merge($base[$mode], $primary[$mode]) as $name => $value) {
                $vars['--color-milled-'.$name] = $value;
            }
            $vars['--color-milled-primary-text'] = $readablePrimary($primary[$mode]['primary'], [$base[$mode]['bg'], $base[$mode]['surface'], $base[$mode]['sunken']], $mode);
            // Akzentfarbe (sparsam eingesetzt): stets ausgegeben, damit auch Bereiche mit eigenem Preset die Werte ihrer Primärfarbe nicht erben
            $vars['--color-milled-accent'] = $accent[$mode]['primary'];
            $vars['--color-milled-accent-hover'] = $accent[$mode]['primary-hover'];
            $vars['--color-milled-accent-contrast'] = $accent[$mode]['primary-contrast'];
            $vars['--color-milled-accent-text'] = $readablePrimary($accent[$mode]['primary'], [$base[$mode]['bg'], $base[$mode]['surface'], $base[$mode]['sunken']], $mode);
            $vars['--color-milled-code-text'] = $primary[$mode]['primary-hover'];
            // Schatten der Flächen (Karten, Kacheln …), hell und dunkel getrennt
            $vars['--shadow-milled-surface'] = $shadow[$mode];
            // Kleine Bedienelemente (aktive Navigationspunkte, Tabs-Pillen): bei "aus" ohne, sonst zart
            $vars['--shadow-milled-control'] = $shadow['control'][$mode] ?? $shadow[$mode];
            // Look (Neumorphism, Glas …): überschreibt Flächenfarben und Schatten, hell und dunkel getrennt
            foreach ($look[$mode] ?? [] as $name => $value) {
                $vars[$name] = $value;
            }

            return $vars;
        };
        $shared = [
            '--radius-milled-pill' => $radius['pill'],
            '--radius-milled-card' => $radius['card'],
            '--radius-milled-input' => $radius['input'],
            '--radius-milled-panel' => $radius['panel'] ?? $radius['input'],
            '--radius-milled-small' => $radius['small'],
            // Checkboxen: bei "rund" ein Kreis wie die Buttons; ältere Preset-Daten ohne check nutzen small
            '--radius-milled-check' => $radius['check'] ?? $radius['small'],
            '--radius-milled-control' => $radius['control'] ?? $radius['pill'],
            '--milled-density' => $option('density')['value'],
            // Dichte als Pixelschritt; die Höhen-Tokens werden im Bereich neu berechnet (gleich wie DENSITY_TOKENS in lib/preset.js)
            '--milled-density-step' => $option('density')['step'] ?? '0px',
            '--milled-control-xs' => 'max(1.5rem, calc(1.5rem + var(--milled-density-step)))',
            '--milled-control-sm' => 'calc(2rem + var(--milled-density-step))',
            '--milled-control-md' => 'calc(2.5rem + var(--milled-density-step))',
            '--milled-control-lg' => 'calc(3rem + var(--milled-density-step))',
            '--milled-control-xl' => 'calc(3.5rem + var(--milled-density-step))',
            '--milled-row-sm' => 'calc(2rem + var(--milled-density-step))',
            '--milled-row-md' => 'calc(2.5rem + var(--milled-density-step))',
            '--milled-row-lg' => 'calc(3rem + var(--milled-density-step))',
            '--font-milled-sans' => $font['family'],
            '--font-milled-heading' => $heading['family'] ?? 'var(--font-milled-sans)',
        ];
        $block = fn (string $selectors, array $vars) => $selectors." {\n".collect($vars)->map(fn ($v, $k) => "    {$k}: {$v};")->implode("\n")."\n}";

        // Gleicher Aufbau wie presetCss() in src/lib/preset.js
        // Der Bereich landet ungefiltert im <style>: nur Zeichen eines Selektors zulassen (kein <, {, }, ;), sonst :root (Audit C2-83)
        $s = is_string($scope) && preg_match('/^[\w\s\-.#:\[\]="\',>()*+~^$|]+$/u', $scope) ? $scope : ':root';
        $dark = '.dark, .milled-dark, [data-milled-theme="dark"]';
        $light = '.milled-light, [data-milled-theme="light"]';
        $css = implode("\n\n", [
            $block("{$s}, {$s} :is({$light})", array_merge($shared, $colors('light'))),
            $block("{$s}:is({$dark}), {$s} :is({$dark}), :is({$dark}) {$s}", $colors('dark')),
            $block("{$s}:is({$light}), :is({$light}) {$s}, {$s} :is({$light})", $colors('light')),
            // Strukturregeln des Looks; {S} ist der Bereich (wie in presetCss() in src/lib/preset.js)
            ...(($look['css'] ?? '') !== '' ? [str_replace('{S}', $s, $look['css'])] : []),
        ]);

        $families = array_values(array_unique(array_filter([$font['bunny'], $heading['bunny']])));
        $fontUrl = $families ? 'https://fonts.bunny.net/css?family='.implode('|', $families).'&display=swap' : null;
    @endphp
    @if ($fonts && $fontUrl)
        <link rel="preconnect" href="https://fonts.bunny.net" />
        <link rel="stylesheet" href="{{ $fontUrl }}" />
    @endif
    <style data-milled-preset="{{ $text }}">{!! $css !!}</style>
@endif
