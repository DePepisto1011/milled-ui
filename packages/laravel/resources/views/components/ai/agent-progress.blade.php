{{--
    Milled - Agent Progress (Plan eines Agenten mit Fortschritt je Aufgabe)

    Was: Eine Karte mit Kopfzeile (Statusmarke, Titel, Statuswort, "3 von 5 erledigt") und der Zeitleiste der Aufgaben, im Chat oder in
         einer Seitenleiste. Fertige Aufgaben sind durch eine durchgezogene, offene durch eine gestrichelte Linie verbunden.
    Warum: Der Server ändert nur status (und die Zustände der Aufgaben), Milled beobachtet data-status: Läuft der Plan, ist die Karte
           offen; ist er fertig, klappt sie auf die Kopfzeile und die Fußzeile zusammen (nie, solange der Fokus in den Aufgaben liegt).
           Ein Nutzer, der selbst auf- oder zugeklappt hat, behält seine Wahl. Zugeklappt nennt die Kopfzeile die aktuelle Aufgabe
           (current). Die früheste laufende Aufgabe trägt aria-current, jede Zustandsänderung einer Aufgabe wird einmal angesagt.
           Die Aufgaben sind <milled:agent-progress-task>; Auswahlmöglichkeiten wie "Wiederholen" stehen in deren Slot actions.

    Props:
      title        Titel des Plans (Standard: "Fortschritt")
      status       planning | running | awaiting-input | complete | stopped | error (Standard: running)
      done         Anzahl erledigter Aufgaben (für die Zusammenfassung)
      total        Anzahl aller Aufgaben
      summary      eigener Text statt "3 von 5 erledigt"
      elapsed      Laufzeit, steht hinter der Zusammenfassung, z. B. "42 s"
      current      Name der aktuellen Aufgabe; erscheint in der zugeklappten Kopfzeile
      status-label  eigenes Statuswort statt "Fertig", "Gestoppt" usw. (bei running wird es nur vorgelesen, nicht gezeigt, außer es ist eigen)
      variant      card | plain; plain = ohne Fläche und Rand, für eine Liste in einer Chat-Nachricht (Standard: card)
      size         md | sm; sm für schmale Spalten (Standard: md)
      loader       Ladeanimation der Kopfzeile, solange der Plan läuft: eine der Varianten von <milled:loader>, z. B. grid, wave, shuffle (Standard: sparkle)
      open         true = aufgeklappt, false = zugeklappt (Standard: aufgeklappt, außer bei complete mit collapse-on-complete)
      collapse-on-complete  false = bei complete nicht zuklappen (Standard: true)
    Slots:
      default  die <milled:agent-progress-task>-Aufgaben
      action   Aktion neben der Kopfzeile, z. B. ein Knopf "Wiederholen" (nur sichere, wiederholbare Aktionen)
      footer   Fußzeile, bleibt auch zugeklappt sichtbar, z. B. "Fertig in 42 s"
--}}
@props(['title' => null, 'status' => 'running', 'done' => null, 'total' => null, 'summary' => null, 'elapsed' => null, 'current' => null, 'statusLabel' => null, 'variant' => 'card', 'size' => 'md', 'loader' => 'sparkle', 'open' => null, 'collapseOnComplete' => true])

@php
    $status = in_array($status, ['planning', 'running', 'awaiting-input', 'complete', 'stopped', 'error'], true) ? $status : 'running';
    $variant = $variant === 'plain' ? 'plain' : 'card';
    $size = $size === 'sm' ? 'sm' : 'md';
    $collapseOnComplete = filter_var($collapseOnComplete, FILTER_VALIDATE_BOOLEAN);
    $isOpen = $open ?? ! ($status === 'complete' && $collapseOnComplete);
    $id = \Milled\Milled::id('agent', $attributes).'-content';
    $statusWord = $statusLabel ?? __('milled::milled.ai.agent_'.str_replace('-', '_', $status));
    // Das Statuswort eines laufenden Plans wird nur vorgelesen, außer man gibt ein eigenes an
    $wordHidden = $status === 'running' && $statusLabel === null;
    $detail = collect([$summary ?? (($done !== null && $total !== null) ? __('milled::milled.ai.agent_summary', ['done' => $done, 'total' => $total]) : null), $elapsed])->filter()->implode(' · ');
    $marks = ['awaiting-input' => 'hand-raised', 'complete' => 'check-circle', 'error' => 'exclamation-circle', 'stopped' => 'pause-circle'];
@endphp

<section {{ $attributes->class(['milled-agent', "milled-agent--{$status}", "milled-agent--{$variant}", 'milled-agent--sm' => $size === 'sm']) }} aria-label="{{ $title ?? __('milled::milled.ai.agent_progress') }}" data-status="{{ $status }}" x-data="milledAgentProgress(@js(['open' => (bool) $isOpen, 'status' => $status, 'collapseOn' => $collapseOnComplete ? ['complete'] : [], 'openOn' => ['running', 'awaiting-input', 'error']]))">
    <div class="milled-agent__header">
        <button type="button" class="milled-agent__trigger" aria-controls="{{ $id }}" aria-expanded="{{ $isOpen ? 'true' : 'false' }}" x-bind:aria-expanded="open ? 'true' : 'false'" x-on:click="toggle()">
            <span class="milled-agent__mark" aria-hidden="true">
                @if ($status === 'running')
                    <milled:loader :variant="$loader" size="sm" />
                @elseif ($status === 'planning')
                    <milled:loader variant="dots" size="sm" />
                @else
                    <milled:icon :name="$marks[$status]" variant="mini" class="size-5" />
                @endif
            </span>
            <span class="milled-agent__title">{{ $title ?? __('milled::milled.ai.agent_progress') }}</span>
            <span class="milled-agent__summary" data-status="{{ $status }}">
                <span @class(['milled-agent__summary-status', 'milled-sr-only' => $wordHidden])>{{ $statusWord }}</span>
                @if ($detail !== '')<span class="milled-agent__summary-detail">{{ $detail }}</span>@endif
                @if ($current)<span class="milled-agent__summary-current" x-show="!open" @if ($isOpen) style="display: none" @endif>{{ $current }}</span>@endif
            </span>
            <milled:icon name="chevron-down" class="size-4 milled-collapse-chevron" />
        </button>
        @isset($action){{ $action }}@endisset
    </div>
    <div id="{{ $id }}" class="milled-agent__content" x-show="open" @unless ($isOpen) style="display: none" @endunless>
        <ol class="milled-agent__list">{{ $slot }}</ol>
    </div>
    @isset($footer)
        <div class="milled-agent__footer">{{ $footer }}</div>
    @endisset
    <span class="milled-sr-only" role="status" aria-live="polite" x-text="announcement"></span>
</section>
