{{--
    Milled – Chain of Thought Step (ein Schritt)

    Was: Titel, optional eine Beschreibung und eine Statusmarke: erledigt (Häkchen), aktiv (Ladekreis), offen (Ring), Fehler (Kreuz).
         Ohne Status steht ein neutraler Punkt. Der Status wird auch für Screenreader als Text angesagt.

    Props:
      title        Titel des Schritts (Pflicht)
      description  Zusatztext, z. B. „4 Quellen gefunden“
      status       complete | active | pending | error (ohne Angabe: neutraler Punkt)
--}}
@props(['title', 'description' => null, 'status' => null])

@php
    $status = in_array($status, ['complete', 'active', 'pending', 'error'], true) ? $status : null;
@endphp

<li {{ $attributes->class(['milled-cot__step', $status ? "milled-cot__step--{$status}" : null]) }} @if ($status === 'active') aria-current="step" @endif>
    <span class="milled-cot__mark" aria-hidden="true">
        @if ($status === 'complete')
            <milled:icon name="check-circle" variant="mini" class="size-4" />
        @elseif ($status === 'error')
            <milled:icon name="x-circle" variant="mini" class="size-4" />
        @elseif ($status === 'active')
            <span class="milled-cot__spinner"></span>
        @elseif ($status === 'pending')
            <span class="milled-cot__ring"></span>
        @else
            <span class="milled-cot__dot"></span>
        @endif
    </span>
    <span>
        <span class="milled-cot__title">{{ $title }}</span>
        @if ($status)<span class="milled-sr-only"> ({{ __('milled::milled.ai.step_'.$status) }})</span>@endif
        @if ($description)<span class="milled-cot__description">{{ $description }}</span>@endif
    </span>
</li>
