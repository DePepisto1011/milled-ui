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
      name      Name des Modals, der geöffnet wird (wie name="…" an <milled:modal>)
      controls  id des Dialogs für aria-controls am Knopf (Standard: milled-modal-{name}, die feste ID des Modals aus dem Namen;
                nur nötig, wenn er ein eigenes id-Attribut hat; false = ohne aria-controls, Befund C3-18)
    Slots: Standard = der Knopf (oder Link).

    Slots:
      default  der Knopf oder Link
--}}
@props(['name', 'controls' => null])

@php
    // ARIA steht im Server-HTML (Vertrag 3.3): der erste Knopf oder Link im Slot bekommt aria-haspopup, aria-expanded
    // (per x-bind aus dem Ereignis milled-overlay-state) und aria-controls. Ohne controls gilt die feste ID, die der Dialog aus seinem
    // Namen bildet (milled-modal-{slug}, gleiche Regel wie dort)
    $slug = \Illuminate\Support\Str::slug((string) $name);
    $controls = match (true) {
        $controls === false || $controls === 'false' => null,
        filled($controls) => (string) $controls,
        default => $slug !== '' ? 'milled-modal-'.$slug : null,
    };
    $aria = ' aria-haspopup="dialog" aria-expanded="false" x-bind:aria-expanded="milledExpanded ? \'true\' : \'false\'"'.($controls ? ' aria-controls="'.e($controls).'"' : '');
    // Nur der erste Knopf oder Link; bringt er schon aria-haspopup mit, bleibt er unverändert
    $trigger = preg_replace_callback('/<(button|a)(?=[\s>])((?:\s+[^\s=>\/"\']+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]+))?)*)/i', fn (array $tag): string => preg_match('/\saria-haspopup\s*=/i', $tag[2]) ? $tag[0] : '<'.$tag[1].$aria.$tag[2], (string) $slot, 1);
@endphp

<span
    x-data="milledOverlayTrigger({ name: @js($name), type: 'modal' })"
    x-on:milled-overlay-state.window="onState($event)"
    x-on:click="$event.target.closest('a[href]') && $event.preventDefault(); $dispatch('milled-open', { name: @js($name), type: 'modal' })"
    {{ $attributes->class('milled-trigger') }}
>{!! $trigger !!}</span>
