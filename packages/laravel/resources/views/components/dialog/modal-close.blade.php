{{--
    Milled - Schließen-Auslöser für Modal

    Was: Umschließt einen Knopf (oder Link), der das Modal schließt. Innerhalb des Fensters braucht er keinen Namen: er schließt das Fenster,
         in dem er steht. Mit name schließt er ein anderes Modal (auch von außerhalb).
    Warum: Kürzer als x-data x-on:click="$dispatch('milled-close', …)"; der umschlossene Knopf bleibt das Bedienelement, der Umschlag erzeugt keine
           eigene Box (display: contents).

    Beispiel:
      <x-slot:footer><milled:modal-close><milled:button variant="ghost">Abbrechen</milled:button></milled:modal-close></x-slot:footer>

    Props:
      name  Name des Modals, das geschlossen wird (ohne Angabe: das Fenster, in dem der Knopf steht)
    Slots: Standard = der Knopf (oder Link).

    Slots:
      default  der Knopf oder Link
--}}
@props(['name' => null])

<span
    x-data
    x-on:click="$event.target.closest('a[href]') && $event.preventDefault(); @if ($name) $dispatch('milled-close', { name: @js($name), type: 'modal' }) @else $dispatch('milled-overlay-close') @endif"
    {{ $attributes->class('milled-trigger') }}
>{{ $slot }}</span>
