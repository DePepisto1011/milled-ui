{{--
    Milled – Filter über einer Tabelle (Dropdown mit Häkchen)

    Gehört in den Slot "filters" von <x-milled::table>. Mehrere Werte eines Filters gelten mit "oder",
    mehrere Filter zusammen mit "und". Ohne options werden alle Werte der Spalte automatisch angeboten (mit Anzahl).

    Props:
      column   Schlüssel der Spalte (key am th, sonst aus der Beschriftung, z. B. "rolle")
      label    Beschriftung des Knopfs, z. B. "Rolle"
      options  Feste Optionen: ['Admin', 'Design'] oder ['wert' => 'Beschriftung']; verglichen wird mit dem Text der
               Zelle bzw. ihrem data-filter (Prop filter an <x-milled::td>)
      icon     Icon im Knopf (Standard: funnel)
--}}
@props(['column', 'label' => null, 'options' => [], 'icon' => 'funnel'])

@php
    $given = collect($options)->map(fn ($text, $value) => ['value' => (string) (is_int($value) ? $text : $value), 'label' => (string) $text])->values()->all();
    $label ??= ucfirst($column);
@endphp

<x-milled::dropdown {{ $attributes }}>
    <x-slot:trigger>
        <x-milled::button variant="secondary" size="sm" class="border-dashed" x-bind:class="filterCount('{{ $column }}') > 0 && '!border-solid'">
            <x-milled::icon :name="$icon" class="size-4" /> {{ $label }}
            <span class="milled-table__count" x-show="filterCount('{{ $column }}') > 0" x-cloak x-text="filterCount('{{ $column }}')"></span>
        </x-milled::button>
    </x-slot:trigger>
    <x-milled::menu-label>{{ $label }}</x-milled::menu-label>
    <div class="milled-scrollbar max-h-72 overflow-y-auto">
        <template x-for="option in filterOptions('{{ $column }}', @js($given))" x-bind:key="option.value">
            <button type="button" role="menuitemcheckbox" tabindex="-1" class="milled-menu-item" x-bind:aria-checked="isFiltered('{{ $column }}', option.value) ? 'true' : 'false'" x-on:click="toggleFilter('{{ $column }}', option.value)">
                <span class="milled-menu-check" aria-hidden="true"><x-milled::icon name="check" class="size-4" /></span>
                <span class="flex-1" x-text="option.label"></span>
                <span class="milled-menu-item__hint" x-text="option.count"></span>
            </button>
        </template>
    </div>
    <div x-show="filterCount('{{ $column }}') > 0" x-cloak>
        <x-milled::menu-separator />
        <x-milled::menu-item x-on:click="clearFilter('{{ $column }}')">Auswahl aufheben</x-milled::menu-item>
    </div>
</x-milled::dropdown>
