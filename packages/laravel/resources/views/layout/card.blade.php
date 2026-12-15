{{--
    Milled – Card

    Props:
      title        Überschrift
      description  Untertitel
      flush        true = kein Innenabstand im Inhalt (z. B. für Tabellen/Bilder)
      level        Ebene der Überschrift 2–6 (Standard: 3); passend zur Gliederung der Seite wählen
      tone         default | primary | accent: getönte Karte in der Primär- oder Akzentfarbe, Text passend dazu (Standard: default).
                   Buttons darauf am besten als secondary oder ghost, weil ein primary-Button dieselbe Farbe hätte
      frame        true = getönter Rahmen um eine helle Fläche, wie die Kacheln der Startseite (Standard: false)
      glow         false | primary | accent: zusätzlich ein zarter Farbschimmer oben rechts in der Haupt- oder Akzentfarbe;
                   gilt mit Rahmen (true = primary). Verträgt sich nicht mit tone (Standard: false)
    Slots: Standard = Inhalt, "footer" = Fußzeile mit Aktionen, "header" = eigener Kopf statt title/description.

    Slots:
      default  Inhalt
      header  Eigener Kopf statt title/description
      footer  Fußzeile mit Aktionen
--}}
@props(['title' => null, 'description' => null, 'flush' => false, 'level' => 3, 'tone' => 'default', 'frame' => false, 'glow' => false])
@php
    // Überschrift h2–h6; ungültige Werte werden auf diesen Bereich begrenzt
    $heading = min(6, max(2, (int) $level));
    $tone = in_array($tone, ['primary', 'accent'], true) ? $tone : 'default';
    // Rahmen mit Schimmer: glow="accent" nimmt die Akzentfarbe, true oder primary die Hauptfarbe
    $glowTone = $glow === 'accent' ? 'accent' : ($glow ? 'primary' : null);
    $framed = ($frame || $glowTone) && $tone === 'default';
@endphp

@if ($framed)
    <div {{ $attributes->class(['milled-card', 'milled-card--flush' => $flush, 'milled-card--framed', 'milled-glow-card', 'milled-glow-card--plain' => ! $glowTone]) }} @if ($glowTone === 'accent') data-tone="accent" @endif>
        <div class="milled-glow-card__inner">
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
    </div>
@else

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
@endif
