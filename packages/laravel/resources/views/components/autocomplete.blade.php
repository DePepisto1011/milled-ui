{{--
    Milled – Autocomplete (Textfeld mit Vorschlägen)

    Was: Ein Textfeld, das beim Tippen passende Vorschläge zeigt. Der Wert ist immer der eingetippte Text; ein Vorschlag
         füllt ihn nur aus. Eigene Eingaben sind erlaubt (z. B. ein neues Schlagwort oder ein Ort, der nicht in der Liste steht).
    Abgrenzung: Für eine Auswahl aus festen Einträgen (mit Gruppen, Icons, gesperrten Einträgen) ist <milled:select-menu> da.
    Bedienung: Pfeiltasten wählen einen Vorschlag, Enter übernimmt ihn (ohne gewählten Vorschlag bleibt die eigene Eingabe),
               Esc schließt die Liste, ein zweites Esc leert das Feld. Jede Übernahme löst "milled-picked" aus.
    Vom Server (Livewire): filter="server" und wire:model.live am Feld; die Komponente zeigt dann genau die Vorschläge,
               die der Server liefert, und filtert nicht selbst.
    Vom Server (ohne Livewire): filter="remote" und url="/orte": die Komponente holt die Vorschläge selbst (GET /orte?q=Text, JSON-Liste)
               mit kurzer Pause und bricht veraltete Anfragen ab. Die Gegenstelle: Route::milledAutocomplete('/orte', ListSource::make([…]))

    Vorschläge: Liste von Texten ['Berlin', 'Bremen'] oder von Arrays mit label und optional description und value
                (value = Text, der ins Feld übernommen wird; Standard: label).

    Props:
      options      Vorschläge (siehe oben)
      value        Startwert des Feldes
      placeholder  Platzhalter
      filter       client | server | remote (Standard: client): client = beim Tippen im Browser filtern, server = Liste kommt fertig von Livewire,
                   remote = die Komponente holt sie selbst von url
      url          Adresse für filter="remote"; der Suchtext hängt als Parameter an
      param        Name dieses Parameters (Standard: q)
      debounce     Pause in Millisekunden nach dem letzten Tastendruck, bevor gesucht wird (Standard: 250)
      min-chars    Zeichen, ab denen Vorschläge erscheinen (Standard: 1)
      empty        Hinweis, wenn nichts passt (Standard: Keine Vorschläge, deine Eingabe wird übernommen.)
      size         xs | sm | md | lg | xl (Standard: md) - Höhe 24/32/40/48/56 px, gleich wie Buttons und Eingabefelder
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
    'url' => null,
    'param' => 'q',
    'debounce' => 250,
    'minChars' => 1,
    'empty' => __('milled::milled.autocomplete.empty'),
    'size' => 'md',
    'variant' => 'filled',
    'invalid' => false,
    'id' => null,
])

@php
    $filter = in_array($filter, ['server', 'remote'], true) ? $filter : 'client';
    // ohne Adresse gibt es nichts zu holen
    $filter = $filter === 'remote' && ! $url ? 'client' : $filter;
    // Größe und Variante wie beim Input (Audit C2-31); base ist der ältere Name für md
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'md';
    $variant = $variant === 'outline' ? 'outline' : 'filled';
    // Ansage der Trefferzahl (Audit C2-29)
    $messages = ['empty' => $empty, 'one' => __('milled::milled.autocomplete.one'), 'many' => __('milled::milled.autocomplete.many')];
    $listId = \Milled\Milled::id('autocomplete', $attributes, $id ? $id.'-list' : null);

    // Vorschläge vereinheitlichen: Text, [schlüssel => text] oder ['label' => …, 'description' => …, 'value' => …]
    $vorschlaege = collect($options)->map(fn ($option) => is_array($option)
        ? ['label' => (string) $option['label'], 'description' => $option['description'] ?? null, 'value' => (string) ($option['value'] ?? $option['label'])]
        : ['label' => (string) $option, 'description' => null, 'value' => (string) $option]
    )->values();
@endphp

<div
    class="milled-autocomplete"
    x-data="milledAutocomplete({ filter: @js($filter), minChars: {{ max(0, (int) $minChars) }}, url: @js($url), param: @js($param), debounce: {{ max(0, (int) $debounce) }}, messages: @js($messages) })"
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

    <ul id="{{ $listId }}" x-ref="list" role="listbox" x-show="open" x-cloak class="milled-panel milled-autocomplete__list milled-scrollbar">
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
        <li role="presentation" class="milled-autocomplete__empty" x-show="visibleCount === 0 && !loading">{{ $empty }}</li>
    </ul>
    {{-- Ansage für Screenreader: Zahl der Vorschläge bzw. "Keine Vorschläge" (Audit C2-29) --}}
    <span class="milled-sr-only" role="status" x-text="status()"></span>
</div>
