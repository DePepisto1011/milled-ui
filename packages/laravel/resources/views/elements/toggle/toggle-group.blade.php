{{--
    Milled – Toggle-Gruppe

    Mehrere knopfförmige Schalter als Gruppe: bei type="single" ist höchstens einer an (wie eine Auswahl),
    bei type="multiple" beliebig viele (wie Fett/Kursiv/Unterstrichen). Pfeiltasten wechseln zwischen den Knöpfen.
    Mit name entstehen versteckte Felder für Formulare (bei multiple als name[]); wire:model/x-model am Element
    bekommt den Wert (Text bzw. Liste).

    Props:
      type         single | multiple (Standard: single)
      value        Startwert: Text (single) oder Liste (multiple)
      variant      default | outline (Standard: default)
      size         xs | sm | md | lg | xl (Standard: md; base = md) – Höhe 24/32/40/48/56 px wie Buttons und Eingabefelder
      spacing      true = Abstand zwischen den Knöpfen (Standard), false = verbundene Knöpfe
      vertical     true = untereinander statt nebeneinander
      disabled     true = ganze Gruppe gesperrt
      name         Feldname für Formulare
      label        Zugänglicher Name der Gruppe
    Slots:
      default  die <milled:toggle-group-item>-Knöpfe
--}}
@props(['type' => 'single', 'value' => null, 'variant' => 'default', 'size' => 'base', 'spacing' => true, 'vertical' => false, 'disabled' => false, 'name' => null, 'label' => null])

@php
    $type = $type === 'multiple' ? 'multiple' : 'single';
    $variant = $variant === 'outline' ? 'outline' : 'default';
    // md ist der Standard; base bleibt als älterer Name dafür erlaubt
    $size = match ($size) { 'xs', 'sm', 'lg', 'xl' => $size, default => 'base' };
    $start = $type === 'multiple' ? array_values((array) ($value ?? [])) : ($value === null ? null : (string) $value);
@endphp

<div
    role="group"
    @if ($label) aria-label="{{ $label }}" @endif
    @if ($disabled) aria-disabled="true" @endif
    x-data="milledToggleGroup({ type: @js($type), value: @js($start), disabled: @js((bool) $disabled) })"
    x-modelable="value"
    x-on:keydown="onKey($event)"
    data-variant="{{ $variant }}"
    data-size="{{ $size }}"
    {{ $attributes->class(['milled-toggle-group', 'milled-toggle-group--connected' => ! $spacing, 'milled-toggle-group--vertical' => $vertical]) }}
>
    {{ $slot }}
    @if ($name)
        @if ($type === 'multiple')
            <template x-for="entry in value" x-bind:key="entry"><input type="hidden" name="{{ $name }}[]" x-bind:value="entry" /></template>
        @else
            {{-- x-model statt x-bind: nach einem Livewire-Morph liest bindHidden die Bindung und zieht den zurückgesetzten Wert nach --}}
            <input type="hidden" name="{{ $name }}" data-milled-toggle-hidden x-model="value" value="{{ $start }}" />
        @endif
    @endif
</div>