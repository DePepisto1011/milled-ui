{{--
    Milled - Agent Progress (Plan eines Agenten mit Fortschritt je Aufgabe)

    Was: Eine Karte mit Kopfzeile (Statusmarke, Titel, Statuswort, "3 von 5 erledigt") und der Zeitleiste der Aufgaben, im Chat oder in
         einer Seitenleiste. Fertige Aufgaben sind durch eine durchgezogene, offene durch eine gestrichelte Linie verbunden.
    Warum: Der Server ändert nur status (und die Zustände der Aufgaben), Milled beobachtet data-status: Läuft der Plan, ist die Karte
           offen; ist er fertig, klappt sie auf die Kopfzeile und die Fußzeile zusammen (nie, solange der Fokus in den Aufgaben liegt).
           Ein Nutzer, der selbst auf- oder zugeklappt hat, behält seine Wahl. Zugeklappt nennt die Kopfzeile die aktuelle Aufgabe
           (current). Die früheste laufende Aufgabe trägt aria-current, jede Zustandsänderung einer Aufgabe und des Plans wird einmal
           angesagt. Die Aufgaben sind <milled:agent-progress-task>; Auswahlmöglichkeiten wie "Wiederholen" stehen in deren Slot actions.

    Props:
      title        Titel des Plans (Standard: "Fortschritt")
      status       pending | running | awaiting-input | done | error | stopped (Standard: running); pending = der Plan entsteht noch
                   ("Plant"). Veraltet, gelten noch eine Minor-Version: planning (= pending), complete (= done)
      done         Anzahl erledigter Aufgaben (für die Zusammenfassung)
      total        Anzahl aller Aufgaben
      summary      eigener Text statt "3 von 5 erledigt"
      elapsed      Laufzeit, steht hinter der Zusammenfassung, z. B. "42 s"
      current      Name der aktuellen Aufgabe; erscheint in der zugeklappten Kopfzeile
      status-label  eigenes Statuswort statt "Fertig", "Gestoppt" usw. (bei running wird es nur vorgelesen, nicht gezeigt, außer es ist eigen)
      variant      card | plain; plain = ohne Fläche und Rand, für eine Liste in einer Chat-Nachricht (Standard: card)
      size         sm | md; sm für schmale Spalten (Standard: md)
      loader       Ladeanimation der Kopfzeile, solange der Plan läuft: eine der Varianten von <milled:loader>, z. B. grid, wave, shuffle (Standard: sparkle)
      open         true = aufgeklappt, false = zugeklappt (Standard: aufgeklappt, außer bei done mit collapse-on-complete)
      collapse-on-complete  false = bei done nicht zuklappen (Standard: true)
    Slots:
      default  die <milled:agent-progress-task>-Aufgaben
      action   Aktion neben der Kopfzeile, z. B. ein Knopf "Wiederholen" (nur sichere, wiederholbare Aktionen)
      footer   Fußzeile, bleibt auch zugeklappt sichtbar, z. B. "Fertig in 42 s"
--}}
@props(['title' => null, 'status' => 'running', 'done' => null, 'total' => null, 'summary' => null, 'elapsed' => null, 'current' => null, 'statusLabel' => null, 'variant' => 'card', 'size' => 'md', 'loader' => 'sparkle', 'open' => null, 'collapseOnComplete' => true])

@php
    // Status-Vokabular Prozess (Vertrag 4.3); alte Wörter als Alias mit Hinweis
    $aliases = ['planning' => 'pending', 'complete' => 'done'];
    if (is_string($status) && isset($aliases[$status])) {
        \Milled\Props::deprecated('status="'.$status.'"', 'status="'.$aliases[$status].'"');
    }
    $status = \Milled\Props::status($status, ['pending', 'running', 'awaiting-input', 'done', 'error', 'stopped'], 'running', $aliases);
    $variant = $variant === 'plain' ? 'plain' : 'card';
    $size = \Milled\Props::size($size, 'md', ['sm', 'md']);
    $collapseOnComplete = \Milled\Props::bool($collapseOnComplete);
    $isOpen = $open !== null ? \Milled\Props::bool($open) : ! ($status === 'done' && $collapseOnComplete);
    $id = \Milled\Milled::id('agent', $attributes).'-content';
    $words = ['pending' => 'agent_planning', 'running' => 'agent_running', 'awaiting-input' => 'agent_awaiting_input', 'done' => 'agent_complete', 'error' => 'agent_error', 'stopped' => 'agent_stopped'];
    $statusWord = $statusLabel ?? __('milled::milled.ai.'.$words[$status]);
    // Das Statuswort eines laufenden Plans wird nur vorgelesen, außer man gibt ein eigenes an
    $wordHidden = $status === 'running' && $statusLabel === null;
    $detail = collect([$summary ?? (($done !== null && $total !== null) ? __('milled::milled.ai.agent_summary', ['done' => $done, 'total' => $total]) : null), $elapsed])->filter()->implode(' · ');
    $marks = ['awaiting-input' => 'hand-raised', 'done' => 'check-circle', 'error' => 'exclamation-circle', 'stopped' => 'pause-circle'];
    $planTitle = $title ?? __('milled::milled.ai.agent_progress');
@endphp

<section {{ $attributes->class(['milled-agent', "milled-agent--{$status}", "milled-agent--{$variant}", 'milled-agent--sm' => $size === 'sm']) }} aria-label="{{ $planTitle }}" data-status="{{ $status }}" data-label="{{ $planTitle }}: {{ $statusWord }}" x-data="milledAgentProgress(@js(['open' => $isOpen, 'status' => $status, 'collapseOn' => $collapseOnComplete ? ['done'] : [], 'openOn' => ['running', 'awaiting-input', 'error']]))">
    <div class="milled-agent__header">
        <button type="button" class="milled-agent__trigger" aria-controls="{{ $id }}" aria-expanded="{{ $isOpen ? 'true' : 'false' }}" x-bind:aria-expanded="open ? 'true' : 'false'" x-on:click="toggle()">
            <span class="milled-agent__mark" aria-hidden="true">
                @if ($status === 'running')
                    <milled:loader :variant="$loader" size="sm" :live="false" />
                @elseif ($status === 'pending')
                    <milled:loader variant="dots" size="sm" :live="false" />
                @else
                    <milled:icon :name="$marks[$status]" variant="mini" />
                @endif
            </span>
            <span class="milled-agent__title">{{ $planTitle }}</span>
            <span class="milled-agent__summary" data-status="{{ $status }}">
                <span @class(['milled-agent__summary-status', 'milled-sr-only' => $wordHidden])>{{ $statusWord }}</span>
                @if ($detail !== '')<span class="milled-agent__summary-detail">{{ $detail }}</span>@endif
                @if ($current)<span class="milled-agent__summary-current" x-bind:hidden="open" @if ($isOpen) hidden @endif>{{ $current }}</span>@endif
            </span>
            <milled:icon name="chevron-down" class="milled-collapse-chevron" />
        </button>
        @isset($action){{ $action }}@endisset
    </div>
    <div id="{{ $id }}" class="milled-agent__content" x-bind:hidden="!open" @unless ($isOpen) hidden @endunless>
        <ol class="milled-agent__list">{{ $slot }}</ol>
    </div>
    @isset($footer)
        <div class="milled-agent__footer">{{ $footer }}</div>
    @endisset
    <span class="milled-sr-only" role="status" x-text="announcement"></span>
</section>
