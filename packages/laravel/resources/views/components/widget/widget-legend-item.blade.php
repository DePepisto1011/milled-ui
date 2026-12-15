{{--
    Milled - Widget Legend Item (ein Eintrag der Legende: Farbpunkt und Beschriftung)

    Props:
      color  Farbe des Punktes als CSS-Wert, z. B. "var(--color-milled-primary)" oder "#2f8f83" (Pflicht)
    Slots:
      default  die Beschriftung
--}}
@props(['color'])

@php
    // Nur gewöhnliche Farbwerte zulassen (kein Einschleusen weiterer CSS-Angaben)
    $safe = preg_match('/^[#a-zA-Z0-9(),.%\s\-\/_]+$/', (string) $color) ? $color : 'currentColor';
@endphp

<span {{ $attributes->class('milled-widget__legend-item') }}><span class="milled-widget__legend-dot" style="background: {{ $safe }}" aria-hidden="true"></span><span>{{ $slot }}</span></span>
