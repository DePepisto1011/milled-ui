{{--
    Milled – Kalender

    Props:
      value      ausgewähltes Datum (JJJJ-MM-TT)
      min, max   frühestes/spätestes wählbares Datum
      locale     Sprache für Monats-/Wochentagsnamen (Standard: Sprache der App, z. B. de oder en)
      week-start  0 = Sonntag, 1 = Montag (Standard)
      standalone  true = mit eigenem Rahmen und Schatten (Standard). Im Datepicker auf false setzen.
    Der gewählte Wert steht in einem versteckten Feld (name, wire:model … gehören dorthin).
    Löst bei Auswahl das Ereignis "milled-calendar-select" aus.
--}}
@props(['value' => '', 'min' => '', 'max' => '', 'locale' => str_replace('_', '-', app()->getLocale()), 'weekStart' => 1, 'standalone' => true])

<div
    x-data="milledCalendar({ value: @js((string) $value), min: @js((string) $min), max: @js((string) $max), locale: @js($locale), weekStart: {{ (int) $weekStart }} })"
    x-on:keydown="onKey($event)"
    @class(['milled-calendar', 'milled-calendar--standalone' => $standalone])
>
    <milled:calendar-body />
    <input type="hidden" x-ref="hidden" {{ $attributes }} value="{{ $value }}" />
</div>
