{{--
    Milled – Handy-Menü als Drilldown-Menü oder als Akkordeon-Menü

    Große Tippflächen; Unterebenen (mobile-nav-group) gleiten seitlich herein und haben einen Zurück-Knopf.
    Gedacht für den Slot "mobile" des <milled:site-header>, funktioniert aber auch in einem Drawer.
    Verdeckte Ebenen sind für Tastatur und Screenreader ausgeblendet; beim Öffnen und Zurückgehen wandert der Fokus mit.

    Höhe: fest, weil die Ebenen übereinander liegen. Im Site-Header füllt das Menü den Bildschirm, sonst höchstens 36rem;
    ändern mit style="--milled-mobile-nav-height: 24rem".

    Variante accordion: eine Liste, in der sich Gruppen mit Plus/Minus aufklappen (wie bei vielen Shops): Zeilen mit Titel und
    kleiner Beschreibung, Hover und geöffnete Gruppe in der Primärfarbe, Unterpunkte als helle, eingerückte Zeilen. Die Höhe richtet sich nach dem Inhalt (höchstens
    --milled-mobile-nav-height), darüber scrollt die Liste.

    Props:
      label   Zugänglicher Name der Navigation (Standard: Hauptnavigation)
      back     top | bottom: Leiste mit "Zurück" und dem Namen der Ebene oben (Standard) oder unten (nur Drilldown). Die Leiste ist fest, nur die Liste scrollt.
      title    Oberste Ebene: ohne Angabe steht in der Leiste der Link "Start" mit Haus-Symbol (zur Basis-Adresse); mit title ein einfacher Titel; leer ("") = keine Leiste
      home-href  Ziel des Start-Links (Standard: Basis-Adresse der App)
      variant  drilldown | accordion: Drilldown-Menü (Unterebenen gleiten seitlich herein) oder Akkordeon-Menü (Gruppen klappen untereinander auf), Standard: drilldown
    Slots:
      default  Einträge (mobile-nav-item) und Unterebenen (mobile-nav-group)
      footer   Bereich unten, bleibt auf allen Ebenen sichtbar (z. B. Anmelden, Kontakt)
--}}
@props(['label' => __('milled::milled.common.main_navigation'), 'variant' => 'drilldown', 'back' => 'top', 'title' => null, 'homeHref' => null])

@php
    $variant = $variant === 'accordion' ? 'accordion' : 'drilldown';
    $backBottom = $back === 'bottom';
    // Oberste Ebene: dieselbe Leiste wie "Zurück" auf den Unterebenen, damit alle Ebenen gleich hoch beginnen.
    // Ohne title steht dort der Link "Start" mit Haus-Symbol zur Basis-Adresse; mit title ein einfacher Titel; leer = keine Leiste.
    $rootTitle = $title;
    $homeHref = $homeHref ?? url('/');
@endphp

@if ($variant === 'accordion')
    <nav aria-label="{{ $label }}" {{ $attributes->class(['milled-mobile-nav', 'milled-mobile-nav--accordion']) }}>
        <div class="milled-mobile-nav__list milled-scroll-fade" x-data="milledScrollFade">{{ $slot }}</div>
        @isset($footer)
            <div class="milled-mobile-nav__footer">{{ $footer }}</div>
        @endisset
    </nav>
@else
    <nav x-data="milledMobileNav" aria-label="{{ $label }}" {{ $attributes->class(['milled-mobile-nav', 'milled-mobile-nav--back-bottom' => $backBottom]) }}>
        <div class="milled-mobile-nav__stage">
            <div class="milled-mobile-nav__level milled-mobile-nav__level--root" x-bind:class="{ 'is-covered': stack.length > 0 }">
                @if ($rootTitle !== '')
                    <div class="milled-mobile-nav__head milled-mobile-nav__head--root">
                        @if ($rootTitle === null)
                            <a href="{{ $homeHref }}" class="milled-mobile-nav__row milled-mobile-nav__home">
                                <span class="milled-mobile-nav__icon" aria-hidden="true"><milled:icon name="home" class="size-5" /></span>
                                <span class="milled-mobile-nav__text"><span>{{ __('milled::milled.common.home') }}</span></span>
                            </a>
                        @else
                            <p class="milled-mobile-nav__heading">{{ $rootTitle }}</p>
                        @endif
                    </div>
                @endif
                <div class="milled-mobile-nav__list milled-scroll-fade" x-data="milledScrollFade">{{ $slot }}</div>
            </div>
        </div>
        @isset($footer)
            <div class="milled-mobile-nav__footer">{{ $footer }}</div>
        @endisset
    </nav>
@endif
