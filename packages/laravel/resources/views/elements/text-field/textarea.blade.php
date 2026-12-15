{{--
    Milled – Textarea (mehrzeiliges Textfeld)

    Weitere Attribute (name, placeholder, wire:model …) landen auf dem textarea.

    Props:
      invalid  true = roter Rahmen und aria-invalid
    Slots:
      default  Vorbelegter Text
--}}
@props(['invalid' => false])

<textarea {{ $attributes->class('milled-textarea')->merge(['aria-invalid' => $invalid ? 'true' : null]) }}>{{ $slot }}</textarea>
