{{--
    Milled – Phone

    Telefonnummer mit Länderauswahl (Flagge + Vorwahl), lesbarer Anzeige und Umwandlung in E.164 (z. B. +4915112345678).
    Der Wert (E.164) steht in einem versteckten Feld (name, wire:model … gehören dorthin). Beginnt die Eingabe mit +,
    wird das Land aus der Vorwahl erkannt. Eine strenge Prüfung auf echte Nummern gehört auf den Server.

    Props:
      value         Startnummer als E.164, z. B. +4915112345678
      country       Start-Land als ISO-Code (z. B. DE); weglassen, wenn es kein sinnvolles Standardland gibt
      countries     Liste der wählbaren Länder (ISO-Codes); schränkt eingegebene Nummern nicht ein
      country-order  Länder, die oben in der Auswahl stehen (ISO-Codes)
      placeholder   Hinweis im leeren Feld
      size          xs | sm | md | lg | xl (Standard: md; base = md) - Höhe 24/32/40/48/56 px wie Buttons und Eingabefelder
      variant       filled | outline (Standard: filled, wie Input und Select)
      disabled      true = Länderwahl und Feld gesperrt
      readonly      true = Wert bleibt, ist aber nicht änderbar
      invalid       true = roter Rahmen und aria-invalid
      id            ID des Nummernfelds (damit ein Label per for darauf zeigen kann)
--}}
@props(['value' => '', 'country' => '', 'countries' => null, 'countryOrder' => [], 'placeholder' => null, 'size' => 'md', 'variant' => 'filled', 'disabled' => false, 'readonly' => false, 'invalid' => false, 'id' => null])

@php
    // md ist der Standard; base bleibt als älterer Name dafür erlaubt
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'md';
    // Standard filled wie Input, Select und Picker (Audit C2-45)
    $variant = $variant === 'outline' ? 'outline' : 'filled';
    $listId = \Milled\Milled::id('phone', $attributes, $id ? $id.'-countries' : null);
    $locked = $disabled || $readonly;
@endphp

<div
    @class(['milled-phone', "milled-phone--{$size}" => $size !== 'md', "milled-phone--{$variant}"])
    @if ($invalid) data-invalid="true" @endif
    @if ($disabled) data-disabled="true" @endif
    x-data="milledPhone({ value: @js((string) $value), country: @js((string) $country), countries: @js($countries), first: @js(array_values((array) $countryOrder)) })"
    x-milled-dismiss.outside="open"
    x-on:milled-dismiss="close()"
>
    <div class="milled-phone__field">
        <button
            type="button"
            x-ref="trigger"
            class="milled-phone__country"
            aria-haspopup="listbox"
            aria-controls="{{ $listId }}"
            x-bind:aria-expanded="open ? 'true' : 'false'"
            aria-expanded="false"
            x-bind:aria-label="@js(__('milled::milled.phone.current')).replace(':country', selected() ? selected().name + ' +' + selected().dial : @js(__('milled::milled.phone.none')))"
            aria-label="{{ __('milled::milled.phone.choose') }}"
            @disabled($locked)
            x-on:click="toggle()"
            x-on:keydown.arrow-down.prevent="open || toggle()"
        >
            <span class="milled-flag milled-flag--xs" aria-hidden="true" x-bind:class="selected() ? 'milled-flag--' + country.toLowerCase() : ''"><milled:icon name="globe-alt" class="milled-flag__globe" x-show="!selected()" /></span>
            <span class="milled-phone__dial" x-show="selected()" x-text="selected() ? '+' + selected().dial : ''" x-cloak></span>
            <milled:icon name="chevron-down" class="milled-phone__caret" />
        </button>
        <input
            x-ref="input"
            type="tel"
            inputmode="tel"
            autocomplete="tel-national"
            class="milled-phone__input"
            @if ($id) id="{{ $id }}" @endif
            placeholder="{{ $placeholder ?? __('milled::milled.phone.label') }}"
            @if ($invalid) aria-invalid="true" @endif
            @disabled($disabled)
            @readonly($readonly)
            x-model="number"
            x-on:input="sync()"
        />
    </div>
    <input type="hidden" x-ref="hidden" {{ $attributes }} value="{{ $value }}" />

    <div x-show="open" x-cloak class="milled-panel milled-phone__panel" x-on:keydown="onKey($event)">
        <input x-ref="search" type="search" class="milled-input milled-input--sm" placeholder="{{ __('milled::milled.phone.search_placeholder') }}" aria-label="{{ __('milled::milled.phone.search') }}" x-model="query" x-on:input="active = 0" role="combobox" aria-expanded="true" aria-controls="{{ $listId }}" x-bind:aria-activedescendant="filtered()[active] ? '{{ $listId }}-' + filtered()[active].code : null" />
        <ul x-ref="list" id="{{ $listId }}" role="listbox" aria-label="{{ __('milled::milled.phone.countries') }}" class="milled-phone__list">
            <template x-for="(item, i) in filtered()" x-bind:key="item.code">
                <li role="option" x-bind:id="'{{ $listId }}-' + item.code" class="milled-phone__option" x-bind:data-active="i === active" x-bind:aria-selected="item.code === country" x-on:click="choose(item.code)" x-on:mousemove="active = i">
                    <span class="milled-flag milled-flag--xs" aria-hidden="true" x-bind:class="'milled-flag--' + item.code.toLowerCase()"></span>
                    <span class="milled-phone__name" x-text="item.name"></span>
                    <span class="milled-phone__code" x-text="'+' + item.dial"></span>
                </li>
            </template>
            <li x-show="filtered().length === 0" class="milled-phone__empty">{{ __('milled::milled.phone.empty') }}</li>
        </ul>
    </div>
</div>