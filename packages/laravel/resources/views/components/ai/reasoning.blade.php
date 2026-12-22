{{--
    Milled – Reasoning (Denkspur des Modells, auf- und zuklappbar)

    Was: Eine Kopfzeile („Denkt nach …“, später „Gedacht für 3 s“) und darunter der Gedankengang. Läuft die Antwort noch
         (streaming), ist der Block offen und der Text schimmert; ist sie fertig, klappt er von selbst zu.
    Warum: Der Server ändert nur status. Milled beobachtet data-status und klappt beim Wechsel auf „complete“ zu; hat der Nutzer
           selbst auf- oder zugeklappt, bleibt seine Wahl. Gestoppt oder fehlgeschlagen lässt den Block, wie er war.
           In den Gedankengang gehört meist eine <milled:chain-of-thought> mit den Schritten.

    Props:
      status    streaming | complete | stopped | error (Standard: complete)
      duration  Dauer als Text, z. B. "3 s"; erscheint in „Gedacht für 3 s“
      open      true = aufgeklappt, false = zugeklappt (Standard: aufgeklappt bei streaming, sonst zu)
      label     eigener Text für die Kopfzeile statt des Standards
      auto-expand     false = beim Denken nicht von selbst aufklappen (Standard: true)
      collapse-delay  Millisekunden bis zum Zuklappen nach "complete", damit man das Ende noch sieht; -1 = nie von selbst (Standard: 1000)
      loader    Ladeanimation neben "Denkt nach" (Standard: sparkle)
    Slots:
      default  der Gedankengang: Text oder eine <milled:chain-of-thought>
--}}
@props(['status' => 'complete', 'duration' => null, 'open' => null, 'label' => null, 'autoExpand' => true, 'collapseDelay' => 1000, 'loader' => 'sparkle'])

@php
    $status = in_array($status, ['streaming', 'complete', 'stopped', 'error'], true) ? $status : 'complete';
    $autoExpand = filter_var($autoExpand, FILTER_VALIDATE_BOOLEAN);
    $isOpen = $open ?? ($status === 'streaming' && $autoExpand);
    $id = \Milled\Milled::id('reasoning', $attributes).'-content';
    $text = $label ?? match ($status) {
        'streaming' => __('milled::milled.ai.thinking'),
        'stopped' => __('milled::milled.ai.reasoning_stopped'),
        'error' => __('milled::milled.ai.reasoning_error'),
        default => $duration ? __('milled::milled.ai.reasoning_done', ['duration' => $duration]) : __('milled::milled.ai.reasoning_done_plain'),
    };
@endphp

<div {{ $attributes->class(['milled-reasoning', "milled-reasoning--{$status}"]) }} data-status="{{ $status }}" x-data="milledAutoCollapse(@js(['open' => (bool) $isOpen, 'status' => $status, 'collapseOn' => ['complete'], 'openOn' => $autoExpand ? ['streaming'] : [], 'collapseDelay' => (int) $collapseDelay]))" x-on:focusout="onFocusOut()">
    <button type="button" class="milled-reasoning__trigger" aria-controls="{{ $id }}" aria-expanded="{{ $isOpen ? 'true' : 'false' }}" x-bind:aria-expanded="open ? 'true' : 'false'" x-on:click="toggle()">
        @if ($status === 'streaming')
            <span aria-hidden="true"><milled:loader :variant="$loader" size="sm" /></span>
            <milled:text-shimmer>{{ $text }}</milled:text-shimmer>
        @else
            <milled:icon :name="$status === 'error' ? 'exclamation-triangle' : ($status === 'stopped' ? 'pause-circle' : 'light-bulb')" class="size-4" />
            <span>{{ $text }}</span>
        @endif
        <milled:icon name="chevron-down" class="size-4 milled-collapse-chevron" />
    </button>
    <div id="{{ $id }}" class="milled-reasoning__content" @if ($status === 'streaming') aria-busy="true" @endif x-show="open" @unless ($isOpen) style="display: none" @endunless>
        {{ $slot }}
    </div>
</div>
