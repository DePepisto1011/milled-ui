{{--
    Milled - Auslöser für Such-Overlay

    Was: Umschließt einen Knopf (oder Link) und öffnet das Such-Overlay (<milled:search>). Der Auslöser kennt nur den Namen, die Suche hat nur den Namen (name="…").
    Warum: Kürzer als x-data x-on:click="$dispatch('milled-open', …)"; der umschlossene Knopf bleibt das eigentliche Bedienelement (Tastatur, Fokus),
           der Umschlag erzeugt keine eigene Box (display: contents) und markiert den Knopf mit aria-haspopup="dialog". Ein Link im Umschlag folgt
           seiner Adresse nicht, sondern öffnet das Fenster. Er öffnet nur Suchen, keine anderen Overlays mit demselben Namen.
    Aus PHP: $this->dispatch('milled-open', name: '…', type: 'search') oder mit dem Trait Milled\Concerns\ControlsOverlays.

    Beispiel:
      <milled:search-trigger><milled:button variant="ghost">Suchen</milled:button></milled:search-trigger>
      <milled:search :items="$treffer" />

    Props:
      name  Name der Suche, falls mehrere auf einer Seite sind (wie name="…" an <milled:search>); ohne Angabe die Suche ohne Namen
    Slots: Standard = der Knopf (oder Link).

    Slots:
      default  der Knopf oder Link
--}}
@props(['name' => null])

<span
    x-data
    x-init="$el.querySelector('button, a[href], [role=button]')?.setAttribute('aria-haspopup', 'dialog')"
    x-on:click="$event.target.closest('a[href]') && $event.preventDefault(); $dispatch('milled-open', { name: @js($name ?? 'search'), type: 'search' })"
    {{ $attributes->class('contents') }}
>{{ $slot }}</span>
