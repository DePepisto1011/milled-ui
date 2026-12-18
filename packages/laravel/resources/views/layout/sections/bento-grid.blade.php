{{--
    Milled – Bento-Grid (Kachel-Raster mit unterschiedlich großen Feldern)

    Was: Ein Raster, in dem einzelne Kacheln (bento-item) mehrere Spalten oder Zeilen belegen, so entsteht die Bento-Optik.
    Warum: Das Raster misst seine eigene Breite (Container-Abfrage), nicht den Bildschirm: In einer schmalen Spalte stehen alle
           Kacheln untereinander, in mittlerer Breite zwei nebeneinander, erst dann gilt der volle Plan. Es passt sich also
           auch in Seitenleisten oder Dialogen an.

    Props:
      columns  3 | 4 (Standard: 4) – Spalten ab voller Breite
      row      Mindesthöhe einer Zeile als CSS-Länge (Standard: 11rem); Kacheln mit rows="2" sind doppelt so hoch
      label    Zugänglicher Name, falls das Raster als Liste vorgelesen werden soll (optional)
    Slots:
      default  Die Kacheln (<milled:bento-item>)
--}}
@props(['columns' => 4, 'row' => '11rem', 'label' => null])

@php
    $columns = (int) $columns === 3 ? 3 : 4;
@endphp

<div {{ $attributes->class(['milled-bento', "milled-bento--{$columns}"]) }}>
    <div class="milled-bento__grid" style="--milled-bento-row: {{ $row }}" @if ($label) role="group" aria-label="{{ $label }}" @endif>{{ $slot }}</div>
</div>
