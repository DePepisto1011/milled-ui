{{--
    Milled – Marquee (endlos laufende Leiste)

    Was: Beliebiger Inhalt (Karten, Bilder, Icons, Logos, Text, Badges …) läuft endlos in einer Schleife, ohne Sprung am Ende.
    Warum: Der Inhalt steht zweimal in der Leiste (die Kopie ist für Screenreader und Tastatur unsichtbar), die Bewegung ist reines CSS.
           Sie pausiert bei Hover und Tastaturfokus und steht still, wenn das System „Bewegung reduzieren“ meldet (dann lässt sich die
           Leiste normal wischen). Wer will, blendet mit control einen Pause-Knopf ein; bewegte Inhalte sollten sich anhalten lassen (WCAG 2.2.2).

    Props:
      direction      left | right | up | down: Laufrichtung (Standard: left); up und down brauchen eine Höhe (Klasse am Marquee, z. B. h-64)
      duration       Sekunden für einen Durchlauf, größer = langsamer (Standard: 30)
      offset         0–1: Startpunkt in der Schleife als Anteil eines Durchlaufs, damit Reihen nicht im Gleichschritt laufen (Standard: 0)
      gap            Abstand zwischen den Einträgen als CSS-Länge (Standard: 1.5rem)
      pause-on-hover  true = bei Hover und Fokus anhalten (Standard: true)
      fade           true = Ränder blenden weich aus (Standard: true)
      control        true = Pause-Knopf unter der Leiste (Standard: false)
      label          Zugänglicher Name der Leiste (optional, z. B. "Unsere Kunden")
    Slots:
      default  Die Einträge, nebeneinander (oder untereinander bei up/down); jedes direkte Kind ist ein Eintrag
--}}
@props(['direction' => 'left', 'duration' => 30, 'gap' => '1.5rem', 'offset' => null, 'pauseOnHover' => true, 'fade' => true, 'control' => false, 'label' => null])

@php
    $direction = in_array($direction, ['left', 'right', 'up', 'down'], true) ? $direction : 'left';
    $vertical = in_array($direction, ['up', 'down'], true);
    $reverse = in_array($direction, ['right', 'down'], true);
    $duration = max(1, (float) $duration);
    $offset = $offset !== null ? max(0, min(1, (float) $offset)) : null;
@endphp

<div
    {{ $attributes->class(['milled-marquee', 'milled-marquee--vertical' => $vertical, 'milled-marquee--reverse' => $reverse, 'milled-marquee--fade' => $fade, 'milled-marquee--pause-on-hover' => $pauseOnHover]) }}
    style="--milled-marquee-duration: {{ $duration }}s; --milled-marquee-gap: {{ $gap }}@if ($offset !== null); --milled-marquee-offset: {{ $offset }}@endif"
    @if ($label) role="group" aria-label="{{ $label }}" @endif
    x-data="{ paused: false }"
    x-bind:data-paused="paused ? 'true' : null"
>
    <div class="milled-marquee__group">{{ $slot }}</div>
    <div class="milled-marquee__group" aria-hidden="true" inert>{{ $slot }}</div>

    @if ($control)
        <button type="button" class="milled-marquee__control" x-on:click="paused = ! paused" x-bind:aria-pressed="paused ? 'true' : 'false'" x-bind:aria-label="paused ? @js(__('milled::milled.marquee.play')) : @js(__('milled::milled.marquee.pause'))">
            <span x-show="! paused"><milled:icon name="pause" class="size-4" /></span>
            <span x-show="paused" x-cloak><milled:icon name="play" class="size-4" /></span>
        </button>
    @endif
</div>
