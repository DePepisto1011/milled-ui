{{--
    Milled - Inhalt eines Reiters

    IDs: {tabs-id}-panel-{name} und {tabs-id}-tab-{name}; den Platzhalter __milled-tabs-id__ ersetzt <milled:tabs> durch seine Instanz-ID.
    Startzustand: Jedes Panel kommt mit x-cloak (versteckt bis Alpine startet); <milled:tabs> entfernt es beim Startreiter, damit
    dessen Inhalt schon vor dem Start (und ohne JavaScript) sichtbar ist.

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
    aria-labelledby="__milled-tabs-id__-tab-{{ $name }}" x-cloak
    x-show="active === @js($name)"
    {{ $attributes->class('milled-tab-panel') }}
>{{ $slot }}</div>
