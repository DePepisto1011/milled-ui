{{--
    Milled - Data Table (Tabelle aus Spalten-Definitionen und Daten)

    Was: Baut eine <milled:table> aus einer Liste von Spalten (Milled\Table\Column) und einer Liste von Zeilen. Sortieren, Suchen, Filtern,
         Spaltenauswahl, Zeilenauswahl, Zebra-Streifen und fester Kopf sind dieselben wie bei der Tabelle.
    Warum: Meist stehen die Daten schon als Array oder Eloquent-Sammlung bereit; die Spalten einmal in PHP zu beschreiben ist kürzer und
           bleibt an einer Stelle. Werte werden mit data_get() gelesen (Arrays, Objekte, Modelle, "team.name"). Wer eine Zelle ganz frei
           gestalten will, nimmt Column::cell(). Für riesige Datenmengen bitte serverseitig sortieren und seitenweise laden; dann steuert
           dein Livewire-Code rows und die Bedienelemente in den Slots filters und actions.

        $columns = [Column::make('name', 'Name')->sortable()->rowHeader(), Column::make('status')->filterable()->badge(['aktiv' => 'success'])];
        <milled:data-table :columns="$columns" :rows="$members" row-key="id" searchable selectable="multiple" id="members" />

    Props:
      columns      Spalten: Liste aus Milled\Table\Column (oder Arrays mit key, label, sortable, align, …)
      rows         Zeilen: Liste aus Arrays, Objekten oder Modellen
      row-key      Pfad des Schlüssels einer Zeile, z. B. "id"; nötig für stabile Auswahl (wird zum key der Zeile)
      column-menu  true = Menü "Spalten" zum Ein- und Ausblenden von Spalten
      searchable   true = Suchfeld über der Tabelle
      remember     Schlüssel, unter dem die Spaltenauswahl im Browser gespeichert wird
      sticky       first | last | both - erste und/oder letzte Spalte beim seitlichen Scrollen fixieren
      placeholder  Platzhalter des Suchfelds
      empty        Text, wenn keine Zeile zu Suche und Filtern passt
      caption      Beschriftung der Tabelle für Screenreader (nicht sichtbar)
      selectable   multiple | single: Zeilen auswählen (siehe <milled:table>)
      id           Name der Tabelle in den Ereignissen der Auswahl
      striped      true = Zebra-Streifen
      header       default | gray: grau getönter Kopf
      sticky-header  true = Kopfzeile bleibt beim Scrollen oben stehen
      max-height   höchste Höhe des Tabellenbereichs als CSS-Wert, z. B. 24rem
      size         sm | md | lg: Zeilenhöhe 32 | 40 | 48 (siehe <milled:table>)
    Slots:
      filters  weitere Filter neben den automatischen der Spalten mit filterable()
      actions  Eigene Knöpfe rechts in der Leiste
      footer   Zeile unter der Tabelle
--}}
@props([
    'columns' => [],
    'rows' => [],
    'rowKey' => null,
    'columnMenu' => false,
    'searchable' => false,
    'remember' => null,
    'sticky' => null,
    'placeholder' => null,
    'empty' => null,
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
    $columns = collect($columns)->map(fn ($column) => \Milled\Table\Column::from($column))->filter(fn ($column) => $column->key !== '')->values();
    $filterable = $columns->filter(fn ($column) => $column->filterable);
    $rowHeader = $columns->first(fn ($column) => $column->rowHeader);
@endphp

<milled:table
    :searchable="$searchable"
    :columns="$columnMenu"
    :remember="$remember"
    :sticky="$sticky"
    :placeholder="$placeholder ?? __('milled::milled.common.search_placeholder')"
    :empty="$empty ?? __('milled::milled.table.empty')"
    :caption="$caption"
    :selectable="$selectable"
    :id="$id"
    :striped="$striped"
    :header="$header"
    :sticky-header="$stickyHeader"
    :max-height="$maxHeight"
    :size="$size"
    {{ $attributes }}
>
    @if ($filterable->isNotEmpty() || isset($filters))
        <x-slot:filters>
            @foreach ($filterable as $column)
                <milled:table-filter :column="$column->key" :label="$column->label" />
            @endforeach
            @isset($filters){{ $filters }}@endisset
        </x-slot:filters>
    @endif
    @isset($actions)
        <x-slot:actions>{{ $actions }}</x-slot:actions>
    @endisset
    @isset($footer)
        <x-slot:footer>{{ $footer }}</x-slot:footer>
    @endisset
    <milled:table-columns>
        @foreach ($columns as $column)
            <milled:table-column :sortable="$column->sortable" :key="$column->key" :label="$column->label" :hideable="$column->hideable" :hidden="$column->hidden" :class="$column->headerClass()">{{ $column->label }}</milled:table-column>
        @endforeach
    </milled:table-columns>
    <milled:table-rows>
        @foreach ($rows as $row)
            {{-- Der Zeilenname (rowHeader) benennt auch das Auswahl-Kästchen: „Anna auswählen“ --}}
            <milled:table-row :key="$rowKey ? data_get($row, $rowKey) : null" :label="$rowHeader ? $rowHeader->text($row) : null">
                @foreach ($columns as $column)
                    <milled:table-cell :header="$column->rowHeader" :sort="$column->sortValue($row)" :filter="$column->filterValue($row)" :class="$column->cellClass()">
                        @if ($column->hasCell())
                            {{ $column->cellHtml($row) }}
                        @elseif ($column->hasBadge())
                            <milled:badge :variant="$column->badgeVariant($row)" :dot="true">{{ $column->text($row) }}</milled:badge>
                        @else
                            {{ $column->text($row) }}
                        @endif
                    </milled:table-cell>
                @endforeach
            </milled:table-row>
        @endforeach
    </milled:table-rows>
</milled:table>
