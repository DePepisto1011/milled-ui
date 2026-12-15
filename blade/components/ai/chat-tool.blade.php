{{--
    Milled – Chat Tool (Werkzeugaufruf eines Assistenten als Karte)

    Was: Eine einklappbare Karte für einen Werkzeugaufruf: Name, Zustand und beim Aufklappen Eingabe, Ergebnis oder Fehler.
         Wartet der Aufruf auf eine Freigabe, steht im Slot approval die Entscheidung (z. B. zwei Knöpfe).
    Warum: Die Karte klappt von selbst auf, wenn etwas deine Aufmerksamkeit braucht (Eingabe läuft, Freigabe nötig, Fehler), und zu,
           wenn das Ergebnis da ist. Der Server ändert nur state; hat der Nutzer selbst auf- oder zugeklappt, bleibt seine Wahl.
           Eingabe und Ergebnis dürfen Listen sein; sie werden als lesbares JSON gezeigt.

    Props:
      name         Name des Werkzeugs, z. B. "searchDocs" (Pflicht)
      state        input-streaming | input-available | output-available | output-error | approval-requested | output-denied
                   (Standard: output-available)
      description  kurzer Zusatz neben dem Namen, z. B. „4 Treffer“
      input        Eingabe des Werkzeugs (Text oder Liste)
      output       Ergebnis (Text oder Liste)
      error        Fehlermeldung bei output-error
      open         true = aufgeklappt, false = zugeklappt (Standard: aufgeklappt bei Eingabe läuft, Freigabe nötig und Fehler)
    Slots:
      default   weiterer Inhalt unter dem Ergebnis
      approval  Entscheidung bei approval-requested, z. B. <milled:button> Genehmigen und Ablehnen
--}}
@props(['name', 'state' => 'output-available', 'description' => null, 'input' => null, 'output' => null, 'error' => null, 'open' => null])

@php
    $states = [
        'input-streaming' => ['icon' => null, 'text' => 'tool_streaming'],
        'input-available' => ['icon' => null, 'text' => 'tool_running'],
        'output-available' => ['icon' => 'check-circle', 'text' => 'tool_done'],
        'output-error' => ['icon' => 'x-circle', 'text' => 'tool_failed'],
        'approval-requested' => ['icon' => 'shield-exclamation', 'text' => 'tool_approval'],
        'output-denied' => ['icon' => 'minus-circle', 'text' => 'tool_denied'],
    ];
    $state = isset($states[$state]) ? $state : 'output-available';
    $isOpen = $open ?? in_array($state, ['input-streaming', 'approval-requested', 'output-error'], true);
    $id = 'milled-tool-'.substr(md5(uniqid('', true)), 0, 8);
    $pretty = fn ($value) => is_string($value) ? $value : json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $hasBody = $input !== null || $output !== null || $error !== null || isset($approval) || trim((string) $slot) !== '';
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
        </div>
    @endif
</div>
