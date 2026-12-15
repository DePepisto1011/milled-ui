{{--
    Milled – Vorschau einer Option (intern für setting-picker)

    Zeigt je nach Angaben der Option: Farbstreifen (colors), Farbpunkt (color), Ecke (radius), Fläche mit Schatten (shadow), Icon (icon) oder "Aa" in einer Schrift (font).

    Props:
      option  Option als Array (value, label, color, colors, radius, shadow, icon, font)
--}}
@props(['option'])

@if (! empty($option['colors']))
    <span class="milled-swatch milled-swatch--strip" aria-hidden="true">
        @foreach ($option['colors'] as $farbe)<span style="background: {{ $farbe }}"></span>@endforeach
    </span>
@elseif (! empty($option['color']))
    <span class="milled-swatch milled-swatch--dot" style="background: {{ $option['color'] }}" aria-hidden="true"></span>
@elseif (isset($option['radius']))
    <span class="milled-swatch milled-swatch--corner" style="border-top-left-radius: {{ $option['radius'] }}" aria-hidden="true"></span>
@elseif (isset($option['shadow']))
    <span class="milled-swatch milled-swatch--shadow" style="box-shadow: {{ $option['shadow'] }}" aria-hidden="true"></span>
@elseif (! empty($option['icon']))
    <milled:icon :name="$option['icon']" class="milled-swatch milled-swatch--icon" />
@elseif (array_key_exists('font', $option))
    <span class="milled-swatch milled-swatch--font" @if ($option['font']) style="font-family: {{ $option['font'] }}" @endif aria-hidden="true">Aa</span>
@endif