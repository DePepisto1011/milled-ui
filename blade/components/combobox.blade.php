{{--
    Milled – Combobox (durchsuchbare Auswahl)

    Props:
      options      Liste aus ['value' => …, 'label' => …] oder ein einfaches Array [wert => label]
      value        vorausgewählter Wert
      placeholder  Platzhalter im Suchfeld
      size         xs | sm | md | lg (Standard: md) – Höhe 24/32/40/48 px, gleich wie Buttons derselben Größe
      invalid      true = roter Rahmen
      id           ID des sichtbaren Eingabefelds (damit ein Label per for darauf zeigen kann)
    Der gewählte Wert steht in einem versteckten Feld (name, wire:model … gehören dorthin).
--}}
@props(['options' => [], 'value' => '', 'size' => 'md', 'placeholder' => 'Suchen oder auswählen …', 'invalid' => false, 'id' => null])

@php
    $listId = 'milled-combobox-'.substr(md5(uniqid('', true)), 0, 8);
@endphp

@php
    // Einfaches Array [wert => label] in die Listenform umwandeln.
    $normalized = collect($options)->map(fn ($option, $key) => is_array($option)
        ? ['value' => (string) $option['value'], 'label' => (string) $option['label']]
        : ['value' => (string) $key, 'label' => (string) $option]
    )->values()->all();
@endphp

<div
    class="milled-combobox"
    x-data="milledCombobox({ options: @js($normalized), value: @js((string) $value) })"
    x-on:click.outside="open && close()"
    x-on:keydown.escape="open && (close(), $event.stopPropagation())"
>
    <input
        type="text"
        role="combobox"
        aria-expanded="false"
        @if ($id) id="{{ $id }}" @endif
        aria-controls="{{ $listId }}"
        x-bind:aria-activedescendant="open && filtered[active] ? `{{ $listId }}-${active}` : null"
        autocomplete="off"
        aria-autocomplete="list"
        x-bind:aria-expanded="open ? 'true' : 'false'"
        placeholder="{{ $placeholder }}"
        class="milled-input @if ($size !== 'md') milled-input--{{ $size }} @endif"
        @if ($invalid) aria-invalid="true" @endif
        x-model="query"
        x-on:focus="show()"
        x-on:click="show()"
        x-on:input="onType()"
        x-on:keydown.arrow-down.prevent="move(1)"
        x-on:keydown.arrow-up.prevent="move(-1)"
        x-on:keydown.enter.prevent="open && choose()"
    />
    <svg class="milled-combobox__chevron" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 8l5 5 5-5" /></svg>
    <input type="hidden" x-ref="hidden" {{ $attributes }} value="{{ $value }}" />

    <ul x-show="open" x-cloak role="listbox" id="{{ $listId }}" class="milled-listbox">
        <template x-for="(option, index) in filtered" x-bind:key="option.value">
            <li
                role="option"
                x-bind:id="`{{ $listId }}-${index}`"
                class="milled-listbox__option"
                x-bind:class="{ 'milled-listbox__option--active': index === active }"
                x-bind:aria-selected="String(option.value) === String(value)"
                x-text="option.label"
                x-on:mousedown.prevent="choose(option)"
                x-on:mousemove="active = index"
            ></li>
        </template>
        <li x-show="filtered.length === 0" class="milled-listbox__empty" role="status">Keine Treffer.</li>
    </ul>
</div>
