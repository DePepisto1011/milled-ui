{{--
    Milled – Tooltip

    Was: Kleine Erklärung, die bei Hover und Tastaturfokus erscheint (reines CSS, kein JavaScript).
    Props:
      text       Tooltip-Text
      placement  top | bottom (Standard: top)
    Der Inhalt (Slot) sollte ein fokussierbares Element sein (Button, Link), damit der Tooltip per Tastatur erscheint.
--}}
@props(['text', 'placement' => 'top'])

@php
    $id = 'milled-tip-'.substr(md5($text.$placement.random_int(0, PHP_INT_MAX)), 0, 8);
@endphp

<span x-data x-init="($el.querySelector('button, a[href], input, select, textarea, [tabindex]') ?? $el).setAttribute('aria-describedby', '{{ $id }}')" {{ $attributes->class(['milled-tooltip', 'milled-tooltip--bottom' => $placement === 'bottom']) }}>
    {{ $slot }}
    <span id="{{ $id }}" role="tooltip" class="milled-tooltip__bubble">{{ $text }}</span>
</span>
