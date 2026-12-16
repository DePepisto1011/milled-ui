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
--}}
@props(['points' => [], 'url' => null, 'color' => null, 'radius' => 50])

@php
    $safe = preg_match('/^[#a-zA-Z0-9(),.%\s\-\/_]+$/', (string) $color) ? $color : null;
@endphp

<div hidden data-milled-map-item="cluster" data-points="{{ json_encode($points) }}" data-radius="{{ (int) $radius }}" @if ($url) data-url="{{ $url }}" @endif @if ($safe) data-color="{{ $safe }}" @endif></div>
