{{--
    Milled – Sortierbare Liste (Reihenfolge per Drag & Drop ändern)

    Aufbau:
      <milled:sortable label="Schritte" id="schritte" x-on:milled-kanban-move="neueReihenfolge($event.detail)">
          <milled:sortable-item id="a">Eintrag A</milled:sortable-item>
      </milled:sortable>

    Props:
      label  Name der Liste für Screenreader (aria-label), z. B. "Schritte"
      id     Kennung der Liste in den Ereignissen (from/to); Standard "liste"

    Tastatur: Alt + Pfeil hoch/runter (der Hinweis wird an jedem Eintrag angesagt). Meldet "milled-kanban-move" mit { id, from, to, index }.
--}}
@props(['label' => null, 'id' => null])

@php
    $hasId = (string) ($id ?? '') !== '';
    $listId = $hasId ? (string) $id : 'liste';
    $hintId = ($hasId ? (string) $id : \Milled\Milled::id('sortable', $attributes)).'-hint';
@endphp

<div
    @if ($hasId) id="{{ $id }}" @endif
    x-data="milledKanban"
    x-on:dragstart="start($event)"
    x-on:dragover="over($event)"
    x-on:dragleave="leave($event)"
    x-on:drop="drop($event)"
    x-on:dragend="end()"
    x-on:keydown="key($event)"
    {{ $attributes }}
>
    <div data-milled-column data-id="{{ $listId }}">
        <ul class="milled-sortable" data-milled-list @if (filled($label)) aria-label="{{ $label }}" @endif>{!! str_replace('__milled-kanban-hint__', e($hintId), (string) $slot) !!}</ul>
    </div>
    <p id="{{ $hintId }}" class="milled-sr-only">{{ __('milled::milled.kanban.sortable_hint') }}</p>
    <p class="milled-sr-only" aria-live="polite" x-text="status"></p>
</div>
