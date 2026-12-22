{{--
    Milled - Auslöser für Action Bar

    Was: Umschließt einen Knopf (oder Link) und öffnet, schließt oder wechselt die Action Bar mit diesem Namen. Der Auslöser kennt nur den Namen,
         die Leiste hat nur den Namen (name="…").
    Warum: Kürzer als x-data x-on:click="$dispatch('milled-action-bar', …)"; der umschlossene Knopf bleibt das eigentliche Bedienelement (Tastatur,
           Fokus), der Umschlag erzeugt keine eigene Box (display: contents). Ein Link im Umschlag folgt seiner Adresse nicht. Nur für Leisten
           ohne table (mit table entscheidet die Auswahl der Tabelle).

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
@endphp

<span
    x-data
    x-on:click="$event.target.closest('a[href]') && $event.preventDefault(); $dispatch('milled-action-bar', { name: @js($name), open: @js($open) })"
    {{ $attributes->class('contents') }}
>{{ $slot }}</span>
