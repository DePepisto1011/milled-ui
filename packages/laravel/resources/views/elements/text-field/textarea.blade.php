{{--
    Milled - Textarea (mehrzeiliges Textfeld)

    Weitere Attribute (name, placeholder, wire:model …) landen auf dem textarea.

    Props:
      size     xs | sm | md | lg | xl (Standard: md) - Schrift und seitlicher Innenabstand wie beim Input derselben Größe,
               Mindesthöhe drei Zeilen
      variant  filled | outline (Standard: filled = getönte Fläche; outline = helle Fläche mit Rahmen)
      invalid  true = roter Rahmen und aria-invalid
    Slots:
      default  Vorbelegter Text
--}}
@props(['size' => 'md', 'variant' => 'filled', 'invalid' => false])

@php
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'md';
    $variant = $variant === 'outline' ? 'outline' : 'filled';
@endphp

<textarea {{ $attributes->class(['milled-textarea', "milled-textarea--{$size}" => $size !== 'md', 'milled-textarea--outline' => $variant === 'outline'])->merge(['aria-invalid' => $invalid ? 'true' : null]) }}>{{ $slot }}</textarea>
