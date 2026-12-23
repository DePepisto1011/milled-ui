{{--
    Milled – Chain of Thought Step (ein Schritt)

    Was: Titel, optional eine Beschreibung und eine Statusmarke: erledigt (Häkchen), läuft (Ladekreis), offen (Ring), Fehler (Kreuz),
         übersprungen (Strich), wartet auf Eingabe (Hand). Ohne Status steht ein neutraler Punkt. Der Status wird auch für
         Screenreader als Text angesagt.
    Warum: In einem gestoppten oder fehlgeschlagenen <milled:reasoning> gilt ein laufender Schritt als unterbrochen: Pausenzeichen
           statt Ladeanimation, Lesetext "unterbrochen" statt "läuft", ohne aria-current (Befund C6-11).

    Props:
      title        Titel des Schritts (Pflicht)
      description  Zusatztext, z. B. „4 Quellen gefunden“
      status       pending | running | done | error | skipped | awaiting-input (ohne Angabe: neutraler Punkt). Veraltet, gelten noch
                   eine Minor-Version: active (= running), complete (= done)
      loader       Ladeanimation, solange der Schritt läuft: eine Variante von <milled:loader>, z. B. scan, grid, wave (Standard: Ladekreis)
      icon         eigenes Icon (Name) statt des Häkchens eines erledigten Schritts, z. B. magnifying-glass für eine Suche
    Slots:
      default  weiterer Inhalt unter dem Schritt, z. B. <milled:chat-sources> mit den gefundenen Quellen
--}}
@props(['title', 'description' => null, 'status' => null, 'loader' => null, 'icon' => null])

@php
    $aliases = ['active' => 'running', 'complete' => 'done'];
    if (is_string($status) && isset($aliases[$status])) {
        \Milled\Props::deprecated('status="'.$status.'"', 'status="'.$aliases[$status].'"');
    }
    $status = $status === null ? null : \Milled\Props::status($status, ['pending', 'running', 'done', 'error', 'skipped', 'awaiting-input'], '', $aliases);
    $status = $status === '' ? null : $status;
    $words = ['pending' => 'step_pending', 'running' => 'step_active', 'done' => 'step_complete', 'error' => 'step_error', 'skipped' => 'step_skipped', 'awaiting-input' => 'step_awaiting_input'];
    $marks = ['done' => $icon ?? 'check-circle', 'error' => 'x-circle', 'skipped' => 'minus-circle', 'awaiting-input' => 'hand-raised'];
@endphp

<li {{ $attributes->class(['milled-cot__step', $status ? "milled-cot__step--{$status}" : null]) }} @if ($status) data-status="{{ $status }}" @endif @if ($status === 'running') aria-current="step" x-bind:aria-current="typeof interrupted !== 'undefined' && interrupted ? null : 'step'" @endif>
    <span class="milled-cot__mark" aria-hidden="true">
        @if ($status === 'running')
            <span class="milled-cot__mark-live">
                @if ($loader)<milled:loader :variant="$loader" size="sm" :live="false" />@else<span class="milled-cot__spinner"></span>@endif
            </span>
            <span class="milled-cot__mark-paused"><milled:icon name="pause-circle" variant="mini" /></span>
        @elseif (isset($marks[$status]))
            <milled:icon :name="$marks[$status]" variant="mini" />
        @elseif ($status === 'pending')
            <span class="milled-cot__ring"></span>
        @else
            <span class="milled-cot__dot"></span>
        @endif
    </span>
    <span>
        <span class="milled-cot__title">{{ $title }}</span>
        @if ($status)<span class="milled-sr-only milled-cot__st-live"> ({{ __('milled::milled.ai.'.$words[$status]) }})</span>@endif
        @if ($status === 'running')<span class="milled-sr-only milled-cot__st-paused"> ({{ __('milled::milled.ai.step_interrupted') }})</span>@endif
        @if ($description)<span class="milled-cot__description">{{ $description }}</span>@endif
        @if (trim((string) $slot) !== '')<span class="milled-cot__extra">{{ $slot }}</span>@endif
    </span>
</li>
