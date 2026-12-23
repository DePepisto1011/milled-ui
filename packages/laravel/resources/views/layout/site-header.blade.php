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
      teleport        body | #id | .klasse | false: wohin das Handy-Menü verschoben wird (Standard: body). Es liegt dann als Overlay unter der Leiste und schiebt die Seite beim Öffnen nicht nach unten; false lässt es in der Kopfzeile (die Seite rutscht dabei nach unten)
      toggle-icon     Symbol des Menü-Knopfs: three-lines | two-lines | dots (Standard: three-lines), siehe <milled:menu-toggle>
    Slots:
      brand    Logo oder Name
      default  Navigationseinträge (nav-item, nav-menu)
      actions  Buttons rechts
      mobile   eigenes Handy-Menü (z. B. <milled:mobile-nav>); ohne diesen Slot klappt die normale Navigation auf
--}}
@props(['sticky' => false, 'floating' => false, 'label' => __('milled::milled.common.main_navigation'), 'toggleVariant' => 'ghost', 'toggleIcon' => 'three-lines', 'teleport' => 'body'])
@php
    // Eindeutige ID des Mobil-Menüs, damit mehrere Kopfzeilen auf einer Seite sich nicht in die Quere kommen
    $menuId = ($attributes->get('id') ? $attributes->get('id').'-menu' : \Milled\Milled::id('site-menu', $attributes));
    // Mit eigenem Handy-Menü steuert der Knopf dieses, sonst die normale Navigation (keine doppelten Einträge und IDs)
    $hasMobile = isset($mobile);
    $toggleVariant = in_array($toggleVariant, ['ghost', 'primary', 'accent', 'secondary', 'outline'], true) ? $toggleVariant : 'ghost';
    // Handy-Menü als Overlay am Ende des body (Alpine x-teleport): schiebt die Seite beim Öffnen nicht nach unten und liegt unter der Leiste;
    // nur body, #id oder .klasse; false = in der Kopfzeile (die Seite rutscht beim Öffnen nach unten)
    $teleportTarget = $hasMobile && ! in_array($teleport, [false, 'false', '0', 0, null, ''], true) ? (preg_match('/^(body|[#.][A-Za-z][\w-]*)$/', (string) $teleport) ? (string) $teleport : 'body') : null;
    $teleportOpen = $teleportTarget ? '<template x-teleport="'.e($teleportTarget).'">' : '';
    $teleportClose = $teleportTarget ? '</template>' : '';
@endphp

{{-- Als Overlay verhält sich das Handy-Menü beim Öffnen wie ein Dialog (milledSiteHeader): Fokus auf den ersten Link, Tab bleibt
     zwischen Menü-Knopf und Menü, die Seite dahinter scrollt nicht, Esc schließt und der Fokus geht zurück auf den Knopf.
     Oberkante des Overlays = Unterkante der Leiste (beim Öffnen, Scrollen und Ändern der Fenstergröße nachgeführt). --}}
<header
    x-data="milledSiteHeader({ floating: @js(\Milled\Props::bool($floating)), overlay: @js((bool) $teleportTarget), menu: @js($menuId) })"
    @if ($floating) x-bind:data-scrolled="scrolled ? 'true' : 'false'" @endif
    @if ($teleportTarget) x-on:resize.window.passive="onResize()" @endif
    @if ($floating || $teleportTarget) x-on:scroll.window.passive="onScroll()" @endif
    {{-- Esc, das schon ein Overlay darüber geschlossen hat (Overlay-Kern), lässt das Menü offen --}}
    x-on:keydown.escape.window="$event.defaultPrevented || (open = false)"
    x-bind:data-open="open ? 'true' : 'false'"
    {{ $attributes->class(['milled-site-header', 'milled-site-header--sticky' => $sticky || $floating, 'milled-site-header--floating' => $floating, 'milled-site-header--inline-menu' => ! $hasMobile]) }}
>
    <div class="milled-site-header__bar">
        @isset($brand)<div class="milled-site-header__brand">{{ $brand }}</div>@endisset
        <nav @unless ($hasMobile) id="{{ $menuId }}" x-on:click="$event.target.closest('a') && (open = false)" @endunless class="milled-site-header__nav" aria-label="{{ $label }}">{{ $slot }}</nav>
        @isset($actions)<div class="milled-site-header__actions">{{ $actions }}</div>@endisset
        <milled:menu-toggle :icon="$toggleIcon" :variant="$toggleVariant" :controls="$menuId" x-model="open" x-on:keydown.tab="trap($event)" class="milled-site-header__toggle" />
    </div>
    @if ($hasMobile)
        {{-- Eigenes Handy-Menü; ein Tipp auf einen Link schließt es (bei Seiten ohne Neuladen, z. B. wire:navigate) --}}
        {!! $teleportOpen !!}
        <div @class(['milled-site-header__mobile', 'milled-site-header__mobile--overlay' => $teleportTarget, 'milled-site-header__mobile--floating' => $floating && $teleportTarget]) id="{{ $menuId }}" @if ($teleportTarget) x-on:keydown.tab="trap($event)" @endif x-show="open" x-cloak x-on:click="$event.target.closest('a') && (open = false)">
            {{ $mobile }}
        </div>
        {!! $teleportClose !!}
    @endif
</header>
