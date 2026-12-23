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
      size         xs | sm | md | lg | xl (Standard: md; base ist veraltet und gilt als md) – Höhe 24/32/40/48/56 px wie Buttons und Eingabefelder
      spacing      true = Abstand zwischen den Knöpfen (Standard), false = verbundene Knöpfe
      vertical     true = untereinander statt nebeneinander
      disabled     true = ganze Gruppe gesperrt
      name         Feldname für Formulare
      label        Zugänglicher Name der Gruppe
    Slots:
      default  die <milled:toggle-group-item>-Knöpfe
--}}
@props(['type' => 'single', 'value' => null, 'variant' => 'default', 'size' => 'md', 'spacing' => true, 'vertical' => false, 'disabled' => false, 'name' => null, 'label' => null])

@php
    $type = $type === 'multiple' ? 'multiple' : 'single';
    $variant = $variant === 'outline' ? 'outline' : 'default';
    // base gilt noch als alter Name für md (Vertrag 4.4)
    $size = \Milled\Props::size($size);
    $spacing = \Milled\Props::bool($spacing);
    $vertical = \Milled\Props::bool($vertical);
    $disabled = \Milled\Props::bool($disabled);
    $start = $type === 'multiple' ? array_values((array) ($value ?? [])) : ($value === null ? null : (string) $value);
@endphp

<div
    role="group"
    @if ($label) aria-label="{{ $label }}" @endif
    @if ($disabled) aria-disabled="true" @endif
    x-data="milledToggleGroup({ type: @js($type), value: @js($start), disabled: @js($disabled) })"
    x-modelable="value"
    x-on:keydown="onKey($event)"
    data-variant="{{ $variant }}"
    data-size="{{ $size }}"
    {{ $attributes->class(['milled-toggle-group', 'milled-toggle-group--connected' => ! $spacing, 'milled-toggle-group--vertical' => $vertical]) }}
>
    {{ $slot }}
    @if ($name)
        @if ($type === 'multiple')
            {{-- Die Felder erzeugt Alpine (x-for); im Server-HTML stehen sie nicht. wire:ignore hält Livewire beim Morph aus dem
                 Behälter heraus, sonst entfernt es die Felder als "nicht im Server-HTML". hidden: kein leeres Flex-Element in der Gruppe --}}
            <div hidden wire:ignore data-milled-toggle-fields><template x-for="entry in value" x-bind:key="entry"><input type="hidden" name="{{ $name }}[]" x-bind:value="entry" /></template></div>
        @else
            {{-- x-model statt x-bind: nach einem Livewire-Morph liest bindHidden die Bindung und zieht den zurückgesetzten Wert nach --}}
            <input type="hidden" name="{{ $name }}" data-milled-toggle-hidden x-model="value" value="{{ $start }}" />
        @endif
    @endif
</div>