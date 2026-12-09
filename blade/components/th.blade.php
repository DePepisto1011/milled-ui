{{--
    Milled – Tabellenkopf-Zelle

    Props:
      sortable  true = klickbar zum Sortieren (nur innerhalb von <x-milled::table>)
      index     Spaltennummer ab 0; wird bei sortable automatisch gezählt, wenn nicht angegeben
--}}
@props(['sortable' => false, 'index' => null])

@if ($sortable)
    <th scope="col" x-data="{ col: Array.from($el.parentElement.children).indexOf($el) }" x-bind:aria-sort="ariaSort(col)" {{ $attributes }}>
        <button type="button" class="milled-table__sort" x-on:click="sortBy(col)">
            <span>{{ $slot }}</span>
            <x-milled::icon name="chevron-up-down" class="milled-table__sort-icon" />
        </button>
    </th>
@else
    <th scope="col" {{ $attributes }}>{{ $slot }}</th>
@endif
