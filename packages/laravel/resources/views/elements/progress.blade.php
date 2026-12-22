{{--
    Milled – Progress (Fortschrittsbalken)

    Props:
      value          aktueller Wert (wird für Screenreader auf 0 bis max begrenzt)
      max            Höchstwert (Standard: 100)
      variant        primary | accent | info | success | warning | danger (Standard: primary)
      size           xs | sm | md | lg (Standard: md) – Höhe der Spur 4/4/8/12 px
      indeterminate  true = unbestimmt (läuft hin und her)
      label          true = zeigt die Prozentzahl rechts neben dem Balken
      name           Zugänglicher Name des Balkens für Screenreader (Standard: Fortschritt)
--}}
@props(['value' => 0, 'max' => 100, 'variant' => 'primary', 'size' => 'md', 'indeterminate' => false, 'label' => false, 'name' => __('milled::milled.common.progress')])

@php
    $variant = in_array($variant, ['primary', 'accent', 'info', 'success', 'warning', 'danger'], true) ? $variant : 'primary';
    $size = in_array($size, ['xs', 'sm', 'md', 'lg'], true) ? $size : 'md';
    $indeterminate = \Milled\Props::bool($indeterminate);
    $label = \Milled\Props::bool($label);
    $max = max(1, (float) $max);
    $now = min($max, max(0, (float) $value));
    $percent = (int) round(($now / $max) * 100);
@endphp

<div @class(['milled-progress-row' => $label])>
    <div
        role="progressbar"
        aria-label="{{ $name }}"
        aria-valuemin="0"
        aria-valuemax="{{ $max }}"
        @unless ($indeterminate) aria-valuenow="{{ $now }}" aria-valuetext="{{ $percent }} %" @endunless
        {{ $attributes->class(['milled-progress', "milled-progress--{$variant}", "milled-progress--{$size}" => $size !== 'md', 'milled-progress--indeterminate' => $indeterminate]) }}
    >
        <div class="milled-progress__bar" style="--milled-progress-value: {{ $percent }}%"></div>
    </div>
    @if ($label && ! $indeterminate)
        {{-- Der Wert steht schon in aria-valuetext; der sichtbare Text wird nicht ein zweites Mal vorgelesen --}}
        <span class="milled-progress-row__value" aria-hidden="true">{{ $percent }}%</span>
    @endif
</div>
