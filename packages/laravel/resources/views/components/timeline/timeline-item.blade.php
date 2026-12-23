{{--
    Milled - Eintrag in der Timeline
    Props:
      title   Überschrift des Schritts
      time    Zeitangabe (optional)
      status  done | running | pending (Standard: pending); running = aktueller Schritt (aria-current="step")
      tone    primary | accent: Farbe von Punkt und Linie bei done und running (Standard: primary)
      state   veraltet, alter Name für status (gilt noch eine Minor-Version); der alte Wert active gilt als running
    Der Inhalt ist der Beschreibungstext.
--}}
@props(['title', 'time' => null, 'status' => null, 'tone' => 'primary', 'state' => null])

@php
    // status ist der Prozess-Zustand (Vertrag 4.3); state ist der alte Name dafür, active der alte Wert für running
    if (! filled($status) && filled($state)) {
        \Milled\Props::deprecated('state="'.$state.'"', 'status');
        $status = $state;
    }
    if ($status === 'active') {
        \Milled\Props::deprecated('status="active"', 'status="running"');
    }
    $status = \Milled\Props::status($status, ['done', 'running', 'pending'], 'pending', ['active' => 'running']);
    $tone = \Milled\Props::tone($tone, 'primary', ['primary', 'accent']);
@endphp

<li {{ $attributes->class(['milled-timeline__item', "milled-timeline__item--{$status}", 'milled-timeline__item--accent' => $tone === 'accent']) }} @if ($status === 'running') aria-current="step" @endif>
    <span class="milled-timeline__dot" aria-hidden="true"></span>
    <div>
        {{-- Zustand auch für Screenreader (erledigt / offen); der aktuelle Schritt hat aria-current --}}
        <div class="milled-timeline__title">{{ $title }}@if ($status !== 'running')<span class="milled-sr-only"> ({{ __('milled::milled.timeline.'.$status) }})</span>@endif</div>
        @if ($time)<div class="milled-timeline__time">{{ $time }}</div>@endif
        @if ($slot->isNotEmpty())<div class="milled-timeline__text">{{ $slot }}</div>@endif
    </div>
</li>
