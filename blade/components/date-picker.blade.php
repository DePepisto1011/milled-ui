{{--
    Milled – Datepicker

    Was: Ein Eingabefeld, das beim Öffnen einen Kalender zeigt. Der Wert (JJJJ-MM-TT) steht in einem versteckten Feld.
    Props:
      value, min, max, locale, week-start  wie beim Kalender
      placeholder                          Platzhalter im Feld
      invalid                              true = roter Rahmen
      clearable                            true = zeigt "Löschen" im Kalender
--}}
@props(['value' => '', 'min' => '', 'max' => '', 'locale' => 'de-DE', 'weekStart' => 1, 'placeholder' => 'Datum wählen', 'invalid' => false, 'clearable' => true])

<div
    class="milled-picker"
    x-data="milledDatePicker({ value: @js((string) $value), min: @js((string) $min), max: @js((string) $max), locale: @js($locale), weekStart: {{ (int) $weekStart }} })"
    x-on:keydown.escape="open && (close(), $event.stopPropagation())"
    x-on:click.outside="close()"
>
    <input
        type="text"
        readonly
        class="milled-input"
        placeholder="{{ $placeholder }}"
        aria-haspopup="dialog"
        x-bind:aria-expanded="open"
        @if ($invalid) aria-invalid="true" @endif
        x-bind:value="display()"
        x-on:click="toggle()"
        x-on:keydown.enter.prevent="toggle()"
        x-on:keydown.arrow-down.prevent="show()"
    />
    <svg class="milled-picker__icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4.5" width="14" height="12" rx="2.5" /><path d="M3 8.5h14M7 3v3M13 3v3" /></svg>
    <input type="hidden" x-ref="hidden" {{ $attributes }} value="{{ $value }}" />

    <div x-show="open" x-cloak role="dialog" aria-label="Datum wählen" class="milled-picker__panel milled-calendar" x-on:keydown="onKey($event)">
        <x-milled::calendar-body />
        @if ($clearable)
            <div class="milled-calendar__footer">
                <button type="button" class="milled-btn milled-btn--ghost milled-btn--sm" x-on:click="pick(today)">Heute</button>
                <button type="button" class="milled-btn milled-btn--ghost milled-btn--sm" x-on:click="clear()">Löschen</button>
            </div>
        @endif
    </div>
</div>
