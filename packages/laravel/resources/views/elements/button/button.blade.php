{{--
    Milled – Button (Blade-Komponente)

    Was: Dünne Hülle um die CSS-Klassen .milled-btn.
    Warum: Man schreibt <milled:button variant="danger"> statt Klassen von Hand zu setzen.
           Unbekannte Werte fallen auf den Standard zurück, damit nie kaputte Klassen entstehen.

    Props:
      variant  primary | accent | secondary | outline | outline-danger | ghost | danger   (Standard: primary; accent = Akzentfarbe, sparsam einsetzen)
      size     xs | sm | md | lg | xl (Standard: md) – Höhe 24/32/40/48/56 px, gleich wie Eingabefelder derselben Größe;
               Icons im Button folgen der Größe (12/16/16/20/20 px)
      icon     true = quadratischer Icon-Button (Inhalt ist z. B. ein SVG)
      loading  true = zeigt Ladering, blockiert Klicks; der Button bleibt fokussierbar (aria-disabled und aria-busy statt disabled)
      hover    default | fill: beim Überfahren färbt der Button sofort um (default) oder die Hover-Farbe schiebt sich von links
               über den Button (fill); nur mit Maus, bei deaktiviert/ladend und bei "Bewegung reduzieren" ohne Effekt (Standard: default)
      href     wenn gesetzt, wird ein <a> statt <button> erzeugt; deaktiviert oder ladend ohne href (nicht per Tastatur auslösbar)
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
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'md';
    $hover = in_array($hover, ['default', 'fill'], true) ? $hover : 'default';
    $icon = \Milled\Props::bool($icon);
    $loading = \Milled\Props::bool($loading);
    $disabled = $attributes->has('disabled') && \Milled\Props::bool($attributes->get('disabled'));
    $type = in_array($type, ['button', 'submit', 'reset'], true) ? $type : 'button';

    $classes = \Illuminate\Support\Arr::toCssClasses([
        'milled-btn',
        "milled-btn--{$variant}",
        "milled-btn--{$size}",
        'milled-btn--icon' => $icon,
        'milled-btn--loading' => $loading,
        'milled-btn--hover-fill' => $hover === 'fill',
    ]);

    $buttonAttributes = $attributes->except('disabled')->class($classes)->merge(['aria-label' => $label]);
    // Ladend: nicht disabled, damit der Fokus auf dem Button bleibt (Befund C1-11); Klicks und Enter im Formular sperrt x-on:click.prevent
    $blockClicks = $loading && ! $attributes->has('x-data');
@endphp

@if ($href)
    @if ($disabled || $loading)
        {{-- Ohne href ist der Link weder per Tab noch per Enter auslösbar (Befund C1-07) --}}
        <a role="link" {{ $buttonAttributes->merge(['aria-disabled' => 'true', 'aria-busy' => $loading ? 'true' : null]) }}>{{ $slot }}</a>
    @else
        <a href="{{ $href }}" {{ $buttonAttributes }}>{{ $slot }}</a>
    @endif
@else
    <button
        type="{{ $type }}"
        {{ $buttonAttributes->merge(['aria-busy' => $loading ? 'true' : null, 'aria-disabled' => $loading && ! $disabled ? 'true' : null]) }}
        @if ($blockClicks) x-data x-on:click.prevent @endif
        @disabled($disabled)
    >{{ $slot }}</button>
@endif
