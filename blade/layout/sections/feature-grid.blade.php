{{--
    Milled – Feature-Grid (Raster oder Liste mit Vorteilen)

    Props:
      columns  2 | 3 | 4 (Standard: 3) – Mindestbreite der Spalten, das Raster bricht von selbst um
      list     true = Icon links neben dem Text (statt darüber)
    Einträge: <x-milled::feature icon="bolt" title="Schnell">Text</x-milled::feature>

    Slots:
      default  Einträge (feature)
--}}
@props(['columns' => 3, 'list' => false])

<div {{ $attributes->class(['milled-features', 'milled-features--2' => (int) $columns === 2, 'milled-features--4' => (int) $columns === 4, 'milled-features--list' => $list]) }}>{{ $slot }}</div>
