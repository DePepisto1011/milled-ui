{{--
    Milled - Agent Progress Task (eine Aufgabe im Plan)

    Was: Statusmarke mit Verbindungslinie, Titel, optional Beschreibung und eine Zeitangabe rechts. Darunter können Auswahlmöglichkeiten
         (actions) und weiterer Inhalt (detail) stehen.
    Warum: Läuft der Plan nicht mehr (stopped oder error), erscheint eine laufende Aufgabe als "nicht beendet" statt als laufend.
           Jede Aufgabe beginnt für Screenreader mit ihrem Zustand; der Plan sagt Änderungen einmal an.

    Props:
      title         Titel der Aufgabe (Pflicht)
      active-label  Text statt des Titels, solange die Aufgabe läuft, z. B. "Prüft Rechnungen …"
      loader        Ladeanimation, solange die Aufgabe läuft: eine der Varianten von <milled:loader>, z. B. scan beim Lesen, grid beim
                    Analysieren, shuffle beim Ordnen, wave beim Zuhören (Standard: der einfache Ladekreis)
      description   Zusatztext unter dem Titel oder der Grund eines Fehlers
      status        pending | active | complete | error | skipped | requires-action (Standard: pending; running gilt wie active)
      elapsed       Dauer rechts, z. B. "12 s"
      meta          Angabe rechts statt der Dauer, z. B. "12 s · 3 Dateien"
    Slots:
      actions  Knöpfe zur Aufgabe, z. B. "Wiederholen" oder "Überspringen"
      detail   weiterer Inhalt, z. B. <milled:chat-tool> oder Code
--}}
@props(['title', 'activeLabel' => null, 'loader' => null, 'description' => null, 'status' => 'pending', 'elapsed' => null, 'meta' => null])

@php
    $status = $status === 'running' ? 'active' : $status;
    $status = in_array($status, ['pending', 'active', 'complete', 'error', 'skipped', 'requires-action'], true) ? $status : 'pending';
    $shownTitle = ($status === 'active' && $activeLabel) ? $activeLabel : $title;
    $meta = $meta ?? $elapsed;
    $label = __('milled::milled.ai.task_'.str_replace('-', '_', $status));
@endphp

<li {{ $attributes->class(['milled-agent__task', "milled-agent__task--{$status}"]) }} data-status="{{ $status }}" data-title="{{ $shownTitle }}" data-label="{{ $label }}">
    <span class="milled-agent__mark" aria-hidden="true">
        @if ($status === 'active')
            <span class="milled-agent__mark-live">
                @if ($loader)<milled:loader :variant="$loader" size="sm" />@else<span class="milled-cot__spinner"></span>@endif
            </span>
            <span class="milled-agent__mark-paused"><milled:icon name="pause-circle" variant="mini" class="size-5" /></span>
        @elseif ($status === 'complete')
            <milled:icon name="check-circle" variant="mini" class="size-5" />
        @elseif ($status === 'error')
            <milled:icon name="x-circle" variant="mini" class="size-5" />
        @elseif ($status === 'skipped')
            <milled:icon name="minus-circle" variant="mini" class="size-5" />
        @elseif ($status === 'requires-action')
            <milled:icon name="hand-raised" variant="mini" class="size-5" />
        @else
            <span class="milled-cot__ring"></span>
        @endif
    </span>
    <span class="milled-agent__task-body">
        <span class="milled-agent__task-title">
            <span class="milled-sr-only milled-agent__st-live">{{ $label }}: </span>
            @if ($status === 'active')<span class="milled-sr-only milled-agent__st-paused">{{ __('milled::milled.ai.task_interrupted') }}: </span>@endif
            {{ $shownTitle }}
        </span>
        @if ($description)<span class="milled-agent__task-description">{{ $description }}</span>@endif
    </span>
    @if ($meta)<span class="milled-agent__task-meta">{{ $meta }}</span>@else<span></span>@endif
    @isset($actions)<div class="milled-agent__actions">{{ $actions }}</div>@endisset
    @isset($detail)<div class="milled-agent__detail">{{ $detail }}</div>@endisset
</li>
