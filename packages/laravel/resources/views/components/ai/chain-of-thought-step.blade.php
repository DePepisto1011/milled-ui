{{--
    Milled – Chain of Thought Step (ein Schritt)

    Was: Titel, optional eine Beschreibung und eine Statusmarke: erledigt (Häkchen), aktiv (Ladekreis), offen (Ring), Fehler (Kreuz).
         Ohne Status steht ein neutraler Punkt. Der Status wird auch für Screenreader als Text angesagt.

    Props:
      title        Titel des Schritts (Pflicht)
      description  Zusatztext, z. B. „4 Quellen gefunden“
      status       complete | active | pending | error (ohne Angabe: neutraler Punkt)
      loader       Ladeanimation, solange der Schritt aktiv ist: eine Variante von <milled:loader>, z. B. scan, grid, wave (Standard: Ladekreis)
      icon         eigenes Icon (Name) statt des Häkchens eines erledigten Schritts, z. B. magnifying-glass für eine Suche
    Slots:
      default  weiterer Inhalt unter dem Schritt, z. B. <milled:chat-sources> mit den gefundenen Quellen
--}}
@props(['title', 'description' => null, 'status' => null, 'loader' => null, 'icon' => null])

@php
    $status = in_array($status, ['complete', 'active', 'pending', 'error'], true) ? $status : null;
@endphp

<li {{ $attributes->class(['milled-cot__step', $status ? "milled-cot__step--{$status}" : null]) }} @if ($status === 'active') aria-current="step" @endif>
    <span class="milled-cot__mark" aria-hidden="true">
        @if ($status === 'complete')
            <milled:icon :name="$icon ?? 'check-circle'" variant="mini" class="size-4" />
        @elseif ($status === 'error')
            <milled:icon name="x-circle" variant="mini" class="size-4" />
        @elseif ($status === 'active')
            @if ($loader)<milled:loader :variant="$loader" size="sm" />@else<span class="milled-cot__spinner"></span>@endif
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
        @if (trim((string) $slot) !== '')<span class="milled-cot__extra">{{ $slot }}</span>@endif
    </span>
</li>
