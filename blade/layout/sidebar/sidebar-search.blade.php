{{--
    Milled – Suchfeld (Auslöser der Command-Palette)

    Sieht aus wie ein Suchfeld: Lupe, kurze Beschriftung und das Tastenkürzel (Strg K bzw. ⌘ K). Ein Klick öffnet die
    Command-Palette (Ereignis milled-command-open). Dafür muss irgendwo <x-milled::command> eingebaut sein.
    In der eingeklappten Sidebar bleibt nur die Lupe.

    Props:
      placeholder  Beschriftung (Standard: Suchen)
      target       Name der Palette, falls mehrere auf der Seite sind (<x-milled::command name="…">)
      shortcut     Taste, die mit Strg/⌘ angezeigt wird (Standard: K); false = kein Kürzel anzeigen
--}}
@props(['placeholder' => 'Suchen', 'target' => null, 'shortcut' => 'K'])

<button
    type="button"
    x-data
    x-on:click="$dispatch('milled-command-open'{{ $target ? ", '".$target."'" : '' }})"
    {{ $attributes->class('milled-sidebar-search') }}
>
    <x-milled::icon name="magnifying-glass" class="size-4 shrink-0" />
    <span class="milled-collapse-hide">{{ $placeholder }}</span>
    @if ($shortcut)
        <x-milled::kbd-group class="milled-sidebar-search__key milled-collapse-hide" aria-hidden="true">
            <x-milled::kbd :mod="true" size="sm" />
            <x-milled::kbd size="sm">{{ strtoupper($shortcut) }}</x-milled::kbd>
        </x-milled::kbd-group>
    @endif
</button>