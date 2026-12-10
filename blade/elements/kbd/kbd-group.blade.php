{{--
    Milled – Tastenkombination

    Fasst mehrere <x-milled::kbd> zusammen, z. B. Strg + K.

    Props:
      separator  Zeichen zwischen den Tasten (Standard: keins; z. B. "+")
    Slots:
      default  die <x-milled::kbd>-Tasten
--}}
@props(['separator' => null])

<kbd {{ $attributes->class(['milled-kbd-group', 'milled-kbd-group--plus' => $separator === '+']) }}>{{ $slot }}</kbd>