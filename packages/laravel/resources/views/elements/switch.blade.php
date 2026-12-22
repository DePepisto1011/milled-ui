{{--
    Milled – Switch (Umschalter)

    Eine Checkbox mit role="switch" für Ein/Aus-Einstellungen, die sofort wirken. Weitere Attribute landen auf dem input.

    Props:
      label  Beschriftung (alternativ der Slot)
      description  Kleiner Hilfetext unter dem Label
      size   xs | sm | md | lg | xl (Standard: md) - Spur 16 × 28 px (xs, sm), 20 × 36 px (md), 24 × 44 px (lg, xl)
    Slots:
      default  Beschriftung statt label
--}}
@props(['label' => null, 'description' => null, 'size' => 'md'])

@php
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'md';
@endphp

<label @class(['milled-check', "milled-check--{$size}" => $size !== 'md'])>
    <input type="checkbox" role="switch" {{ $attributes->class('milled-switch') }} />
    @if ($label || $description || $slot->isNotEmpty())
        <span class="milled-check__text">
            <span class="milled-check__label">{{ $label ?? $slot }}</span>
            @if ($description)<span class="milled-description">{{ $description }}</span>@endif
        </span>
    @endif
</label>
