{{--
    Milled – Stepper (Fortschritt in einem mehrstufigen Ablauf / Wizard)
    Props: steps – Liste der Schrittnamen; current – aktueller Schritt (zählt ab 1).
--}}
@props(['steps' => [], 'current' => 1])

<ol aria-label="Fortschritt" {{ $attributes->class('milled-stepper') }}>
    @foreach ($steps as $i => $name)
        @php
            $number = $i + 1;
            $state = $number < (int) $current ? 'done' : ($number === (int) $current ? 'current' : 'todo');
        @endphp
        <li class="milled-stepper__item milled-stepper__item--{{ $state }}" @if ($state === 'current') aria-current="step" @endif>
            <span class="milled-stepper__marker">
                @if ($state === 'done')<x-milled::icon name="check" class="size-4" />@else{{ $number }}@endif
            </span>
            <span>{{ $name }}</span>
        </li>
    @endforeach
</ol>
