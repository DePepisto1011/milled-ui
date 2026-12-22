{{--
    Milled – Reiter in der Reiterleiste

    IDs: {tabs-id}-tab-{name} und {tabs-id}-panel-{name}; den Platzhalter __milled-tabs-id__ ersetzt <milled:tabs> durch seine Instanz-ID.

    Props:
      name  Eindeutiger Name innerhalb der Reiterleiste; muss zum tab-panel passen
    Slots:
      default  Beschriftung
--}}
@props(['name'])

<button
    type="button"
    role="tab"
    id="__milled-tabs-id__-tab-{{ $name }}"
    aria-controls="__milled-tabs-id__-panel-{{ $name }}"
    x-bind:aria-selected="active === @js($name)"
    x-bind:tabindex="active === @js($name) ? 0 : -1"
    x-on:click="select(@js($name))"
    {{ $attributes->class('milled-tab') }}
>{{ $slot }}</button>
