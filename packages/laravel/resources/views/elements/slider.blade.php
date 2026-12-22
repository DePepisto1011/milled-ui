{{--
    Milled – Slider (Bereichsregler)

    Props:
      value, min, max, step  wie beim nativen <input type="range">
      show-value             true = zeigt den aktuellen Wert rechts an (verknüpft per <output for>)
      value-text             Wert als Text für Screenreader und Anzeige, {value} wird ersetzt (z. B. "{value} %")
    Weitere Attribute (id, name, wire:model …) landen auf dem <input>. Mit wire:model gilt der Livewire-Wert, value ist dann nur Rückfall.
--}}
@props(['value' => 50, 'min' => 0, 'max' => 100, 'step' => 1, 'showValue' => true, 'valueText' => null])

@php
    $id = \Milled\Milled::id('slider', $attributes);
    // Mit wire:model setzt Livewire den Wert; ein festes value="50" im Server-HTML würde ihn beim Morph überschreiben (Audit C2-19)
    $hasModel = collect(array_keys($attributes->getAttributes()))->contains(fn ($key) => \Milled\FieldMarkup::isModel((string) $key));
    $startText = $valueText !== null ? str_replace('{value}', (string) $value, (string) $valueText) : null;
@endphp

<div
    class="milled-slider-row"
    x-data="milledSlider({ value: {{ (float) $value }}, min: {{ (float) $min }}, max: {{ (float) $max }}, valueText: @js($valueText) })"
>
    <input
        type="range"
        min="{{ $min }}"
        max="{{ $max }}"
        step="{{ $step }}"
        x-ref="range"
        x-on:input="onInput($event)"
        x-bind:style="`--milled-fill:${percent}%`"
        @if ($valueText !== null) aria-valuetext="{{ $startText }}" x-bind:aria-valuetext="text" @endif
        {{ $attributes->class('milled-slider')->merge(['id' => $id, 'value' => $hasModel ? null : $value]) }}
    />
    @if ($showValue)
        <output class="milled-slider-value" for="{{ $id }}" x-text="text">{{ $startText ?? $value }}</output>
    @endif
</div>
