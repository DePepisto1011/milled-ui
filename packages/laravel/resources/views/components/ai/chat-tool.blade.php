{{--
    Milled – Chat Tool (Werkzeugaufruf eines Assistenten als Karte)

    Was: Eine einklappbare Karte für einen Werkzeugaufruf: Name, Zustand und beim Aufklappen Eingabe, Ergebnis oder Fehler.
         Wartet der Aufruf auf eine Freigabe, stehen dort "Genehmigen" und "Ablehnen" (Ereignisse milled-tool-approve und milled-tool-reject
         mit { name, callId }); im Slot approval lässt sich die Entscheidung ersetzen.
    Warum: Die Karte klappt von selbst auf, wenn etwas deine Aufmerksamkeit braucht (Eingabe kommt, Freigabe nötig, Fehler), und zu,
           wenn das Ergebnis da ist; jeder Zustandswechsel wird einmal angesagt. Der Server ändert nur status; hat der Nutzer selbst
           auf- oder zugeklappt, bleibt seine Wahl. Eingabe und Ergebnis dürfen Listen sein; sie werden als lesbares JSON gezeigt.

    Props:
      name         Name des Werkzeugs, z. B. "searchDocs" (Pflicht)
      status       pending | running | done | error | awaiting-input | skipped (Standard: done). pending = die Eingabe kommt noch an,
                   running = das Werkzeug läuft, awaiting-input = Freigabe nötig, skipped = abgelehnt, nicht ausgeführt
      state        veraltet (gilt noch eine Minor-Version): alter Name von status mit den Werten input-streaming (= pending),
                   input-available (= running), output-available (= done), output-error (= error), approval-requested und
                   requires-action (= awaiting-input), output-denied (= skipped)
      trigger-prefix  Text vor dem Namen, z. B. "Ruft auf:"
      args-text    schon formatierte Eingabe (z. B. halb angekommenes JSON, solange pending); hat Vorrang vor input
      call-id      Kennung des Aufrufs; steht klein unter dem Inhalt
      approve-label  Text des Genehmigen-Knopfs (Standard: "Genehmigen")
      reject-label   Text des Ablehnen-Knopfs (Standard: "Ablehnen")
      description  kurzer Zusatz neben dem Namen, z. B. „4 Treffer“
      input        Eingabe des Werkzeugs (Text oder Liste)
      output       Ergebnis (Text oder Liste)
      error        Fehlermeldung bei error
      open         true = aufgeklappt, false = zugeklappt (Standard: aufgeklappt bei pending, awaiting-input und error)
    Slots:
      default   weiterer Inhalt unter dem Ergebnis
      approval  Entscheidung bei awaiting-input, z. B. <milled:button> Genehmigen und Ablehnen
--}}
@props(['name', 'status' => null, 'state' => null, 'description' => null, 'input' => null, 'output' => null, 'error' => null, 'open' => null, 'triggerPrefix' => null, 'argsText' => null, 'callId' => null, 'approveLabel' => null, 'rejectLabel' => null])

@php
    // state ist der alte Name von status (Vertrag 4.3/4.4); seine Werte gelten als Alias
    if ($status === null && $state !== null) {
        \Milled\Props::deprecated('state', 'status');
        $status = $state;
    }
    $aliases = ['input-streaming' => 'pending', 'input-available' => 'running', 'output-available' => 'done', 'output-error' => 'error', 'approval-requested' => 'awaiting-input', 'requires-action' => 'awaiting-input', 'output-denied' => 'skipped'];
    if (is_string($status) && isset($aliases[$status]) && $state === null) {
        \Milled\Props::deprecated('status="'.$status.'"', 'status="'.$aliases[$status].'"');
    }
    $status = \Milled\Props::status($status, ['pending', 'running', 'done', 'error', 'awaiting-input', 'skipped'], 'done', $aliases);
    $marks = ['done' => 'check-circle', 'error' => 'x-circle', 'awaiting-input' => 'shield-exclamation', 'skipped' => 'minus-circle'];
    $words = ['pending' => 'tool_streaming', 'running' => 'tool_running', 'done' => 'tool_done', 'error' => 'tool_failed', 'awaiting-input' => 'tool_approval', 'skipped' => 'tool_denied'];
    $statusWord = __('milled::milled.ai.'.$words[$status]);
    $input = $argsText ?? $input;
    $defaultApproval = $status === 'awaiting-input' && ! isset($approval);
    $openOn = ['pending', 'awaiting-input', 'error'];
    $isOpen = $open !== null ? \Milled\Props::bool($open) : in_array($status, $openOn, true);
    $id = \Milled\Milled::id('tool', $attributes).'-content';
    $pretty = fn ($value) => is_string($value) ? $value : json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $toolDetail = \Illuminate\Support\Js::from(['name' => $name, 'callId' => $callId])->toHtml();
    $hasBody = $input !== null || $output !== null || $error !== null || isset($approval) || $defaultApproval || $callId !== null || trim((string) $slot) !== '';
