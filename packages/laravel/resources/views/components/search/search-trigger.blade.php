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
      name      Name der Suche, falls mehrere auf einer Seite sind (wie name="…" an <milled:search>); ohne Angabe die Suche ohne Namen
      controls  id des Dialogs (aria-controls am Knopf, optional)
    Slots: Standard = der Knopf (oder Link).

    Slots:
      default  der Knopf oder Link
--}}
@props(['name' => null, 'controls' => null])

@php
    // ARIA steht im Server-HTML (Vertrag 3.3): der erste Knopf oder Link im Slot bekommt aria-haspopup, aria-expanded
    // (per x-bind aus dem Ereignis milled-overlay-state) und, falls bekannt, aria-controls
    $aria = ' aria-haspopup="dialog" aria-expanded="false" x-bind:aria-expanded="milledExpanded ? \'true\' : \'false\'"'.($controls ? ' aria-controls="'.e($controls).'"' : '');
    // Nur der erste Knopf oder Link; bringt er schon aria-haspopup mit, bleibt er unverändert
    $trigger = preg_replace_callback('/<(button|a)(?=[\s>])((?:\s+[^\s=>\/"\']+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]+))?)*)/i', fn (array $tag): string => preg_match('/\saria-haspopup\s*=/i', $tag[2]) ? $tag[0] : '<'.$tag[1].$aria.$tag[2], (string) $slot, 1);
@endphp

<span
    x-data="milledOverlayTrigger({ name: @js($name ?? 'search'), type: 'search' })"
    x-on:milled-overlay-state.window="onState($event)"
    x-on:click="$event.target.closest('a[href]') && $event.preventDefault(); $dispatch('milled-open', { name: @js($name ?? 'search'), type: 'search' })"
    {{ $attributes->class('milled-trigger') }}
>{!! $trigger !!}</span>
