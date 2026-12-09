{{--
    Milled – Carousel-Steuerung (extern)

    Zurück-/Weiter-Pfeile außerhalb des Carousels, z. B. in einer Überschriftenzeile. Verbunden über denselben name
    wie am <x-milled::carousel name="…">.

    Props:
      name  Name des Carousels, das gesteuert wird
--}}
@props(['name'])

<div {{ $attributes->class('milled-carousel__controls') }} x-data="milledCarouselControls({ name: @js((string) $name) })" x-on:milled-carousel-state.window="state($event)">
    <button type="button" class="milled-carousel__arrow milled-carousel__arrow--static" aria-label="Vorherige Folie" x-bind:disabled="!canPrev" x-on:click="send('prev')"><x-milled::icon name="chevron-left" class="size-4" /></button>
    <button type="button" class="milled-carousel__arrow milled-carousel__arrow--static" aria-label="Nächste Folie" x-bind:disabled="!canNext" x-on:click="send('next')"><x-milled::icon name="chevron-right" class="size-4" /></button>
</div>