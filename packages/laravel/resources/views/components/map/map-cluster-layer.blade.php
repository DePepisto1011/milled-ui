{{--
    Milled - Map Cluster Layer (viele Punkte, die beim Heranzoomen aufgehen)

    Was: Zeichnet viele Orte als Punkte; nah beieinanderliegende werden zu einem Kreis mit der Anzahl zusammengefasst. Ein Klick auf den
         Kreis zoomt hinein. Gut für Hunderte Standorte, wo einzelne Markierungen zu viele wären.
    Warum: Die Punkte sind eine Ebene der Karte und keine einzelnen Knöpfe, deshalb bleibt sie auch bei vielen Orten flüssig.

    Props:
      points  Orte als Liste von [Länge, Breite], als Liste von Objekten mit longitude und latitude oder als GeoJSON-FeatureCollection
      url     alternativ die Adresse einer GeoJSON-Datei mit Punkten
      color   Farbe als CSS-Wert (Standard: Primärfarbe)
      radius  Reichweite zum Zusammenfassen in Pixeln (Standard: 50)
      label   Name der Orte, z. B. "Filialen"; Screenreader hören in der Liste der Karte "Filialen: 120 Orte"
--}}
@props(['points' => [], 'url' => null, 'color' => null, 'radius' => 50, 'label' => null])

@php
    $safe = preg_match('/^[#a-zA-Z0-9(),.%\s\-\/_]+$/', (string) $color) ? $color : null;
    // Zusammenfassung für Screenreader (die Kreise im Canvas haben keinen Namen; Befund C5-49): "Filialen: 120 Orte"
    $count = is_array($points) ? (isset($points['features']) && is_array($points['features']) ? count($points['features']) : count($points)) : 0;
    $places = $count > 0 ? trans_choice('milled::milled.map.places', $count, ['count' => $count]) : null;
    $summary = collect([filled($label) ? $label : null, $places])->filter()->implode(': ');
@endphp

<div hidden data-milled-map-item="cluster" @if ($summary !== '') data-label="{{ $summary }}" @endif data-points="{{ json_encode($points) }}" data-radius="{{ (int) $radius }}" @if ($url) data-url="{{ $url }}" @endif @if ($safe) data-color="{{ $safe }}" @endif></div>
