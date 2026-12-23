{{--
    Milled - Einzelnes Feature im Feature-Grid

    Props:
      icon   Name eines Icons (optional)
      tone   neutral | primary | accent | info | success | warning | danger: Farbe der Icon-Kachel; ohne Angabe gilt die des Feature-Grids
      title  Überschrift
      level  Ebene der Überschrift 2-6 (Standard: 3), passend zur Gliederung der Seite
    Slots:
      default  Der Beschreibungstext (auch Absätze, Listen oder Knöpfe)
--}}
@props(['icon' => null, 'title', 'tone' => null, 'level' => 3])

@php
    $tone = filled($tone) ? \Milled\Props::tone($tone, 'primary') : null;
    $level = max(2, min(6, (int) $level));
@endphp

<div {{ $attributes->class(['milled-feature', "milled-feature--tone-{$tone}" => $tone !== null]) }}>
    @if ($icon)<span class="milled-feature__icon" aria-hidden="true"><milled:icon :name="$icon" /></span>@endif
    <div class="milled-feature__body">
        <h{{ $level }} class="milled-feature__title">{{ $title }}</h{{ $level }}>
        <div class="milled-feature__text">{{ $slot }}</div>
    </div>
</div>
