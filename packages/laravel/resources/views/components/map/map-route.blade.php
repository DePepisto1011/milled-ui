{{--
    Milled - Map Route (Linie über mehrere Orte)

    Was: Zeichnet eine Linie durch eine Liste von Orten. Die Karte berechnet keine Wege und folgt keinen Straßen: Die Linie verbindet
         die Punkte geradlinig; die Geometrie der Route kommt von dir (z. B. aus Google Routes, Mapbox, OSRM oder deinem Routenplaner).
    Warum: Linien liegen als Ebene in der Karte, wachsen beim Zoomen mit und bleiben gleich dick.

    Props:
      coordinates  Orte als Liste von [Länge, Breite]: [[13.4, 52.5], [11.6, 48.1]] (Pflicht)
      color        Farbe als CSS-Wert (Standard: Primärfarbe)
      width        Strichstärke in Pixeln (Standard: 3)
      opacity      Deckkraft von 0 bis 1 (Standard: 0.9)
      dashed       true = gestrichelt (Standard: false)
      label        Textalternative, z. B. "Lieferweg Berlin – München über Leipzig"; steht für Screenreader in der Liste der Karte
--}}
@props(['coordinates' => [], 'color' => null, 'width' => 3, 'opacity' => 0.9, 'dashed' => false, 'label' => null])

@php
    $points = collect($coordinates)->filter(fn ($point) => is_array($point) && count($point) >= 2)->map(fn ($point) => [(float) $point[0], (float) $point[1]])->values()->all();
    $safe = preg_match('/^[#a-zA-Z0-9(),.%\s\-\/_]+$/', (string) $color) ? $color : null;
@endphp

<div hidden data-milled-map-item="route" @if (filled($label)) data-label="{{ $label }}" @endif data-coordinates="{{ json_encode($points) }}" data-width="{{ (float) $width }}" data-opacity="{{ (float) $opacity }}" data-dashed="{{ filter_var($dashed, FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false' }}" @if ($safe) data-color="{{ $safe }}" @endif></div>
