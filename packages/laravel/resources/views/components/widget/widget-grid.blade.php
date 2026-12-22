{{--
    Milled – Widget Grid (12-Spalten-Raster für Widgets, auf Wunsch zum Anpassen)

    Was: Ordnet Widgets in einem Raster mit zwölf Spalten an. Zwei Arten: Widgets direkt im Raster (jedes mit span, z. B. 8 und 4
         nebeneinander) oder Spalten (<milled:widget-column>) mit mehreren Widgets übereinander. Ist das Raster schmaler als 40 rem
         (gemessen am Raster, nicht am Bildschirm), steht alles in ganzer Breite.
    Anpassen: Mit editable (Spalten und Widgets mit name) erscheint über dem Raster der Schalter "Anpassen". Ist er an, lassen sich
              Widgets per Maus ziehen (auch in andere Spalten) oder mit Alt + Pfeiltasten am Griff verschieben, die Breite der Spalten
              wählen (Stift in der Spaltenleiste), Spalten hinzufügen und entfernen, Widgets entfernen (X) und über "Widget hinzufügen" aus dem Katalog wieder einsetzen.
              Beim Entfernen einer Spalte wandern ihre Widgets in den Katalog; die letzte Spalte bleibt immer stehen.
              Alles merkt sich der Browser (localStorage) unter dem name des Rasters; "Zurücksetzen" stellt die Vorgabe wieder her.
    Warum: Ein Dashboard braucht überall denselben Abstand und dieselben Spalten; die Anordnung bleibt Sache der Nutzer.

    Props:
      editable  true = Schalter "Anpassen" mit Verschieben, Spaltenbreite, Spalten und Widgets hinzufügen und entfernen (Standard: false)
      name      Kennung zum Merken des Layouts im Browser (ohne name gilt es bis zum Neuladen)
      label     Beschriftung des Schalters (Standard: Anpassen)
    Slots:
      default  die <milled:widget-column>-Einträge (oder Widgets direkt, ohne Anpassen-Modus)
      catalog  Widgets, die anfangs nicht angezeigt werden, aber über "Widget hinzufügen" einsetzbar sind (nur mit editable; brauchen name und title)

    Livewire: Widgets und Spalten mit name tragen einen festen wire:key, so landen Inhalte nach dem Neurendern in der richtigen Karte.
              Die Anordnung aus dem Browser kennt der Server nicht: Nach jedem Livewire-Update wendet das Raster das gemerkte Layout
              (localStorage bzw. ohne name das bis zum Neuladen gemerkte) erneut an. Inhalte mit eigenem Alpine-Zustand bleiben
              trotzdem am sichersten in eigenen Livewire-Kindern; wer das Layout selbst speichert, rendert es so.
    Verhalten: Alpine-Komponente milledWidgetGrid (ui/src/components/widget/widget-grid.js).
--}}
@props(['editable' => false, 'name' => null, 'label' => null])

@php
    $editable = filter_var($editable, FILTER_VALIDATE_BOOLEAN);
    $catalogId = ($attributes->get('id') ?: \Milled\Milled::id('widget-grid', $attributes)).'-catalog';
@endphp

@if ($editable)
    <div
        class="milled-widget-board"
        x-data="milledWidgetGrid(@js(['name' => $name, 'texts' => __('milled::milled.widget_grid')]))"
        x-on:dragstart="start($event)"
        x-on:dragover="over($event)"
        x-on:drop="drop($event)"
        x-on:dragend="end()"
        x-on:keydown="key($event)"
    >
        <div class="milled-widget-board__bar">
            {{-- Katalog: eine Gruppe normaler Knöpfe (kein Menü), deshalb aria-controls statt aria-haspopup (Befund C5-42) --}}
            <div class="milled-widget-board__add" x-show="editing" x-cloak>
                <milled:button variant="secondary" size="sm" x-on:click="addOpen = ! addOpen" x-bind:aria-expanded="addOpen ? 'true' : 'false'" aria-expanded="false" aria-controls="{{ $catalogId }}" x-bind:disabled="hidden.length === 0">
                    {{ __('milled::milled.widget.add') }} <span class="milled-widget__count" x-text="hidden.length ? '(' + hidden.length + ')' : ''"></span>
                </milled:button>
                <div id="{{ $catalogId }}" x-ref="catalogPanel" class="milled-widget__edit-panel milled-widget-board__catalog milled-panel" x-show="addOpen" x-cloak x-on:click.outside="addOpen = false" role="group" aria-label="{{ __('milled::milled.widget.available') }}">
                    <template x-for="item in hidden" x-bind:key="item.id">
                        <button type="button" class="milled-row" x-on:click="add(item.id)" x-text="item.title"></button>
                    </template>
                </div>
            </div>
            <milled:button variant="secondary" size="sm" x-show="editing" x-cloak x-on:click="addColumn()">{{ __('milled::milled.kanban.add_column') }}</milled:button>
            <milled:button variant="secondary" size="sm" x-show="editing" x-cloak x-on:click="reset()">{{ __('milled::milled.widget.reset') }}</milled:button>
            <milled:switch :label="$label ?? __('milled::milled.kanban.customize')" x-bind:checked="editing" x-on:change="editing = $event.target.checked" />
        </div>
        <div x-ref="grid" data-editable x-bind:data-editing="editing ? 'true' : 'false'" data-editing="false" {{ $attributes->class('milled-widget-grid') }}>{{ $slot }}</div>
        <div x-ref="catalog" data-catalog hidden>{{ $catalog ?? '' }}</div>
        {{-- Vorlage für neue Spalten --}}
        <template x-ref="newColumn"><milled:widget-column name="neue-spalte" :span="4" /></template>
        <p class="milled-sr-only" aria-live="polite" x-text="status"></p>
    </div>
@else
    <div {{ $attributes->class('milled-widget-grid') }}>{{ $slot }}</div>
@endif
