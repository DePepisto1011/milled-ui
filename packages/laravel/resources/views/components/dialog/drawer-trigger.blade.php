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
      name      Name des Drawers, der geöffnet wird (wie name="…" an <milled:drawer>)
      controls  id des Dialogs für aria-controls am Knopf (Standard: milled-drawer-{name}, die feste ID des Drawers aus dem Namen;
                nur nötig, wenn er ein eigenes id-Attribut hat; false = ohne aria-controls, Befund C3-21)
    Slots: Standard = der Knopf (oder Link).

    Slots:
      default  der Knopf oder Link
--}}
@props(['name', 'controls' => null])

@php
    // ARIA steht im Server-HTML (Vertrag 3.3): der erste Knopf oder Link im Slot bekommt aria-haspopup, aria-expanded
    // (per x-bind aus dem Ereignis milled-overlay-state) und aria-controls. Ohne controls gilt die feste ID, die der Dialog aus seinem
    // Namen bildet (milled-drawer-{slug}, gleiche Regel wie dort)
    $slug = \Illuminate\Support\Str::slug((string) $name);
    $controls = match (true) {
        $controls === false || $controls === 'false' => null,
        filled($controls) => (string) $controls,
        default => $slug !== '' ? 'milled-drawer-'.$slug : null,
    };
    $aria = ' aria-haspopup="dialog" aria-expanded="false" x-bind:aria-expanded="milledExpanded ? \'true\' : \'false\'"'.($controls ? ' aria-controls="'.e($controls).'"' : '');
    // Nur der erste Knopf oder Link; bringt er schon aria-haspopup mit, bleibt er unverändert
    $trigger = preg_replace_callback('/<(button|a)(?=[\s>])((?:\s+[^\s=>\/"\']+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]+))?)*)/i', fn (array $tag): string => preg_match('/\saria-haspopup\s*=/i', $tag[2]) ? $tag[0] : '<'.$tag[1].$aria.$tag[2], (string) $slot, 1);
@endphp

<span
    x-data="milledOverlayTrigger({ name: @js($name), type: 'drawer' })"
    x-on:milled-overlay-state.window="onState($event)"
    x-on:click="$event.target.closest('a[href]') && $event.preventDefault(); $dispatch('milled-open', { name: @js($name), type: 'drawer' })"
    {{ $attributes->class('milled-trigger') }}
>{!! $trigger !!}</span>
