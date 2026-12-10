{{--
    Milled – Accordion

    Props:
      multiple   true = mehrere Einträge gleichzeitig offen (Standard: nur einer)
      indicator  Symbol rechts am Eintrag: chevron (Pfeil, Standard) | plus (Plus wird zu Minus) | none (kein Symbol)
    Einträge: <x-milled::accordion-item id="a" title="Frage" icon="bolt" :open="true">Antwort</x-milled::accordion-item>

    Slots:
      default  Einträge (accordion-item)
--}}
@props(['multiple' => false, 'indicator' => 'chevron'])

<div x-data="milledAccordion({ multiple: @js((bool) $multiple) })" {{ $attributes->class('milled-accordion') }}>{{ $slot }}</div>
