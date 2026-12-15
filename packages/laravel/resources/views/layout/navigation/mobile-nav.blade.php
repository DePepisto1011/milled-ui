{{--
    Milled – Handy-Menü mit Unterebenen (Drill-down)

    Große Tippflächen; Unterebenen (mobile-nav-group) gleiten seitlich herein und haben einen Zurück-Knopf.
    Gedacht für den Slot "mobile" des <milled:site-header>, funktioniert aber auch in einem Drawer.
    Verdeckte Ebenen sind für Tastatur und Screenreader ausgeblendet; beim Öffnen und Zurückgehen wandert der Fokus mit.

    Höhe: fest, weil die Ebenen übereinander liegen. Im Site-Header füllt das Menü den Bildschirm, sonst höchstens 36rem;
    ändern mit style="--milled-mobile-nav-height: 24rem".

    Props:
      label   Zugänglicher Name der Navigation (Standard: Hauptnavigation)
    Slots:
      default  Einträge (mobile-nav-item) und Unterebenen (mobile-nav-group)
      footer   Bereich unten, bleibt auf allen Ebenen sichtbar (z. B. Anmelden, Kontakt)
--}}
@props(['label' => __('milled::milled.common.main_navigation')])

<nav x-data="milledMobileNav" aria-label="{{ $label }}" {{ $attributes->class('milled-mobile-nav') }}>
    <div class="milled-mobile-nav__stage">
        <div class="milled-mobile-nav__level milled-mobile-nav__level--root" x-bind:class="{ 'is-covered': stack.length > 0 }">
            <div class="milled-mobile-nav__list">{{ $slot }}</div>
        </div>
    </div>
    @isset($footer)
        <div class="milled-mobile-nav__footer">{{ $footer }}</div>
    @endisset
</nav>
