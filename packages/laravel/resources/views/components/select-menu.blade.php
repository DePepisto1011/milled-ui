{{--
    Milled – Select Menu (eigene Selectbox)

    Was: Ein Auslöser im Look der Eingabefelder öffnet eine gestaltete Liste mit Häkchen, optional mit Gruppen und Suche.
    Warum: Das native <select> sieht auf jedem System anders aus (besonders auf dem Handy) und lässt sich kaum gestalten.
    Bedienung: Klick oder Pfeil runter öffnet, Pfeiltasten wandern (gesperrte werden übersprungen), Home/Ende springen,
               Enter wählt, Esc schließt, Tippen springt zum passenden Eintrag. Der Wert steht in einem versteckten Feld
               (name); x-model und wire:model am Element binden ihn. Jede Wahl löst "milled-picked" aus.

    Optionen: ['wert' => 'Beschriftung'] oder Liste von Arrays mit value, label und optional description, icon,
              disabled, href (Eintrag öffnet den Link, z. B. für Navigation).
    Gruppen:  ['Gruppenname' => [ …Optionen… ], …] – ein Array ohne value/label gilt als Gruppe.

    Props:
      options            Optionen (siehe oben)
      value              Startwert
      name               Feldname für Formulare
      placeholder        Text, solange nichts gewählt ist (Standard: Bitte wählen)
      searchable         true = Suchfeld oben in der Liste (für lange Listen)
      search-placeholder  Platzhalter des Suchfelds (Standard: Suchen …)
      empty              Text, wenn die Suche nichts findet (Standard: Keine Treffer.)
      size               xs | sm | md | lg | xl (Standard: md) - Höhe 24/32/40/48/56 px, gleich wie Buttons und Eingabefelder
      variant            filled | outline (Standard: filled) – wie beim Input
      invalid            true = roter Rahmen
      disabled           true = nicht bedienbar
      id                 ID des Auslösers (damit ein Label per for darauf zeigen kann)
      label              Zugänglicher Name, wenn kein sichtbares Label dazugehört
--}}
@props([
    'options' => [],
    'value' => null,
    'name' => null,
    'placeholder' => __('milled::milled.common.choose'),
    'searchable' => false,
    'searchPlaceholder' => __('milled::milled.common.search_placeholder'),
    'empty' => __('milled::milled.common.no_results'),
    'size' => 'md',
    'variant' => 'filled',
    'invalid' => false,
    'disabled' => false,
    'id' => null,
    'label' => null,
])

@php
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'md';
    $variant = $variant === 'outline' ? 'outline' : 'filled';
    // Stabile IDs (Audit C2-34): gleiche IDs nach jedem Livewire-Update, damit aria-activedescendant trifft
    $listId = \Milled\Milled::id('select-menu', $attributes, $id ? $id.'-list' : null);
    $triggerId = $id ?? $listId.'-trigger';

    // Eine Option vereinheitlichen: ['a' => 'A'] wird zu ['value' => 'a', 'label' => 'A']
    $normalize = fn ($option, $key, $group = null) => (is_array($option) ? $option + ['value' => $key] : ['value' => $key, 'label' => $option]) + ['group' => $group];
    $isGroup = fn ($option) => is_array($option) && ! array_key_exists('label', $option) && ! array_key_exists('value', $option);

    $items = [];
    foreach ($options as $key => $option) {
        if ($isGroup($option)) {
            foreach ($option as $childKey => $child) {
                $items[] = $normalize($child, $childKey, (string) $key);
            }
        } else {
            $items[] = $normalize($option, $key);
        }
    }
    $items = array_map(fn ($item) => ['value' => (string) $item['value']] + $item, $items);
    $clientItems = array_map(fn ($item) => [
        'value' => $item['value'],
        'label' => (string) $item['label'],
        'disabled' => (bool) ($item['disabled'] ?? false),
        'group' => $item['group'],
        'href' => $item['href'] ?? null,
    ], $items);
    $selectedLabel = collect($items)->firstWhere('value', (string) $value)['label'] ?? null;

    $outer = $attributes->filter(fn ($v, $k) => preg_match('/^(wire:|x-|@|:)/', $k) || $k === 'class');
    $inner = $attributes->filter(fn ($v, $k) => ! preg_match('/^(wire:|x-|@|:)/', $k) && $k !== 'class');
@endphp

<div
    x-data="milledSelectMenu({ value: @js($value === null ? null : (string) $value), options: @js($clientItems), listId: @js($listId) })"
    x-modelable="value"
    x-milled-dismiss.outside="open"
    x-on:milled-dismiss="close(false)"
    {{ $outer->class('milled-select-menu') }}
