{{--
    Milled – Badge (kleine Status-Markierung)

    Props:
      variant  neutral | primary | accent | info | success | warning | danger (Standard: neutral); info = Blau
      size     xs | sm | md | lg (Standard: md) – Höhe 16/20/24/28 px; in einem Button die halbe Button-Höhe
               (sm-Button → xs, md-Button → sm, lg-Button → md). xs zeigt den Text in Großbuchstaben.
      solid    true = gefüllte Farbfläche mit Kontrastschrift
      dot      true = kleiner Punkt vor dem Text
--}}
@props(['variant' => 'neutral', 'size' => 'md', 'solid' => false, 'dot' => false])

@php
    $variant = in_array($variant, ['neutral', 'primary', 'accent', 'info', 'success', 'warning', 'danger'], true) ? $variant : 'neutral';
    $size = in_array($size, ['xs', 'sm', 'md', 'lg'], true) ? $size : 'md';
@endphp

<span {{ $attributes->class(['milled-badge', "milled-badge--{$variant}", "milled-badge--{$size}", 'milled-badge--solid' => \Milled\Props::bool($solid)]) }}>
    @if (\Milled\Props::bool($dot))<span class="milled-badge__dot" aria-hidden="true"></span>@endif
    {{ $slot }}
</span>
