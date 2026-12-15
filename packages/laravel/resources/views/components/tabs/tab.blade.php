{{--
    Milled – Reiter in der Reiterleiste

    Props:
      name  Eindeutiger Name; muss zum tab-panel passen
    Slots:
      default  Beschriftung
--}}
@props(['name'])

<button
    type="button"
    role="tab"
    id="milled-tab-{{ $name }}"
    aria-controls="milled-panel-{{ $name }}"
    x-bind:aria-selected="active === @js($name)"
    x-bind:tabindex="active === @js($name) ? 0 : -1"
    x-on:click="select(@js($name))"
    {{ $attributes->class('milled-tab') }}
>{{ $slot }}</button>
