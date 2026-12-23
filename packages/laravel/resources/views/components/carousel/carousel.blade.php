{{--
    Milled – Carousel

    Waagerecht scrollende Folien mit Einrasten und Pfeilen, die am Rand der Spur ausgeblendet werden.
    Bedienung: Pfeil-Knöpfe, Wischen/Scrollen, Pfeiltasten (Spur fokussiert), Indikatoren.
    Die Breite der Folien bestimmen Klassen an <milled:carousel-slide> (z. B. w-full oder md:w-1/3).

    Props:
      arrows           true = Pfeile anzeigen (Standard: true)
      arrows-position   inside | overlap | outside (Standard: inside)
      disabled-arrows  auto | show | hide: Pfeil am Anfang bzw. Ende der Spur, wo es nicht weitergeht: auto blendet ihn aus, außer bei outside (dort bleibt er gesperrt sichtbar, wie bei externen Pfeilen); show zeigt ihn immer (gesperrt, blasser), hide blendet ihn immer aus (Standard: auto)
      autoplay         true = Folien wechseln automatisch, mit Knopf Anhalten/Abspielen oben rechts. Hält an, solange Maus oder Fokus
                       im Carousel liegen, und dauerhaft nach dem Knopf oder eigener Bedienung (Pfeile, Punkte, Tasten, Ziehen).
                       Aus bei reduzierter Bewegung (dann ohne Knopf)
      autoplay-interval  Millisekunden zwischen den Wechseln (Standard: 5000)
      indicators       true = Punkte unter dem Carousel (Standard: false)
      disabled         true = Steuerung und Indikatoren gesperrt
      fade             true = Ränder blenden aus, wenn weitere Folien folgen
      bleed            true = Spur reicht durch das umgebende Padding (Variable --milled-bleed, Standard 1.5rem)
      snap             proximity | mandatory (Standard: proximity)
      scroll           smooth | instant (Standard: smooth)
      advance          slide | page: Pfeile springen eine Folie oder eine Seite (Standard: slide)
      wrap             none | rewind: nach der letzten Folie wieder zur ersten (Standard: none)
      drag             true = mit Maus oder Stift ziehen wie mit der Hand (Hand-Cursor, Schwung, rastet ein); Touch wischt immer (Standard: true)
      name             Eindeutiger Name, um externe <milled:carousel-controls> zu verbinden
      track-class       Zusätzliche Klassen für die Spur
      label            Zugänglicher Name (Standard: Karussell)
    Slots:
      default  die <milled:carousel-slide>-Folien
--}}
@props(['arrows' => true, 'arrowsPosition' => 'inside', 'disabledArrows' => 'auto', 'autoplay' => false, 'autoplayInterval' => 5000, 'indicators' => false, 'disabled' => false, 'fade' => false, 'bleed' => false, 'snap' => 'proximity', 'scroll' => 'smooth', 'advance' => 'slide', 'wrap' => 'none', 'drag' => true, 'name' => '', 'trackClass' => '', 'label' => __('milled::milled.carousel.label')])

@php
    $arrowsPosition = in_array($arrowsPosition, ['inside', 'overlap', 'outside'], true) ? $arrowsPosition : 'inside';
    $disabledArrows = in_array($disabledArrows, ['auto', 'show', 'hide'], true) ? $disabledArrows : 'auto';
    $hideDisabledArrows = ! $disabled && ($disabledArrows === 'hide' || ($disabledArrows === 'auto' && $arrowsPosition !== 'outside'));
    $snap = $snap === 'mandatory' ? 'mandatory' : 'proximity';
    $advance = $advance === 'page' ? 'page' : 'slide';
    $wrap = $wrap === 'rewind' ? 'rewind' : 'none';
    $scroll = $scroll === 'instant' ? 'instant' : 'smooth';
    $autoplay = \Milled\Props::bool($autoplay);

    // Folien benennen: „Folie 3 von 8“ (APG-Muster; Befund C5-64). Die Folien kennen ihre Position nicht, deshalb setzt das
    // Carousel die Zahlen für den Platzhalter ein (Server-HTML, übersteht jeden Livewire-Morph).
    $slides = (string) $slot;
    $slideTotal = substr_count($slides, 'aria-label="__milled-carousel-slide__"');
    $slideIndex = 0;
    $slides = preg_replace_callback('/aria-label="__milled-carousel-slide__"/', function () use (&$slideIndex, $slideTotal) {
        $slideIndex++;

        return 'aria-label="'.e(__('milled::milled.carousel.slide_of', ['current' => $slideIndex, 'total' => $slideTotal])).'"';
    }, $slides) ?? $slides;
