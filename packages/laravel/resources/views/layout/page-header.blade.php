{{--
    Milled - Seitenkopf (Titel, Beschreibung und Aktionen)

    Props:
      title  Überschrift der Seite
      description  Text darunter
      eyebrow  Kleine Zeile darüber, z. B. ein Pfad
      level  Ebene der Überschrift 1-6 (Standard: 1); in Dialogen, Tabs oder Unterseiten mit eigenem h1 z. B. 2
    Slots:
      actions  Buttons rechts
--}}
@props(['title', 'description' => null, 'eyebrow' => null, 'level' => 1])

@php
    $heading = min(6, max(1, (int) $level));
@endphp

<header {{ $attributes->class('milled-page-header') }}>
    <div>
        @if ($eyebrow)<p class="milled-page-header__eyebrow">{{ $eyebrow }}</p>@endif
        <h{{ $heading }} class="milled-page-header__title">{{ $title }}</h{{ $heading }}>
        @if ($description)<p class="milled-page-header__description">{{ $description }}</p>@endif
    </div>
    @isset($actions)<div class="milled-page-header__actions">{{ $actions }}</div>@endisset
</header>
