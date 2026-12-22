{{--
    Milled – Marquee (endlos laufende Leiste)

    Was: Beliebiger Inhalt (Karten, Bilder, Icons, Logos, Text, Badges …) läuft endlos in einer Schleife, ohne Sprung am Ende.
    Warum: Die Bewegung ist reines CSS. Für die nahtlose Schleife legt der Browser eine Kopie des Inhalts daneben (für Screenreader und
           Tastatur unsichtbar, ohne IDs, Feldnamen und wire:-/Alpine-Attribute, mit wire:ignore). Der Inhalt steht also nur einmal im
           Server-HTML: Livewire-Kinder und Felder mit wire:model entstehen nicht doppelt. Ändert Livewire den Inhalt, wird die Kopie neu
           gezogen. Ohne JavaScript steht die Leiste still.
           Sie pausiert bei Hover und Tastaturfokus und steht still, wenn das System „Bewegung reduzieren“ meldet (dann lässt sich die
           Leiste normal wischen). Der Pause-Knopf unter der Leiste ist Standard: bewegte Inhalte müssen sich anhalten lassen (WCAG 2.2.2).

    Props:
      direction      left | right | up | down: Laufrichtung (Standard: left); up und down brauchen eine Höhe (Klasse am Marquee, z. B. h-64)
      duration       Sekunden für einen Durchlauf, größer = langsamer (Standard: 30)
      offset         0–1: Startpunkt in der Schleife als Anteil eines Durchlaufs, damit Reihen nicht im Gleichschritt laufen (Standard: 0)
      gap            Abstand zwischen den Einträgen als CSS-Länge (Standard: 1.5rem)
      pause-on-hover  true = bei Hover und Fokus anhalten (Standard: true)
      fade           true = Ränder blenden weich aus (Standard: true); der Pause-Knopf liegt außerhalb des Verlaufs
      control        true = Pause-Knopf unter der Leiste, rechtsbündig (Standard: true). Nur abschalten, wenn die Seite selbst
                     einen Pause-Knopf für die Bewegung anbietet.
      label          Zugänglicher Name der Leiste (optional, z. B. "Unsere Kunden")
    Slots:
      default  Die Einträge, nebeneinander (oder untereinander bei up/down); jedes direkte Kind ist ein Eintrag
--}}
@props(['direction' => 'left', 'duration' => 30, 'gap' => '1.5rem', 'offset' => null, 'pauseOnHover' => true, 'fade' => true, 'control' => true, 'label' => null])

@php
    $direction = in_array($direction, ['left', 'right', 'up', 'down'], true) ? $direction : 'left';
    $vertical = in_array($direction, ['up', 'down'], true);
    $reverse = in_array($direction, ['right', 'down'], true);
    $duration = max(1, (float) $duration);
    $offset = $offset !== null ? max(0, min(1, (float) $offset)) : null;
    $gap = is_string($gap) && preg_match('/^\d*\.?\d+(px|rem|em)$/', trim($gap)) ? trim($gap) : '1.5rem';
    $fade = \Milled\Props::bool($fade);
    $pauseOnHover = \Milled\Props::bool($pauseOnHover);
    $control = \Milled\Props::bool($control);
@endphp

<div
    {{ $attributes->class(['milled-marquee', 'milled-marquee--vertical' => $vertical, 'milled-marquee--reverse' => $reverse, 'milled-marquee--fade' => $fade, 'milled-marquee--pause-on-hover' => $pauseOnHover]) }}
    style="--milled-marquee-duration: {{ $duration }}s; --milled-marquee-gap: {{ $gap }}@if ($offset !== null); --milled-marquee-offset: {{ $offset }}@endif"
    @if ($label) role="group" aria-label="{{ $label }}" @endif
    x-data="{
        paused: false,
        observer: null,
        init() {
            this.fill();
            this.observer = new MutationObserver(() => this.fill());
            this.observer.observe(this.$refs.source, { childList: true, subtree: true, characterData: true });
        },
        destroy() {
            this.observer?.disconnect();
        },
        fill() {
            const copy = this.$refs.source.cloneNode(true);
            for (const element of [copy, ...copy.querySelectorAll('*')]) {
                for (const { name } of [...element.attributes]) {
                    if (['id', 'name', 'for', 'form'].includes(name) || /^(wire:|x-|x:|:)/.test(name) || name.startsWith('@')) {
                        element.removeAttribute(name);
                    }
                }
            }
            this.$refs.copy.replaceChildren(...copy.childNodes);
        },
    }"
    x-bind:data-paused="paused ? 'true' : null"
>
    <div class="milled-marquee__track">
        <div class="milled-marquee__group" x-ref="source">{{ $slot }}</div>
        <div class="milled-marquee__group milled-marquee__copy" aria-hidden="true" inert wire:ignore x-ref="copy"></div>
    </div>

    @if ($control)
        <button type="button" class="milled-btn milled-btn--secondary milled-btn--sm milled-btn--icon milled-marquee__control" x-on:click="paused = ! paused" aria-pressed="false" aria-label="{{ __('milled::milled.marquee.pause') }}" x-bind:aria-pressed="paused ? 'true' : 'false'" x-bind:aria-label="paused ? @js(__('milled::milled.marquee.play')) : @js(__('milled::milled.marquee.pause'))">
            <span class="milled-marquee__control-icon" x-show="! paused"><milled:icon name="pause" /></span>
            <span class="milled-marquee__control-icon" x-show="paused" x-cloak><milled:icon name="play" /></span>
        </button>
    @endif
</div>
