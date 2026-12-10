{{--
    Milled – Carousel

    Waagerecht scrollende Folien mit Einrasten und Pfeilen, die am Rand der Spur ausgeblendet werden.
    Bedienung: Pfeil-Knöpfe, Wischen/Scrollen, Pfeiltasten (Spur fokussiert), Indikatoren.
    Die Breite der Folien bestimmen Klassen an <x-milled::carousel-slide> (z. B. w-full oder md:w-1/3).

    Props:
      arrows           true = Pfeile anzeigen (Standard: true)
      arrows-position   inside | overlap | outside (Standard: inside)
      autoplay         true = Folien wechseln automatisch; pausiert bei Hover, Fokus und Bedienung, aus bei reduzierter Bewegung
      autoplay-interval  Millisekunden zwischen den Wechseln (Standard: 5000)
      indicators       true = Punkte unter dem Carousel (Standard: false)
      disabled         true = Steuerung und Indikatoren gesperrt
      fade             true = Ränder blenden aus, wenn weitere Folien folgen
      bleed            true = Spur reicht durch das umgebende Padding (Variable --milled-bleed, Standard 1.5rem)
      snap             proximity | mandatory (Standard: proximity)
      scroll           smooth | instant (Standard: smooth)
      advance          slide | page: Pfeile springen eine Folie oder eine Seite (Standard: slide)
      wrap             none | rewind: nach der letzten Folie wieder zur ersten (Standard: none)
      name             Eindeutiger Name, um externe <x-milled::carousel-controls> zu verbinden
      track-class       Zusätzliche Klassen für die Spur
      label            Zugänglicher Name (Standard: Karussell)
    Slots:
      default  die <x-milled::carousel-slide>-Folien
--}}
@props(['arrows' => true, 'arrowsPosition' => 'inside', 'autoplay' => false, 'autoplayInterval' => 5000, 'indicators' => false, 'disabled' => false, 'fade' => false, 'bleed' => false, 'snap' => 'proximity', 'scroll' => 'smooth', 'advance' => 'slide', 'wrap' => 'none', 'name' => '', 'trackClass' => '', 'label' => 'Karussell'])

@php
    $arrowsPosition = in_array($arrowsPosition, ['inside', 'overlap', 'outside'], true) ? $arrowsPosition : 'inside';
    $snap = $snap === 'mandatory' ? 'mandatory' : 'proximity';
    $advance = $advance === 'page' ? 'page' : 'slide';
    $wrap = $wrap === 'rewind' ? 'rewind' : 'none';
    $scroll = $scroll === 'instant' ? 'instant' : 'smooth';
@endphp

<div
    {{ $attributes->class(['milled-carousel', "milled-carousel--arrows-{$arrowsPosition}", 'milled-carousel--fade' => $fade, 'milled-carousel--bleed' => $bleed]) }}
    role="region"
    aria-roledescription="Karussell"
    aria-label="{{ $label }}"
    x-data="milledCarousel({ name: @js((string) $name), advance: @js($advance), scroll: @js($scroll), wrap: @js($wrap), autoplay: @js((bool) $autoplay), interval: {{ (int) $autoplayInterval }} })"
    x-on:mouseenter="paused = true"
    x-on:mouseleave="paused = false"
    x-on:focusin="paused = true"
    x-on:focusout="paused = false"
    x-on:milled-carousel-do.window="external($event)"
    x-on:milled-carousel-ping.window="name && $event.detail.name === name && update()"
>
    <div class="milled-carousel__viewport">
        <div
            x-ref="track"
            class="milled-carousel__track {{ $trackClass }}"
            data-snap="{{ $snap }}"
            tabindex="0"
            aria-live="{{ $autoplay ? 'off' : 'polite' }}"
            x-on:scroll.passive="update()"
            x-on:keydown="onKey($event)"
        >{{ $slot }}</div>

        @if ($arrows)
            <button type="button" class="milled-carousel__arrow milled-carousel__arrow--prev" aria-label="Vorherige Folie" @disabled($disabled) x-bind:disabled="{{ $disabled ? 'true' : '!(canPrev || ' . ($wrap === 'rewind' ? 'true' : 'false') . ')' }}" x-on:click="prev()">
                <x-milled::icon name="chevron-left" class="size-4" />
            </button>
            <button type="button" class="milled-carousel__arrow milled-carousel__arrow--next" aria-label="Nächste Folie" @disabled($disabled) x-bind:disabled="{{ $disabled ? 'true' : '!(canNext || ' . ($wrap === 'rewind' ? 'true' : 'false') . ')' }}" x-on:click="next()">
                <x-milled::icon name="chevron-right" class="size-4" />
            </button>
        @endif
    </div>

    @if ($indicators)
        <div class="milled-carousel__dots" role="group" aria-label="Folie wählen">
            <template x-for="(_, i) in Array.from({ length: count })" x-bind:key="i">
                <button type="button" class="milled-carousel__dot" @disabled($disabled) x-bind:aria-current="i === current ? 'true' : null" x-bind:aria-label="'Folie ' + (i + 1) + ' von ' + count" x-bind:data-active="i === current" x-on:click="paused = true; goTo(i)"></button>
            </template>
        </div>
    @endif
</div>