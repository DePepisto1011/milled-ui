{{--
    Milled – Eingabefeld

    Props:
      type     text | email | password | number | … (Standard: text)
      size     sm | md | lg (Standard: md)
      invalid  true = roter Rahmen und aria-invalid
    Alle weiteren Attribute (name, id, wire:model, placeholder …) landen direkt auf dem <input>.
--}}
@props(['type' => 'text', 'size' => 'md', 'invalid' => false])

@php
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
@endphp

<input
    type="{{ $type }}"
    {{ $attributes->class(['milled-input', "milled-input--{$size}" => $size !== 'md'])->merge(['aria-invalid' => $invalid ? 'true' : null]) }}
/>
