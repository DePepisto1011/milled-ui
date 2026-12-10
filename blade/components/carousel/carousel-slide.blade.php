{{--
    Milled – Carousel-Folie

    Eine Folie im Carousel. Die Breite bestimmt eine Klasse, z. B. w-full (eine Folie), w-4/5 oder md:w-1/3 (mehrere sichtbar).
    Ohne Breitenklasse füllt die Folie die ganze Breite.

    Slots:
      default  Inhalt der Folie
--}}
@php
    $hasWidth = str_contains((string) $attributes->get('class', ''), 'w-');
@endphp

<div {{ $attributes->class(['milled-carousel__slide', 'w-full' => ! $hasWidth]) }} role="group" aria-roledescription="{{ __('milled::milled.carousel.slide') }}">{{ $slot }}</div>