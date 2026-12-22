{{--
    Milled – Avatar

    Props:
      src     Bild-Adresse (ohne Bild werden die Initialen des Namens gezeigt)
      name    Name (für Initialen und Alternativtext)
      size    xs | sm | md | lg | xl (Standard: md) – 24/32/40/48/64 px; xs zeigt nur ein Initial
      square  true = abgerundetes Quadrat statt Kreis
      status  online | busy | away | offline (kleiner Punkt unten rechts); andere Werte werden ignoriert
    Der Ring um Status-Punkt (und in der Gruppe um den Avatar) hat die Farbe von --milled-avatar-ring (Standard: surface).
--}}
@props(['src' => null, 'name' => '', 'size' => 'md', 'square' => false, 'status' => null])

@php
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'md';
    $status = in_array($status, ['online', 'busy', 'away', 'offline'], true) ? $status : null;

    // Initialen: erster Buchstabe der ersten zwei Wörter; ein einzelnes Kürzel in Großbuchstaben mit höchstens drei Zeichen (z. B. "KI") bleibt ganz erhalten.
    $words = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
    $initials = count($words) === 1 && mb_strlen($words[0]) <= 3 && $words[0] === mb_strtoupper($words[0])
        ? $words[0]
        : collect($words)
            ->take(2)
            ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    // Bei xs (24 px) passt nur ein Buchstabe lesbar hinein
    if ($size === 'xs') {
        $initials = mb_substr($initials, 0, 1);
    }

    // Ohne Bild bekommt jeder Name einen eigenen, aber immer gleichen Farbton (aus dem Namen berechnet); die Farben stehen in avatar.css.
    $hue = $name !== '' ? crc32((string) $name) % 360 : null;
@endphp

<span {{ $attributes->class(['milled-avatar', "milled-avatar--{$size}", 'milled-avatar--square' => \Milled\Props::bool($square)]) }}>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $name }}" loading="lazy" />
    @else
        @if ($name !== '')
            <span class="milled-avatar__initials" style="--milled-avatar-hue: {{ $hue }}" role="img" aria-label="{{ $name }}">{{ $initials }}</span>
        @else
            <milled:icon name="user" class="milled-avatar__fallback" />
        @endif
    @endif
    @if ($status)
        <span class="milled-avatar__status milled-avatar__status--{{ $status }}" aria-hidden="true"></span><span class="milled-sr-only">{{ __('milled::milled.avatar.'.$status) }}</span>
    @endif
</span>
