{{--
    Milled – Datepicker

    Was: Ein Eingabefeld, das beim Öffnen einen Kalender zeigt. Der Wert (JJJJ-MM-TT) steht in einem versteckten Feld.
    Props:
      value, min, max, locale, week-start  wie beim Kalender
      placeholder                          Platzhalter im Feld
      size                                 xs | sm | md | lg (Standard: md) – Höhe 24/32/40/48 px, gleich wie Buttons derselben Größe
      invalid                              true = roter Rahmen
      id                                   ID des sichtbaren Eingabefelds (damit ein Label per for darauf zeigen kann)
      clearable                            true = zeigt "Löschen" im Kalender
--}}
@php
    $panelId = 'milled-picker-'.substr(md5(uniqid('', true)), 0, 8);
@endphp
@props(['value' => '', 'min' => '', 'max' => '', 'size' => 'md', 'locale' => str_replace('_', '-', app()->getLocale()), 'weekStart' => 1, 'placeholder' => __('milled::milled.date.choose'), 'invalid' => false, 'id' => null, 'clearable' => true])

<div
    class="milled-picker"
    x-data="milledDatePicker({ value: @js((string) $value), min: @js((string) $min), max: @js((string) $max), locale: @js($locale), weekStart: {{ (int) $weekStart }} })"
    x-on:keydown.escape="open && (close(), $event.stopPropagation())"
    x-on:click.outside="close()"
>
    <input
        type="text"
        readonly
        @if ($id) id="{{ $id }}" @endif
        class="milled-input @if ($size !== 'md') milled-input--{{ $size }} @endif"
        placeholder="{{ $placeholder }}"
        role="combobox"
        aria-haspopup="dialog"
        aria-controls="{{ $panelId }}"
        x-bind:aria-expanded="open"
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
        @if ($clearable)
            <div class="milled-calendar__footer">
                <button type="button" class="milled-btn milled-btn--ghost milled-btn--sm" x-on:click="pick(today)">{{ __('milled::milled.date.today') }}</button>
                <button type="button" class="milled-btn milled-btn--ghost milled-btn--sm" x-on:click="clear()">{{ __('milled::milled.date.clear') }}</button>
            </div>
        @endif
    </div>
</div>
