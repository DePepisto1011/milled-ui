{{--
    Milled – Tabelle mit Sortierung, Suche, Filtern, Spaltenauswahl und fixierten Spalten

    Aufbau:
      <x-milled::table searchable columns sticky="last">
          <x-slot:filters>
              <x-milled::table-filter column="rolle" label="Rolle" />
          </x-slot:filters>
          <x-slot:head>
              <tr><x-milled::th sortable>Name</x-milled::th><x-milled::th key="rolle">Rolle</x-milled::th><x-milled::th label="Aktionen" :hideable="false" /></tr>
          </x-slot:head>
          <x-milled::tr><x-milled::td>Anna</x-milled::td><x-milled::td>Admin</x-milled::td><x-milled::td>…</x-milled::td></x-milled::tr>
      </x-milled::table>

    Sortieren, Suchen und Filtern passieren im Browser auf den gelieferten Zeilen. Für große Datenmengen
    (Seitenweise Laden, Sortieren in der Datenbank) bitte serverseitig lösen (z. B. mit Livewire); eigene Bedienelemente
    gehören dann in den Slot "filters" bzw. "actions".

    Props:
      searchable   true = Suchfeld über der Tabelle
      columns      true = Menü "Spalten" zum Ein- und Ausblenden von Spalten
      remember     Schlüssel, unter dem die Spaltenauswahl im Browser gespeichert wird (z. B. "kunden")
      sticky       first | last | both – erste und/oder letzte Spalte beim seitlichen Scrollen fixieren
      placeholder  Platzhalter des Suchfelds
      empty        Text, wenn keine Zeile zu Suche und Filtern passt
      caption      Beschriftung der Tabelle für Screenreader (nicht sichtbar)

    Slots:
      head     Kopfzeile (tr mit th)
      default  Zeilen (tr)
      filters  Filter links in der Leiste, z. B. <x-milled::table-filter>
      actions  Eigene Knöpfe rechts in der Leiste (z. B. "Exportieren")
--}}
@props([
    'searchable' => false,
    'columns' => false,
    'remember' => null,
    'sticky' => null,
    'placeholder' => 'Suchen …',
    'empty' => 'Keine Einträge gefunden.',
    'caption' => null,
])

@php
    $hasFilters = isset($filters) && trim((string) $filters) !== '';
    $hasActions = isset($actions) && trim((string) $actions) !== '';
    $showToolbar = $searchable || $columns || $hasFilters || $hasActions;
@endphp

<div x-data="milledTable({ remember: @js($remember) })" x-bind:data-milled-table="uid" class="milled-table-wrap">
    {{-- Ausgeblendete Spalten (per CSS, damit es auch für später geladene Zeilen gilt) --}}
    <style x-text="columnCss()"></style>

    @if ($showToolbar)
        <div class="milled-table-toolbar">
            <div class="milled-table-toolbar__start">
                @if ($searchable)
                    <div class="w-full sm:w-60">
                        <x-milled::input type="search" size="sm" placeholder="{{ $placeholder }}" aria-label="Tabelle durchsuchen" x-model="query" x-on:input="filter()" />
                    </div>
                @endif
                @if ($hasFilters)
                    {{ $filters }}
                    <x-milled::button variant="ghost" size="sm" x-show="activeFilters() > 0" x-cloak x-on:click="clearAll()">
                        <x-milled::icon name="x-mark" class="size-4" /> Filter zurücksetzen
                    </x-milled::button>
                @endif
            </div>
            <div class="milled-table-toolbar__end">
                @if ($searchable || $hasFilters)
                    <span class="font-milled-mono text-xs text-milled-muted" aria-live="polite"><span x-text="visible"></span> Einträge</span>
                @endif
                {{ $actions ?? '' }}
                @if ($columns)
                    <x-milled::dropdown placement="bottom-end">
                        <x-slot:trigger>
                            <x-milled::button variant="secondary" size="sm">
                                <x-milled::icon name="adjustments-horizontal" class="size-4" /> Spalten
                                <span class="milled-table__count" x-show="hiddenCount() > 0" x-cloak x-text="columns.length - hiddenCount() + '/' + columns.length"></span>
                            </x-milled::button>
                        </x-slot:trigger>
                        <x-milled::menu-label>Spalten anzeigen</x-milled::menu-label>
                        <template x-for="column in hideableColumns()" x-bind:key="column.key">
                            <button type="button" role="menuitemcheckbox" tabindex="-1" class="milled-menu-item" x-bind:aria-checked="column.shown ? 'true' : 'false'" x-on:click="toggleColumn(column.key)">
                                <span class="milled-menu-check" aria-hidden="true"><x-milled::icon name="check" class="size-4" /></span>
                                <span x-text="column.label"></span>
                            </button>
                        </template>
                        <x-milled::menu-separator />
                        <x-milled::menu-item x-on:click="showAllColumns()">Alle anzeigen</x-milled::menu-item>
                    </x-milled::dropdown>
                @endif
            </div>
        </div>
    @endif

    <div
        x-ref="scroll"
        data-milled-scroll
        class="milled-table-scroll"
        x-on:scroll.passive="updateScroll()"
        x-on:resize.window="updateScroll()"
        x-bind:data-scroll-start="canScrollStart ? 'true' : 'false'"
        x-bind:data-scroll-end="canScrollEnd ? 'true' : 'false'"
    >
        <table {{ $attributes->class(['milled-table', 'milled-table--sticky-first' => in_array($sticky, ['first', 'both'], true), 'milled-table--sticky-last' => in_array($sticky, ['last', 'both'], true)]) }}>
            @if ($caption)<caption class="milled-sr-only">{{ $caption }}</caption>@endif
            <thead x-ref="head">{{ $head }}</thead>
            <tbody x-ref="body">{{ $slot }}</tbody>
        </table>
    </div>
    <p x-show="visible === 0" x-cloak class="milled-table__empty">{{ $empty }}</p>
</div>
