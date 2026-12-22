{{--
    Milled – Checkbox

    Einzeln oder in einer <milled:checkbox-group>; die Gruppe bestimmt das Aussehen (Liste, Karten, Pills, Buttons, Kacheln).

    Props:
      label        Beschriftung (alternativ Slot)
      description  kleiner Hilfetext unter dem Label
      icon         Icon-Name vor dem Text (in Karten und Buttons)
      eyebrow      kleine Zeile über dem Label (z. B. "Ich möchte")
      image        Bild-Adresse; erscheint in Kacheln (variant="tiles") oben
      size         xs | sm | md | lg | xl (Standard: md) - Kästchen 16 px, ab lg 20 px; in einer Gruppe gilt deren size
    Slots:
      default  Beschriftung statt label
      media    eigener Bildbereich für Kacheln statt image (z. B. eine Illustration)
    Weitere Attribute (name, value, wire:model, checked, disabled …) landen auf dem <input>.
--}}
@props(['label' => null, 'description' => null, 'icon' => null, 'eyebrow' => null, 'image' => null, 'size' => 'md'])

@php
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'md';
@endphp

<label @class(['milled-check', "milled-check--{$size}" => $size !== 'md'])>
    <input type="checkbox" {{ $attributes->class('milled-checkbox') }} />
    @if (isset($media) || $image)
        <span class="milled-check__media" aria-hidden="true">@isset($media){{ $media }}@else<img src="{{ $image }}" alt="" loading="lazy" />@endisset</span>
    @endif
    @if ($icon)
        <span class="milled-check__icon" aria-hidden="true"><milled:icon :name="$icon" /></span>
    @endif
    @if ($label || $description || $eyebrow || $slot->isNotEmpty())
        <span class="milled-check__text">
            @if ($eyebrow)<span class="milled-check__eyebrow">{{ $eyebrow }}</span>@endif
            <span class="milled-check__label">{{ $label ?? $slot }}</span>
            @if ($description)<span class="milled-description">{{ $description }}</span>@endif
        </span>
    @endif
</label>
