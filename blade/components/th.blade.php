{{--
    Milled – Tabellenkopf-Zelle

    Props:
      sortable  true = klickbar zum Sortieren (nur innerhalb von <x-milled::table>)
      index     Spaltennummer ab 0; wird bei sortable automatisch gezählt, wenn nicht angegeben
      key       Schlüssel der Spalte für Filter und gespeicherte Spaltenauswahl (Standard: aus der Beschriftung, z. B. "erstellt-am")
      label     Name im Menü "Spalten", wenn die Zelle selbst keinen Text hat (z. B. "Aktionen"; wird nur für Screenreader angezeigt)
      hideable  false = Spalte lässt sich nicht ausblenden (z. B. Name oder Aktionen)
      hidden    true = Spalte ist anfangs ausgeblendet (über "Spalten" einblendbar)
--}}
@props(['sortable' => false, 'index' => null, 'key' => null, 'label' => null, 'hideable' => true, 'hidden' => false])

@php
    $data = array_filter([
        'data-key' => $key,
        'data-label' => $label,
        'data-hideable' => $hideable ? null : 'false',
        'data-hidden' => $hidden ? 'true' : null,
    ], fn ($value) => $value !== null);
@endphp

@if ($sortable)
    <th scope="col" x-data="{ col: Array.from($el.parentElement.children).indexOf($el) }" x-bind:aria-sort="ariaSort(col)" {{ $attributes->merge($data) }}>
        <button type="button" class="milled-table__sort" x-on:click="sortBy(col)">
            <span>{{ $slot }}</span>
            <x-milled::icon name="chevron-up-down" class="milled-table__sort-icon" />
        </button>
    </th>
@else
    <th scope="col" {{ $attributes->merge($data) }}>@if ($label && trim((string) $slot) === '')<span class="milled-sr-only">{{ $label }}</span>@else{{ $slot }}@endif</th>
@endif
