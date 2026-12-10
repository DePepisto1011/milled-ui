{{--
    Milled – Eintrag in der Command-Palette

    Props:
      href      Link-Ziel (sonst Button; Aktion per x-on:click oder wire:click)
      icon      Name eines Icons (z. B. "home")
      keywords  zusätzliche Suchbegriffe, die nicht sichtbar sind
      hint      kleiner Text rechts; für Tastenkürzel shortcut nutzen
      shortcut  Tastenkürzel rechts als Tasten, mit + getrennt, z. B. "mod+N" (mod = Strg bzw. ⌘ je nach System)
--}}
@props(['href' => null, 'icon' => null, 'keywords' => '', 'hint' => null, 'shortcut' => null])

@if ($href)
    <a href="{{ $href }}" role="option" data-milled-command-item data-keywords="{{ $keywords }}" {{ $attributes->class('milled-menu-item') }}>@if ($icon)<x-milled::icon :name="$icon" class="milled-menu-item__icon" />@endif<span>{{ $slot }}</span>@if ($hint)<span class="milled-menu-item__hint">{{ $hint }}</span>@endif@if ($shortcut)<x-milled::kbd-group :keys="$shortcut" size="sm" class="milled-menu-item__shortcut" />@endif</a>
@else
    <button type="button" role="option" data-milled-command-item data-keywords="{{ $keywords }}" {{ $attributes->class('milled-menu-item') }}>@if ($icon)<x-milled::icon :name="$icon" class="milled-menu-item__icon" />@endif<span>{{ $slot }}</span>@if ($hint)<span class="milled-menu-item__hint">{{ $hint }}</span>@endif@if ($shortcut)<x-milled::kbd-group :keys="$shortcut" size="sm" class="milled-menu-item__shortcut" />@endif</button>
@endif
