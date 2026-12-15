{{--
    Milled – Suchfeld (Auslöser der Command-Palette)

    Sieht aus wie ein Suchfeld: Lupe, kurze Beschriftung und das Tastenkürzel (Strg K bzw. ⌘ K). Ein Klick öffnet die
    Command-Palette (Ereignis milled-command-open) oder, mit event="search", die Suche (milled-search-open). Dafür muss
    irgendwo <milled:command> bzw. <milled:search> eingebaut sein.
    In der eingeklappten Sidebar bleibt nur die Lupe.

    Props:
      placeholder  Beschriftung (Standard: Suchen)
      target       Name der Palette bzw. Suche, falls mehrere auf der Seite sind (name="…")
      event        command | search: öffnet die Command-Palette oder die Suche (Standard: command)
      shortcut     Taste, die mit Strg/⌘ angezeigt wird (Standard: K); false = kein Kürzel anzeigen
--}}
@props(['placeholder' => __('milled::milled.common.search'), 'target' => null, 'shortcut' => 'K', 'event' => 'command'])

@php
    $eventName = $event === 'search' ? 'milled-search-open' : 'milled-command-open';
@endphp

<button
    type="button"
    x-data
    x-on:click="$dispatch('{{ $eventName }}'{{ $target ? ", '".$target."'" : '' }})"
    {{ $attributes->class('milled-sidebar-search') }}
>
    <milled:icon name="magnifying-glass" class="size-4 shrink-0" />
    <span class="milled-collapse-hide">{{ $placeholder }}</span>
    @if ($shortcut)
        <milled:kbd-group class="milled-sidebar-search__key milled-collapse-hide" aria-hidden="true">
            <milled:kbd :mod="true" size="sm" />
            <milled:kbd size="sm">{{ strtoupper($shortcut) }}</milled:kbd>
        </milled:kbd-group>
    @endif
</button>