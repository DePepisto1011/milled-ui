{{--
    Milled – Carousel-Steuerung (extern)

    Zurück-/Weiter-Pfeile außerhalb des Carousels, z. B. in einer Überschriftenzeile. Verbunden über denselben name
    wie am <milled:carousel name="…">.

    Props:
      name          Name des Carousels, das gesteuert wird
      hide-disabled  true = ein Pfeil verschwindet, wo es nicht weitergeht (Standard: false, er bleibt gesperrt sichtbar)
--}}
@props(['name', 'hideDisabled' => false])

<div {{ $attributes->class(['milled-carousel__controls', 'milled-carousel--hide-disabled' => $hideDisabled]) }} x-data="milledCarouselControls({ name: @js((string) $name) })" x-on:milled-carousel-state.window="state($event)">
    <button type="button" class="milled-carousel__arrow milled-carousel__arrow--static" aria-label="{{ __('milled::milled.carousel.previous') }}" x-bind:disabled="!canPrev" x-on:click="send('prev')"><milled:icon name="chevron-left" class="size-4" /></button>
    <button type="button" class="milled-carousel__arrow milled-carousel__arrow--static" aria-label="{{ __('milled::milled.carousel.next') }}" x-bind:disabled="!canNext" x-on:click="send('next')"><milled:icon name="chevron-right" class="size-4" /></button>
</div>