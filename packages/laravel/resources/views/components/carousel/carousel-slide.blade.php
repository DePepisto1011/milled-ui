{{--
    Milled - Carousel-Folie

    Eine Folie im Carousel. Standard ist die ganze Breite (carousel.css); eine Breitenklasse der App überschreibt sie,
    z. B. w-4/5 oder md:w-1/3 (mehrere sichtbar).
    Die Folie heißt für Screenreader „Folie 3 von 8“; die Zahlen setzt das Carousel ein.

    Slots:
      default  Inhalt der Folie
--}}
<div {{ $attributes->class('milled-carousel__slide') }} role="group" aria-roledescription="{{ __('milled::milled.carousel.slide') }}" aria-label="__milled-carousel-slide__">{{ $slot }}</div>
