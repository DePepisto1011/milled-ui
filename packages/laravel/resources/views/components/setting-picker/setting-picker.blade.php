{{--
    Milled – Einstellungs-Auswahl

    Eine Zeile mit Titel, aktuellem Wert und kleiner Vorschau; ein Klick öffnet die Auswahlliste mit allen Optionen
    (je mit Vorschau und Häkchen). Tastatur: Pfeil runter öffnet, Pfeiltasten/Home/Ende wandern, Enter wählt, Esc schließt.
    Am besten mehrere Zeilen in einer <milled:setting-list>. Der Wert steht in einem versteckten Feld (name);
    x-model und wire:model am Element binden ihn. Bei jeder Wahl wird das Ereignis "milled-picked" ausgelöst.

    Optionen: ['wert' => 'Beschriftung'] oder Liste von Arrays mit
      value, label und optional description, color (Farbpunkt), colors (Farbstreifen), radius (Ecke, z. B. 8px), shadow (Fläche mit diesem box-shadow),
      icon (Icon-Name), font (Schriftfamilie für "Aa" und die Beschriftung), badge (kleines Abzeichen hinter der Beschriftung, z. B. Premium), disabled.

    Props:
      label        Titel der Zeile, z. B. "Akzent"
      options      Optionen (siehe oben)
      value        Startwert
      name         Feldname für Formulare
      placeholder  Text, solange nichts gewählt ist (Standard: Bitte wählen)
      disabled     true = nicht bedienbar
      placement    bottom | right (Standard: bottom); right öffnet die Liste rechts neben der Zeile (ab 64rem Breite, sonst darunter)
--}}
@props(['label', 'options' => [], 'value' => null, 'name' => null, 'placement' => 'bottom', 'placeholder' => __('milled::milled.common.choose'), 'disabled' => false])

@php
    // Optionen vereinheitlichen: ['a' => 'A'] wird zu [['value' => 'a', 'label' => 'A']]
    $items = collect($options)->map(fn ($option, $key) => is_array($option) ? $option + ['value' => $key] : ['value' => $key, 'label' => $option])->values()->all();
    // Das id-Attribut gehört dem versteckten Feld; die Liste bekommt eine eigene, stabile ID
    $listId = \Milled\Milled::id('setting-picker', $attributes).'-list';
    $outer = $attributes->filter(fn ($v, $k) => preg_match('/^(wire:|x-|@|:)/', $k) || $k === 'class');
    $inner = $attributes->filter(fn ($v, $k) => ! preg_match('/^(wire:|x-|@|:)/', $k) && $k !== 'class');
    // Werte landen in einer CSS-Variablen: Zeichen, die die Deklaration beenden könnten, werden entfernt
    $cssValue = fn ($value) => trim(str_replace([';', '{', '}'], '', (string) $value));
    $clientItems = collect($items)->map(fn ($o) => ['value' => (string) $o['value'], 'label' => $o['label'], 'disabled' => \Milled\Props::bool($o['disabled'] ?? false)])->all();
@endphp

<div
    x-data="milledSettingPicker({ value: @js($value === null ? null : (string) $value), options: @js($clientItems) })"
    x-modelable="value"
    x-milled-dismiss.outside="open"
    x-on:milled-dismiss="close(false)"
    {{ $outer->class(['milled-setting', 'milled-setting--right' => $placement === 'right']) }}
>
    <button
        type="button"
        x-ref="trigger"
        class="milled-setting__trigger"
        aria-haspopup="listbox"
        aria-controls="{{ $listId }}"
        aria-expanded="false"
        x-bind:aria-expanded="open ? 'true' : 'false'"
        @disabled($disabled)
        x-on:click="toggle()"
        x-on:keydown.arrow-down.prevent="show()"
    >
        <span class="milled-setting__text">
            <span class="milled-setting__label">{{ $label }}</span>
            <span class="milled-setting__value" x-text="selected()?.label ?? @js($placeholder)">{{ collect($items)->firstWhere('value', $value)['label'] ?? $placeholder }}</span>
        </span>
        <span class="milled-setting__preview">
            @foreach ($items as $index => $option)
                <span x-bind:hidden="value !== @js((string) $option['value'])" @if ((string) $option['value'] !== (string) $value) hidden @endif><milled:setting-swatch :option="$option" /></span>
            @endforeach
        </span>
        <milled:icon name="chevron-up-down" class="milled-setting__chevron" />
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition:enter-start="milled-setting__panel--from"
        x-transition:leave="milled-setting__panel--leave"
        x-transition:leave-end="milled-setting__panel--from"
        class="milled-panel milled-setting__panel"
    >
        <ul
            id="{{ $listId }}"
            x-ref="list"
            role="listbox"
            tabindex="-1"
            aria-label="{{ $label }}"
            x-bind:aria-activedescendant="active >= 0 ? @js($listId.'-') + active : null"
            class="milled-setting__list milled-scrollbar"
            x-on:keydown="onKey($event)"
        >
            @foreach ($items as $index => $option)
                <li
                    id="{{ $listId }}-{{ $index }}"
                    data-index="{{ $index }}"
                    data-value="{{ $option['value'] }}"
                    data-label="{{ $option['label'] }}"
                    role="option"
                    class="milled-setting__option"
                    x-bind:data-active="active === {{ $index }} ? 'true' : 'false'"
                    x-bind:aria-selected="value === @js((string) $option['value']) ? 'true' : 'false'"
                    @if (! empty($option['disabled'])) aria-disabled="true" @endif
                    x-on:mousemove="active = {{ $index }}"
                    x-on:click="choose({{ $index }})"
                >
                    <milled:setting-swatch :option="$option" />
                    <span class="milled-setting__option-text">
                        <span class="milled-setting__option-label" @if (! empty($option['font'])) style="--milled-swatch-font: {{ $cssValue($option['font']) }}" @endif>{{ $option['label'] }}@if (! empty($option['badge'])) <milled:badge tone="accent" size="sm">{{ $option['badge'] }}</milled:badge>@endif</span>
                        @if (! empty($option['description']))<span class="milled-setting__option-description">{{ $option['description'] }}</span>@endif
                    </span>
                    {{-- @js statt eines HTML-maskierten JS-Strings: Werte mit Apostroph (O'Neil) bleiben gültig (Audit C2-73) --}}
                    <span class="milled-setting__check" x-show="value === @js((string) $option['value'])" aria-hidden="true"><milled:icon name="check" /></span>
                </li>
            @endforeach
        </ul>
    </div>

    <input type="hidden" x-ref="hidden" @if ($name) name="{{ $name }}" @endif value="{{ $value }}" {{ $inner }} />
    @isset($footer)<div class="milled-setting__footer">{{ $footer }}</div>@endisset
</div>