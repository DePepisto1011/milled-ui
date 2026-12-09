{{--
    Milled – Accordion

    Props:
      multiple  true = mehrere Einträge gleichzeitig offen (Standard: nur einer)
    Einträge: <x-milled::accordion-item id="a" title="Frage" :open="true">Antwort</x-milled::accordion-item>
--}}
@props(['multiple' => false])

<div x-data="milledAccordion({ multiple: @js((bool) $multiple) })" {{ $attributes->class('milled-accordion') }}>{{ $slot }}</div>
