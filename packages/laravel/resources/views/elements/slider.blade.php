{{--
    Milled – Slider (Bereichsregler)

    Props:
      value, min, max, step  wie beim nativen <input type="range">
      show-value             true = zeigt den aktuellen Wert rechts an
    Weitere Attribute (name, wire:model …) landen auf dem <input>.
--}}
@props(['value' => 50, 'min' => 0, 'max' => 100, 'step' => 1, 'showValue' => true])

<div
    class="milled-slider-row"
    x-data="milledSlider({ value: {{ (float) $value }}, min: {{ (float) $min }}, max: {{ (float) $max }} })"
>
    <input
        type="range"
        min="{{ $min }}"
        max="{{ $max }}"
        step="{{ $step }}"
        x-ref="range"
        x-on:input="onInput($event)"
        x-bind:style="`--milled-fill:${percent}%`"
        {{ $attributes->class('milled-slider')->merge(['value' => $value]) }}
    />
    @if ($showValue)
        <output class="milled-slider-value" x-text="value"></output>
    @endif
</div>
