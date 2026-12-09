{{--
    Milled – Timepicker

    Was: Feld mit Stunden- und Minutenspalte (24-Stunden-Format). Wert "HH:MM" steht in einem versteckten Feld.
    Props:
      value        Startwert, z. B. 09:30
      step         Minutenschritt (Standard: 5)
      placeholder  Platzhalter
      invalid      true = roter Rahmen
--}}
@props(['value' => '', 'step' => 5, 'placeholder' => 'Uhrzeit wählen', 'invalid' => false])

<div
    class="milled-picker"
    x-data="milledTimePicker({ value: @js((string) $value), step: {{ (int) $step }} })"
    x-on:keydown.escape="open && (open = false, $event.stopPropagation())"
    x-on:click.outside="open = false"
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
        x-on:click="open = !open"
        x-on:keydown.enter.prevent="open = !open"
    />
    <svg class="milled-picker__icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="10" r="7" /><path d="M10 6v4l2.5 2" /></svg>
    <input type="hidden" x-ref="hidden" {{ $attributes }} value="{{ $value }}" />

    <div x-show="open" x-cloak role="dialog" aria-label="Uhrzeit wählen" class="milled-picker__panel">
        <div class="milled-time">
            <div class="milled-time__column" role="listbox" aria-label="Stunde">
                <template x-for="h in hours" x-bind:key="h">
                    <button type="button" role="option" class="milled-time__option" x-bind:class="{ 'milled-time__option--selected': h === hour() }" x-bind:aria-selected="h === hour()" x-text="label(h)" x-on:click="setHour(h)"></button>
                </template>
            </div>
            <div class="milled-time__column" role="listbox" aria-label="Minute">
                <template x-for="m in minutes" x-bind:key="m">
                    <button type="button" role="option" class="milled-time__option" x-bind:class="{ 'milled-time__option--selected': m === minute() }" x-bind:aria-selected="m === minute()" x-text="label(m)" x-on:click="setMinute(m)"></button>
                </template>
            </div>
        </div>
        <div class="milled-calendar__footer" style="padding: 0 0.5rem 0.5rem">
            <button type="button" class="milled-btn milled-btn--ghost milled-btn--sm" x-on:click="clear()">Löschen</button>
            <button type="button" class="milled-btn milled-btn--primary milled-btn--sm" x-on:click="open = false">Fertig</button>
        </div>
    </div>
</div>
