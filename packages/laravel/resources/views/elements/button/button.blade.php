{{--
    Milled – Button (Blade-Komponente)

    Was: Dünne Hülle um die CSS-Klassen .milled-btn.
    Warum: Man schreibt <milled:button variant="danger"> statt Klassen von Hand zu setzen.
           Unbekannte Werte fallen auf den Standard zurück, damit nie kaputte Klassen entstehen.

    Props:
      variant  primary | accent | secondary | outline | outline-danger | ghost | danger   (Standard: primary; accent = Akzentfarbe, sparsam einsetzen)
      size     xs | sm | md | lg (Standard: md) – Höhe 24/32/40/48 px, gleich wie Eingabefelder derselben Größe
      icon     true = quadratischer Icon-Button (Inhalt ist z. B. ein SVG)
      loading  true = zeigt Ladering, blockiert Klicks
      hover    default | fill: beim Überfahren färbt der Button sofort um (default) oder die Hover-Farbe schiebt sich von links
               über den Button (fill); nur mit Maus, bei deaktiviert/ladend und bei "Bewegung reduzieren" ohne Effekt (Standard: default)
      href     wenn gesetzt, wird ein <a> statt <button> erzeugt
      type     button | submit | reset (nur für <button>)
      label    Zugänglicher Name (aria-label); Pflicht bei Icon-Buttons ohne sichtbaren Text
--}}
@props([
    'variant' => 'primary',
    'size' => 'md',
    'icon' => false,
    'loading' => false,
    'hover' => 'default',
    'href' => null,
    'type' => 'button',
    'label' => null,
])

@php
    $variant = in_array($variant, ['primary', 'accent', 'secondary', 'outline', 'outline-danger', 'ghost', 'danger'], true) ? $variant : 'primary';
    $size = in_array($size, ['xs', 'sm', 'md', 'lg'], true) ? $size : 'md';
    $disabled = $attributes->has('disabled') && $attributes->get('disabled') !== false;

    $classes = \Illuminate\Support\Arr::toCssClasses([
        'milled-btn',
        "milled-btn--{$variant}",
        "milled-btn--{$size}",
        'milled-btn--icon' => (bool) $icon,
        'milled-btn--loading' => (bool) $loading,
        'milled-btn--hover-fill' => $hover === 'fill',
    ]);
@endphp

@if ($href)
    <a
        href="{{ $href }}"
        {{ $attributes->class($classes)->merge(['aria-label' => $label, 'aria-busy' => $loading ? 'true' : null, 'aria-disabled' => $disabled ? 'true' : null]) }}
    >{{ $slot }}</a>
@else
    <button
        type="{{ $type }}"
        {{ $attributes->class($classes)->merge(['aria-label' => $label, 'aria-busy' => $loading ? 'true' : null]) }}
        @disabled($disabled || $loading)
    >{{ $slot }}</button>
@endif
