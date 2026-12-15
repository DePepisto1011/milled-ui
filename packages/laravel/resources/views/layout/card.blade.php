{{--
    Milled – Card

    Props:
      title        Überschrift
      description  Untertitel
      flush        true = kein Innenabstand im Inhalt (z. B. für Tabellen/Bilder)
      level        Ebene der Überschrift 2–6 (Standard: 3); passend zur Gliederung der Seite wählen
      tone         default | primary | accent: getönte Karte in der Primär- oder Akzentfarbe, Text passend dazu (Standard: default).
                   Buttons darauf am besten als secondary oder ghost, weil ein primary-Button dieselbe Farbe hätte
    Slots: Standard = Inhalt, "footer" = Fußzeile mit Aktionen, "header" = eigener Kopf statt title/description.

    Slots:
      default  Inhalt
      header  Eigener Kopf statt title/description
      footer  Fußzeile mit Aktionen
--}}
@props(['title' => null, 'description' => null, 'flush' => false, 'level' => 3, 'tone' => 'default'])
@php
    // Überschrift h2–h6; ungültige Werte werden auf diesen Bereich begrenzt
    $heading = min(6, max(2, (int) $level));
    $tone = in_array($tone, ['primary', 'accent'], true) ? $tone : 'default';
@endphp

<div {{ $attributes->class(['milled-card', 'milled-card--flush' => $flush, "milled-card--{$tone}" => $tone !== 'default']) }}>
    @isset($header)
        <div class="milled-card__header">{{ $header }}</div>
    @elseif ($title || $description)
        <div class="milled-card__header">
            @if ($title)<h{{ $heading }} class="milled-card__title">{{ $title }}</h{{ $heading }}>@endif
            @if ($description)<p class="milled-card__description">{{ $description }}</p>@endif
        </div>
    @endisset
    <div class="milled-card__body">{{ $slot }}</div>
    @isset($footer)
        <div class="milled-card__footer">{{ $footer }}</div>
    @endisset
</div>
