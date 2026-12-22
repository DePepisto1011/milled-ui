{{--
    Milled - Datepicker

    Was: Ein Eingabefeld, das beim Öffnen einen Kalender zeigt. Der Wert (JJJJ-MM-TT) steht in einem versteckten Feld.
    Bedienung: Klick, Enter oder Pfeil runter öffnet; im Kalender wandern Pfeile, Pos1/Ende (Wochenanfang/-ende),
               Bild auf/ab (Monat), Shift + Bild auf/ab (Jahr). Auswahl, Löschen und Esc geben den Fokus ans Feld zurück.
    Props:
      value, min, max, locale, week-start  wie beim Kalender
      placeholder                          Platzhalter im Feld
      size                                 xs | sm | md | lg | xl (Standard: md) - Höhe 24/32/40/48/56 px, gleich wie Buttons derselben Größe
      variant                              filled | outline (Standard: filled) - wie beim Input
      invalid                              true = roter Rahmen
      id                                   ID des sichtbaren Eingabefelds (damit ein Label per for darauf zeigen kann)
      clearable                            true = zeigt "Löschen" im Kalender (Standard: true)
      today                                true = zeigt "Heute" im Kalender (Standard: true)
--}}
@props(['value' => '', 'min' => '', 'max' => '', 'size' => 'md', 'variant' => 'filled', 'locale' => str_replace('_', '-', app()->getLocale()), 'weekStart' => 1, 'placeholder' => __('milled::milled.date.choose'), 'invalid' => false, 'id' => null, 'clearable' => true, 'today' => true])

@php
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'md';
    $variant = $variant === 'outline' ? 'outline' : 'filled';
    $clearable = \Milled\Props::bool($clearable);
    $today = \Milled\Props::bool($today);
    $panelId = \Milled\Milled::id('date-picker', $attributes, $id ? $id.'-panel' : null);
@endphp

<div
    @class(['milled-picker', "milled-picker--{$size}" => $size !== 'md'])
    x-data="milledDatePicker({ value: @js((string) $value), min: @js((string) $min), max: @js((string) $max), locale: @js($locale), weekStart: {{ (int) $weekStart }} })"
    x-milled-dismiss.stop="open"
    x-on:milled-dismiss="close($event.detail.returnFocus)"
>
    <input
        type="text"
        readonly
        x-ref="field"
        @if ($id) id="{{ $id }}" @endif
        @class(['milled-input', "milled-input--{$size}" => $size !== 'md', 'milled-input--outline' => $variant === 'outline'])
        placeholder="{{ $placeholder }}"
        role="combobox"
        aria-haspopup="dialog"
        aria-controls="{{ $panelId }}"
        aria-expanded="false"
        x-bind:aria-expanded="open ? 'true' : 'false'"
        @if ($invalid) aria-invalid="true" @endif
        x-bind:value="display()"
        x-on:click="toggle()"
        x-on:keydown.enter.prevent="toggle()"
        x-on:keydown.arrow-down.prevent="show()"
    />
    <svg class="milled-picker__icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4.5" width="14" height="12" rx="2.5" /><path d="M3 8.5h14M7 3v3M13 3v3" /></svg>
    <input type="hidden" x-ref="hidden" {{ $attributes }} value="{{ $value }}" />

    <div x-show="open" x-cloak id="{{ $panelId }}" role="dialog" aria-label="{{ __('milled::milled.date.choose') }}" class="milled-panel milled-picker__panel milled-calendar" x-on:keydown="onKey($event)">
        <milled:calendar-body />
        @if ($clearable || $today)
            <div class="milled-calendar__footer">
                @if ($today)
                    <button type="button" class="milled-btn milled-btn--ghost milled-btn--sm" x-on:click="pick(today)">{{ __('milled::milled.date.today') }}</button>
                @endif
                @if ($clearable)
                    <button type="button" class="milled-btn milled-btn--ghost milled-btn--sm" x-on:click="clear()">{{ __('milled::milled.date.clear') }}</button>
                @endif
            </div>
        @endif
    </div>
</div>
