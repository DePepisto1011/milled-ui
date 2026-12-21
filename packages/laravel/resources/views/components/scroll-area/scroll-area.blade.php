{{--
    Milled – Scroll-Area (scrollender Bereich mit dezenter Leiste, Schatten und Knöpfen)

    Was: Ein Bereich mit fester oder maximaler Höhe (bzw. Breite), dessen Inhalt scrollt. Die Leiste lässt sich dezent zeigen (nur bei Hover und
         beim Scrollen), dauerhaft zeigen oder ausblenden; weiche Schatten an den Rändern und Pfeil-Knöpfe zeigen, dass noch etwas wartet.
    Warum: Das Scrollen bleibt ganz nativ (Mausrad, Touch mit Schwung, Tastatur, Suche im Browser, Sprünge zu Ankern, Screenreader). Die Komponente
           ändert nur das Aussehen und liest mit, wo noch Inhalt wartet. Eine ausgeblendete Leiste (variant="hidden") sieht man mit der Maus nicht
           mehr; darum immer mit Schatten (Standard) oder Knöpfen zusammen verwenden. Der Bereich ist per Tastatur fokussierbar (Pfeiltasten, Bild auf/ab).

    Höhe oder Breite legt der Aufrufer mit einer Klasse fest, z. B. class="max-h-64" (senkrecht) oder class="max-w-md" (waagerecht).

    Props:
      orientation  vertical | horizontal | both: in welche Richtung der Bereich scrollt (Standard: vertical)
      variant      always | hover | hidden: Leiste immer zeigen, nur bei Hover und Scrollen zeigen oder ausblenden (Standard: always)
      size         xs | sm | md | lg: Dicke der Leiste (Standard: md)
      shadow       true = weiche Ränder, wo noch Inhalt wartet (Standard: false; mit buttons immer an, dort liegen die Knöpfe)
      buttons      true = zarte Pfeil-Knöpfe im Schattenbereich am Rand (sie verdecken keinen Inhalt), die eine Seite weiterscrollen (Standard: false)
      stick        true = bleibt unten kleben, wenn Inhalt dazukommt (Chat); löst sich beim Hochscrollen (Standard: false)
      scroll       smooth | instant: Verhalten der Knöpfe und Befehle (Standard: smooth, bei "Bewegung reduzieren" immer sofort)
      name         Name, damit sich der Bereich von außen steuern lässt: $dispatch('milled-scroll-area-do', { name: 'chat', action: 'bottom' }); Aktionen top, bottom, left, right, up, down
      label        Zugänglicher Name des Bereichs (macht ihn zur Region; empfohlen)
    Slots:
      default  Der scrollende Inhalt
--}}
@props(['orientation' => 'vertical', 'variant' => 'always', 'size' => 'md', 'shadow' => false, 'buttons' => false, 'stick' => false, 'scroll' => 'smooth', 'name' => '', 'label' => null])

@php
    $orientation = in_array($orientation, ['vertical', 'horizontal', 'both'], true) ? $orientation : 'vertical';
    $variant = in_array($variant, ['hover', 'always', 'hidden'], true) ? $variant : 'always';
    $size = in_array($size, ['xs', 'sm', 'md', 'lg'], true) ? $size : 'md';
    $scroll = $scroll === 'instant' ? 'instant' : 'smooth';
    $vertical = $orientation !== 'horizontal';
    $horizontal = $orientation !== 'vertical';
@endphp

<div
    {{ $attributes->class(['milled-scroll-area', "milled-scroll-area--{$variant}", "milled-scroll-area--{$size}", "milled-scroll-area--{$orientation}", 'milled-scroll-area--shadow' => $shadow || $buttons, 'milled-scroll-area--buttons' => $buttons]) }}
    x-data="milledScrollArea({ name: @js((string) $name), stick: @js((bool) $stick), scroll: @js($scroll) })"
    x-bind:data-up="up ? '' : null"
    x-bind:data-down="down ? '' : null"
    x-bind:data-left="left ? '' : null"
    x-bind:data-right="right ? '' : null"
    x-bind:data-overflow-x="overflowX ? '' : null"
    x-bind:data-overflow-y="overflowY ? '' : null"
    x-bind:data-scrolling="scrolling ? '' : null"
    x-on:milled-scroll-area-do.window="external($event)"
>
    <div
        x-ref="viewport"
        class="milled-scroll-area__viewport"
        tabindex="0"
        x-bind:tabindex="(overflowX || overflowY) ? 0 : null"
        @if ($label) role="region" aria-label="{{ $label }}" @endif
        x-on:scroll.passive="onScroll()"
    >
        <div x-ref="content" class="milled-scroll-area__content">{{ $slot }}</div>
    </div>

    @if ($buttons)
        @if ($vertical)
            <button type="button" class="milled-scroll-area__button milled-scroll-area__button--up" aria-label="{{ __('milled::milled.scroll_area.up') }}" x-show="up" x-cloak x-on:click="page('y', -1)"><milled:icon name="chevron-up" class="size-4" /></button>
            <button type="button" class="milled-scroll-area__button milled-scroll-area__button--down" aria-label="{{ __('milled::milled.scroll_area.down') }}" x-show="down" x-cloak x-on:click="page('y', 1)"><milled:icon name="chevron-down" class="size-4" /></button>
        @endif
        @if ($horizontal)
            <button type="button" class="milled-scroll-area__button milled-scroll-area__button--left" aria-label="{{ __('milled::milled.scroll_area.left') }}" x-show="left" x-cloak x-on:click="page('x', -1)"><milled:icon name="chevron-left" class="size-4" /></button>
            <button type="button" class="milled-scroll-area__button milled-scroll-area__button--right" aria-label="{{ __('milled::milled.scroll_area.right') }}" x-show="right" x-cloak x-on:click="page('x', 1)"><milled:icon name="chevron-right" class="size-4" /></button>
        @endif
    @endif
</div>
