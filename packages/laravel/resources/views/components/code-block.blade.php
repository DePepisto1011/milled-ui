{{--
    Milled – Code-Block

    Zeigt Code, Terminal-Ausgaben und Diffs: optional mit Kopfzeile (Titel und Aktionen), Zeilennummern, Umbruch,
    hervorgehobenen Zeilen, Diff-Markierungen, begrenzter Höhe und Kopieren-Knopf. Die Farben werden serverseitig vergeben,
    es wird kein zusätzliches JavaScript zum Einfärben geladen. Kopiert wird immer der reine Code
    (ohne Zeilennummern und ohne +/- der Diff-Zeilen).

    Ohne Kopfzeile schwebt der Kopieren-Knopf oben rechts und erscheint beim Hovern oder Fokussieren (auf Touch-Geräten immer).

    Props:
      code         Der Code als Text (alternativ als Slot, dann am besten in @verbatim … @endverbatim)
      language     Sprache für die Einfärbung und als Hinweis für Screenreader: html (auch Blade), css, js, ts, php, json oder bash;
                   bei anderen Angaben gilt die allgemeine Einfärbung (Kommentare, Strings, @-Regeln)
      title        Titel in einer Kopfzeile, z. B. ein Dateiname oder "Terminal"
      icon         Icon-Name vor dem Titel (optional)
      copyable     true = Kopieren-Knopf (Standard), false = nur Anzeige ohne Knopf
      line-numbers  true = Zeilennummern am Rand (werden nicht mitkopiert)
      start-line   Nummer der ersten Zeile, z. B. für einen Ausschnitt aus der Mitte einer Datei (Standard: 1)
      wrap         true = lange Zeilen umbrechen statt waagerecht zu scrollen
      wrap-toggle  true = Knopf in den Aktionen, mit dem der Leser den Umbruch umschaltet
      highlight    Hervorgehobene Zeilen, z. B. "2" oder "2,4-6"
      diff         true = Zeilen, die mit + oder - beginnen, als hinzugefügt/entfernt markieren
      max-height   Höchste Höhe als CSS-Wert, z. B. 18rem; darüber scrollt der Inhalt
      size         md | sm (Standard: md; default ist veraltet und gilt als md); sm = kleinere Schrift und Abstände (z. B. für Werkzeug-Ausgaben)
      variant      default | destructive (rote Tönung, z. B. für Fehlermeldungen)
    Slots:
      actions  Eigene Knöpfe in der Kopfzeile (vor dem Kopieren-Knopf)
      footer   Zeile unter dem Code, z. B. für einen "Mehr anzeigen"-Knopf

    Einfärbung: Kommentare grau, Strings türkis, Schlüsselwörter und @-Regeln violett, Tags und Klassen rot, Attribute und
    Eigenschaften blau/bernstein, Zahlen orange, Funktionen blau, Variablen cyan; alles andere in der Textfarbe.
    Sie entsteht auf dem Server (Milled\Highlighter), im Browser wird nichts nachgeladen.
--}}
@props(['code' => null, 'language' => 'text', 'title' => null, 'icon' => null, 'copyable' => true, 'lineNumbers' => false, 'startLine' => 1, 'wrap' => false, 'wrapToggle' => false, 'highlight' => '', 'diff' => false, 'maxHeight' => null, 'size' => 'md', 'variant' => 'default'])

@php
    $source = rtrim((string) ($code ?? html_entity_decode((string) $slot)), "\r\n");
    $source = str_replace("\r\n", "\n", $source);
    // default gilt noch als alter Name für md (Vertrag 4.4)
    $size = \Milled\Props::size($size, 'md', ['sm', 'md']);
    $copyable = \Milled\Props::bool($copyable);
    $lineNumbers = \Milled\Props::bool($lineNumbers);
    $wrap = \Milled\Props::bool($wrap);
    $wrapToggle = \Milled\Props::bool($wrapToggle);
    $diff = \Milled\Props::bool($diff);
    $variant = $variant === 'destructive' ? 'destructive' : 'default';

    // Diff: das erste Zeichen jeder Zeile (+, - oder Leerzeichen) ist die Markierung und gehört nicht zum Code
    $rawLines = explode("\n", $source);
    $markers = [];
    if ($diff) {
        foreach ($rawLines as $i => $line) {
            $first = $line[0] ?? '';
            $markers[$i] = in_array($first, ['+', '-'], true) ? $first : '';
            $rawLines[$i] = in_array($first, ['+', '-', ' '], true) ? substr($line, 1) : $line;
        }
        $source = implode("\n", $rawLines);
    }

    // Hervorgehobene Zeilen aus "2,4-6" lesen (Nummern beziehen sich auf die angezeigten Zeilennummern)
    $highlighted = [];
    foreach (array_filter(array_map('trim', explode(',', (string) $highlight))) as $part) {
        [$from, $to] = array_pad(explode('-', $part, 2), 2, null);
        foreach (range((int) $from, (int) ($to ?? $from)) as $n) {
            $highlighted[$n] = true;
        }
    }

    // Einfärben: erst den ganzen Text in Abschnitte zerlegen (Kommentare und Strings zuerst), dann in Zeilen aufteilen
    $segments = \Milled\Highlighter::segments($source, (string) $language);

    $lines = [''];
    foreach ($segments as [$type, $text]) {
        foreach (explode("\n", $text) as $k => $piece) {
            if ($k > 0) {
                $lines[] = '';
            }
            if ($piece !== '') {
                $lines[count($lines) - 1] .= $type ? '<span class="milled-code__'.$type.'">'.e($piece).'</span>' : e($piece);
            }
        }
    }

    // Einfache Darstellung (ohne Zeilen-Extras) bleibt ein durchgehender Text
    $perLine = $lineNumbers || $diff || $highlighted !== [];
    $hasHeader = $title !== null || isset($actions) || $wrapToggle;
    $startLine = max(1, (int) $startLine);
    $gutter = strlen((string) ($startLine + count($lines) - 1));
    // Nur einfache CSS-Längen als Variable (keine weiteren Eigenschaften über ; oder :)
    $maxHeight = is_string($maxHeight) && preg_match('/^[\w.%() +\-*\/]+$/', trim($maxHeight)) ? trim($maxHeight) : null;
