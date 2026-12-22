{{--
    Milled – Nav-Menü (Menüpunkt mit Aufklapp-Panel: Dropdown oder Mega-Menü)

    Für die Navigation einer Website, z. B. im <milled:site-header> oder in der <milled:navbar>.
    Bedienung: Klick oder Enter öffnet, mit der Maus auch Überfahren (mit kurzer Verzögerung); Pfeil nach unten springt
    zum ersten Link, Esc schließt und setzt den Fokus zurück. Es ist immer nur ein Panel offen.

    Props:
      label    Beschriftung des Menüpunkts
      mega     true = Mega-Menü: Panel über die ganze Breite der Kopfzeile, mit Spalten (nav-menu-column)
               und optional einer hervorgehobenen Karte (Slot featured); sonst ein schmales Dropdown
      icon     Icon-Name vor der Beschriftung (optional)
      current  true = der Bereich der aktuellen Seite (hervorgehoben)
      align    start | end (nur Dropdown): an welcher Kante das Panel ausgerichtet wird (Standard: start)
    Slots:
      default   Links (nav-link) oder beim Mega-Menü Spalten (nav-menu-column)
      featured  hervorgehobene Karte rechts im Mega-Menü (z. B. Neuheit, Aktion)
      footer    Leiste unten im Panel (z. B. "Alle Produkte" und Kontakt)
--}}
@props(['label', 'mega' => false, 'icon' => null, 'current' => false, 'align' => 'start'])

@php
    $panelId = $attributes->get('id') ? $attributes->get('id').'-panel' : \Milled\Milled::id('nav-menu', $attributes);
@endphp

<div
    x-data="milledNavMenu"
    x-on:mouseenter="enter()"
    x-on:mouseleave="leave()"
    x-on:focusout="focusOut($event)"
    x-milled-dismiss.stop="open"
    x-on:milled-dismiss="hide($event.detail.returnFocus)"
    {{ $attributes->class(['milled-nav-menu', 'milled-nav-menu--mega' => $mega, 'milled-nav-menu--end' => $align === 'end' && ! $mega]) }}
>
    <button
        type="button"
        x-ref="trigger"
        class="milled-nav-item milled-nav-menu__trigger"
        aria-controls="{{ $panelId }}"
        aria-expanded="false"
        x-bind:aria-expanded="open ? 'true' : 'false'"
        x-on:click="toggle()"
        x-on:keydown.arrow-down.prevent="firstLink()"
        {{-- Bereich der aktuellen Seite: sichtbar (data-current) und für Screenreader (Befund C4-37) --}}
        @if ($current) data-current aria-current="true" @endif
    >
        @if ($icon)<milled:icon :name="$icon" class="milled-nav-item__icon" />@endif
        <span class="milled-nav-item__label">{{ $label }}</span>
        <milled:icon name="chevron-down" class="milled-nav-menu__chevron" />
    </button>

    <div
        id="{{ $panelId }}"
        x-ref="panel"
        x-show="open"
        x-cloak
        x-transition:enter="milled-nav-menu__enter"
        x-transition:enter-start="milled-nav-menu__enter-start"
        x-transition:leave="milled-nav-menu__leave"
        x-transition:leave-end="milled-nav-menu__enter-start"
        class="milled-nav-menu__panel"
    >
        <div class="milled-nav-menu__inner">
            <div class="milled-nav-menu__content">{{ $slot }}</div>
            @isset($featured)
                <div class="milled-nav-menu__featured">{{ $featured }}</div>
            @endisset
        </div>
        @isset($footer)
            <div class="milled-nav-menu__footer">{{ $footer }}</div>
        @endisset
    </div>
</div>