>
    <button
        type="button"
        id="{{ $triggerId }}"
        x-ref="trigger"
        @class(['milled-input', 'milled-select-menu__trigger', "milled-input--{$size}" => $size !== 'md', 'milled-input--outline' => $variant === 'outline'])
        {{-- Muster "Select-only Combobox" (Audit C2-37): Name kommt vom Label, der gewählte Eintrag im Inhalt wird als Wert angesagt --}}
        role="combobox"
        aria-haspopup="listbox"
        aria-controls="{{ $listId }}"
        aria-expanded="false"
        x-bind:aria-expanded="open ? 'true' : 'false'"
        @if ($label) aria-label="{{ $label }}" @endif
        @if ($invalid) aria-invalid="true" @endif
        @disabled($disabled)
        x-on:click="toggle()"
        x-on:keydown.arrow-down.prevent="show()"
        x-on:keydown.arrow-up.prevent="show()"
    >
        <span class="milled-select-menu__value" x-bind:data-placeholder="selected() ? null : 'true'" @if (! $selectedLabel) data-placeholder="true" @endif x-text="selected()?.label ?? @js($placeholder)">{{ $selectedLabel ?? $placeholder }}</span>
        <milled:icon name="chevron-up-down" class="milled-select-menu__chevron" />
    </button>

    <div
        x-ref="panel"
        x-show="open"
        x-cloak
        x-transition:enter-start="milled-select-menu__panel--from"
        x-transition:leave="milled-select-menu__panel--leave"
        x-transition:leave-end="milled-select-menu__panel--from"
        class="milled-panel milled-select-menu__panel"
        x-on:keydown="onKey($event)"
    >
        @if ($searchable)
            <div class="milled-select-menu__search">
                <milled:icon name="magnifying-glass" class="milled-select-menu__search-icon" />
                <input
                    x-ref="search"
                    x-model="query"
                    type="text"
                    role="combobox"
                    aria-expanded="true"
                    aria-controls="{{ $listId }}"
                    aria-autocomplete="list"
                    x-bind:aria-activedescendant="active >= 0 ? optionId(active) : null"
                    autocomplete="off"
                    spellcheck="false"
                    placeholder="{{ $searchPlaceholder }}"
                    aria-label="{{ $searchPlaceholder }}"
                    class="milled-select-menu__search-input"
                />
            </div>
        @endif
        <ul
            id="{{ $listId }}"
            x-ref="list"
            role="listbox"
            tabindex="-1"
            aria-labelledby="{{ $triggerId }}"
            x-bind:aria-activedescendant="active >= 0 ? optionId(active) : null"
            class="milled-select-menu__list milled-scrollbar"
        >
            @foreach ($items as $index => $item)
                @if ($item['group'] && ($index === 0 || $items[$index - 1]['group'] !== $item['group']))
                    <li role="presentation" class="milled-select-menu__group" x-show="groupVisible(@js($item['group']))">{{ $item['group'] }}</li>
                @endif
                <li
                    id="{{ $listId }}-{{ $index }}"
                    data-index="{{ $index }}"
                    data-value="{{ $item['value'] }}"
                    data-label="{{ $item['label'] }}"
                    @if ($item['group'] !== null) data-group="{{ $item['group'] }}" @endif
                    @if (! empty($item['href'])) data-href="{{ $item['href'] }}" @endif
                    role="option"
                    class="milled-select-menu__option"
                    x-show="isVisible({{ $index }})"
                    x-bind:data-active="active === {{ $index }} ? 'true' : 'false'"
                    x-bind:aria-selected="value === @js($item['value']) ? 'true' : 'false'"
                    @if (! empty($item['disabled'])) aria-disabled="true" @endif
                    x-on:mousemove="@if (empty($item['disabled'])) active = {{ $index }} @endif"
                    x-on:click="choose({{ $index }})"
                >
                    @if (! empty($item['icon']))<milled:icon :name="$item['icon']" class="milled-select-menu__icon" />@endif
                    <span class="milled-select-menu__text">
                        <span>{{ $item['label'] }}</span>
                        @if (! empty($item['description']))<span class="milled-select-menu__description">{{ $item['description'] }}</span>@endif
                    </span>
                    <span class="milled-select-menu__check" x-show="value === @js($item['value'])" aria-hidden="true"><milled:icon name="check" /></span>
                </li>
            @endforeach
        </ul>
        <p x-show="visible().length === 0" x-cloak class="milled-select-menu__empty" role="status">{{ $empty }}</p>
    </div>

    <input type="hidden" x-ref="hidden" @if ($name) name="{{ $name }}" @endif value="{{ $value }}" {{ $inner->except(['id']) }} />
</div>
