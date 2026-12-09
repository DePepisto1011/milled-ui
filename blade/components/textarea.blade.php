{{-- Milled – Mehrzeiliges Textfeld. Props: invalid (roter Rahmen). Weitere Attribute landen auf dem <textarea>. --}}
@props(['invalid' => false])

<textarea {{ $attributes->class('milled-textarea')->merge(['aria-invalid' => $invalid ? 'true' : null]) }}>{{ $slot }}</textarea>
