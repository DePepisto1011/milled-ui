{{--
    Milled – Agent Progress Task (eine Aufgabe im Plan)

    Was: Statusmarke, Titel, optional Beschreibung und eine Zeitangabe rechts. Darunter können Auswahlmöglichkeiten (actions)
         und weiterer Inhalt (detail) stehen.

    Props:
      title        Titel der Aufgabe (Pflicht)
      description  Zusatztext unter dem Titel
      status       pending | running | complete | error | skipped (Standard: pending)
      meta         Angabe rechts, z. B. „12 s“
    Slots:
      actions  Knöpfe zur Aufgabe, z. B. „Wiederholen“ oder „Überspringen“
      detail   weiterer Inhalt, z. B. Code oder ein Hinweis
--}}
@props(['title', 'description' => null, 'status' => 'pending', 'meta' => null])

@php
    $status = in_array($status, ['pending', 'running', 'complete', 'error', 'skipped'], true) ? $status : 'pending';
@endphp

<li {{ $attributes->class(['milled-agent__task', "milled-agent__task--{$status}"]) }} @if ($status === 'running') aria-current="step" @endif>
    <span class="milled-agent__mark" aria-hidden="true">
        @if ($status === 'running')
            <span class="milled-cot__spinner"></span>
        @elseif ($status === 'complete')
            <milled:icon name="check-circle" variant="mini" class="size-5" />
        @elseif ($status === 'error')
            <milled:icon name="x-circle" variant="mini" class="size-5" />
        @elseif ($status === 'skipped')
            <milled:icon name="minus-circle" variant="mini" class="size-5" />
        @else
            <span class="milled-cot__ring"></span>
        @endif
    </span>
    <span class="milled-agent__task-body">
        <span class="milled-agent__task-title">{{ $title }}<span class="milled-sr-only"> ({{ __('milled::milled.ai.task_'.$status) }})</span></span>
        @if ($description)<span class="milled-agent__task-description">{{ $description }}</span>@endif
    </span>
    @if ($meta)<span class="milled-agent__task-meta">{{ $meta }}</span>@else<span></span>@endif
    @isset($actions)<div class="milled-agent__actions">{{ $actions }}</div>@endisset
    @isset($detail)<div class="milled-agent__detail">{{ $detail }}</div>@endisset
</li>
