{{--
    Milled – Tastenkombination

    Fasst mehrere <milled:kbd> zusammen, z. B. Strg + K. Entweder die Tasten als Slot oder kurz über keys.

    Props:
      keys       Tasten als Text, mit + getrennt, z. B. "mod+K" oder "Shift+Enter"; mod = Strg bzw. ⌘ je nach System
      size       xs | sm | md (Standard: md) – Größe der Tasten aus keys
      separator  Text zwischen den Tasten aus keys, z. B. "+", "/" oder "dann" (Standard: keiner). Mit Tasten im Slot wirkt nur "+".
    Slots:
      default  die <milled:kbd>-Tasten (wenn keys nicht gesetzt ist)
--}}
@props(['keys' => null, 'size' => 'md', 'separator' => null])

@php
    // "mod+Shift+a" → ['mod', 'Shift', 'A']; einzelne Buchstaben groß
    $tasten = collect(explode('+', (string) $keys))
        ->map(fn ($taste) => trim($taste))
        ->filter(fn ($taste) => $taste !== '')
        ->map(fn ($taste) => mb_strlen($taste) === 1 ? mb_strtoupper($taste) : $taste)
        ->values();
    $separator = is_string($separator) && trim($separator) !== '' ? trim($separator) : null;
@endphp

<kbd {{ $attributes->class(['milled-kbd-group', 'milled-kbd-group--plus' => $tasten->isEmpty() && $separator === '+']) }}>@if ($tasten->isNotEmpty())@foreach ($tasten as $taste)@if (! $loop->first && $separator)<span class="milled-kbd-group__sep" aria-hidden="true">{{ $separator }}</span>@endif @if (strtolower($taste) === 'mod')<milled:kbd :mod="true" :size="$size" />@else<milled:kbd :size="$size">{{ $taste }}</milled:kbd>@endif @endforeach @else{{ $slot }}@endif</kbd>
