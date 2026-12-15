{{--
    Milled – Feature-Grid (Raster oder Liste mit Vorteilen)

    Props:
      columns  2 | 3 | 4 (Standard: 3) – Mindestbreite der Spalten, das Raster bricht von selbst um
      list     true = Icon links neben dem Text (statt darüber)
      tone     primary | accent: Farbe aller Icon-Kacheln (Standard: primary); einzelne Einträge können es mit tone überschreiben
    Einträge: <milled:feature icon="bolt" title="Schnell">Text</milled:feature>

    Slots:
      default  Einträge (feature)
--}}
@props(['columns' => 3, 'list' => false, 'tone' => 'primary'])

<div {{ $attributes->class(['milled-features', 'milled-features--2' => (int) $columns === 2, 'milled-features--4' => (int) $columns === 4, 'milled-features--list' => $list, 'milled-features--accent' => $tone === 'accent']) }}>{{ $slot }}</div>
