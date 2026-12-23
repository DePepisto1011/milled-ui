{{--
    Milled – Tabelle mit Sortierung, Suche, Filtern, Spaltenauswahl und fixierten Spalten

    Aufbau:
      <milled:table searchable columns sticky="last">
          <x-slot:filters>
              <milled:table-filter column="rolle" label="Rolle" />
          </x-slot:filters>
          <milled:table-columns>
              <milled:table-column sortable>Name</milled:table-column>
              <milled:table-column key="rolle">Rolle</milled:table-column>
              <milled:table-column label="Aktionen" :hideable="false" />
          </milled:table-columns>
          <milled:table-rows>
              <milled:table-row><milled:table-cell>Anna</milled:table-cell><milled:table-cell>Admin</milled:table-cell><milled:table-cell>…</milled:table-cell></milled:table-row>
          </milled:table-rows>
      </milled:table>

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
      selectable   multiple | single: Zeilen auswählen. Kästchen in jeder Zeile (<milled:table-row key="…">), bei multiple im Kopf "Alle sichtbaren
                   auswählen". Jede Änderung meldet milled-table-selection { id, keys, count } an window (z. B. für <milled:action-bar table="…">)
      id           Name der Tabelle in den Ereignissen der Auswahl (Standard: automatisch)
      striped      true = jede zweite sichtbare Zeile getönt (Zebra-Streifen)
      header       default | gray: grau getönter Tabellenkopf (Standard: default)
      sticky-header  true = Kopfzeile bleibt beim Scrollen oben stehen (mit max-height)
      max-height   höchste Höhe des Tabellenbereichs als CSS-Wert, z. B. 24rem; darüber scrollt er senkrecht
      size         sm | md | lg: Zeilenhöhe 32 (dicht) | 40 (Standard) | 48 (luftig)

    Slots:
      default  <milled:table-columns> (Kopf) und <milled:table-rows> (Zeilen)
      filters  Filter links in der Leiste, z. B. <milled:table-filter>
      actions  Eigene Knöpfe rechts in der Leiste (z. B. "Exportieren")
      footer   Zeile unter der Tabelle, z. B. Seitenzahlen oder eine Summe
--}}
@props([
    'searchable' => false,
    'columns' => false,
    'remember' => null,
    'sticky' => null,
    'placeholder' => __('milled::milled.common.search_placeholder'),
    'empty' => __('milled::milled.table.empty'),
    'caption' => null,
    'selectable' => false,
    'id' => null,
    'striped' => false,
    'header' => 'default',
    'stickyHeader' => false,
    'maxHeight' => null,
    'size' => 'md',
])

@php
    // Zeilenhöhen gibt es in sm, md und lg; xs und xl der Matrix fallen auf die nächste Stufe
    $size = match (\Milled\Props::size($size)) {
        'xs', 'sm' => 'sm',
        'lg', 'xl' => 'lg',
        default => 'md',
    };
    // Nur einfache CSS-Längen (24rem, 60vh, calc(100vh - 8rem)) als Variable: keine Zeichen, mit denen weitere Eigenschaften entstehen
    $maxHeight = is_string($maxHeight) && preg_match('/^[\w.%() +\-*\/]+$/', trim($maxHeight)) ? trim($maxHeight) : null;
    $hasFilters = isset($filters) && trim((string) $filters) !== '';
    $hasActions = isset($actions) && trim((string) $actions) !== '';
    $showToolbar = $searchable || $columns || $hasFilters || $hasActions;
    $selectable = in_array($selectable, ['multiple', 'single'], true) ? $selectable : ($selectable === true ? 'multiple' : '');
    $striped = \Milled\Props::bool($striped);
    $stickyHeader = \Milled\Props::bool($stickyHeader);

    // Auswahl: Kopfzelle mit "Alle sichtbaren auswählen" (nur bei multiple) vorn in die Kopfzeile setzen
    $content = (string) $slot;
    if ($selectable !== '') {
        $selectAll = $selectable === 'multiple'
            ? '<input type="checkbox" class="milled-checkbox" aria-label="'.e(__('milled::milled.table.select_all')).'" x-bind:checked="headState === \'all\'" x-effect="$el.indeterminate = headState === \'some\'" x-on:change="toggleAll()">'
            : '<span class="milled-sr-only">'.e(__('milled::milled.table.selection')).'</span>';
        $content = preg_replace('/(<thead\b[^>]*>\s*<tr\b[^>]*>)/', '$1<th scope="col" class="milled-table__select">'.$selectAll.'</th>', $content, 1) ?? $content;
    }
