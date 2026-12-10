{{--
    Milled – Card

    Props:
      title        Überschrift
      description  Untertitel
      flush        true = kein Innenabstand im Inhalt (z. B. für Tabellen/Bilder)
    Slots: Standard = Inhalt, "footer" = Fußzeile mit Aktionen, "header" = eigener Kopf statt title/description.

    Slots:
      default  Inhalt
      header  Eigener Kopf statt title/description
      footer  Fußzeile mit Aktionen
--}}
@props(['title' => null, 'description' => null, 'flush' => false])

<div {{ $attributes->class(['milled-card', 'milled-card--flush' => $flush]) }}>
    @isset($header)
        <div class="milled-card__header">{{ $header }}</div>
    @elseif ($title || $description)
        <div class="milled-card__header">
            @if ($title)<h3 class="milled-card__title">{{ $title }}</h3>@endif
            @if ($description)<p class="milled-card__description">{{ $description }}</p>@endif
        </div>
    @endisset
    <div class="milled-card__body">{{ $slot }}</div>
    @isset($footer)
        <div class="milled-card__footer">{{ $footer }}</div>
    @endisset
</div>
