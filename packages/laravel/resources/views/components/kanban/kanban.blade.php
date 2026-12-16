{{--
    Milled – Kanban-Board

    Aufbau:
      <milled:kanban :editable="true" x-on:milled-kanban-move="speichern($event.detail)">
          <milled:kanban-column id="todo" title="Offen">
              <milled:kanban-card id="1">Aufgabe</milled:kanban-card>
          </milled:kanban-column>
      </milled:kanban>

    Bedienung: Karten mit der Maus ziehen oder per Tastatur mit Alt + Pfeiltasten verschieben.
    Mit editable lassen sich Spalten und Karten bearbeiten: Spalten hinzufügen, umbenennen (Stift oder Doppelklick auf den Namen),
    verschieben (Griff ziehen oder Alt + Pfeil links/rechts am Griff) und löschen (ihre Karten wandern in die Nachbarspalte, nach Rückfrage);
    Karten hinzufügen (unten in jeder Spalte), umbenennen (Stift oder Doppelklick auf den Titel) und löschen.
    Karten brauchen für das Umbenennen ein Element mit data-milled-card-title (bei einfachem Text übernimmt das die Karte selbst).

    Props:
      editable  true = Spalten und Karten bearbeitbar (Standard: false)
    Slots:
      default   die Spalten (kanban-column)
      new-card  Vorlage für neue Karten, z. B. <milled:kanban-card id="x">…<p data-milled-card-title></p>…</milled:kanban-card>
                (Standard: eine Karte mit dem eingegebenen Titel)

    Ereignisse (alle mit Livewire verwendbar, z. B. x-on:milled-kanban-move="$wire.verschieben($event.detail)"):
      milled-kanban-move           { id, from, to, index }              Karte verschoben
      milled-kanban-card-add       { id, column, title, index }         Karte angelegt
      milled-kanban-card-edit      { id, title }                        Karte umbenannt
      milled-kanban-card-delete    { id, column }                       Karte gelöscht
      milled-kanban-column-add     { id, title, index }                 Spalte angelegt
      milled-kanban-column-rename  { id, title }                        Spalte umbenannt
      milled-kanban-column-move    { id, index }                        Spalte verschoben
      milled-kanban-column-delete  { id, to, moved }                    Spalte gelöscht, moved Karten nach to verschoben
    Von außen eine neue Karte in der ersten Spalte beginnen: window.dispatchEvent(new CustomEvent('milled-kanban-new-card')).
--}}
@props(['editable' => false])

@php
    $editable = filter_var($editable, FILTER_VALIDATE_BOOLEAN);
@endphp

<div
    x-data="milledKanban"
    x-on:dragstart="start($event)"
    x-on:dragover="over($event)"
    x-on:dragleave="leave($event)"
    x-on:drop="drop($event)"
    x-on:dragend="end()"
    x-on:keydown="key($event)"
    @if ($editable)
        x-on:click="click($event)"
        x-on:dblclick="dblclick($event)"
        x-on:submit.prevent="submit($event)"
        x-on:focusout="focusout($event)"
        x-on:milled-kanban-new-card.window="newCard()"
        data-editable="true"
    @endif
    {{ $attributes->class(['milled-kanban', 'milled-kanban--editable' => $editable]) }}
>
    {{ $slot }}
    @if ($editable)
        <button type="button" class="milled-kanban__add-column" data-milled-add-column>
            <milled:icon name="plus" class="milled-kanban__icon" /> Spalte hinzufügen
        </button>
        {{-- Vorlagen für neue Spalten und Karten --}}
        <template data-milled-column-template><milled:kanban-column id="__neu__" title="Neue Spalte" /></template>
        <template data-milled-card-template>
            @isset($newCard)
                {{ $newCard }}
            @else
                <milled:kanban-card id="__neu__"><span class="milled-card-item__title" data-milled-card-title></span></milled:kanban-card>
            @endisset
        </template>
    @endif
    <p class="milled-sr-only" aria-live="polite" x-text="status"></p>
</div>
