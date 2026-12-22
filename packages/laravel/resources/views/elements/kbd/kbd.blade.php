{{--
    Milled – Kbd (Taste)

    Zeigt eine Taste oder Eingabe über die Tastatur, z. B. <milled:kbd>Strg</milled:kbd>. Mehrere Tasten mit
    <milled:kbd-group> zusammenfassen. Mit mod zeigt die Taste "Strg" und auf Apple-Geräten "⌘".

    Props:
      mod   true = Steuerungstaste je nach System: Strg (Windows/Linux) bzw. ⌘ (macOS/iOS)
      size  xs | sm | md (Standard: md) – Höhe 16/20/24 px; xs zeigt die Beschriftung in Großbuchstaben
    Slots:
      default  Beschriftung der Taste, z. B. K, Strg, ⏎

    Bei mod stehen beide Beschriftungen im Server-HTML; CSS zeigt die passende über html[data-milled-os="mac"]. Das Attribut
    wird einmal gesetzt und übersteht jedes Livewire-Update (Befund C1-54). Ohne JavaScript erscheint "Strg".
--}}
@props(['mod' => false, 'size' => 'md'])

@php
    $size = in_array($size, ['xs', 'sm', 'md'], true) ? $size : 'md';
    $classes = ['milled-kbd', "milled-kbd--{$size}" => $size !== 'md'];
@endphp

@if (\Milled\Props::bool($mod))
    <kbd {{ $attributes->class([...$classes, 'milled-kbd--mod']) }} x-data x-init="document.documentElement.dataset.milledOs ??= /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent) ? 'mac' : 'other'"><span class="milled-kbd__os milled-kbd__os--other">{{ __('milled::milled.kbd.ctrl') }}</span><span class="milled-kbd__os milled-kbd__os--mac"><span aria-hidden="true">⌘</span><span class="milled-sr-only">{{ __('milled::milled.kbd.command') }}</span></span></kbd>
@else
    <kbd {{ $attributes->class($classes) }}>{{ $slot }}</kbd>
@endif
