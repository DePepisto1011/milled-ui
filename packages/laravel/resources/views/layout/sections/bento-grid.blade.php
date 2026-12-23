{{--
    Milled - Bento-Grid (Kachel-Raster mit unterschiedlich großen Feldern)

    Was: Ein Raster, in dem einzelne Kacheln (bento-item) mehrere Spalten oder Zeilen belegen, so entsteht die Bento-Optik.
    Warum: Das Raster misst seine eigene Breite (Container-Abfrage), nicht den Bildschirm: In einer schmalen Spalte stehen alle
           Kacheln untereinander, in mittlerer Breite zwei nebeneinander, erst dann gilt der volle Plan. Es passt sich also
           auch in Seitenleisten oder Dialogen an.
           Mit title, overline oder description wird das Raster zur Seitensektion (<section class="milled-section"> mit Sektionskopf,
           DESIGN-GUIDELINES 8.6); die Attribute stehen dann an der Sektion.

    Props:
      columns  3 | 4 (Standard: 4) - Spalten ab voller Breite
      row      Mindesthöhe einer Zeile als CSS-Länge, z. B. 11rem, 180px oder var(--milled-space-36) (Standard: 11rem); Kacheln mit
               rows="2" sind doppelt so hoch. Ungültige Werte ergeben den Standard.
      label    Zugänglicher Name des Rasters; es wird dann als benannte Gruppe vorgelesen (optional)
      overline     kleine Zeile über dem Sektionstitel (optional)
      title        Sektionstitel (optional)
      description  Text unter dem Sektionstitel (optional)
      level        Ebene des Sektionstitels 2-6 (Standard: 2); die Kacheln haben level 3
    Slots:
      default  Die Kacheln (<milled:bento-item>)
--}}
@props(['columns' => 4, 'row' => '11rem', 'label' => null, 'overline' => null, 'title' => null, 'description' => null, 'level' => 2])

@php
    $columns = (int) $columns === 3 ? 3 : 4;
    // Nur eine CSS-Länge oder eine var(--…)-Angabe landet im style-Attribut (C7-13), sonst der Standard
    $length = '/^(0|\d*\.?\d+(px|rem|em|ch|vh|vw|svh|dvh|%))$|^var\(--[a-z0-9-]+\)$/i';
    $row = is_string($row) && preg_match($length, trim($row)) ? trim($row) : (is_int($row) && $row === 0 ? '0' : '11rem');
    $level = max(2, min(6, (int) $level));
    $hasHeader = filled($overline) || filled($title) || filled($description);
    $titleId = $hasHeader && filled($title) ? ($attributes->get('id') ?: \Milled\Milled::id('bento', $attributes)).'-title' : null;
    $bentoClasses = ['milled-bento', "milled-bento--{$columns}"];
@endphp

@if ($hasHeader)
<section {{ $attributes->class(['milled-section']) }} @if ($titleId) aria-labelledby="{{ $titleId }}" @endif>
    <div class="milled-section__header">
        @if (filled($overline))<p class="milled-section__overline">{{ $overline }}</p>@endif
        @if ($titleId)<h{{ $level }} id="{{ $titleId }}" class="milled-section__title">{{ $title }}</h{{ $level }}>@endif
        @if (filled($description))<p class="milled-section__description">{{ $description }}</p>@endif
    </div>
    <div @class($bentoClasses)>
@else
    <div {{ $attributes->class($bentoClasses) }}>
@endif
        <div class="milled-bento__grid" style="--milled-bento-row: {{ $row }}" @if ($label) role="group" aria-label="{{ $label }}" @endif>{{ $slot }}</div>
    </div>
@if ($hasHeader)
</section>
@endif
