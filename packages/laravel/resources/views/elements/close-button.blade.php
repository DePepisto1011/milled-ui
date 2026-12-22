{{--
    Milled – Close Button (Schließen-Knopf)

    Ein kleiner Icon-Knopf mit Kreuz zum Schließen oder Verwerfen, z. B. in Modal, Drawer, Alert und Toast. Weitere Attribute
    (x-on:click, wire:click, ...) landen auf dem Button.

    Props:
      label  Zugänglicher Name (Standard: Schließen)
      size   xs | sm | md | lg | xl: Größe des Knopfs (Standard: sm); das Kreuz folgt der Größe wie bei <milled:button icon>
--}}
@props(['label' => null, 'size' => 'sm'])

@php
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'sm';
@endphp

<button type="button" aria-label="{{ $label ?? __('milled::milled.common.close') }}" {{ $attributes->class(['milled-btn', 'milled-btn--ghost', 'milled-btn--icon', "milled-btn--{$size}"]) }}>
    <milled:icon name="x-mark" />
</button>
