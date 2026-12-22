{{--
    Milled - Timepicker

    Feld mit aufklappender Zeitenliste (24-Stunden-Format). Der Wert "HH:MM" steht in einem versteckten Feld.
    Die Zeiten laufen von "min" bis "max" im Abstand von "step" Minuten. Liegt max vor min, läuft der Zeitraum über
    Mitternacht (z. B. 22:00 bis 02:00). Bedienung: Pfeiltasten, Home/Ende, Enter wählt, Esc schließt.
    Jede Liste ist ein einziger Tab-Stopp (die gewählte bzw. erste Zeit); Tab springt weiter zu "Löschen" und "Fertig".

    Props:
      value        Startwert, z. B. 09:30
      step         Abstand der Zeiten in Minuten (Standard: 30)
      min          Früheste Zeit, z. B. 08:00 (Standard: 00:00)
      max          Späteste Zeit, z. B. 18:00 (Standard: 23:59)
      mode         list = eine Liste aller Zeiten (Standard) | columns = Stunden- und Minutenspalte
      clearable    true = zeigt "Löschen" unter der Liste
      placeholder  Platzhalter
      size         xs | sm | md | lg | xl (Standard: md) - Höhe 24/32/40/48/56 px, gleich wie Buttons derselben Größe
      variant      filled | outline (Standard: filled) - wie beim Input
      invalid      true = roter Rahmen
      id           ID des sichtbaren Eingabefelds (damit ein Label per for darauf zeigen kann)
--}}
@props(['value' => '', 'step' => 30, 'size' => 'md', 'variant' => 'filled', 'min' => '00:00', 'max' => '23:59', 'mode' => 'list', 'clearable' => false, 'placeholder' => __('milled::milled.time.choose'), 'invalid' => false, 'id' => null])

@php
    $mode = $mode === 'columns' ? 'columns' : 'list';
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'md';
    $variant = $variant === 'outline' ? 'outline' : 'filled';
    $clearable = \Milled\Props::bool($clearable);
    $panelId = \Milled\Milled::id('time-picker', $attributes, $id ? $id.'-panel' : null);
@endphp

<div
    @class(['milled-picker', "milled-picker--{$size}" => $size !== 'md'])
    x-data="milledTimePicker({ value: @js((string) $value), step: {{ (int) $step }}, min: @js((string) $min), max: @js((string) $max), mode: @js($mode) })"
    x-milled-dismiss.stop="open"
    x-on:milled-dismiss="open = false; $event.detail.returnFocus && $refs.field.focus()"
>
    <input
        x-ref="field"
        type="text"
        readonly
        @if ($id) id="{{ $id }}" @endif
        @class(['milled-input', "milled-input--{$size}" => $size !== 'md', 'milled-input--outline' => $variant === 'outline'])
        placeholder="{{ $placeholder }}"
        role="combobox"
        aria-haspopup="dialog"
        aria-controls="{{ $panelId }}"
        x-bind:aria-expanded="open ? 'true' : 'false'"
        aria-expanded="false"
        @if ($invalid) aria-invalid="true" @endif
        x-bind:value="display()"
        x-on:click="open = !open"
        x-on:keydown.enter.prevent="open = !open"
        x-on:keydown.arrow-down.prevent="open = true"
    />
    <svg class="milled-picker__icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="10" r="7" /><path d="M10 6v4l2.5 2" /></svg>
    <input type="hidden" x-ref="hidden" {{ $attributes }} value="{{ $value }}" />

    <div
        x-show="open"
        x-cloak
        id="{{ $panelId }}"
        role="dialog"
        aria-label="{{ __('milled::milled.time.choose') }}"
        class="milled-panel milled-picker__panel milled-time-panel"
        x-bind:class="mode === 'columns' ? 'milled-time-panel--columns' : 'milled-time-panel--list'"
        x-on:keydown.arrow-down.prevent="moveFocus(1, $event)"
        x-on:keydown.arrow-up.prevent="moveFocus(-1, $event)"
        x-on:keydown.home.prevent="moveFocus('first', $event)"
        x-on:keydown.end.prevent="moveFocus('last', $event)"
    >
        {{-- Liste: alle Zeiten untereinander; nur die gewählte (sonst die erste) ist per Tab erreichbar (Audit C2-67) --}}
        <div x-show="mode === 'list'" class="milled-time__column milled-time__column--single" role="listbox" aria-label="{{ __('milled::milled.time.label') }}">
            <template x-for="slot in slots" x-bind:key="slot">
                <button
                    type="button"
                    role="option"
                    class="milled-time__option"
                    x-bind:class="{ 'milled-time__option--selected': slot === value }"
                    x-bind:aria-selected="slot === value ? 'true' : 'false'"
                    x-bind:tabindex="slot === tabStop(slots, value) ? 0 : -1"
                    x-text="slot"
                    x-on:click="pick(slot)"
                ></button>
            </template>
        </div>

        {{-- Spalten: Stunde und Minute --}}
        <div x-show="mode === 'columns'" class="milled-time">
            <div class="milled-time__column" role="listbox" aria-label="{{ __('milled::milled.time.hour') }}">
                <template x-for="h in hours()" x-bind:key="h">
                    <button type="button" role="option" class="milled-time__option" x-bind:class="{ 'milled-time__option--selected': h === hour() }" x-bind:aria-selected="h === hour() ? 'true' : 'false'" x-bind:tabindex="h === tabStop(hours(), hour()) ? 0 : -1" x-text="label(h)" x-on:click="setHour(h)"></button>
                </template>
            </div>
            <div class="milled-time__column" role="listbox" aria-label="{{ __('milled::milled.time.minute') }}">
                <template x-for="m in minutes()" x-bind:key="m">
                    <button type="button" role="option" class="milled-time__option" x-bind:class="{ 'milled-time__option--selected': m === minute() }" x-bind:aria-selected="m === minute() ? 'true' : 'false'" x-bind:tabindex="m === tabStop(minutes(), minute()) ? 0 : -1" x-text="label(m)" x-on:click="setMinute(m)"></button>
                </template>
            </div>
        </div>

        @if ($clearable || $mode === 'columns')
            <div class="milled-time__footer">
                {{-- Löschen nur mit clearable, auch im Spalten-Modus (Audit C2-68) --}}
                @if ($clearable)
                    <button type="button" class="milled-btn milled-btn--ghost milled-btn--sm" x-on:click="clear()">{{ __('milled::milled.date.clear') }}</button>
                @else
                    <span></span>
                @endif
                <button type="button" class="milled-btn milled-btn--primary milled-btn--sm" x-show="mode === 'columns'" x-on:click="open = false; $refs.field.focus()">{{ __('milled::milled.time.done') }}</button>
            </div>
        @endif
    </div>
</div>
