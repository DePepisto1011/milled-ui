{{--
    Milled – Badge (kleine Status-Markierung)

    Props:
      variant  neutral | primary | accent | info | success | warning | danger (Standard: neutral); info = Blau
      size     sm | md (Standard: md)
      solid    true = gefüllte Farbfläche mit weißem Text
      dot      true = kleiner Punkt vor dem Text
--}}
@props(['variant' => 'neutral', 'size' => 'md', 'solid' => false, 'dot' => false])

@php
    $variant = in_array($variant, ['neutral', 'primary', 'accent', 'info', 'success', 'warning', 'danger'], true) ? $variant : 'neutral';
@endphp

<span {{ $attributes->class(['milled-badge', "milled-badge--{$variant}", 'milled-badge--sm' => $size === 'sm', 'milled-badge--solid' => $solid]) }}>
    @if ($dot)<span class="milled-badge__dot" aria-hidden="true"></span>@endif
    {{ $slot }}
</span>
