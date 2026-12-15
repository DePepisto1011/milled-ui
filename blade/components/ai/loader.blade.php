{{--
    Milled – Loader (Ladeanzeige für allgemeines Laden und KI-Arbeit)

    Was: Ein kleiner animierter Indikator, optional mit Beschriftung.
    Warum: Mehrere Stile für verschiedene Zwecke: spinner für Allgemeines, dots und pulse für „tippt“, sparkle für KI-Arbeit,
           infinity für lange Vorgänge. Screenreader hören die Beschriftung (sonst „Wird geladen“) statt eines stummen Symbols.

    Props:
      variant  spinner | dots | pulse | sparkle | infinity (Standard: spinner)
      size     sm (16 px) | md (20 px) | lg (24 px); infinity ist 1,5-mal so breit (Standard: md)
      color    accent | current | success | warning | danger (Standard: accent; current übernimmt die Textfarbe)
      label    Text neben dem Indikator, z. B. "Denkt nach …"
    Slots:
      default  eigener Inhalt statt label, z. B. <milled:text-shimmer>
--}}
@props(['variant' => 'spinner', 'size' => 'md', 'color' => 'accent', 'label' => null])

@php
    $variant = in_array($variant, ['spinner', 'dots', 'pulse', 'sparkle', 'infinity'], true) ? $variant : 'spinner';
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $color = in_array($color, ['accent', 'current', 'success', 'warning', 'danger'], true) ? $color : 'accent';
    $hasContent = $label !== null || trim((string) $slot) !== '';
@endphp

<span {{ $attributes->class(['milled-loader', "milled-loader--{$variant}", "milled-loader--{$size}" => $size !== 'md', "milled-loader--{$color}" => $color !== 'accent']) }} role="status" @unless ($hasContent) aria-label="{{ __('milled::milled.common.loading') }}" @endunless>
    <span class="milled-loader__indicator" aria-hidden="true">
        @if ($variant === 'dots')
            <span></span><span></span><span></span>
        @elseif ($variant === 'sparkle')
            <svg viewBox="0 0 24 24"><path d="M12 2c.6 5.4 4.6 9.4 10 10-5.4.6-9.4 4.6-10 10-.6-5.4-4.6-9.4-10-10 5.4-.6 9.4-4.6 10-10Z" /></svg>
        @elseif ($variant === 'infinity')
            <svg viewBox="0 0 36 24"><path d="M18 12C14 4 4 4 4 12s10 8 14 0 14-8 14 0-10 8-14 0Z" /><path pathLength="100" d="M18 12C14 4 4 4 4 12s10 8 14 0 14-8 14 0-10 8-14 0Z" /></svg>
        @endif
    </span>
    @if ($hasContent)
        <span class="milled-loader__label">{{ trim((string) $slot) !== '' ? $slot : $label }}</span>
    @endif
</span>
