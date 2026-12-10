{{--
    Milled – Kanban-Board

    Aufbau:
      <x-milled::kanban x-on:milled-kanban-move="speichern($event.detail)">
          <x-milled::kanban-column id="todo" title="Offen">
              <x-milled::kanban-card id="1">Aufgabe</x-milled::kanban-card>
          </x-milled::kanban-column>
      </x-milled::kanban>

    Bedienung: Karten mit der Maus ziehen oder per Tastatur mit Alt + Pfeiltasten verschieben.
    Nach jeder Änderung wird "milled-kanban-move" mit { id, from, to, index } ausgelöst
    (in Livewire z. B. x-on:milled-kanban-move="$wire.verschieben($event.detail)").
--}}
<div
    x-data="milledKanban"
    x-on:dragstart="start($event)"
    x-on:dragover="over($event)"
    x-on:dragleave="leave($event)"
    x-on:drop="drop($event)"
    x-on:dragend="end()"
    x-on:keydown="key($event)"
    {{ $attributes->class('milled-kanban') }}
>
    {{ $slot }}
    <p class="milled-sr-only" aria-live="polite" x-text="status"></p>
</div>
