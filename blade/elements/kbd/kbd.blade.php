{{--
    Milled – Kbd (Taste)

    Zeigt eine Taste oder Eingabe über die Tastatur, z. B. <milled:kbd>Strg</milled:kbd>. Mehrere Tasten mit
    <milled:kbd-group> zusammenfassen. Mit mod zeigt die Taste "Strg" und auf Apple-Geräten "⌘".

    Props:
      mod   true = Steuerungstaste je nach System: Strg (Windows/Linux) bzw. ⌘ (macOS/iOS)
      size  sm | md (Standard: md)
    Slots:
      default  Beschriftung der Taste, z. B. K, Strg, ⏎
--}}
@props(['mod' => false, 'size' => 'md'])

@php
    $size = $size === 'sm' ? 'sm' : 'md';
@endphp

@if ($mod)
    <kbd {{ $attributes->class(['milled-kbd', 'milled-kbd--sm' => $size === 'sm']) }} x-data x-init="/Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent) && ($el.textContent = '⌘', $el.title = 'Command')" title="{{ __('milled::milled.kbd.control') }}">{{ __('milled::milled.kbd.ctrl') }}</kbd>
@else
    <kbd {{ $attributes->class(['milled-kbd', 'milled-kbd--sm' => $size === 'sm']) }}>{{ $slot }}</kbd>
@endif