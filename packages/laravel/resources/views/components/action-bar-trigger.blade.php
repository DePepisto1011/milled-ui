{{--
    Milled - Auslöser für Action Bar

    Was: Umschließt einen Knopf (oder Link) und öffnet, schließt oder wechselt die Action Bar mit diesem Namen. Der Auslöser kennt nur den Namen,
         die Leiste hat nur den Namen (name="…").
    Warum: Kürzer als x-data x-on:click="$dispatch('milled-action-bar', …)"; der umschlossene Knopf bleibt das eigentliche Bedienelement (Tastatur,
           Fokus), der Umschlag erzeugt keine eigene Box (display: contents). Ein Link im Umschlag folgt seiner Adresse nicht. Nur für Leisten
           ohne table (mit table entscheidet die Auswahl der Tabelle). Der erste Knopf bekommt im Server-HTML aria-controls (id der Leiste
           milled-action-bar-{name}) und beim Wechseln (toggle) aria-expanded, das dem Ereignis milled-action-bar-state der Leiste folgt.

    Beispiel:
      <milled:action-bar-trigger name="fotos"><milled:button>Leiste öffnen</milled:button></milled:action-bar-trigger>
      <milled:action-bar name="fotos">…</milled:action-bar>

    Props:
      name    Name der Leiste, die gesteuert wird (wie name="…" an <milled:action-bar>)
      action  open | close | toggle (Standard: open)

    Slots:
      default  der Knopf oder Link
--}}
@props(['name', 'action' => 'open'])

@php
    $open = match ($action) {
        'close' => false,
        'toggle' => null,
        default => true,
    };
    $slug = \Illuminate\Support\Str::slug((string) $name);
    // ARIA im Server-HTML (Vertrag 3.3): aria-controls immer, aria-expanded nur beim Wechseln (per x-bind aus milled-action-bar-state)
    $aria = ($slug !== '' ? ' aria-controls="milled-action-bar-'.e($slug).'"' : '')
        .($open === null ? ' aria-expanded="false" x-bind:aria-expanded="milledExpanded ? \'true\' : \'false\'"' : '');
    $trigger = preg_replace_callback('/<(button|a)(?=[\s>])((?:\s+[^\s=>\/"\']+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]+))?)*)/i', fn (array $tag): string => preg_match('/\saria-controls\s*=/i', $tag[2]) ? $tag[0] : '<'.$tag[1].$aria.$tag[2], (string) $slot, 1);
@endphp

<span
    x-data="{ milledExpanded: false }"
    x-on:milled-action-bar-state.window="$event.detail?.name === @js($name) && (milledExpanded = $event.detail.open === true)"
    x-on:click="$event.target.closest('a[href]') && $event.preventDefault(); $dispatch('milled-action-bar', { name: @js($name), open: @js($open) })"
    {{ $attributes->class('milled-trigger') }}
>{!! $trigger !!}</span>
