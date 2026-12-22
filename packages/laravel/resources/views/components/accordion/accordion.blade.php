{{--
    Milled - Accordion

    Props:
      multiple   true = mehrere Einträge gleichzeitig offen (Standard: nur einer)
      indicator  Symbol rechts am Eintrag: chevron (Pfeil, Standard) | plus (Plus wird zu Minus) | none (kein Symbol)
      level      Ebene der Überschriften der Einträge 2-6 (Standard: 3); passend zur Gliederung der Seite wählen
      id         Instanz-ID (Standard: aus wire:key, sonst milled-accordion-{n}); die Einträge hängen ihre id an
    Einträge: <milled:accordion-item id="a" title="Frage" icon="bolt" :open="true">Antwort</milled:accordion-item>
    Startzustand: Offene Einträge stehen schon im Server-HTML offen (aria-expanded, Klasse, Panel ohne inert); ohne multiple
    bleibt nur der erste offene Eintrag offen. Tastatur: ↑/↓ wechseln zwischen den Einträgen, Home/End springen.

    Slots:
      default  Einträge (accordion-item)
--}}
@props(['multiple' => false, 'indicator' => 'chevron', 'level' => 3, 'id' => null])

@php
    $multiple = \Milled\Props::bool($multiple);
    // Instanz-ID (deterministisch): die Einträge schreiben einen Platzhalter, der hier ersetzt wird (Befund C4-15)
    $accordionId = \Milled\Milled::id('accordion', $attributes, filled($id) ? (string) $id : null);
    $items = (string) $slot;

    // Offene Einträge aus dem Server-HTML sammeln und an Alpine geben, statt sie nach dem Start per x-init zu öffnen (Befund C4-14)
    preg_match_all('/data-milled-accordion-open="([^"]*)"/', $items, $matches);
    $open = array_map(fn (string $value): string => html_entity_decode($value, ENT_QUOTES), $matches[1]);
    if (! $multiple) {
        $open = array_slice($open, 0, 1);
    }

    $items = str_replace('__milled-accordion-id__', e($accordionId), $items);
@endphp

<div
    x-data="milledAccordion({ multiple: @js($multiple), open: @js($open) })"
    x-on:keydown="onKey($event)"
    id="{{ $accordionId }}"
    {{ $attributes->class('milled-accordion') }}
>{!! $items !!}</div>
