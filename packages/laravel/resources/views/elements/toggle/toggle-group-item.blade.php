{{--
    Milled – Knopf in einer Toggle-Gruppe

    Ein Knopf mit aria-pressed. Ohne sichtbaren Text (nur Icon) braucht er ein label.

    Props:
      value     Wert des Knopfs
      icon      Icon-Name vor dem Text (optional)
      label     Zugänglicher Name (Pflicht bei reinen Icon-Knöpfen; erscheint auch als Tooltip)
      disabled  true = dieser Knopf ist gesperrt
    Slots:
      default  Beschriftung
--}}
@props(['value', 'icon' => null, 'label' => null, 'disabled' => false])
@aware(['size' => 'base', 'variant' => 'default'])

@php
    // Größe und Variante kommen von der Toggle-Gruppe
    // lg und xl gehören zur Matrix (Audit C2-25); md heißt intern weiter base
    $size = in_array($size, ['xs', 'sm', 'lg', 'xl'], true) ? $size : 'base';
    $look = $variant === 'outline' ? 'outline' : 'ghost';
@endphp

{{-- Eigene Klassen werden mit den Komponentenklassen zusammengeführt statt ein zweites class-Attribut zu erzeugen (Audit C2-26) --}}
<button
    type="button"
    data-toggle-value="{{ $value }}"
    x-bind:aria-pressed="isOn(@js((string) $value)) ? 'true' : 'false'"
    aria-pressed="false"
    x-bind:tabindex="isFocusTarget(@js((string) $value)) ? '0' : '-1'"
    x-bind:disabled="disabled || @js((bool) $disabled)"
    @if ($label) aria-label="{{ $label }}" title="{{ $label }}" @endif
    x-on:click="press(@js((string) $value))"
    {{ $attributes->class(['milled-toggle', 'milled-toggle-group__item', "milled-toggle--{$size}", "milled-toggle--{$look}", 'milled-toggle--icon-only' => $slot->isEmpty()]) }}
>
    @if ($icon)<milled:icon :name="$icon" class="milled-toggle__icon" />@endif
    @if ($slot->isNotEmpty())<span class="milled-toggle__text">{{ $slot }}</span>@endif
</button>