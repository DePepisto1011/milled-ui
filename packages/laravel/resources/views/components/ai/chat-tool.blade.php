{{--
    Milled – Chat Tool (Werkzeugaufruf eines Assistenten als Karte)

    Was: Eine einklappbare Karte für einen Werkzeugaufruf: Name, Zustand und beim Aufklappen Eingabe, Ergebnis oder Fehler.
         Wartet der Aufruf auf eine Freigabe, stehen dort "Genehmigen" und "Ablehnen" (Ereignisse milled-tool-approve und milled-tool-reject
         mit { name, callId }); im Slot approval lässt sich die Entscheidung ersetzen.
    Warum: Die Karte klappt von selbst auf, wenn etwas deine Aufmerksamkeit braucht (Eingabe läuft, Freigabe nötig, Fehler), und zu,
           wenn das Ergebnis da ist. Der Server ändert nur state; hat der Nutzer selbst auf- oder zugeklappt, bleibt seine Wahl.
           Eingabe und Ergebnis dürfen Listen sein; sie werden als lesbares JSON gezeigt.

    Props:
      name         Name des Werkzeugs, z. B. "searchDocs" (Pflicht)
      state        input-streaming | input-available | output-available | output-error | approval-requested | output-denied
                   (Standard: output-available); requires-action gilt wie approval-requested
      trigger-prefix  Text vor dem Namen, z. B. "Ruft auf:"
      args-text    schon formatierte Eingabe (z. B. halb angekommenes JSON, solange input-streaming); hat Vorrang vor input
      call-id      Kennung des Aufrufs; steht klein unter dem Inhalt
      approve-label  Text des Genehmigen-Knopfs (Standard: "Genehmigen")
      reject-label   Text des Ablehnen-Knopfs (Standard: "Ablehnen")
      description  kurzer Zusatz neben dem Namen, z. B. „4 Treffer“
      input        Eingabe des Werkzeugs (Text oder Liste)
      output       Ergebnis (Text oder Liste)
      error        Fehlermeldung bei output-error
      open         true = aufgeklappt, false = zugeklappt (Standard: aufgeklappt bei Eingabe läuft, Freigabe nötig und Fehler)
    Slots:
      default   weiterer Inhalt unter dem Ergebnis
      approval  Entscheidung bei approval-requested, z. B. <milled:button> Genehmigen und Ablehnen
--}}
@props(['name', 'state' => 'output-available', 'description' => null, 'input' => null, 'output' => null, 'error' => null, 'open' => null, 'triggerPrefix' => null, 'argsText' => null, 'callId' => null, 'approveLabel' => null, 'rejectLabel' => null])

@php
    $states = [
        'input-streaming' => ['icon' => null, 'text' => 'tool_streaming'],
        'input-available' => ['icon' => null, 'text' => 'tool_running'],
        'output-available' => ['icon' => 'check-circle', 'text' => 'tool_done'],
        'output-error' => ['icon' => 'x-circle', 'text' => 'tool_failed'],
        'approval-requested' => ['icon' => 'shield-exclamation', 'text' => 'tool_approval'],
        'output-denied' => ['icon' => 'minus-circle', 'text' => 'tool_denied'],
    ];
    $state = $state === 'requires-action' ? 'approval-requested' : $state;
    $state = isset($states[$state]) ? $state : 'output-available';
    $input = $argsText ?? $input;
    $defaultApproval = $state === 'approval-requested' && ! isset($approval);
    $isOpen = $open ?? in_array($state, ['input-streaming', 'approval-requested', 'output-error'], true);
    $id = \Milled\Milled::id('tool', $attributes).'-content';
    $pretty = fn ($value) => is_string($value) ? $value : json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $hasBody = $input !== null || $output !== null || $error !== null || isset($approval) || $defaultApproval || $callId !== null || trim((string) $slot) !== '';
@endphp

<div {{ $attributes->class(['milled-tool', "milled-tool--{$state}"]) }} data-status="{{ $state }}" x-data="milledAutoCollapse(@js(['open' => (bool) $isOpen, 'status' => $state, 'collapseOn' => ['output-available'], 'openOn' => ['input-streaming', 'approval-requested', 'output-error']]))">
    <button type="button" class="milled-tool__trigger" @if ($hasBody) aria-controls="{{ $id }}" aria-expanded="{{ $isOpen ? 'true' : 'false' }}" x-bind:aria-expanded="open ? 'true' : 'false'" x-on:click="toggle()" @else disabled @endif>
        <span class="milled-tool__mark" aria-hidden="true">
            @if ($states[$state]['icon'])
                <milled:icon :name="$states[$state]['icon']" variant="mini" class="size-4" />
            @else
                <span class="milled-cot__spinner"></span>
            @endif
        </span>
        @if ($triggerPrefix)<span class="milled-tool__prefix">{{ $triggerPrefix }}</span>@endif
        <span class="milled-tool__name">{{ $name }}</span>
        @if ($description)<span class="milled-tool__description">{{ $description }}</span>@endif
        <span class="milled-tool__state">{{ __('milled::milled.ai.'.$states[$state]['text']) }}</span>
        @if ($hasBody)<milled:icon name="chevron-down" class="size-4 milled-collapse-chevron" />@endif
    </button>
    @if ($hasBody)
        <div id="{{ $id }}" class="milled-tool__content" x-show="open" @unless ($isOpen) style="display: none" @endunless>
            @if ($input !== null)
                <div><div class="milled-tool__label">{{ __('milled::milled.ai.tool_input') }}</div><pre class="milled-tool__code">{{ $pretty($input) }}</pre></div>
            @endif
            @if ($output !== null)
                <div><div class="milled-tool__label">{{ __('milled::milled.ai.tool_result') }}</div><pre class="milled-tool__code">{{ $pretty($output) }}</pre></div>
            @endif
            @if ($error !== null)
                <div><div class="milled-tool__label">{{ __('milled::milled.ai.tool_error') }}</div><div class="milled-tool__error" role="alert">{{ $error }}</div></div>
            @endif
            {{ $slot }}
            @isset($approval)<div>{{ $approval }}</div>@endisset
            @if ($defaultApproval)
                <div class="milled-tool__approval">
                    <milled:button size="xs" x-on:click="$dispatch('milled-tool-approve', @js(['name' => $name, 'callId' => $callId]))">{{ $approveLabel ?? __('milled::milled.ai.approval_approve') }}</milled:button>
                    <milled:button size="xs" variant="outline" x-on:click="$dispatch('milled-tool-reject', @js(['name' => $name, 'callId' => $callId]))">{{ $rejectLabel ?? __('milled::milled.ai.approval_deny') }}</milled:button>
                </div>
            @endif
            @if ($callId !== null)<div class="milled-tool__meta">{{ $callId }}</div>@endif
        </div>
    @endif
</div>
