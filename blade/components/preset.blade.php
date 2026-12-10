{{--
    Milled – Preset anwenden

    Setzt Grundton, Akzent, Radius, Dichte und Schriften eines Presets für die ganze Seite oder einen Bereich.
    Den Code erzeugt die Preset-Seite (z. B. "m1003100"). Am besten im <head> einbinden:
        <x-milled::preset code="m1203100" />
    Die Schriften kommen von Bunny Fonts (DSGVO-freundlich). Ungültige Codes fallen auf das Standard-Preset zurück.
    Die Werte stehen in milled/src/presets.json (dieselbe Datei nutzt auch der Baukasten im Browser).

    Props:
      code   Preset-Code, z. B. m1003100 (leer = nichts ausgeben)
      scope  CSS-Selektor des Bereichs (Standard: :root = ganze Seite), z. B. [data-preset-vorschau]
      fonts  true = Schriften von Bunny Fonts laden (Standard: true)
--}}
@props(['code' => null, 'scope' => ':root', 'fonts' => true])

@if (filled($code))
    @php
        // presets.json liegt neben den Blade-Komponenten des Pakets: blade/components/../../src/presets.json
        $componentPath = collect(app('blade.compiler')->getAnonymousComponentPaths())->firstWhere('prefix', 'milled')['path'] ?? base_path('milled/blade/components');
        $data = json_decode(file_get_contents(dirname($componentPath, 2).'/src/presets.json'), true);

        $keys = ['base', 'accent', 'radius', 'density', 'font', 'heading'];
        $preset = $data['defaults'];
        $text = strtolower(trim((string) $code));
        if (str_starts_with($text, 'm'.$data['version'])) {
            foreach ($keys as $i => $key) {
                $char = $text[2 + $i] ?? '';
                $index = $char !== '' && ctype_alnum($char) ? intval($char, 36) : -1;
                if (isset($data[$key][$index])) {
                    $preset[$key] = $data[$key][$index]['id'];
                }
            }
        }
        $option = fn ($key) => collect($data[$key])->firstWhere('id', $preset[$key]) ?? $data[$key][0];

        $base = $option('base');
        $accent = $option('accent');
        $radius = $option('radius')['values'];
        $font = $option('font');
        $heading = $option('heading');

        $colors = function (string $mode) use ($base, $accent) {
            $vars = [];
            foreach (array_merge($base[$mode], $accent[$mode]) as $name => $value) {
                $vars['--color-milled-'.$name] = $value;
            }
            $vars['--color-milled-code-text'] = $accent[$mode]['accent-hover'];

            return $vars;
        };
        $shared = [
            '--radius-milled-pill' => $radius['pill'],
            '--radius-milled-card' => $radius['card'],
            '--radius-milled-input' => $radius['input'],
            '--milled-density' => $option('density')['value'],
            '--font-milled-sans' => $font['family'],
            '--font-milled-heading' => $heading['family'] ?? 'var(--font-milled-sans)',
        ];
        $block = fn (string $selectors, array $vars) => $selectors." {\n".collect($vars)->map(fn ($v, $k) => "    {$k}: {$v};")->implode("\n")."\n}";

        // Gleicher Aufbau wie presetCss() in src/lib/preset.js
        $s = $scope;
        $dark = '.dark, .milled-dark, [data-milled-theme="dark"]';
        $light = '.milled-light, [data-milled-theme="light"]';
        $css = implode("\n\n", [
            $block("{$s}, {$s} :is({$light})", array_merge($shared, $colors('light'))),
            $block("{$s}:is({$dark}), {$s} :is({$dark}), :is({$dark}) {$s}", $colors('dark')),
            $block("{$s}:is({$light}), :is({$light}) {$s}, {$s} :is({$light})", $colors('light')),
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
