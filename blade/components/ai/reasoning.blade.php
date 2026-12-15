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
    Slots:
      default  der Gedankengang: Text oder eine <milled:chain-of-thought>
--}}
@props(['status' => 'complete', 'duration' => null, 'open' => null, 'label' => null])

@php
    $status = in_array($status, ['streaming', 'complete', 'stopped', 'error'], true) ? $status : 'complete';
    $isOpen = $open ?? ($status === 'streaming');
    $id = 'milled-reasoning-'.substr(md5(uniqid('', true)), 0, 8);
    $text = $label ?? match ($status) {
        'streaming' => __('milled::milled.ai.thinking'),
        'stopped' => __('milled::milled.ai.reasoning_stopped'),
        'error' => __('milled::milled.ai.reasoning_error'),
        default => $duration ? __('milled::milled.ai.reasoning_done', ['duration' => $duration]) : __('milled::milled.ai.reasoning_done_plain'),
    };
@endphp

<div {{ $attributes->class(['milled-reasoning', "milled-reasoning--{$status}"]) }} data-status="{{ $status }}" x-data="milledAutoCollapse(@js(['open' => (bool) $isOpen, 'status' => $status, 'collapseOn' => ['complete'], 'openOn' => ['streaming']]))">
    <button type="button" class="milled-reasoning__trigger" aria-controls="{{ $id }}" aria-expanded="{{ $isOpen ? 'true' : 'false' }}" x-bind:aria-expanded="open ? 'true' : 'false'" x-on:click="toggle()">
        @if ($status === 'streaming')
            <span aria-hidden="true"><milled:loader variant="sparkle" size="sm" /></span>
            <milled:text-shimmer>{{ $text }}</milled:text-shimmer>
        @else
            <milled:icon :name="$status === 'error' ? 'exclamation-triangle' : ($status === 'stopped' ? 'pause-circle' : 'light-bulb')" class="size-4" />
            <span>{{ $text }}</span>
        @endif
        <milled:icon name="chevron-down" class="size-4 milled-collapse-chevron" />
    </button>
    <div id="{{ $id }}" class="milled-reasoning__content" x-show="open" @unless ($isOpen) style="display: none" @endunless>
        {{ $slot }}
    </div>
</div>
