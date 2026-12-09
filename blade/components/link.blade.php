{{--
    Milled – Link

    Ein Textlink in der Akzentfarbe mit Unterstreichung beim Hovern und sichtbarem Fokus.

    Props:
      href      Ziel
      variant   default | subtle: default in Akzentfarbe, subtle in der Textfarbe (Standard: default)
      external  true = öffnet in neuem Tab (target="_blank" mit rel="noopener")
    Slots:
      default  Linktext
--}}
@props(['href' => '#', 'variant' => 'default', 'external' => false])

@php
    $variant = $variant === 'subtle' ? 'subtle' : 'default';
@endphp

<a href="{{ $href }}" @if ($external) target="_blank" rel="noopener" @endif {{ $attributes->class(['milled-link', 'milled-link--subtle' => $variant === 'subtle']) }}>{{ $slot }}</a>