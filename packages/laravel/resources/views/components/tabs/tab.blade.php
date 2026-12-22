{{--
    Milled - Reiter in der Reiterleiste

    IDs: {tabs-id}-tab-{name} und {tabs-id}-panel-{name}; den Platzhalter __milled-tabs-id__ ersetzt <milled:tabs> durch seine Instanz-ID.
    Startzustand: Jeder Reiter kommt als nicht gewählt aus dem Server (aria-selected="false", tabindex="-1"); <milled:tabs>
    setzt den Startreiter direkt im HTML auf gewählt, Alpine bindet danach per x-bind.

    Props:
      name      Eindeutiger Name innerhalb der Reiterleiste; muss zum tab-panel passen
      disabled  true = nicht wählbar (wird bei den Pfeiltasten übersprungen)
    Slots:
      default  Beschriftung
--}}
@props(['name', 'disabled' => false])

<button
    type="button"
    role="tab"
    id="__milled-tabs-id__-tab-{{ $name }}"
    aria-controls="__milled-tabs-id__-panel-{{ $name }}" aria-selected="false" tabindex="-1"
    data-milled-tab="{{ $name }}"
    x-bind:aria-selected="active === @js($name) ? 'true' : 'false'"
    x-bind:tabindex="active === @js($name) ? 0 : -1"
    x-on:click="select(@js($name))"
    @disabled(\Milled\Props::bool($disabled))
    {{ $attributes->class('milled-tab') }}
>{{ $slot }}</button>
