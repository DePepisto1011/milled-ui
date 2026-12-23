{{--
    Milled - Feature-Grid (Raster oder Liste mit Vorteilen)

    Mit title, overline oder description wird das Raster zur Seitensektion: <section class="milled-section"> mit Sektionskopf
    und gemeinsamem Außenabstand (DESIGN-GUIDELINES 8.6); die Attribute (class, id …) stehen dann an der Sektion.

    Props:
      columns  2 | 3 | 4 (Standard: 3) - Mindestbreite der Spalten, das Raster bricht von selbst um
      list     true = Icon links neben dem Text (statt darüber)
      tone     neutral | primary | accent | info | success | warning | danger: Farbe aller Icon-Kacheln (Standard: primary); einzelne Einträge können es mit tone überschreiben
      overline     kleine Zeile über dem Sektionstitel (optional)
      title        Sektionstitel (optional)
      description  Text unter dem Sektionstitel (optional)
      level        Ebene des Sektionstitels 2-6 (Standard: 2); die Einträge (feature) haben level 3
    Einträge: <milled:feature icon="bolt" title="Schnell">Text</milled:feature>

    Slots:
      default  Einträge (feature)
--}}
@props(['columns' => 3, 'list' => false, 'tone' => 'primary', 'overline' => null, 'title' => null, 'description' => null, 'level' => 2])

@php
    $columns = in_array((int) $columns, [2, 3, 4], true) ? (int) $columns : 3;
    $tone = \Milled\Props::tone($tone, 'primary');
    $level = max(2, min(6, (int) $level));
    $hasHeader = filled($overline) || filled($title) || filled($description);
    $titleId = $hasHeader && filled($title) ? ($attributes->get('id') ?: \Milled\Milled::id('features', $attributes)).'-title' : null;
    $gridClasses = ['milled-features', "milled-features--{$columns}" => $columns !== 3, 'milled-features--list' => \Milled\Props::bool($list), "milled-features--tone-{$tone}"];
@endphp

@if ($hasHeader)
<section {{ $attributes->class(['milled-section']) }} @if ($titleId) aria-labelledby="{{ $titleId }}" @endif>
    <div class="milled-section__header">
        @if (filled($overline))<p class="milled-section__overline">{{ $overline }}</p>@endif
        @if ($titleId)<h{{ $level }} id="{{ $titleId }}" class="milled-section__title">{{ $title }}</h{{ $level }}>@endif
        @if (filled($description))<p class="milled-section__description">{{ $description }}</p>@endif
    </div>
    <div @class($gridClasses)>{{ $slot }}</div>
</section>
@else
<div {{ $attributes->class($gridClasses) }}>{{ $slot }}</div>
@endif
