{{--
    Milled – Tastenkombination

    Fasst mehrere <x-milled::kbd> zusammen, z. B. Strg + K. Entweder die Tasten als Slot oder kurz über keys.

    Props:
      keys       Tasten als Text, mit + getrennt, z. B. "mod+K" oder "Shift+Enter"; mod = Strg bzw. ⌘ je nach System
      size       sm | md (Standard: md) – Größe der Tasten aus keys
      separator  Zeichen zwischen den Tasten (Standard: keins; z. B. "+")
    Slots:
      default  die <x-milled::kbd>-Tasten (wenn keys nicht gesetzt ist)
--}}
@props(['keys' => null, 'size' => 'md', 'separator' => null])

@php
    // "mod+Shift+a" → ['mod', 'Shift', 'A']; einzelne Buchstaben groß
    $tasten = collect(explode('+', (string) $keys))
        ->map(fn ($taste) => trim($taste))
        ->filter(fn ($taste) => $taste !== '')
        ->map(fn ($taste) => mb_strlen($taste) === 1 ? mb_strtoupper($taste) : $taste)
        ->values();
@endphp

<kbd {{ $attributes->class(['milled-kbd-group', 'milled-kbd-group--plus' => $separator === '+']) }}>@if ($tasten->isNotEmpty())@foreach ($tasten as $taste)@if (strtolower($taste) === 'mod')<x-milled::kbd :mod="true" :size="$size" />@else<x-milled::kbd :size="$size">{{ $taste }}</x-milled::kbd>@endif @endforeach @else{{ $slot }}@endif</kbd>
