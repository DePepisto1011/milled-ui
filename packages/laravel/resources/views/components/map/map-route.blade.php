{{--
    Milled - Map Route (Linie über mehrere Orte)

    Was: Zeichnet eine Linie durch eine Liste von Orten. Die Karte berechnet keine Wege und folgt keinen Straßen: Die Linie verbindet
         die Punkte geradlinig; die Orte der Route kommen von dir (z. B. aus deinem Routenplaner).
    Warum: Linien liegen in einer eigenen Ebene über dem Land und wachsen beim Zoomen mit, bleiben aber gleich dick.

    Props:
      coordinates  Orte als Liste von [Länge, Breite]: [[13.4, 52.5], [11.6, 48.1]] (Pflicht)
      color        Farbe als CSS-Wert (Standard: Primärfarbe)
      width        Strichstärke in Pixeln (Standard: 2.5)
      opacity      Deckkraft von 0 bis 1 (Standard: 0.9)
      dashed       true = gestrichelt (Standard: false)
--}}
@aware(['region' => 'world', 'center' => null, 'zoom' => 1, 'ratio' => '16/9'])
@props(['coordinates' => [], 'color' => null, 'width' => 2.5, 'opacity' => 0.9, 'dashed' => false])

@php
    $center = is_array($center) && count($center) === 2 ? [(float) $center[0], (float) $center[1]] : null;
    $view = \Milled\Map\Projection::viewFor((string) $region, $center, (float) $zoom, $ratio);
    $box = \Milled\Map\Projection::viewBox($view);
    $points = collect($coordinates)->filter(fn ($point) => is_array($point) && count($point) >= 2)
        ->map(fn ($point) => \Milled\Map\Projection::project((float) $point[0], (float) $point[1]));
    $d = $points->map(fn ($point, $index) => ($index === 0 ? 'M' : 'L').round($point[0], 2).' '.round($point[1], 2))->implode('');
    $safeColor = preg_match('/^[#a-zA-Z0-9(),.%\s\-\/_]+$/', (string) $color) ? $color : null;
@endphp

@if ($points->count() >= 2)
    <svg {{ $attributes->class('milled-map__layer') }} data-milled-layer viewBox="{{ $box }}" aria-hidden="true" focusable="false">
        <path d="{{ $d }}" class="milled-map__line" style="@if ($safeColor)--milled-map-line: {{ $safeColor }}; @endif stroke-width: {{ (float) $width }}px; opacity: {{ max(0, min(1, (float) $opacity)) }}" @if ($dashed) stroke-dasharray="7 6" @endif />
    </svg>
@endif
