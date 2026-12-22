{{--
    Milled - Stepper (Fortschritt in einem mehrstufigen Ablauf)

    Jeder Schritt sagt Screenreadern seinen Zustand an (abgeschlossen, aktuell über aria-current, offen).

    Props:
      steps  Liste der Schrittnamen
      current  Aktueller Schritt, zählt ab 1
--}}
@props(['steps' => [], 'current' => 1])

<ol aria-label="{{ __('milled::milled.common.progress') }}" {{ $attributes->class('milled-stepper') }}>
    @foreach ($steps as $i => $name)
        @php
            $number = $i + 1;
            $state = $number < (int) $current ? 'done' : ($number === (int) $current ? 'current' : 'todo');
        @endphp
        <li class="milled-stepper__item milled-stepper__item--{{ $state }}" @if ($state === 'current') aria-current="step" @endif>
            <span class="milled-stepper__marker" aria-hidden="true">
                @if ($state === 'done')<milled:icon name="check" />@else{{ $number }}@endif
            </span>
            <span class="milled-stepper__label">{{ $name }}</span>
            {{-- Zustand nicht nur über Häkchen und Farbe (Audit C2-86); der aktuelle Schritt hat aria-current --}}
            @if ($state !== 'current')<span class="milled-sr-only">({{ __('milled::milled.stepper.'.$state) }})</span>@endif
        </li>
    @endforeach
</ol>
