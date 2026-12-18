{{--
    Milled - Auslöser für Befehlspalette

    Was: Umschließt einen Knopf (oder Link) und öffnet die Befehlspalette (<milled:command>). Der Auslöser kennt nur den Namen, die Palette hat nur den Namen (name="…").
    Warum: Kürzer als x-data x-on:click="$dispatch('milled-open', …)"; der umschlossene Knopf bleibt das eigentliche Bedienelement (Tastatur, Fokus),
           der Umschlag erzeugt keine eigene Box (display: contents) und markiert den Knopf mit aria-haspopup="dialog". Ein Link im Umschlag folgt
           seiner Adresse nicht, sondern öffnet das Fenster. Er öffnet nur Paletten, keine anderen Overlays mit demselben Namen.
    Aus PHP: $this->dispatch('milled-open', name: '…', type: 'command') oder mit dem Trait Milled\Concerns\ControlsOverlays.

    Beispiel:
      <milled:command-trigger><milled:button variant="outline">Befehle</milled:button></milled:command-trigger>
      <milled:command />

    Props:
      name  Name der Palette, falls mehrere auf einer Seite sind (wie name="…" an <milled:command>); ohne Angabe die Palette ohne Namen
    Slots: Standard = der Knopf (oder Link).

    Slots:
      default  der Knopf oder Link
--}}
@props(['name' => null])

<span
    x-data
    x-init="$el.querySelector('button, a[href], [role=button]')?.setAttribute('aria-haspopup', 'dialog')"
    x-on:click="$event.target.closest('a[href]') && $event.preventDefault(); $dispatch('milled-open', { name: @js($name ?? 'command'), type: 'command' })"
    {{ $attributes->class('contents') }}
>{{ $slot }}</span>
