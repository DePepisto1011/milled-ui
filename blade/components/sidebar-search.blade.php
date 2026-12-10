{{--
    Milled – Suche in der Sidebar

    Ein Suchfeld-ähnlicher Knopf, der die Command-Palette öffnet (Ereignis milled-command-open). Dafür muss irgendwo
    <x-milled::command> eingebaut sein. Eingeklappt bleibt nur das Symbol.

    Props:
      placeholder  Beschriftung (Standard: Suchen …)
--}}
@props(['placeholder' => 'Suchen …'])

<button type="button" x-data x-on:click="$dispatch('milled-command-open')" {{ $attributes->class('milled-sidebar-search') }}>
    <x-milled::icon name="magnifying-glass" class="size-4 shrink-0" />
    <span class="milled-collapse-hide">{{ $placeholder }}</span>
    <kbd class="milled-collapse-hide milled-sidebar-search__key">Strg K</kbd>
</button>