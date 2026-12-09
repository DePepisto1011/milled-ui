{{--
    Milled – Medien-Karte (Bild oben, Text darunter)

    Props:
      src  Bild-Adresse
      alt  Alternativtext des Bildes
      title  Überschrift
      description  Beschreibung
      href  Ziel; macht die Karte klickbar
    Slots:
      default  Zusatzinhalt, z. B. Buttons
--}}
@props(['src' => null, 'alt' => '', 'title', 'description' => null, 'href' => null])

@php $tag = $href ? 'a' : 'div'; @endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class('milled-media') }}>
    @if ($src)<img class="milled-media__image" src="{{ $src }}" alt="{{ $alt }}" loading="lazy" />@endif
    <div class="milled-media__body">
        <h3 class="milled-media__title">{{ $title }}</h3>
        @if ($description)<p class="milled-media__text">{{ $description }}</p>@endif
        {{ $slot }}
    </div>
</{{ $tag }}>
