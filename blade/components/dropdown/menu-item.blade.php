{{--
    Milled – Menüeintrag (für Dropdown und Context-Menu)

    Props:
      href    wenn gesetzt, wird ein Link statt eines Buttons erzeugt
      icon    Name eines Icons (z. B. "trash"), wird vor dem Text angezeigt
      type    Button-Typ ohne href (Standard: button; submit z. B. zum Abmelden in einem Formular)
      danger  true = rote Darstellung für destruktive Aktionen
      hint    kleiner Text rechts (z. B. eine Anzahl); für Tastenkürzel shortcut nutzen
      shortcut  Tastenkürzel rechts als Tasten, mit + getrennt, z. B. "mod+N" (mod = Strg bzw. ⌘ je nach System)
--}}
@props(['href' => null, 'icon' => null, 'danger' => false, 'hint' => null, 'shortcut' => null])

@php
    $classes = \Illuminate\Support\Arr::toCssClasses(['milled-menu-item', 'milled-menu-item--danger' => (bool) $danger]);
@endphp

@if ($href)
    <a href="{{ $href }}" role="menuitem" tabindex="-1" {{ $attributes->class($classes) }}>@if ($icon)<x-milled::icon :name="$icon" class="milled-menu-item__icon" />@endif<span>{{ $slot }}</span>@if ($hint)<span class="milled-menu-item__hint">{{ $hint }}</span>@endif@if ($shortcut)<x-milled::kbd-group :keys="$shortcut" size="sm" class="milled-menu-item__shortcut" />@endif</a>
@else
    <button role="menuitem" tabindex="-1" {{ $attributes->class($classes)->merge(['type' => 'button']) }}>@if ($icon)<x-milled::icon :name="$icon" class="milled-menu-item__icon" />@endif<span>{{ $slot }}</span>@if ($hint)<span class="milled-menu-item__hint">{{ $hint }}</span>@endif@if ($shortcut)<x-milled::kbd-group :keys="$shortcut" size="sm" class="milled-menu-item__shortcut" />@endif</button>
@endif
