{{--
    Milled – Inhalt eines Reiters

    Props:
      name  Muss zum Namen des passenden tab passen
    Slots:
      default  Der Inhalt
--}}
@props(['name'])

<div
    role="tabpanel"
    tabindex="0"
    id="milled-panel-{{ $name }}"
    aria-labelledby="milled-tab-{{ $name }}"
    x-show="active === @js($name)"
    x-cloak
    {{ $attributes->class('milled-tab-panel') }}
>{{ $slot }}</div>
