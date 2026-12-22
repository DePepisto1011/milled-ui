{{--
    Milled - Eintrag in der Command-Palette

    Eine Zeile der Liste (gemeinsame Klasse milled-row). Kein eigener Tab-Stopp: die Auswahl läuft über Pfeiltasten und
    aria-activedescendant am Suchfeld, die Maus wählt beim Darüberfahren mit.

    Props:
      href      Link-Ziel (sonst Button; Aktion per x-on:click oder wire:click)
      icon      Name eines Icons (z. B. "home")
      keywords  zusätzliche Suchbegriffe, die nicht sichtbar sind
      hint      kleiner Text rechts; für Tastenkürzel shortcut nutzen
      shortcut  Tastenkürzel rechts als Tasten, mit + getrennt, z. B. "mod+N" (mod = Strg bzw. ⌘ je nach System)
--}}
@props(['href' => null, 'icon' => null, 'keywords' => '', 'hint' => null, 'shortcut' => null])

@php($tag = $href ? 'a' : 'button')
<{{ $tag }} @if ($href) href="{{ $href }}" @else type="button" @endif role="option" aria-selected="false" tabindex="-1" data-milled-command-item data-keywords="{{ $keywords }}" {{ $attributes->class(['milled-row', 'milled-menu-item']) }}>@if ($icon)<milled:icon :name="$icon" class="milled-menu-item__icon" />@endif<span class="milled-menu-item__label">{{ $slot }}</span>@if ($hint)<span class="milled-menu-item__hint">{{ $hint }}</span>@endif @if ($shortcut)<milled:kbd-group :keys="$shortcut" size="sm" class="milled-menu-item__shortcut" />@endif</{{ $tag }}>
