{{--
    Milled – Link

    Ein Textlink in der Primärfarbe, immer unterstrichen (im Fließtext ist die Farbe allein kein ausreichendes Merkmal,
    WCAG 1.4.1), mit kräftigerer Linie beim Hovern und sichtbarem Fokus.

    Props:
      href      Ziel
      variant   default | subtle | plain (Standard: default)
                default  Primärfarbe, unterstrichen
                subtle   Textfarbe mit hellerer Unterstreichung, z. B. mitten im Fließtext
                plain    Primärfarbe, Linie erst beim Hovern. Nur wo der Kontext den Link eindeutig macht
                         (Navigation, allein stehende Links wie „Alle Artikel ansehen“), nie im Fließtext.
      external  true = öffnet in neuem Tab (target="_blank" mit rel="noopener noreferrer"); Screenreader hören „öffnet in neuem Tab“
    Slots:
      default  Linktext
--}}
@props(['href' => '#', 'variant' => 'default', 'external' => false])

@php
    $variant = in_array($variant, ['subtle', 'plain'], true) ? $variant : 'default';
    $external = \Milled\Props::bool($external);
@endphp

<a href="{{ $href }}" @if ($external) target="_blank" rel="noopener noreferrer" @endif {{ $attributes->class(['milled-link', 'milled-link--subtle' => $variant === 'subtle', 'milled-link--plain' => $variant === 'plain']) }}>{{ $slot }}@if ($external)<span class="milled-sr-only"> {{ __('milled::milled.common.new_tab') }}</span>@endif</a>
