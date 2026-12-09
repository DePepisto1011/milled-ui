{{--
    Milled – Auswahlliste (natives <select>, daher voll tastatur- und mobiltauglich)

    Props:
      size     sm | md | lg
      invalid  true = roter Rahmen
    Die <option>-Elemente kommen als Inhalt (Slot).
--}}
@props(['size' => 'md', 'invalid' => false])

@php
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
@endphp

<select {{ $attributes->class(['milled-select', "milled-select--{$size}" => $size !== 'md'])->merge(['aria-invalid' => $invalid ? 'true' : null]) }}>{{ $slot }}</select>
