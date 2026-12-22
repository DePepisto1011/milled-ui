{{--
    Milled – Kalender-Inhalt (intern)

    Was: Kopfzeile (Monat, Pfeile), Wochentage und Tagesraster.
    Warum: Wird von <milled:calendar> und <milled:date-picker> gemeinsam genutzt.
           Hat kein eigenes x-data: es erbt den Zustand der umgebenden Komponente (milledCalendar/milledDatePicker).
--}}
<div class="milled-calendar__header">
    <button type="button" class="milled-btn milled-btn--ghost milled-btn--sm milled-btn--icon" aria-label="{{ __('milled::milled.date.previous_month') }}" x-on:click="prevMonth()">
        <svg class="milled-calendar__arrow" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5l-5 5 5 5" /></svg>
    </button>
    <div class="milled-calendar__title" aria-live="polite" x-text="title()"></div>
    <button type="button" class="milled-btn milled-btn--ghost milled-btn--sm milled-btn--icon" aria-label="{{ __('milled::milled.date.next_month') }}" x-on:click="nextMonth()">
        <svg class="milled-calendar__arrow" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 5l5 5-5 5" /></svg>
    </button>
</div>

{{-- Raster: eine Kopfzeile mit Wochentagen, dann je Woche eine Zeile (role="row"). Jeder Tag trägt seinen vollen Namen als aria-label. --}}
<div class="milled-calendar__grid" role="grid" x-bind:aria-label="title()">
    <div class="milled-calendar__row" role="row">
        {{-- Sichtbar das Kürzel, für Screenreader der volle Name (Audit C2-72) --}}
        <template x-for="(name, index) in weekdays()" x-bind:key="name">
            <div class="milled-calendar__weekday" role="columnheader" x-bind:aria-label="weekdayNames()[index]"><span aria-hidden="true" x-text="name"></span></div>
        </template>
    </div>
    <template x-for="(week, weekIndex) in weeks()" x-bind:key="weekIndex">
        <div class="milled-calendar__row" role="row">
            <template x-for="day in week" x-bind:key="day.iso">
                <button
                    type="button"
                    role="gridcell"
                    class="milled-calendar__day"
                    x-bind:data-iso="day.iso"
                    x-bind:class="{
                        'milled-calendar__day--outside': !day.inMonth,
                        'milled-calendar__day--today': day.iso === today,
                        'milled-calendar__day--selected': day.iso === value,
                    }"
                    x-bind:disabled="isDisabled(day.iso)"
                    x-bind:aria-selected="day.iso === value"
                    x-bind:aria-current="day.iso === today ? 'date' : null"
                    x-bind:aria-label="label(day.iso)"
                    x-bind:tabindex="day.iso === focused ? 0 : -1"
                    x-text="day.day"
                    x-on:click="pick(day.iso)"
                ></button>
            </template>
        </div>
    </template>
</div>