{{--
    Milled - Tabellenspalte (Kopfzelle)

    Was: Eine Spalte im Tabellenkopf, gehört in <milled:table-columns>. Mit sortable lässt sich nach ihr sortieren: im Browser (Standard)
         oder auf dem Server, wenn sorted gesetzt ist (z. B. mit Livewire und wire:click).
    Warum: Der Kopf ist wie bei den Zeilen eine eigene Komponente; kein rohes <tr> im Slot nötig.

    Beispiel (Sortieren auf dem Server):
      <milled:table-column sortable :sorted="$sortBy === 'datum'" :direction="$sortDirection" wire:click="sort('datum')">Datum</milled:table-column>

    Props:
      sortable   true = klickbar zum Sortieren (nur innerhalb von <milled:table>)
      sorted     true/false = die Sortierung macht der Server: diese Spalte ist die sortierte (true) oder nicht (false); wire:click, x-on:click usw.
                 gehören dann an den Knopf der Spalte. Ohne Angabe sortiert der Browser.
      direction  asc | desc: Richtung der sortierten Spalte (nur mit sorted)
      index      Spaltennummer ab 0; wird bei sortable automatisch gezählt, wenn nicht angegeben
      key        Schlüssel der Spalte für Filter und gespeicherte Spaltenauswahl (Standard: aus der Beschriftung, z. B. "erstellt-am")
      label      Name im Menü "Spalten", wenn die Zelle selbst keinen Text hat (z. B. "Aktionen"; wird nur für Screenreader angezeigt)
      hideable   false = Spalte lässt sich nicht ausblenden (z. B. Name oder Aktionen)
      hidden     true = Spalte ist anfangs ausgeblendet (über "Spalten" einblendbar)
--}}
@props(['sortable' => false, 'sorted' => null, 'direction' => 'asc', 'index' => null, 'key' => null, 'label' => null, 'hideable' => true, 'hidden' => false])
@php
    $data = array_filter([
        'data-key' => $key,
        'data-label' => $label,
        'data-hideable' => $hideable ? null : 'false',
        'data-hidden' => $hidden ? 'true' : null,
    ], fn ($value) => $value !== null);
    $serverSorted = $sortable && $sorted !== null;
    $isSorted = $serverSorted && filter_var($sorted, FILTER_VALIDATE_BOOLEAN);
    $desc = $direction === 'desc';
@endphp
@if ($serverSorted)
    <th scope="col" aria-sort="{{ $isSorted ? ($desc ? 'descending' : 'ascending') : 'none' }}" {{ $attributes->whereDoesntStartWith(['wire:', 'x-on:', '@'])->merge($data) }}>
        <button type="button" class="milled-table__sort" {{ $attributes->whereStartsWith(['wire:', 'x-on:', '@']) }}>
            <span>{{ $slot }}</span>
            <span class="milled-table__sort-icon" aria-hidden="true"><milled:icon name="chevron-up-down" class="milled-table__sort-none" /><milled:icon name="chevron-up" class="milled-table__sort-up" /><milled:icon name="chevron-down" class="milled-table__sort-down" /></span>
        </button>
    </th>
@elseif ($sortable)
    <th scope="col" x-data="{ col: Array.from($el.parentElement.children).indexOf($el) }" x-bind:aria-sort="ariaSort(col)" {{ $attributes->merge($data) }}>
        <button type="button" class="milled-table__sort" x-on:click="sortBy(col)">
            <span>{{ $slot }}</span>
            <span class="milled-table__sort-icon" aria-hidden="true"><milled:icon name="chevron-up-down" class="milled-table__sort-none" /><milled:icon name="chevron-up" class="milled-table__sort-up" /><milled:icon name="chevron-down" class="milled-table__sort-down" /></span>
        </button>
    </th>
@else
    <th scope="col" {{ $attributes->merge($data) }}>@if ($label && trim((string) $slot) === '')<span class="milled-sr-only">{{ $label }}</span>@else{{ $slot }}@endif</th>
@endif
