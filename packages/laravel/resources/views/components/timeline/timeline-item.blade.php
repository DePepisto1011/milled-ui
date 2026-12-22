{{--
    Milled – Eintrag in der Timeline
    Props:
      title  Überschrift des Schritts
      time   Zeitangabe (optional)
      state  done | active | pending (Standard: pending)
      tone   primary | accent: Farbe von Punkt und Linie bei done und active (Standard: primary)
    Der Inhalt ist der Beschreibungstext.
--}}
@props(['title', 'time' => null, 'state' => 'pending', 'tone' => 'primary'])

@php
    $state = in_array($state, ['done', 'active', 'pending'], true) ? $state : 'pending';
@endphp

<li {{ $attributes->class(['milled-timeline__item', "milled-timeline__item--{$state}", 'milled-timeline__item--accent' => $tone === 'accent']) }} @if ($state === 'active') aria-current="step" @endif>
    <span class="milled-timeline__dot" aria-hidden="true"></span>
    <div>
        {{-- Zustand auch für Screenreader (erledigt / offen); der aktive Schritt hat aria-current --}}
        <div class="milled-timeline__title">{{ $title }}@if ($state !== 'active')<span class="milled-sr-only"> ({{ __('milled::milled.timeline.'.$state) }})</span>@endif</div>
        @if ($time)<div class="milled-timeline__time">{{ $time }}</div>@endif
        @if ($slot->isNotEmpty())<div class="milled-timeline__text">{{ $slot }}</div>@endif
    </div>
</li>
