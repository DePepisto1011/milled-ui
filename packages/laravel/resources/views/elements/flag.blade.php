{{--
    Milled – Flagge

    Zeigt die Flagge eines Landes als Bild, das auf jedem System gleich aussieht (Emoji-Flaggen erscheinen unter Windows
    nur als Buchstaben). Die Flaggen kommen aus flag-icons (MIT-Lizenz) und stecken als CSS im Paket (src/elements/flags.css).
    Ohne bekanntes Land erscheint ein neutrales Globus-Symbol. Flaggen mit detailliertem Wappen (ES, MX, HR, RS)
    werden vereinfacht ohne Wappen gezeigt.

    Props:
      country  Zweibuchstabiger ISO-Ländercode, z. B. DE (Groß-/Kleinschreibung egal)
      src      Eigene Bild-Adresse; hat Vorrang vor country
      alt      Alternativtext; ohne Angabe ist die Flagge dekorativ und wird Screenreadern verschwiegen
      size     xs | sm | md | lg | xl (Standard: sm) – Höhe 12/16/20/24/32 px, Breite im Seitenverhältnis 3:2 (18/24/30/36/48 px);
               rund: 20/24/32/40/48 px
      circle   true = rund zugeschnitten statt Rechteck im Seitenverhältnis 3:2
--}}
@props(['country' => null, 'src' => null, 'alt' => '', 'size' => 'sm', 'circle' => false])

@php
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'sm';
    $code = is_string($country) && preg_match('/^[A-Za-z]{2}$/', trim($country)) ? strtolower(trim($country)) : null;
    $classes = \Illuminate\Support\Arr::toCssClasses(['milled-flag', "milled-flag--{$size}", 'milled-flag--circle' => \Milled\Props::bool($circle), "milled-flag--{$code}" => $code && ! $src]);
@endphp

@if ($src)
    <span {{ $attributes->class($classes) }} data-country="{{ strtoupper((string) $code) }}"><img src="{{ $src }}" alt="{{ $alt }}" loading="lazy" decoding="async" class="milled-flag__img" /></span>
@else
    <span {{ $attributes->class($classes) }} data-country="{{ strtoupper((string) $code) }}" @if ($alt) role="img" aria-label="{{ $alt }}" @else aria-hidden="true" @endif>
        @unless ($code)<milled:icon name="globe-alt" class="milled-flag__globe" />@endunless
    </span>
@endif
