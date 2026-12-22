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
      name      Name der Palette, falls mehrere auf einer Seite sind (wie name="…" an <milled:command>); ohne Angabe die Palette ohne Namen
      controls  id des Dialogs (aria-controls am Knopf, optional)
      shortcut  Taste des Kurzbefehls der Palette (wie shortcut an <milled:command>, Standard: k); steht als aria-keyshortcuts am Knopf, false = keiner
    Slots: Standard = der Knopf (oder Link).

    Slots:
      default  der Knopf oder Link
--}}
@props(['name' => null, 'controls' => null, 'shortcut' => 'k'])

@php
    // ARIA steht im Server-HTML (Vertrag 3.3): der erste Knopf oder Link im Slot bekommt aria-haspopup, aria-expanded
    // (per x-bind aus dem Ereignis milled-overlay-state) und, falls bekannt, aria-controls
    // Den Kurzbefehl der Palette verrät aria-keyshortcuts (Strg bzw. Cmd plus Taste, C3-43)
    $key = in_array($shortcut, [false, 'false', '0', 0, null, ''], true) ? null : mb_strtoupper(mb_substr((string) $shortcut, 0, 1));
    $aria = ' aria-haspopup="dialog" aria-expanded="false" x-bind:aria-expanded="milledExpanded ? \'true\' : \'false\'"'.($controls ? ' aria-controls="'.e($controls).'"' : '').($key ? ' aria-keyshortcuts="'.e('Control+'.$key.' Meta+'.$key).'"' : '');
    // Nur der erste Knopf oder Link; bringt er schon aria-haspopup mit, bleibt er unverändert
    $trigger = preg_replace_callback('/<(button|a)(?=[\s>])((?:\s+[^\s=>\/"\']+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]+))?)*)/i', fn (array $tag): string => preg_match('/\saria-haspopup\s*=/i', $tag[2]) ? $tag[0] : '<'.$tag[1].$aria.$tag[2], (string) $slot, 1);
@endphp

<span
    x-data="milledOverlayTrigger({ name: @js($name ?? 'command'), type: 'command' })"
    x-on:milled-overlay-state.window="onState($event)"
    x-on:click="$event.target.closest('a[href]') && $event.preventDefault(); $dispatch('milled-open', { name: @js($name ?? 'command'), type: 'command' })"
    {{ $attributes->class('milled-trigger') }}
>{!! $trigger !!}</span>
