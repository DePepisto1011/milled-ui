{{--
    Milled – Agent Progress (Plan eines Agenten mit Fortschritt je Aufgabe)

    Was: Eine Karte mit Kopfzeile (Statusmarke, Titel, „3 von 5 erledigt“) und der Liste der Aufgaben, im Chat oder in einer Seitenleiste.
    Warum: Läuft der Plan, ist die Karte offen; ist er fertig, klappt sie auf die Kopfzeile und die Fußzeile zusammen (der Server ändert
           nur status, Milled beobachtet data-status). Ein Nutzer, der selbst auf- oder zugeklappt hat, behält seine Wahl.
           Die Aufgaben sind <milled:agent-progress-task>; Auswahlmöglichkeiten wie „Wiederholen“ stehen in deren Slot actions.

    Props:
      title    Titel des Plans (Standard: „Fortschritt“)
      status   running | complete | error | stopped (Standard: running)
      done     Anzahl erledigter Aufgaben (für die Zusammenfassung)
      total    Anzahl aller Aufgaben
      summary  eigener Text statt „3 von 5 erledigt“ (z. B. die aktuelle Aufgabe)
      open     true = aufgeklappt, false = zugeklappt (Standard: aufgeklappt, außer bei complete)
    Slots:
      default  die <milled:agent-progress-task>-Aufgaben
      action   Aktion neben der Kopfzeile, z. B. ein Knopf „Wiederholen“ (nur sichere, wiederholbare Aktionen)
      footer   Fußzeile, bleibt auch zugeklappt sichtbar, z. B. „Fertig in 42 s“
--}}
@props(['title' => null, 'status' => 'running', 'done' => null, 'total' => null, 'summary' => null, 'open' => null])

@php
    $status = in_array($status, ['running', 'complete', 'error', 'stopped'], true) ? $status : 'running';
    $isOpen = $open ?? ($status !== 'complete');
    $id = 'milled-agent-'.substr(md5(uniqid('', true)), 0, 8);
    $summary = $summary ?? (($done !== null && $total !== null) ? __('milled::milled.ai.agent_summary', ['done' => $done, 'total' => $total]) : __('milled::milled.ai.agent_'.$status));
@endphp

<section {{ $attributes->class(['milled-agent', "milled-agent--{$status}"]) }} aria-label="{{ $title ?? __('milled::milled.ai.agent_progress') }}" data-status="{{ $status }}" x-data="milledAutoCollapse(@js(['open' => (bool) $isOpen, 'status' => $status, 'collapseOn' => ['complete'], 'openOn' => ['running', 'error']]))">
    <div class="milled-agent__header">
        <button type="button" class="milled-agent__trigger" aria-controls="{{ $id }}" aria-expanded="{{ $isOpen ? 'true' : 'false' }}" x-bind:aria-expanded="open ? 'true' : 'false'" x-on:click="toggle()">
            <span class="milled-agent__mark" aria-hidden="true">
                @if ($status === 'running')
                    <milled:loader variant="sparkle" size="sm" />
                @else
                    <milled:icon :name="['complete' => 'check-circle', 'error' => 'exclamation-circle', 'stopped' => 'pause-circle'][$status]" variant="mini" class="size-5" />
                @endif
            </span>
            <span class="milled-agent__title">{{ $title ?? __('milled::milled.ai.agent_progress') }}</span>
            <span class="milled-agent__summary">{{ $summary }}</span>
            <milled:icon name="chevron-down" class="size-4 milled-collapse-chevron" />
        </button>
        @isset($action){{ $action }}@endisset
    </div>
    <div id="{{ $id }}" class="milled-agent__content" x-show="open" @unless ($isOpen) style="display: none" @endunless>
        <ul class="milled-agent__list">{{ $slot }}</ul>
    </div>
    @isset($footer)
        <div class="milled-agent__footer">{{ $footer }}</div>
    @endisset
</section>
