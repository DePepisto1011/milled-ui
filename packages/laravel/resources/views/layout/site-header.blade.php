{{--
    Milled – Site-Header (Kopfzeile einer Webseite mit Mobil-Menü)

    Auf kleinen Bildschirmen öffnet ein Menü-Knopf die Navigation. Ohne Slot "mobile" klappt dieselbe Navigation
    untereinander auf (Nav-Menüs öffnen sich dort wie ein Akkordeon); mit Slot "mobile" erscheint stattdessen ein eigenes
    Handy-Menü, z. B. <milled:mobile-nav> mit Unterebenen.

    Props:
      sticky    true = bleibt beim Scrollen oben
      floating  true = schwebende, halbtransparente Leiste mit Abstand zum Rand; wird beim Scrollen kompakter
                und bekommt einen Schatten (bleibt immer oben)
      label     Zugänglicher Name der Navigation (Standard: Hauptnavigation); bei mehreren Kopfzeilen auf einer Seite eindeutig wählen
      toggle-variant  Aussehen des Menü-Knopfs auf kleinen Bildschirmen: ghost | primary | accent | secondary | outline (Standard: ghost);
                      primary ist der runde Farbknopf, der beim Öffnen zum Kreuz wird
    Slots:
      brand    Logo oder Name
      default  Navigationseinträge (nav-item, nav-menu)
      actions  Buttons rechts
      mobile   eigenes Handy-Menü (z. B. <milled:mobile-nav>); ohne diesen Slot klappt die normale Navigation auf
--}}
@props(['sticky' => false, 'floating' => false, 'label' => __('milled::milled.common.main_navigation'), 'toggleVariant' => 'ghost'])
@php
    // Eindeutige ID des Mobil-Menüs, damit mehrere Kopfzeilen auf einer Seite sich nicht in die Quere kommen
    $menuId = 'milled-site-menu-'.substr(md5(uniqid('', true)), 0, 8);
    // Mit eigenem Handy-Menü steuert der Knopf dieses, sonst die normale Navigation (keine doppelten Einträge und IDs)
    $hasMobile = isset($mobile);
    $toggleVariant = in_array($toggleVariant, ['ghost', 'primary', 'accent', 'secondary', 'outline'], true) ? $toggleVariant : 'ghost';
@endphp

<header
    x-data="{ open: false, scrolled: false }"
    @if ($floating) x-init="scrolled = window.scrollY > 8" x-on:scroll.window.passive="scrolled = window.scrollY > 8" x-bind:data-scrolled="scrolled ? 'true' : 'false'" @endif
    x-on:keydown.escape.window="open = false"
    x-bind:data-open="open ? 'true' : 'false'"
    {{ $attributes->class(['milled-site-header', 'milled-site-header--sticky' => $sticky || $floating, 'milled-site-header--floating' => $floating, 'milled-site-header--inline-menu' => ! $hasMobile]) }}
>
    <div class="milled-site-header__bar">
        @isset($brand)<div class="milled-site-header__brand">{{ $brand }}</div>@endisset
        <nav @unless ($hasMobile) id="{{ $menuId }}" x-on:click="$event.target.closest('a') && (open = false)" @endunless class="milled-site-header__nav" aria-label="{{ $label }}">{{ $slot }}</nav>
        @isset($actions)<div class="milled-site-header__actions">{{ $actions }}</div>@endisset
        <button type="button" class="milled-btn milled-btn--{{ $toggleVariant }} milled-btn--icon milled-site-header__toggle" aria-label="{{ __('milled::milled.common.menu') }}" aria-controls="{{ $menuId }}" x-bind:aria-expanded="open" x-on:click="open = !open">
            <milled:icon name="bars-3" x-show="!open" />
            <milled:icon name="x-mark" x-show="open" x-cloak />
        </button>
    </div>
    @if ($hasMobile)
        {{-- Eigenes Handy-Menü; ein Tipp auf einen Link schließt es (bei Seiten ohne Neuladen, z. B. wire:navigate) --}}
        <div class="milled-site-header__mobile" id="{{ $menuId }}" x-show="open" x-cloak x-on:click="$event.target.closest('a') && (open = false)">
            {{ $mobile }}
        </div>
    @endif
</header>
