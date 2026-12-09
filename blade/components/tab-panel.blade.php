{{-- Milled – Inhalt eines Reiters. Prop: name (muss zum tab passen). --}}
@props(['name'])

<div
    role="tabpanel"
    id="milled-panel-{{ $name }}"
    aria-labelledby="milled-tab-{{ $name }}"
    x-show="active === @js($name)"
    x-cloak
    {{ $attributes->class('milled-tab-panel') }}
>{{ $slot }}</div>
