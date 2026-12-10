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
    $size = in_array($size, ['base', 'sm', 'xs'], true) ? $size : 'base';
    $look = $variant === 'outline' ? 'outline' : 'ghost';
@endphp

<button
    type="button"
    data-toggle-value="{{ $value }}"
    class="{{ \Illuminate\Support\Arr::toCssClasses(['milled-toggle', 'milled-toggle-group__item', "milled-toggle--{$size}", "milled-toggle--{$look}", 'milled-toggle--icon-only' => $slot->isEmpty()]) }}"
    x-bind:aria-pressed="isOn(@js((string) $value)) ? 'true' : 'false'"
    aria-pressed="false"
    x-bind:tabindex="isFocusTarget(@js((string) $value)) ? '0' : '-1'"
    x-bind:disabled="disabled || @js((bool) $disabled)"
    @if ($label) aria-label="{{ $label }}" title="{{ $label }}" @endif
    x-on:click="press(@js((string) $value))"
    {{ $attributes }}
>
    @if ($icon)<x-milled::icon :name="$icon" class="milled-toggle__icon" />@endif
    @if ($slot->isNotEmpty())<span class="milled-toggle__text">{{ $slot }}</span>@endif
</button>