@endphp

<div {{ $attributes->class(['milled-tool', "milled-tool--{$status}"]) }} data-status="{{ $status }}" data-label="{{ $name }}: {{ $statusWord }}" x-data="milledAutoCollapse(@js(['open' => $isOpen, 'status' => $status, 'collapseOn' => ['done'], 'openOn' => $openOn, 'announce' => true]))">
    <button type="button" class="milled-tool__trigger" @if ($hasBody) aria-controls="{{ $id }}" aria-expanded="{{ $isOpen ? 'true' : 'false' }}" x-bind:aria-expanded="open ? 'true' : 'false'" x-on:click="toggle()" @else disabled @endif>
        <span class="milled-tool__mark" aria-hidden="true">
            @if (isset($marks[$status]))
                <milled:icon :name="$marks[$status]" variant="mini" />
            @else
                <span class="milled-cot__spinner"></span>
            @endif
        </span>
        @if ($triggerPrefix)<span class="milled-tool__prefix">{{ $triggerPrefix }}</span>@endif
        <span class="milled-tool__name">{{ $name }}</span>
        @if ($description)<span class="milled-tool__description">{{ $description }}</span>@endif
        <span class="milled-tool__state">{{ $statusWord }}</span>
        @if ($hasBody)<milled:icon name="chevron-down" class="milled-collapse-chevron" />@endif
    </button>
    @if ($hasBody)
        <div id="{{ $id }}" class="milled-tool__content" x-bind:hidden="!open" @unless ($isOpen) hidden @endunless>
            @if ($input !== null)
                <div><div class="milled-tool__label" id="{{ $id }}-input">{{ __('milled::milled.ai.tool_input') }}</div><pre class="milled-tool__code" tabindex="0" role="region" aria-labelledby="{{ $id }}-input">{{ $pretty($input) }}</pre></div>
            @endif
            @if ($output !== null)
                <div><div class="milled-tool__label" id="{{ $id }}-output">{{ __('milled::milled.ai.tool_result') }}</div><pre class="milled-tool__code" tabindex="0" role="region" aria-labelledby="{{ $id }}-output">{{ $pretty($output) }}</pre></div>
            @endif
            @if ($error !== null)
                <div><div class="milled-tool__label">{{ __('milled::milled.ai.tool_error') }}</div><div class="milled-tool__error" role="alert">{{ $error }}</div></div>
            @endif
            {{ $slot }}
            @isset($approval)<div>{{ $approval }}</div>@endisset
            @if ($defaultApproval)
                <div class="milled-tool__approval">
                    {{-- @js wird in Attributen von Komponenten nicht übersetzt, deshalb steht das Ereignis-Detail vorab fertig da --}}
                    <milled:button size="sm" x-on:click="$dispatch('milled-tool-approve', {{ $toolDetail }})">{{ $approveLabel ?? __('milled::milled.ai.approval_approve') }}</milled:button>
                    <milled:button size="sm" variant="outline" x-on:click="$dispatch('milled-tool-reject', {{ $toolDetail }})">{{ $rejectLabel ?? __('milled::milled.ai.approval_deny') }}</milled:button>
                </div>
            @endif
            @if ($callId !== null)<div class="milled-tool__meta">{{ $callId }}</div>@endif
        </div>
    @endif
    <span class="milled-sr-only" role="status" x-text="announcement"></span>
</div>