@endphp

<div
    x-data="milledCopy({ wrap: @js($wrap) })"
    {{ $attributes->class(['milled-code', "milled-code--{$size}" => $size !== 'md', 'milled-code--destructive' => $variant === 'destructive', 'milled-code--has-header' => $hasHeader]) }}
>
    <template x-ref="source">{{ $source }}</template>

    @if ($hasHeader || $copyable)
        <div @class(['milled-code__header' => $hasHeader, 'milled-code__floating' => ! $hasHeader])>
            @if ($hasHeader)
                <div class="milled-code__title">
                    @if ($icon)<milled:icon :name="$icon" class="milled-code__icon" />@endif
                    @if ($title)<span class="milled-code__title-text">{{ $title }}</span>@endif
                </div>
            @endif
            <div class="milled-code__actions">
                @isset($actions){{ $actions }}@endisset
                @if ($wrapToggle)
                    <button type="button" class="milled-code__action" aria-label="{{ __('milled::milled.code.wrap') }}" title="{{ __('milled::milled.code.wrap') }}" x-bind:aria-pressed="wrapped ? 'true' : 'false'" x-on:click="wrapped = !wrapped">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M3 12h15a3 3 0 0 1 0 6h-4m0 0 2-2m-2 2 2 2M3 18h7" /></svg>
                    </button>
                @endif
                @if ($copyable)
                    <button
                        type="button"
                        class="milled-code__action milled-code__copy"
                        x-on:click="copy()"
                        aria-label="{{ __('milled::milled.code.copy') }}"
                        x-bind:aria-label="copied ? @js(__('milled::milled.common.copied')) : @js(__('milled::milled.code.copy'))"
                        x-bind:title="copied ? @js(__('milled::milled.common.copied')) : @js(__('milled::milled.code.copy'))"
                    >
                        <svg x-show="!copied" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2.5" /><path d="M16 8V6.5A2.5 2.5 0 0 0 13.5 4h-7A2.5 2.5 0 0 0 4 6.5v7A2.5 2.5 0 0 0 6.5 16H8" /></svg>
                        <svg x-show="copied" x-cloak width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" /></svg>
                    </button>
                    <span class="milled-sr-only" role="status" x-text="copied ? @js(__('milled::milled.code.copied')) : message"></span>
                @endif
            </div>
        </div>
    @endif

    <pre
        class="milled-code__pre"
        tabindex="0"
        data-language="{{ $language }}"
        @if ($maxHeight) data-max-height style="--milled-code-max-height: {{ $maxHeight }}; --milled-code-gutter: {{ $gutter }}ch" @else style="--milled-code-gutter: {{ $gutter }}ch" @endif
        x-bind:data-wrap="wrapped ? 'true' : 'false'"
        data-wrap="{{ $wrap ? 'true' : 'false' }}"
    ><code x-ref="code">@if ($perLine)@foreach ($lines as $i => $html)<span @class(['milled-code__line', 'milled-code__line--added' => ($markers[$i] ?? '') === '+', 'milled-code__line--removed' => ($markers[$i] ?? '') === '-', 'milled-code__line--highlighted' => isset($highlighted[$startLine + $i])])>@if ($lineNumbers)<span class="milled-code__num" aria-hidden="true">{{ $startLine + $i }}</span>@endif{{-- --}}@if ($diff)<span class="milled-code__marker" aria-hidden="true">{{ ($markers[$i] ?? '') === '+' ? '+' : (($markers[$i] ?? '') === '-' ? '-' : ' ') }}</span>@if (($markers[$i] ?? '') !== '')<span class="milled-sr-only">{{ __('milled::milled.code.'.(($markers[$i] ?? '') === '+' ? 'added' : 'removed')) }} </span>@endif{{-- --}}@endif<span class="milled-code__text">{!! $html !!}</span></span>@endforeach{{-- --}}@else{!! implode("\n", $lines) !!}@endif</code></pre>

    @isset($footer)
        <div class="milled-code__footer">{{ $footer }}</div>
    @endisset
</div>