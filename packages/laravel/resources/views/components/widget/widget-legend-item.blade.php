{{--
    Milled - Widget Legend Item (ein Eintrag der Legende: Farbpunkt und Beschriftung)

    Props:
      series  1 bis 5: Farbe der Reihe im Diagramm (gleiche Palette wie <milled:chart>), z. B. series="2"
      color   eigene Farbe des Punktes als CSS-Wert, z. B. "var(--color-milled-accent)" oder "#2f8f83" (statt series)
    Slots:
      default  die Beschriftung
--}}
@props(['series' => null, 'color' => null])

@php
    $series = filter_var($series, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]) ?: null;
    // Nur gewöhnliche Farbwerte zulassen (kein Einschleusen weiterer CSS-Angaben); ohne Angabe die erste Reihe
    $safe = $color !== null && preg_match('/^[#a-zA-Z0-9(),.%\s\-\/_]+$/', (string) $color) ? $color : null;
    if ($series === null && $safe === null) {
        $series = 1;
    }
@endphp

<span {{ $attributes->class('milled-widget__legend-item') }}><span @class(['milled-widget__legend-dot', 'milled-widget__legend-dot--s'.$series => $series !== null]) @if ($safe !== null) style="--milled-legend-color: {{ $safe }}" @endif aria-hidden="true"></span><span>{{ $slot }}</span></span>
