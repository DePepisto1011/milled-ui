{{--
    Milled - Auslöser für Drawer

    Was: Umschließt einen Knopf (oder Link) und öffnet den Drawer. Der Auslöser kennt nur den Namen, der Drawer hat nur den Namen (name="…").
    Warum: Kürzer als x-data x-on:click="$dispatch('milled-open', …)"; der umschlossene Knopf bleibt das eigentliche Bedienelement (Tastatur, Fokus),
           der Umschlag erzeugt keine eigene Box (display: contents) und markiert den Knopf mit aria-haspopup="dialog". Ein Link im Umschlag folgt
           seiner Adresse nicht, sondern öffnet das Fenster. Er öffnet nur Drawer, keine anderen Overlays mit demselben Namen.
    Aus PHP: $this->dispatch('milled-open', name: '…', type: 'drawer') oder mit dem Trait Milled\Concerns\ControlsOverlays.

    Beispiel:
      <milled:drawer-trigger name="warenkorb"><milled:button>Warenkorb</milled:button></milled:drawer-trigger>
      <milled:drawer name="warenkorb" title="Warenkorb">…</milled:drawer>

    Props:
      name  Name des Drawers, der geöffnet wird (wie name="…" an <milled:drawer>)
    Slots: Standard = der Knopf (oder Link).

    Slots:
      default  der Knopf oder Link
--}}
@props(['name'])

<span
    x-data
    x-init="$el.querySelector('button, a[href], [role=button]')?.setAttribute('aria-haspopup', 'dialog')"
    x-on:click="$event.target.closest('a[href]') && $event.preventDefault(); $dispatch('milled-open', { name: @js($name), type: 'drawer' })"
    {{ $attributes->class('contents') }}
>{{ $slot }}</span>
