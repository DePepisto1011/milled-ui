{{--
    Milled - Auslöser für Modal

    Was: Umschließt einen Knopf (oder Link) und öffnet das Modal. Der Auslöser kennt nur den Namen, das Modal hat nur den Namen (name="…").
    Warum: Kürzer als x-data x-on:click="$dispatch('milled-open', …)"; der umschlossene Knopf bleibt das eigentliche Bedienelement (Tastatur, Fokus),
           der Umschlag erzeugt keine eigene Box (display: contents) und markiert den Knopf mit aria-haspopup="dialog". Ein Link im Umschlag folgt
           seiner Adresse nicht, sondern öffnet das Fenster. Er öffnet nur Modals, keine anderen Overlays mit demselben Namen.
    Aus PHP: $this->dispatch('milled-open', name: '…', type: 'modal') oder mit dem Trait Milled\Concerns\ControlsOverlays.

    Beispiel:
      <milled:modal-trigger name="projekt"><milled:button>Projekt anlegen</milled:button></milled:modal-trigger>
      <milled:modal name="projekt" title="Neues Projekt">…</milled:modal>

    Props:
      name  Name des Modals, der geöffnet wird (wie name="…" an <milled:modal>)
    Slots: Standard = der Knopf (oder Link).

    Slots:
      default  der Knopf oder Link
--}}
@props(['name'])

<span
    x-data
    x-init="$el.querySelector('button, a[href], [role=button]')?.setAttribute('aria-haspopup', 'dialog')"
    x-on:click="$event.target.closest('a[href]') && $event.preventDefault(); $dispatch('milled-open', { name: @js($name), type: 'modal' })"
    {{ $attributes->class('contents') }}
>{{ $slot }}</span>
