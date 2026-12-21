{{--
    Milled – Masonry-Grid (Kacheln unterschiedlicher Höhe lückenlos in Spalten)

    Was: Ein Raster in Spalten, in dem jede Kachel so hoch ist, wie ihr Inhalt es braucht (Bilder in verschiedenen Formaten, Karten mit unterschiedlich viel Text).
         Die Kacheln rutschen nach oben, sodass keine Lücken entstehen. Jedes direkte Kind ist eine Kachel (Karte, Bild, Zitat …).
    Warum: Reines CSS (Spalten), ohne JavaScript und ohne Messen: Es gibt keinen Sprung beim Laden von Bildern, und es funktioniert auch ohne JavaScript.
           Die Anzahl der Spalten richtet sich nach der Breite des Rasters (min bestimmt die kleinste Spaltenbreite, columns die höchste Anzahl), nicht nach dem Bildschirm.
           Die Reihenfolge im Quelltext läuft spaltenweise von oben nach unten und dann von links nach rechts, so lesen auch Tastatur und Screenreader.
           Eine Kachel, die sich nicht auf zwei Spalten verteilen soll, bleibt automatisch beisammen.

    Props:
      columns  2 | 3 | 4 | 5 | 6: höchste Anzahl der Spalten (Standard: 3)
      min      Kleinste Spaltenbreite als CSS-Länge (Standard: 16rem); ist das Raster schmaler, gibt es weniger Spalten
      gap      Abstand zwischen den Kacheln als CSS-Länge (Standard: 1rem)
    Slots:
      default  Die Kacheln (beliebige Elemente)
--}}
@props(['columns' => 3, 'min' => '16rem', 'gap' => '1rem'])

@php
    $columns = max(2, min(6, (int) $columns));
@endphp

<div {{ $attributes->class(['milled-masonry']) }} style="--milled-masonry-columns: {{ $columns }}; --milled-masonry-min: {{ $min }}; --milled-masonry-gap: {{ $gap }}">{{ $slot }}</div>
