{{--
    Milled – Filter über einer Tabelle (Dropdown mit Häkchen)

    Gehört in den Slot "filters" von <milled:table>. Mehrere Werte eines Filters gelten mit "oder",
    mehrere Filter zusammen mit "und". Ohne options werden alle Werte der Spalte automatisch angeboten (mit Anzahl).

    Props:
      column   Schlüssel der Spalte (key an table-column, sonst aus der Beschriftung, z. B. "rolle")
      label    Beschriftung des Knopfs, z. B. "Rolle"
      options  Feste Optionen: ['Admin', 'Design'] oder ['wert' => 'Beschriftung']; verglichen wird mit dem Text der
               Zelle bzw. ihrem data-filter (Prop filter an <milled:table-cell>)
      icon     Icon im Knopf (Standard: funnel)
--}}
@props(['column', 'label' => null, 'options' => [], 'icon' => 'funnel'])

@php
    $given = collect($options)->map(fn ($text, $value) => ['value' => (string) (is_int($value) ? $text : $value), 'label' => (string) $text])->values()->all();
    $label ??= ucfirst($column);
@endphp

<milled:dropdown {{ $attributes }}>
    <x-slot:trigger>
        <milled:button variant="secondary" size="sm" class="milled-table-filter__trigger" x-bind:data-active="filterCount('{{ $column }}') > 0 ? 'true' : 'false'">
            <milled:icon :name="$icon" /> {{ $label }}
            <span class="milled-table__count" x-show="filterCount('{{ $column }}') > 0" x-cloak x-text="filterCount('{{ $column }}')"></span>
        </milled:button>
    </x-slot:trigger>
    <milled:menu-label>{{ $label }}</milled:menu-label>
    <div class="milled-scrollbar milled-table-filter__list">
        <template x-for="option in filterOptions('{{ $column }}', @js($given))" x-bind:key="option.value">
            <button type="button" role="menuitemcheckbox" tabindex="-1" class="milled-menu-item" x-bind:aria-checked="isFiltered('{{ $column }}', option.value) ? 'true' : 'false'" x-on:click="toggleFilter('{{ $column }}', option.value)">
                <span class="milled-menu-check" aria-hidden="true"><milled:icon name="check" /></span>
                <span class="milled-table-filter__label" x-text="option.label"></span>
                <span class="milled-menu-item__hint" x-text="option.count"></span>
            </button>
        </template>
    </div>
    <div x-show="filterCount('{{ $column }}') > 0" x-cloak>
        <milled:menu-separator />
        <milled:menu-item x-on:click="clearFilter('{{ $column }}')">{{ __('milled::milled.table.clear') }}</milled:menu-item>
    </div>
</milled:dropdown>
