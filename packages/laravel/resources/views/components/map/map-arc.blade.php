{{--
    Milled - Map Arc (gebogene Verbindung zwischen zwei Orten)

    Was: Eine geschwungene Linie von einem Ort zu einem anderen, z. B. für Lieferwege, Flüge oder Handelsbeziehungen.
    Warum: Gebogene Linien bleiben auch bei vielen Verbindungen lesbar, weil sie sich weniger überdecken als gerade.

    Props:
      from     Startort als [Länge, Breite] (Pflicht)
      to       Zielort als [Länge, Breite] (Pflicht)
      color    Farbe als CSS-Wert (Standard: Primärfarbe)
      width    Strichstärke in Pixeln (Standard: 2.5)
      curve    Stärke der Biegung, 0 = gerade, 0.3 = stark (Standard: 0.18); negativ biegt zur anderen Seite
      opacity  Deckkraft von 0 bis 1 (Standard: 0.85)
      dashed   true = gestrichelt (Standard: false)
      label    Textalternative, z. B. "Flug Frankfurt – New York"; steht für Screenreader in der Liste der Karte
--}}
@props(['from', 'to', 'color' => null, 'width' => 2.5, 'curve' => 0.18, 'opacity' => 0.85, 'dashed' => false, 'label' => null])

@php
    $pair = fn ($point) => is_array($point) && count($point) >= 2 ? [(float) $point[0], (float) $point[1]] : null;
    $safe = preg_match('/^[#a-zA-Z0-9(),.%\s\-\/_]+$/', (string) $color) ? $color : null;
@endphp

<div hidden data-milled-map-item="arc" @if (filled($label)) data-label="{{ $label }}" @endif data-from="{{ json_encode($pair($from)) }}" data-to="{{ json_encode($pair($to)) }}" data-curve="{{ (float) $curve }}" data-width="{{ (float) $width }}" data-opacity="{{ (float) $opacity }}" data-dashed="{{ filter_var($dashed, FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false' }}" @if ($safe) data-color="{{ $safe }}" @endif></div>
