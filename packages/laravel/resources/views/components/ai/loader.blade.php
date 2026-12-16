{{--
    Milled – Loader (Ladeanzeige für allgemeines Laden und KI-Arbeit)

    Was: Ein kleiner animierter Indikator, optional mit Beschriftung.
    Warum: Vierzehn Stile für verschiedene Zwecke: spinner/ring und classic für Allgemeines, dots und pulse für "tippt", sparkle für
           Denken, grid, shuffle und scan für Ordnen, Sortieren und Durchsuchen, wave für Zuhören (Spracheingabe), atom, morph, helix und
           twist als Zierde, infinity für lange Vorgänge. Der Indikator ist für Screenreader stumm; sie hören die Beschriftung (sonst
           "Wird geladen"). Soll ein neuer Zustand angesagt werden, lässt man den Loader stehen und ändert nur label.

    Props:
      variant  spinner (auch ring) | classic | dots | pulse | scan | grid | shuffle | wave | sparkle | atom | morph | helix | twist | infinity
               (Standard: spinner)
      size     sm (16 px) | md (20 px) | lg (24 px); infinity ist 1,5-mal so breit (Standard: md)
      color    primary | accent | current | success | warning | danger (Standard: primary; current übernimmt die Textfarbe)
      label    Text neben dem Indikator, z. B. "Denkt nach …"
    Slots:
      default  eigener Inhalt statt label, z. B. <milled:text-shimmer>
--}}
@props(['variant' => 'spinner', 'size' => 'md', 'color' => 'primary', 'label' => null])

@php
    $variant = $variant === 'ring' ? 'spinner' : $variant;
    $variant = in_array($variant, ['spinner', 'classic', 'dots', 'pulse', 'scan', 'grid', 'shuffle', 'wave', 'sparkle', 'atom', 'morph', 'helix', 'twist', 'infinity'], true) ? $variant : 'spinner';
    // Wie viele kleine Teile eine Variante zeichnet (die übrigen brauchen keine)
    $parts = ['classic' => 8, 'scan' => 1, 'grid' => 9, 'shuffle' => 3, 'wave' => 5, 'morph' => 1, 'helix' => 5, 'twist' => 3][$variant] ?? 0;
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $color = in_array($color, ['primary', 'accent', 'current', 'info', 'success', 'warning', 'danger'], true) ? $color : 'primary';
    $hasContent = $label !== null || trim((string) $slot) !== '';
@endphp

<span {{ $attributes->class(['milled-loader', "milled-loader--{$variant}", "milled-loader--{$size}" => $size !== 'md', "milled-loader--{$color}" => $color !== 'primary']) }} role="status" @unless ($hasContent) aria-label="{{ __('milled::milled.common.loading') }}" @endunless>
    <span class="milled-loader__indicator" aria-hidden="true">
        @if ($parts > 0)
            @for ($n = 0; $n < $parts; $n++)<span style="--i: {{ $n }}; --d: {{ $n % 3 + intdiv($n, 3) }}"></span>@endfor
        @elseif ($variant === 'dots')
            <span></span><span></span><span></span>
        @elseif ($variant === 'sparkle')
            <svg viewBox="0 0 24 24"><path d="M12 2c.6 5.4 4.6 9.4 10 10-5.4.6-9.4 4.6-10 10-.6-5.4-4.6-9.4-10-10 5.4-.6 9.4-4.6 10-10Z" /></svg>
        @elseif ($variant === 'atom')
            <svg viewBox="0 0 24 24"><g transform="rotate(0 12 12)"><ellipse cx="12" cy="12" rx="10" ry="4"/><circle class="milled-loader__electron" r="1.3"><animateMotion dur="1.8s" begin="0s" repeatCount="indefinite" path="M2 12a10 4 0 1 0 20 0a10 4 0 1 0 -20 0"/></circle></g><g transform="rotate(60 12 12)"><ellipse cx="12" cy="12" rx="10" ry="4"/><circle class="milled-loader__electron" r="1.3"><animateMotion dur="1.8s" begin="-0.6s" repeatCount="indefinite" path="M2 12a10 4 0 1 0 20 0a10 4 0 1 0 -20 0"/></circle></g><g transform="rotate(120 12 12)"><ellipse cx="12" cy="12" rx="10" ry="4"/><circle class="milled-loader__electron" r="1.3"><animateMotion dur="1.8s" begin="-1.2s" repeatCount="indefinite" path="M2 12a10 4 0 1 0 20 0a10 4 0 1 0 -20 0"/></circle></g><circle class="milled-loader__core" cx="12" cy="12" r="1.9"/></svg>
        @elseif ($variant === 'infinity')
            <svg viewBox="0 0 36 24"><path d="M18 12C14 4 4 4 4 12s10 8 14 0 14-8 14 0-10 8-14 0Z" /><path pathLength="100" d="M18 12C14 4 4 4 4 12s10 8 14 0 14-8 14 0-10 8-14 0Z" /></svg>
        @endif
    </span>
    @if ($hasContent)
        <span class="milled-loader__label">{{ trim((string) $slot) !== '' ? $slot : $label }}</span>
    @endif
</span>
