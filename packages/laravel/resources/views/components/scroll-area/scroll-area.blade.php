{{--
    Milled – Scroll-Area (scrollender Bereich mit dezenter Leiste, Schatten und Knöpfen)

    Was: Ein Bereich mit fester oder maximaler Höhe (bzw. Breite), dessen Inhalt scrollt. Die Leiste lässt sich dauerhaft zeigen, nur bei Hover zeigen
         oder ausblenden; weiche Schatten an den Rändern und Pfeil-Knöpfe zeigen, dass noch etwas wartet.
    Warum: Das Scrollen bleibt ganz nativ (Mausrad, Touch mit Schwung, Tastatur, Suche im Browser, Sprünge zu Ankern, Screenreader). Die Komponente
           ändert nur das Aussehen und liest mit, wo noch Inhalt wartet. Ohne Angaben ist sie schlicht: Leiste sichtbar, kein Schatten, keine Knöpfe.
           Eine ausgeblendete Leiste (variant="hidden") sieht man mit der Maus nicht mehr; darum mit shadow oder buttons zusammen verwenden.
           Sobald der Bereich scrollt, ist er per Tastatur fokussierbar (Pfeiltasten, Bild auf/ab) und heißt dann wie label (ohne label
           "Scrollbereich"). Stehen darin ohnehin fokussierbare Links (z. B. die Navigation der Sidebar), mit :focusable="false" abschalten.

    Knöpfe: Mit buttons erscheint am Rand, wo noch Inhalt wartet, eine Fläche in der Farbe der Umgebung (wird beim Laden aus dem ersten Elternelement mit
            Hintergrund gelesen, oder mit --milled-scroll-bg gesetzt); der Inhalt scrollt darunter weg. Der Pfeil steht mittig und ist fein, ohne eigene Fläche.

    Höhe oder Breite legt der Aufrufer mit einer Klasse fest, z. B. class="max-h-64" (senkrecht) oder class="max-w-md" (waagerecht).

    Props:
      orientation  vertical | horizontal | both: in welche Richtung der Bereich scrollt (Standard: vertical)
      variant      always | hover | hidden: Leiste immer zeigen, nur bei Hover und Scrollen zeigen oder ausblenden (Standard: always)
      size         xs | sm | md | lg: Dicke der Leiste (Standard: md)
      shadow       true = weiche Ränder, wo noch Inhalt wartet (Standard: false)
      buttons      true = Pfeil-Knöpfe auf einer Fläche am Rand in der Farbe der Umgebung; der Inhalt scrollt darunter weg (Standard: false)
      stick        true = bleibt unten kleben, wenn Inhalt dazukommt (Chat); löst sich beim Hochscrollen (Standard: false)
      scroll       smooth | instant: Verhalten der Knöpfe und Befehle (Standard: smooth, bei "Bewegung reduzieren" immer sofort)
      name         Name, damit sich der Bereich von außen steuern lässt: $dispatch('milled-scroll-area-do', { name: 'chat', action: 'bottom' }); Aktionen top, bottom, left, right, up, down
      label        Zugänglicher Name des Bereichs (macht ihn zur Region; empfohlen)
      focusable    false = der Bereich wird nie selbst ein Tab-Stopp (Standard: true, sobald er scrollt)
    Slots:
      default  Der scrollende Inhalt
--}}
@props(['orientation' => 'vertical', 'variant' => 'always', 'size' => 'md', 'shadow' => false, 'buttons' => false, 'stick' => false, 'scroll' => 'smooth', 'name' => '', 'label' => null, 'focusable' => true])

@php
    $orientation = in_array($orientation, ['vertical', 'horizontal', 'both'], true) ? $orientation : 'vertical';
    $variant = in_array($variant, ['hover', 'always', 'hidden'], true) ? $variant : 'always';
    $size = \Milled\Props::size($size, 'md', ['xs', 'sm', 'md', 'lg']);
    $scroll = $scroll === 'instant' ? 'instant' : 'smooth';
    $vertical = $orientation !== 'horizontal';
    $horizontal = $orientation !== 'vertical';
    $focusable = \Milled\Props::bool($focusable);
    $fallbackLabel = __('milled::milled.scroll_area.label');
@endphp

<div
    {{ $attributes->class(['milled-scroll-area', "milled-scroll-area--{$variant}", "milled-scroll-area--{$size}", "milled-scroll-area--{$orientation}", 'milled-scroll-area--shadow' => $shadow, 'milled-scroll-area--buttons' => $buttons]) }}
    x-data="milledScrollArea({ name: @js((string) $name), stick: @js(\Milled\Props::bool($stick)), scroll: @js($scroll) })"
    x-bind:data-up="up ? '' : null"
    x-bind:data-down="down ? '' : null"
    x-bind:data-left="left ? '' : null"
    x-bind:data-right="right ? '' : null"
    x-bind:data-overflow-x="overflowX ? '' : null"
    x-bind:data-overflow-y="overflowY ? '' : null"
    x-bind:data-scrolling="scrolling ? '' : null"
    x-on:milled-scroll-area-do.window="external($event)"
    x-on:milled-appearance.window="applyBackground()"
>
    <div
        x-ref="viewport"
        class="milled-scroll-area__viewport"
        {{-- Kein Tab-Stopp im Server-HTML: erst wenn wirklich etwas scrollt (Befund C4-54); dann mit Namen --}}
        @if ($focusable)
            x-bind:tabindex="(overflowX || overflowY) ? 0 : null"
        @endif
        @if ($label)
            role="region" aria-label="{{ $label }}"
        @elseif ($focusable)
            x-bind:role="(overflowX || overflowY) ? 'group' : null"
            x-bind:aria-label="(overflowX || overflowY) ? @js($fallbackLabel) : null"
        @endif
        x-on:scroll.passive="onScroll()"
    >
        <div x-ref="content" class="milled-scroll-area__content">{{ $slot }}</div>
    </div>

    @if ($buttons)
        @if ($vertical)
            <div class="milled-scroll-area__bar milled-scroll-area__bar--up" x-show="up" x-cloak x-transition.opacity.duration.200ms>
                <button type="button" class="milled-scroll-area__button" aria-label="{{ __('milled::milled.scroll_area.up') }}" x-on:click="page('y', -1)"><milled:icon name="chevron-up" /></button>
            </div>
            <div class="milled-scroll-area__bar milled-scroll-area__bar--down" x-show="down" x-cloak x-transition.opacity.duration.200ms>
                <button type="button" class="milled-scroll-area__button" aria-label="{{ __('milled::milled.scroll_area.down') }}" x-on:click="page('y', 1)"><milled:icon name="chevron-down" /></button>
            </div>
        @endif
        @if ($horizontal)
            <div class="milled-scroll-area__bar milled-scroll-area__bar--left" x-show="left" x-cloak x-transition.opacity.duration.200ms>
                <button type="button" class="milled-scroll-area__button" aria-label="{{ __('milled::milled.scroll_area.left') }}" x-on:click="page('x', -1)"><milled:icon name="chevron-left" /></button>
            </div>
            <div class="milled-scroll-area__bar milled-scroll-area__bar--right" x-show="right" x-cloak x-transition.opacity.duration.200ms>
                <button type="button" class="milled-scroll-area__button" aria-label="{{ __('milled::milled.scroll_area.right') }}" x-on:click="page('x', 1)"><milled:icon name="chevron-right" /></button>
            </div>
        @endif
    @endif
</div>
