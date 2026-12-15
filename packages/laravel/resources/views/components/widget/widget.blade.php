{{--
    Milled - Widget (Rahmen für Diagramme, Tabellen und Kennzahlen im Dashboard)

    Was: Ein ruhiger Rahmen mit Titel, Beschreibung, Legende und Aktionen oben und einer abgesetzten, helleren Inhaltsfläche darin.
         Darunter optional eine Fußzeile. Mehrere Widgets bilden zusammen ein Dashboard mit gleichem Rhythmus.
    Warum: Ein Diagramm, eine Tabelle oder eine Kennzahl braucht immer denselben Rahmen. Das Widget liefert ihn, der Inhalt bleibt frei.
           Für Tabellen und andere randlose Inhalte nimmt flush den Innenabstand der Inhaltsfläche weg.

    Props:
      title        Titel des Widgets
      description  Beschreibung neben oder unter dem Titel
      flush        true = Inhaltsfläche ohne Innenabstand, z. B. für eine Tabelle (Standard: false)
      heading      h2 | h3 | h4: Ebene der Überschrift (Standard: h3)
      tone         default | primary | accent: Rahmen in der Primär- oder Akzentfarbe, die Inhaltsfläche bleibt hell (Standard: default)
      glow         false | primary | accent: zarter Farbschimmer oben rechts in der Inhaltsfläche, wie bei den Kacheln der Startseite
                   (true = primary). Passt zu einem hellen Rahmen und zu tone (Standard: false)
    Slots:
      default  der Inhalt: Diagramm, Tabelle, Kennzahlen …
      legend   Legende rechts oben, z. B. <milled:widget-legend-item color="var(--color-milled-primary)">Besucher</milled:widget-legend-item>
      actions  Aktionen rechts oben, z. B. ein Zeitraum-Auswahlfeld oder ein Menü
      footer   Zeile unter der Inhaltsfläche, z. B. "Zuletzt aktualisiert vor 5 Minuten"
--}}
@props(['title' => null, 'description' => null, 'flush' => false, 'heading' => 'h3', 'tone' => 'default', 'glow' => false])

@php
    $heading = in_array($heading, ['h2', 'h3', 'h4'], true) ? $heading : 'h3';
    $tone = in_array($tone, ['primary', 'accent'], true) ? $tone : 'default';
    $flush = filter_var($flush, FILTER_VALIDATE_BOOLEAN);
    $glowTone = $glow === 'accent' ? 'accent' : ($glow && $glow !== 'false' ? 'primary' : null);
    $id = 'milled-widget-'.substr(md5(uniqid('', true)), 0, 8);
    $hasHeader = $title || $description || isset($legend) || isset($actions);
@endphp

<section {{ $attributes->class(['milled-widget', "milled-widget--{$tone}" => $tone !== 'default', "milled-widget--glow-{$glowTone}" => $glowTone]) }} @if ($title) aria-labelledby="{{ $id }}" @endif>
    @if ($hasHeader)
        <header class="milled-widget__header">
            <div class="milled-widget__heading">
                @if ($title)<{{ $heading }} id="{{ $id }}" class="milled-widget__title">{{ $title }}</{{ $heading }}>@endif
                @if ($description)<p class="milled-widget__description">{{ $description }}</p>@endif
            </div>
            @isset($legend)<div class="milled-widget__legend">{{ $legend }}</div>@endisset
            @isset($actions)<div class="milled-widget__actions">{{ $actions }}</div>@endisset
        </header>
    @endif
    <div @class(['milled-widget__content', 'milled-widget__content--flush' => $flush])>{{ $slot }}</div>
    @isset($footer)<footer class="milled-widget__footer">{{ $footer }}</footer>@endisset
</section>
