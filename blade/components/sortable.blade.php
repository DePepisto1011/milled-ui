{{--
    Milled – Sortierbare Liste (Reihenfolge per Drag & Drop ändern)

    Aufbau:
      <x-milled::sortable x-on:milled-kanban-move="neueReihenfolge($event.detail)">
          <x-milled::sortable-item id="a">Eintrag A</x-milled::sortable-item>
      </x-milled::sortable>

    Tastatur: Alt + Pfeil hoch/runter. Meldet "milled-kanban-move" mit { id, from, to, index }.
--}}
<div
    x-data="milledKanban"
    x-on:dragstart="start($event)"
    x-on:dragover="over($event)"
    x-on:dragleave="leave($event)"
    x-on:drop="drop($event)"
    x-on:dragend="end()"
    x-on:keydown="key($event)"
    {{ $attributes }}
>
    <div data-milled-column data-id="liste">
        <ul class="milled-sortable" data-milled-list>{{ $slot }}</ul>
    </div>
    <p class="milled-sr-only" aria-live="polite" x-text="status"></p>
</div>