@endphp

<div x-data="milledTable({ remember: @js($remember), selectable: @js($selectable), id: @js($id), striped: @js($striped) })" x-bind:data-milled-table="uid" x-on:milled-table-clear.window="onClear($event.detail)" class="milled-table-wrap">
    {{-- Ausgeblendete Spalten (per CSS, damit es auch für später geladene Zeilen gilt) --}}
    <style x-text="columnCss()"></style>

    @if ($showToolbar)
        <div class="milled-table-toolbar">
            <div class="milled-table-toolbar__start">
                @if ($searchable)
                    <div class="milled-table-toolbar__search">
                        <milled:input type="search" size="sm" placeholder="{{ $placeholder }}" :aria-label="__('milled::milled.table.search')" x-model="query" x-on:input="filter()" />
                    </div>
                @endif
                @if ($hasFilters)
                    {{ $filters }}
                    <milled:button variant="ghost" size="sm" x-show="activeFilters() > 0" x-cloak x-on:click="clearAll()">
                        <milled:icon name="x-mark" /> {{ __('milled::milled.table.reset_filters') }}
                    </milled:button>
                @endif
            </div>
            <div class="milled-table-toolbar__end">
                @if ($searchable || $hasFilters)
                    <span class="milled-table__entries" aria-live="polite"><span x-text="visible"></span> {{ __('milled::milled.table.entries') }}</span>
                @endif
                {{ $actions ?? '' }}
                @if ($columns)
                    <milled:dropdown placement="bottom-end">
                        <x-slot:trigger>
                            <milled:button variant="secondary" size="sm">
                                <milled:icon name="adjustments-horizontal" /> {{ __('milled::milled.table.columns_button') }}
                                <span class="milled-table__count" x-show="hiddenCount() > 0" x-cloak x-text="columns.length - hiddenCount() + '/' + columns.length"></span>
                            </milled:button>
                        </x-slot:trigger>
                        <milled:menu-label>{{ __('milled::milled.table.columns') }}</milled:menu-label>
                        <template x-for="column in hideableColumns()" x-bind:key="column.key">
                            <button type="button" role="menuitemcheckbox" tabindex="-1" class="milled-menu-item" x-bind:aria-checked="column.shown ? 'true' : 'false'" x-on:click="toggleColumn(column.key)">
                                <span class="milled-menu-check" aria-hidden="true"><milled:icon name="check" /></span>
                                <span x-text="column.label"></span>
                            </button>
                        </template>
                        <milled:menu-separator />
                        <milled:menu-item x-on:click="showAllColumns()">{{ __('milled::milled.table.show_all') }}</milled:menu-item>
                    </milled:dropdown>
                @endif
            </div>
        </div>
    @endif

    <div
        x-ref="scroll"
        data-milled-scroll
        class="milled-table-scroll"
        @if ($maxHeight) data-max-height style="--milled-table-max-height: {{ $maxHeight }}" @endif
        x-on:scroll.passive="updateScroll()"
        x-on:resize.window="updateScroll()"
        x-bind:data-scroll-start="canScrollStart ? 'true' : 'false'"
        x-bind:data-scroll-end="canScrollEnd ? 'true' : 'false'"
    >
        <table {{ $attributes->class(['milled-table', 'milled-table--'.$size => $size !== 'md', 'milled-table--selectable' => $selectable !== '', 'milled-table--striped' => $striped, 'milled-table--header-gray' => $header === 'gray', 'milled-table--sticky-header' => $stickyHeader, 'milled-table--sticky-first' => in_array($sticky, ['first', 'both'], true), 'milled-table--sticky-last' => in_array($sticky, ['last', 'both'], true)]) }}>
            @if ($caption)<caption class="milled-sr-only">{{ $caption }}</caption>@endif
            {!! $content !!}
        </table>
    </div>
    <p x-show="visible === 0" x-cloak class="milled-table__empty">{{ $empty }}</p>
    @isset($footer)<div class="milled-table__footer">{{ $footer }}</div>@endisset
</div>
