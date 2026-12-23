{{--
    Milled – Badge (kleine Status-Markierung)

    Props:
      tone     neutral | primary | accent | info | success | warning | danger (Standard: neutral); info = Blau
      size     xs | sm | md | lg (Standard: md) – Höhe 16/20/24/28 px; in einem Button die halbe Button-Höhe
               (sm-Button → xs, md-Button → sm, lg-Button → md). xs zeigt den Text in Großbuchstaben.
      solid    true = gefüllte Farbfläche mit Kontrastschrift
      dot      true = kleiner Punkt vor dem Text
      variant  veraltet, alter Name für tone (gilt noch eine Minor-Version)
--}}
@props(['tone' => null, 'variant' => null, 'size' => 'md', 'solid' => false, 'dot' => false])

@php
    // tone ist die Farbe; variant ist der alte Name dafür (Vertrag 4.4)
    $tone = \Milled\Props::toneOr($tone, $variant, 'variant');
    $size = \Milled\Props::size($size, 'md', ['xs', 'sm', 'md', 'lg']);
@endphp

<span {{ $attributes->class(['milled-badge', "milled-badge--tone-{$tone}", "milled-badge--{$size}", 'milled-badge--solid' => \Milled\Props::bool($solid)]) }}>
    @if (\Milled\Props::bool($dot))<span class="milled-badge__dot" aria-hidden="true"></span>@endif
    {{ $slot }}
</span>
