{{--
    Milled - Menüeintrag (für Dropdown und Context-Menu)

    Eine Zeile im Menü (gemeinsame Klasse milled-row: 32 px hoch, Hover, Fokus-Ring innen, Sperre).

    Props:
      href      wenn gesetzt, wird ein Link statt eines Buttons erzeugt
      icon      Name eines Icons (z. B. "trash"), wird vor dem Text angezeigt
      type      Button-Typ ohne href (Standard: button; submit z. B. zum Abmelden in einem Formular)
      disabled  true = gesperrt: Button mit disabled, Link mit aria-disabled ohne href; die Pfeiltasten überspringen ihn
      danger    true = rote Darstellung für destruktive Aktionen
      hint      kleiner Text rechts (z. B. eine Anzahl); für Tastenkürzel shortcut nutzen
      shortcut  Tastenkürzel rechts als Tasten, mit + getrennt, z. B. "mod+N" (mod = Strg bzw. ⌘ je nach System)
--}}
@props(['href' => null, 'icon' => null, 'type' => 'button', 'disabled' => false, 'danger' => false, 'hint' => null, 'shortcut' => null])

@php
    $disabled = \Milled\Props::bool($disabled);
    $danger = \Milled\Props::bool($danger);
    $tag = $href ? 'a' : 'button';
    $type = in_array($type, ['button', 'submit', 'reset'], true) ? $type : 'button';
    $classes = \Illuminate\Support\Arr::toCssClasses(['milled-row', 'milled-menu-item', 'milled-menu-item--danger' => $danger]);
@endphp

<{{ $tag }} @if ($href && ! $disabled) href="{{ $href }}" @endif @if (! $href) type="{{ $type }}" @endif @if ($disabled) @if ($href) aria-disabled="true" @else disabled @endif @endif role="menuitem" tabindex="-1" {{ $attributes->class($classes) }}>@if ($icon)<milled:icon :name="$icon" class="milled-menu-item__icon" />@endif<span class="milled-menu-item__label" data-milled-label>{{ $slot }}</span>@if ($hint)<span class="milled-menu-item__hint">{{ $hint }}</span>@endif @if ($shortcut)<milled:kbd-group :keys="$shortcut" size="sm" class="milled-menu-item__shortcut" />@endif</{{ $tag }}>
