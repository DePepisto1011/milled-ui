{{--
    Milled – Inhalt eines Reiters

    IDs: {tabs-id}-panel-{name} und {tabs-id}-tab-{name}; den Platzhalter __milled-tabs-id__ ersetzt <milled:tabs> durch seine Instanz-ID.

    Props:
      name  Muss zum Namen des passenden tab passen
    Slots:
      default  Der Inhalt
--}}
@props(['name'])

<div
    role="tabpanel"
    tabindex="0"
    id="__milled-tabs-id__-panel-{{ $name }}"
    aria-labelledby="__milled-tabs-id__-tab-{{ $name }}"
    x-show="active === @js($name)"
    x-cloak
    {{ $attributes->class('milled-tab-panel') }}
>{{ $slot }}</div>
