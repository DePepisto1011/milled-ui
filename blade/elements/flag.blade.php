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
      size     xs (20 px) | sm (24 px) | md (32 px) | lg (40 px) | xl (48 px) (Standard: sm)
      circle   true = rund zugeschnitten statt Rechteck im Seitenverhältnis 3:2
--}}
@props(['country' => null, 'src' => null, 'alt' => '', 'size' => 'sm', 'circle' => false])

@php
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'sm';
    $code = is_string($country) && preg_match('/^[A-Za-z]{2}$/', trim($country)) ? strtolower(trim($country)) : null;
    $classes = \Illuminate\Support\Arr::toCssClasses(['milled-flag', "milled-flag--{$size}", 'milled-flag--circle' => $circle, "milled-flag--{$code}" => $code && ! $src]);
@endphp

@if ($src)
    <span {{ $attributes->class($classes) }} data-country="{{ strtoupper((string) $code) }}"><img src="{{ $src }}" alt="{{ $alt }}" loading="lazy" decoding="async" class="milled-flag__img" /></span>
@else
    <span {{ $attributes->class($classes) }} data-country="{{ strtoupper((string) $code) }}" @if ($alt) role="img" aria-label="{{ $alt }}" @else aria-hidden="true" @endif>
        @unless ($code)<x-milled::icon name="globe-alt" class="milled-flag__globe" />@endunless
    </span>
@endif
