{{--
    Milled - Vorschau einer Option (intern für setting-picker)

    Zeigt je nach Angaben der Option: Farbstreifen (colors), Farbpunkt (color), Ecke (radius), Fläche mit Schatten (shadow), Icon (icon) oder "Aa" in einer Schrift (font).
    Die Werte stehen als CSS-Variablen (--milled-swatch-*) am Element; die Gestaltung liegt in setting-picker.css.

    Props:
      option  Option als Array (value, label, color, colors, radius, shadow, icon, font)
--}}
@props(['option'])

@php
    // Werte landen in einer CSS-Variablen: Zeichen, die die Deklaration beenden könnten (; { }), werden entfernt
    $css = fn ($value) => trim(str_replace([';', '{', '}'], '', (string) $value));
@endphp

@if (! empty($option['colors']))
    <span class="milled-swatch milled-swatch--strip" aria-hidden="true">
        @foreach ($option['colors'] as $farbe)<span style="--milled-swatch-color: {{ $css($farbe) }}"></span>@endforeach
    </span>
@elseif (! empty($option['color']))
    <span class="milled-swatch milled-swatch--dot" style="--milled-swatch-color: {{ $css($option['color']) }}" aria-hidden="true"></span>
@elseif (isset($option['radius']))
    <span class="milled-swatch milled-swatch--corner" style="--milled-swatch-radius: {{ $css($option['radius']) }}" aria-hidden="true"></span>
@elseif (isset($option['shadow']))
    <span class="milled-swatch milled-swatch--shadow" style="--milled-swatch-shadow: {{ $css($option['shadow']) }}" aria-hidden="true"></span>
@elseif (! empty($option['icon']))
    <milled:icon :name="$option['icon']" class="milled-swatch milled-swatch--icon" />
@elseif (array_key_exists('font', $option))
    <span class="milled-swatch milled-swatch--font" @if ($option['font']) style="--milled-swatch-font: {{ $css($option['font']) }}" @endif aria-hidden="true">Aa</span>
@endif
