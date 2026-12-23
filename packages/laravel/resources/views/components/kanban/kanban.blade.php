{{--
    Milled – Kanban-Board

    Aufbau:
      <milled:kanban :editable="true" x-on:milled-kanban-move="speichern($event.detail)">
          <milled:kanban-column id="todo" title="Offen">
              <milled:kanban-card id="1">Aufgabe</milled:kanban-card>
          </milled:kanban-column>
      </milled:kanban>

    Bedienung: Karten mit der Maus ziehen oder per Tastatur mit Alt + Pfeiltasten verschieben.
    Mit editable steht über dem Board der Schalter "Anpassen" (wie beim Widget-Raster). Ist er an, lassen sich Spalten und Karten
    bearbeiten, sonst bleibt das Board ruhig: Spalten hinzufügen, umbenennen (Stift oder Doppelklick auf den Namen),
    verschieben (Griff ziehen oder Alt + Pfeil links/rechts am Griff) und löschen (ihre Karten wandern in die Nachbarspalte, nach Rückfrage);
    Karten hinzufügen (unten in jeder Spalte), umbenennen (Stift oder Doppelklick auf den Titel) und löschen.
    Karten brauchen für das Umbenennen ein Element mit data-milled-card-title (bei einfachem Text übernimmt das die Karte selbst).

    Props:
      editable  true = Schalter "Anpassen" mit Spalten und Karten bearbeiten (Standard: false)
    Slots:
      default   die Spalten (kanban-column)
      new-card  Vorlage für neue Karten, z. B. <milled:kanban-card id="x">…<p data-milled-card-title></p>…</milled:kanban-card>
                (Standard: eine Karte mit dem eingegebenen Titel)

    Ereignisse (alle mit Livewire verwendbar, z. B. x-on:milled-kanban-move="$wire.verschieben($event.detail)"):
      milled-kanban-move           { id, from, to, index }              Karte verschoben
      milled-kanban-card-add       { id, column, title, index, restored? }  Karte angelegt (restored: true = per Rückgängig zurück)
      milled-kanban-card-edit      { id, title }                        Karte umbenannt
      milled-kanban-card-delete    { id, column, undo }                 Karte gelöscht; undo() setzt sie einmal an die alte Stelle
                                                                        zurück, z. B. als Knopf in einer eigenen Meldung (Befund C5-33)
      milled-kanban-column-add     { id, title, index }                 Spalte angelegt
      milled-kanban-column-rename  { id, title }                        Spalte umbenannt
      milled-kanban-column-move    { id, index }                        Spalte verschoben
      milled-kanban-column-delete  { id, to, moved }                    Spalte gelöscht, moved Karten nach to verschoben
    Von außen eine neue Karte in der ersten Spalte beginnen: window.dispatchEvent(new CustomEvent('milled-kanban-new-card')).

    Livewire: Spalten und Karten tragen aus ihrer id einen festen wire:key. Das Board ändert die Reihenfolge nur im Browser.
    Entweder speichern die Handler jede Änderung (move, add, rename, delete) und die Komponente rendert die neue Ordnung,
    oder das Board steht bei rein clientseitiger Nutzung in wire:ignore. Sonst springen Karten nach dem Neurendern zurück,
    und im Browser angelegte Karten verschwinden.
--}}
@props(['editable' => false])

@php
    $editable = \Milled\Props::bool($editable);

    // Ziehen und Tastatur-Verschieben: fuer beide Varianten gleich
    $drag = new \Illuminate\View\ComponentAttributeBag([
        'x-on:dragstart' => 'start($event)',
        'x-on:dragover' => 'over($event)',
        'x-on:dragleave' => 'leave($event)',
        'x-on:drop' => 'drop($event)',
        'x-on:dragend' => 'end()',
        'x-on:keydown' => 'key($event)',
    ]);

    // Ein Bedienhinweis je Board; jede Karte verweist per aria-describedby darauf (Befund C5-26). Die Karten kennen die ID nicht
    // (@aware sieht keine berechneten Werte), deshalb setzt das Board sie für den Platzhalter ein.
    $hintId = ($attributes->get('id') ?: \Milled\Milled::id('kanban', $attributes)).'-hint';
    $withHint = fn ($html) => new \Illuminate\Support\HtmlString(str_replace('__milled-kanban-hint__', e($hintId), (string) $html));
@endphp

@if ($editable)
    {{-- Mit Schalter "Anpassen": Bearbeiten-Elemente erscheinen nur, wenn er an ist (Klasse milled-kanban--editable am Board) --}}
    <div
        class="milled-kanban-board"
        x-data="milledKanban"
        {{ $drag }}
        x-on:click="click($event)"
        x-on:dblclick="dblclick($event)"
        x-on:submit.prevent="submit($event)"
        x-on:focusout="focusout($event)"
        x-on:milled-kanban-new-card.window="newCard()"
        data-editable="true"
        x-bind:data-editing="editing ? 'true' : 'false'"
        data-editing="false"
    >
        <div class="milled-kanban-board__bar">
            <milled:switch :label="__('milled::milled.kanban.customize')" x-bind:checked="editing" x-on:change="toggleEditing()" />
        </div>
        <div x-ref="board" x-bind:class="editing ? 'milled-kanban--editable' : ''" {{ $attributes->class('milled-kanban') }}>
            {{ $withHint($slot) }}
            <button type="button" class="milled-kanban__add-column" data-milled-add-column>
                <milled:icon name="plus" class="milled-kanban__icon" /> {{ __('milled::milled.kanban.add_column') }}
            </button>
        </div>
        {{-- Vorlagen für neue Spalten und Karten --}}
        <template data-milled-column-template><milled:kanban-column id="__neu__" :title="__('milled::milled.kanban.new_column')" /></template>
        <template data-milled-card-template>
            @isset($newCard)
                {{ $withHint($newCard) }}
            @else
                <milled:kanban-card id="__neu__" :hint="$hintId"><span class="milled-card-item__title" data-milled-card-title></span></milled:kanban-card>
            @endisset
        </template>
        <p id="{{ $hintId }}" class="milled-sr-only">{{ __('milled::milled.kanban.keyboard_hint') }}</p>
        <p class="milled-sr-only" aria-live="polite" x-text="status"></p>
    </div>
@else
    <div
        x-data="milledKanban"
        {{ $drag }}
        {{ $attributes->class('milled-kanban') }}
    >
        {{ $withHint($slot) }}
        <p id="{{ $hintId }}" class="milled-sr-only">{{ __('milled::milled.kanban.keyboard_hint') }}</p>
        <p class="milled-sr-only" aria-live="polite" x-text="status"></p>
    </div>
@endif
