{{--
    Milled - Map Arc (gebogene Verbindung zwischen zwei Orten)

    Was: Eine geschwungene Linie von einem Ort zu einem anderen, z. B. für Lieferwege, Flüge oder Handelsbeziehungen.
    Warum: Gebogene Linien bleiben auch bei vielen Verbindungen lesbar, weil sie sich weniger überdecken als gerade.

    Props:
      from     Startort als [Länge, Breite] (Pflicht)
      to       Zielort als [Länge, Breite] (Pflicht)
      color    Farbe als CSS-Wert (Standard: Primärfarbe)
      width    Strichstärke in Pixeln (Standard: 2)
      curve    Stärke der Biegung, 0 = gerade, 0.3 = stark (Standard: 0.18); negativ biegt zur anderen Seite
      opacity  Deckkraft von 0 bis 1 (Standard: 0.8)
      dashed   true = gestrichelt (Standard: false)
--}}
@aware(['region' => 'world', 'center' => null, 'zoom' => 1, 'ratio' => '16/9'])
@props(['from', 'to', 'color' => null, 'width' => 2, 'curve' => 0.18, 'opacity' => 0.8, 'dashed' => false])

@php
    $center = is_array($center) && count($center) === 2 ? [(float) $center[0], (float) $center[1]] : null;
    $view = \Milled\Map\Projection::viewFor((string) $region, $center, (float) $zoom, $ratio);
    $box = \Milled\Map\Projection::viewBox($view);
    [$x1, $y1] = \Milled\Map\Projection::project((float) ($from[0] ?? 0), (float) ($from[1] ?? 0));
    [$x2, $y2] = \Milled\Map\Projection::project((float) ($to[0] ?? 0), (float) ($to[1] ?? 0));
    // Kontrollpunkt: Mitte der Strecke, seitlich versetzt um einen Teil der Länge
    $dx = $x2 - $x1;
    $dy = $y2 - $y1;
    $mx = ($x1 + $x2) / 2 - $dy * (float) $curve;
    $my = ($y1 + $y2) / 2 + $dx * (float) $curve;
    $d = 'M'.round($x1, 2).' '.round($y1, 2).' Q'.round($mx, 2).' '.round($my, 2).' '.round($x2, 2).' '.round($y2, 2);
    $safeColor = preg_match('/^[#a-zA-Z0-9(),.%\s\-\/_]+$/', (string) $color) ? $color : null;
@endphp

<svg {{ $attributes->class('milled-map__layer') }} data-milled-layer viewBox="{{ $box }}" aria-hidden="true" focusable="false">
    <path d="{{ $d }}" class="milled-map__line" style="@if ($safeColor)--milled-map-line: {{ $safeColor }}; @endif stroke-width: {{ (float) $width }}px; opacity: {{ max(0, min(1, (float) $opacity)) }}" @if ($dashed) stroke-dasharray="7 6" @endif />
</svg>