@endphp

<div
    {{ $attributes->class(['milled-carousel', "milled-carousel--arrows-{$arrowsPosition}", 'milled-carousel--fade' => $fade, 'milled-carousel--bleed' => $bleed, 'milled-carousel--hide-disabled' => $hideDisabledArrows]) }}
    role="region"
    aria-roledescription="{{ __('milled::milled.carousel.label') }}"
    aria-label="{{ $label }}"
    x-data="milledCarousel({ name: @js((string) $name), advance: @js($advance), scroll: @js($scroll), wrap: @js($wrap), drag: @js(\Milled\Props::bool($drag)), autoplay: @js(\Milled\Props::bool($autoplay)), interval: {{ (int) $autoplayInterval }}, slideOf: @js(__('milled::milled.carousel.slide_of')) })"
    x-on:mouseenter="hovered = true"
    x-on:mouseleave="hovered = false"
    x-on:focusin="focused = true"
    x-on:focusout="focusOut($event)"
    x-on:milled-carousel-do.window="external($event)"
    x-on:milled-carousel-ping.window="name && $event.detail.name === name && update()"
>
    <div class="milled-carousel__viewport">
        @if ($autoplay)
            {{-- Anhalten/Abspielen (WCAG 2.2.2): erstes Bedienelement, erscheint nur, wenn das Autoplay wirklich läuft --}}
            <button
                type="button"
                class="milled-carousel__toggle"
                aria-label="{{ __('milled::milled.carousel.pause_autoplay') }}"
                title="{{ __('milled::milled.carousel.pause_autoplay') }}"
                x-bind:aria-label="userPaused ? @js(__('milled::milled.carousel.start_autoplay')) : @js(__('milled::milled.carousel.pause_autoplay'))"
                x-bind:title="userPaused ? @js(__('milled::milled.carousel.start_autoplay')) : @js(__('milled::milled.carousel.pause_autoplay'))"
                x-show="autoplayActive"
                x-cloak
                x-on:click="toggleAutoplay()"
            >
                <milled:icon name="pause" class="milled-carousel__toggle-icon" x-show="! userPaused" />
                <milled:icon name="play" class="milled-carousel__toggle-icon" x-show="userPaused" x-cloak />
            </button>
        @endif
        <div
            x-ref="track"
            class="milled-carousel__track {{ $trackClass }}"
            data-snap="{{ $snap }}"
            @if ($drag) data-drag="true" @endif
            tabindex="0"
            x-on:scroll.passive="update()"
            x-on:keydown="onKey($event)"
        >{!! $slides !!}</div>
        {{-- Ansage der Position statt des ganzen Folieninhalts (Befund C5-68); nur nach eigener Bedienung, beim Autoplay stumm --}}
        <p class="milled-sr-only" aria-live="polite" x-text="announcement"></p>

        @if ($arrows)
            <button type="button" class="milled-carousel__arrow milled-carousel__arrow--prev" aria-label="{{ __('milled::milled.carousel.previous') }}" @disabled($disabled) x-bind:disabled="{{ $disabled ? 'true' : '!(canPrev || ' . ($wrap === 'rewind' ? 'true' : 'false') . ')' }}" x-on:click="prev()">
                <milled:icon name="chevron-left" />
            </button>
            <button type="button" class="milled-carousel__arrow milled-carousel__arrow--next" aria-label="{{ __('milled::milled.carousel.next') }}" @disabled($disabled) x-bind:disabled="{{ $disabled ? 'true' : '!(canNext || ' . ($wrap === 'rewind' ? 'true' : 'false') . ')' }}" x-on:click="next()">
                <milled:icon name="chevron-right" />
            </button>
        @endif
    </div>

    @if ($indicators)
        <div class="milled-carousel__dots" role="group" aria-label="{{ __('milled::milled.carousel.choose') }}">
            <template x-for="(_, i) in Array.from({ length: count })" x-bind:key="i">
                <button type="button" class="milled-carousel__dot" @disabled($disabled) x-bind:aria-current="i === current ? 'true' : null" x-bind:aria-label="@js(__('milled::milled.carousel.slide_of')).replace(':current', i + 1).replace(':total', count)" x-bind:data-active="i === current" x-on:click="pauseByUser(); goTo(i)"></button>
            </template>
        </div>
    @endif
</div>