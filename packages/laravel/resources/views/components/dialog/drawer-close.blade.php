{{--
    Milled - Schließen-Auslöser für Drawer

    Was: Umschließt einen Knopf (oder Link), der den Drawer schließt. Innerhalb des Fensters braucht er keinen Namen: er schließt das Fenster,
         in dem er steht. Mit name schließt er einen anderen Drawer (auch von außerhalb).
    Warum: Kürzer als x-data x-on:click="$dispatch('milled-close', …)"; der umschlossene Knopf bleibt das Bedienelement, der Umschlag erzeugt keine
           eigene Box (display: contents).

    Beispiel:
      <x-slot:footer><milled:drawer-close><milled:button variant="ghost">Abbrechen</milled:button></milled:drawer-close></x-slot:footer>

    Props:
      name  Name des Drawers, das geschlossen wird (ohne Angabe: das Fenster, in dem der Knopf steht)
    Slots: Standard = der Knopf (oder Link).

    Slots:
      default  der Knopf oder Link
--}}
@props(['name' => null])

<span
    x-data
    x-on:click="$event.target.closest('a[href]') && $event.preventDefault(); @if ($name) $dispatch('milled-close', { name: @js($name), type: 'drawer' }) @else $dispatch('milled-overlay-close') @endif"
    {{ $attributes->class('milled-trigger') }}
>{{ $slot }}</span>
