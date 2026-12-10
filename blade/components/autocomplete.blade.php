{{--
    Milled – Autocomplete (Textfeld mit Vorschlägen)

    Was: Ein Textfeld, das beim Tippen passende Vorschläge zeigt. Der Wert ist immer der eingetippte Text; ein Vorschlag
         füllt ihn nur aus. Eigene Eingaben sind erlaubt (z. B. ein neues Schlagwort oder ein Ort, der nicht in der Liste steht).
    Abgrenzung: Für eine Auswahl aus festen Einträgen (mit Gruppen, Icons, gesperrten Einträgen) ist <x-milled::select-menu> da.
    Bedienung: Pfeiltasten wählen einen Vorschlag, Enter übernimmt ihn (ohne gewählten Vorschlag bleibt die eigene Eingabe),
               Esc schließt die Liste, ein zweites Esc leert das Feld. Jede Übernahme löst "milled-picked" aus.
    Vom Server (Livewire): filter="server" und wire:model.live am Feld; die Komponente zeigt dann genau die Vorschläge,
               die der Server liefert, und filtert nicht selbst.

    Vorschläge: Liste von Texten ['Berlin', 'Bremen'] oder von Arrays mit label und optional description und value
                (value = Text, der ins Feld übernommen wird; Standard: label).

    Props:
      options      Vorschläge (siehe oben)
      value        Startwert des Feldes
      placeholder  Platzhalter
      filter       client | server (Standard: client): client = beim Tippen im Browser filtern, server = Liste kommt fertig vom Server
      min-chars    Zeichen, ab denen Vorschläge erscheinen (Standard: 1)
      empty        Hinweis, wenn nichts passt (Standard: Keine Vorschläge, deine Eingabe wird übernommen.)
      size         xs | sm | md | lg (Standard: md) – Höhe 24/32/40/48 px, gleich wie Buttons und Eingabefelder
      variant      filled | outline (Standard: filled) – wie beim Input
      invalid      true = roter Rahmen und aria-invalid
      id           ID des Feldes (damit ein Label per for darauf zeigen kann)
    Weitere Attribute (name, wire:model, x-model, required …) landen auf dem Eingabefeld.
--}}
@props([
    'options' => [],
    'value' => '',
    'placeholder' => null,
    'filter' => 'client',
    'minChars' => 1,
    'empty' => 'Keine Vorschläge, deine Eingabe wird übernommen.',
    'size' => 'md',
    'variant' => 'filled',
    'invalid' => false,
    'id' => null,
])

@php
    $filter = $filter === 'server' ? 'server' : 'client';
    $listId = 'milled-autocomplete-'.substr(md5(uniqid('', true)), 0, 8);

    // Vorschläge vereinheitlichen: Text, [schlüssel => text] oder ['label' => …, 'description' => …, 'value' => …]
    $vorschlaege = collect($options)->map(fn ($option) => is_array($option)
        ? ['label' => (string) $option['label'], 'description' => $option['description'] ?? null, 'value' => (string) ($option['value'] ?? $option['label'])]
        : ['label' => (string) $option, 'description' => null, 'value' => (string) $option]
    )->values();
@endphp

<div
    class="milled-autocomplete"
    x-data="milledAutocomplete({ filter: @js($filter), minChars: {{ max(0, (int) $minChars) }} })"
    x-on:click.outside="open && close()"
>
    <input
        type="text"
        x-ref="input"
        role="combobox"
        aria-autocomplete="list"
        aria-controls="{{ $listId }}"
        aria-expanded="false"
        x-bind:aria-expanded="open ? 'true' : 'false'"
        autocomplete="off"
        value="{{ $value }}"
        @if ($id) id="{{ $id }}" @endif
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @if ($invalid) aria-invalid="true" @endif
        x-on:input="onInput()"
        x-on:keydown.arrow-down.prevent="move(1)"
        x-on:keydown.arrow-up.prevent="move(-1)"
        x-on:keydown.enter="onEnter($event)"
        x-on:keydown.escape="onEscape($event)"
        x-on:keydown.tab="close()"
        {{ $attributes->class(['milled-input', "milled-input--{$size}" => $size !== 'md', 'milled-input--outline' => $variant === 'outline']) }}
    />

    <ul id="{{ $listId }}" x-ref="list" role="listbox" x-show="open" x-cloak class="milled-autocomplete__list milled-scrollbar">
        @foreach ($vorschlaege as $index => $vorschlag)
            <li
                id="{{ $listId }}-{{ $index }}"
                role="option"
                aria-selected="false"
                data-value="{{ $vorschlag['value'] }}"
                data-search="{{ $vorschlag['label'] }} {{ $vorschlag['description'] }}"
                class="milled-autocomplete__option"
                x-on:mousedown.prevent="pick($el)"
            >
                <span class="milled-autocomplete__label">{{ $vorschlag['label'] }}</span>
                @if ($vorschlag['description'])<span class="milled-autocomplete__description">{{ $vorschlag['description'] }}</span>@endif
            </li>
        @endforeach
        <li role="presentation" class="milled-autocomplete__empty" x-show="visibleCount === 0">{{ $empty }}</li>
    </ul>
</div>
