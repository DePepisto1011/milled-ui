{{--
    Milled – Avatar

    Props:
      src     Bild-Adresse (ohne Bild werden die Initialen des Namens gezeigt)
      name    Name (für Initialen und Alternativtext)
      size    xs | sm | md | lg | xl (Standard: md)
      square  true = abgerundetes Quadrat statt Kreis
      status  online | busy | away | offline (kleiner Punkt unten rechts)
--}}
@props(['src' => null, 'name' => '', 'size' => 'md', 'square' => false, 'status' => null])

@php
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'md';

    // Initialen: erster Buchstabe der ersten zwei Wörter.
    $initials = collect(preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');

    // Ohne Bild bekommt jeder Name eine eigene, aber immer gleiche sanfte Farbe (aus dem Namen berechnet).
    $hue = $name !== '' ? crc32((string) $name) % 360 : null;
    $style = (! $src && $hue !== null) ? "background: hsl({$hue} 70% 92%); color: hsl({$hue} 45% 30%);" : null;
@endphp

<span {{ $attributes->class(['milled-avatar', "milled-avatar--{$size}", 'milled-avatar--square' => $square])->merge(['style' => $style]) }}>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $name }}" loading="lazy" />
    @else
        @if ($name !== '')
            <span role="img" aria-label="{{ $name }}">{{ $initials }}</span>
        @else
            <x-milled::icon name="user" class="milled-avatar__fallback" />
        @endif
    @endif
    @if ($status)
        <span class="milled-avatar__status milled-avatar__status--{{ $status }}" aria-hidden="true"></span><span class="milled-sr-only">{{ ['online' => 'online', 'busy' => 'beschäftigt', 'away' => 'abwesend', 'offline' => 'offline'][$status] ?? $status }}</span>
    @endif
</span>
