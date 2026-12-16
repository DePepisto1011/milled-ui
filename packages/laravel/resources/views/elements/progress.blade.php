{{--
    Milled – Progress (Fortschrittsbalken)

    Props:
      value          aktueller Wert
      max            Höchstwert (Standard: 100)
      variant        primary | accent | info | success | warning | danger (Standard: primary)
      size           md | lg
      indeterminate  true = unbestimmt (läuft hin und her)
      label          true = zeigt die Prozentzahl rechts neben dem Balken
      name           Zugänglicher Name des Balkens für Screenreader (Standard: Fortschritt)
--}}
@props(['value' => 0, 'max' => 100, 'variant' => 'primary', 'size' => 'md', 'indeterminate' => false, 'label' => false, 'name' => __('milled::milled.common.progress')])

@php
    $variant = in_array($variant, ['primary', 'accent', 'info', 'success', 'warning', 'danger'], true) ? $variant : 'primary';
    $max = max(1, (float) $max);
    $percent = (int) round(min(100, max(0, ((float) $value / $max) * 100)));
@endphp

<div @class(['milled-progress-row' => $label])>
    <div
        role="progressbar"
        aria-label="{{ $name }}"
        aria-valuemin="0"
        aria-valuemax="{{ $max }}"
        @unless ($indeterminate) aria-valuenow="{{ $value }}" @endunless
        {{ $attributes->class(['milled-progress', "milled-progress--{$variant}", 'milled-progress--lg' => $size === 'lg', 'milled-progress--indeterminate' => $indeterminate]) }}
    >
        <div class="milled-progress__bar" style="--milled-progress-value: {{ $percent }}%"></div>
    </div>
    @if ($label && ! $indeterminate)
        <span class="font-milled-mono">{{ $percent }}%</span>
    @endif
</div>
