{{--
    Milled – Eingabefeld

    Props:
      type     text | email | password | number | … (Standard: text)
      size     xs | sm | md | lg (Standard: md) – Höhe 24/32/40/48/56 px, gleich wie Buttons derselben Größe
      variant  filled | outline (Standard: filled = getönte Fläche; outline = weiße Fläche mit Rahmen)
      invalid  true = roter Rahmen und aria-invalid
    Schreibgeschützt (readonly) und deaktiviert (disabled) werden als normale Attribute gesetzt und sehen eigenständig aus.
    Alle weiteren Attribute (name, id, wire:model, placeholder …) landen direkt auf dem <input>.
--}}
@props(['type' => 'text', 'size' => 'md', 'variant' => 'filled', 'invalid' => false])

@php
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'md';
    $variant = $variant === 'outline' ? 'outline' : 'filled';
@endphp

<input
    type="{{ $type }}"
    {{ $attributes->class(['milled-input', "milled-input--{$size}" => $size !== 'md', 'milled-input--outline' => $variant === 'outline'])->merge(['aria-invalid' => $invalid ? 'true' : null]) }}
/>
