{{--
    Milled – Layout (Seitengerüst)

    Das Gerüst einer App: optional eine Sidebar links (ab lg fest, darunter als Off-Canvas), eine Kopfzeile (Header) und der
    Hauptbereich. Beides lässt sich kombinieren: Sidebar-Layout, Header-Layout oder beides (z. B. Sidebar mit zweiter Kopfzeile).

    Sidebar-Layout:  Slot "sidebar" mit <milled:sidebar> (oder nur deren Inhalt). Auf kleinen Bildschirmen erscheint eine
                     schmale Leiste mit Menü-Knopf (und dem Slot "mobile"); dieselbe Sidebar fährt dann als Off-Canvas-Dialog
                     von links herein (sie wird nur einmal gerendert, IDs und Livewire-Kinder stehen nicht doppelt im DOM).
                     Öffnen auch per Ereignis milled-open mit dem Namen (name), Schließen mit milled-close.
    Header-Layout:   Slot "header" mit <milled:navbar variant="flat" :sticky="true" :collapsible="true">.
    Einklappen:      Mit collapsible lässt sich die Sidebar am Desktop zu einer schmalen Leiste einklappen
                     (<milled:sidebar-toggle> im Kopf der Sidebar). Elemente mit der Klasse milled-collapse-hide
                     werden dabei nur visuell versteckt (z. B. Namen und Beschriftungen); Screenreader lesen sie weiter.
    Fläche:          inset zeigt den Hauptbereich als abgesetzte Fläche; container begrenzt die Breite.
    Höhe:            Standard ist die volle Fensterhöhe; in Vorschauen lässt sie sich mit der Variable --milled-shell-height setzen.

    Props:
      inset        true = Hauptbereich als Fläche mit Rand und runden Ecken (ab lg)
      container    true = Inhalt auf Containerbreite begrenzt und zentriert
      collapsible  true = Sidebar am Desktop einklappbar (Zustand wird im Browser gemerkt)
      name         Name des Mobil-Menüs (Off-Canvas, Art drawer), Standard: milled-menu; nötig, wenn mehrere Layouts vorkommen
      title        Zugänglicher Name des Mobil-Menüs (Standard: Menü)
    Slots:
      sidebar  Sidebar (Desktop) und Inhalt des Mobil-Menüs
      topbar   Leiste über dem Hauptbereich (<milled:topbar>: Sidebar-Knopf, Brotkrumen, Status); ersetzt die Leiste
               für Mobilgeräte, ihr Knopf öffnet dort das Mobil-Menü
      header   Kopfzeile über dem Hauptbereich
      mobile   Rechts in der schmalen Leiste auf kleinen Bildschirmen (z. B. Benutzermenü)
      default  Inhalt des Hauptbereichs
--}}
@props(['inset' => false, 'container' => false, 'collapsible' => false, 'name' => 'milled-menu', 'title' => __('milled::milled.common.menu')])

@php
    $hasSidebar = isset($sidebar) && trim((string) $sidebar) !== '';
    $hasTopbar = isset($topbar) && trim((string) $topbar) !== '';
    // Stabile ID der Sidebar (aria-controls der Menü-Knöpfe); ein id-Attribut gehört dem Wurzelelement
    $sidebarId = $attributes->get('id') ? $attributes->get('id').'-sidebar' : \Milled\Milled::id('shell-sidebar', $attributes);
    // Sprungziel des Links "Zum Inhalt springen" (Befund C4-19)
    $mainId = $attributes->get('id') ? $attributes->get('id').'-main' : \Milled\Milled::id('main', $attributes);
@endphp

<div
    {{ $attributes->class(['milled-shell', 'milled-shell--inset' => $inset, 'milled-shell--has-sidebar' => $hasSidebar]) }}
    x-data="milledShell({ collapsible: @js(\Milled\Props::bool($collapsible)), name: @js($name), sidebar: @js($hasSidebar ? $sidebarId : null) })"
    x-bind:data-collapsed="collapsed ? 'true' : 'false'"
    data-collapsed="false"
    x-on:milled-sidebar-collapse.window="toggle()"
    @if ($hasSidebar)
        x-on:milled-open.window="onOpen($event)"
        x-on:milled-modal-open.window="onOpen($event)"
        x-on:milled-close.window="onClose($event)"
        x-on:milled-modal-close.window="onClose($event)"
    @endif
>
    {{-- Erstes Element: Tastatur springt an Sidebar und Kopfzeile vorbei zum Inhalt (nur bei Fokus sichtbar) --}}
    <a href="#{{ $mainId }}" class="milled-skip-link">{{ __('milled::milled.common.skip_to_content') }}</a>

    @if ($hasSidebar)
        {{-- Die Sidebar steht nur einmal im Dokument (C4-04): ab 64rem fest neben dem Inhalt, darunter wird sie selbst zum
             Off-Canvas-Dialog mit Hintergrund und Schließen-Knopf (Overlay-Kern: Fokusfalle, Esc, Scroll-Sperre, inert) --}}
        <div
            id="{{ $sidebarId }}"
            x-ref="sidebar"
            class="milled-shell__sidebar"
            data-open="false"
            x-bind:data-open="menuOpen ? 'true' : 'false'"
            x-bind:role="compact ? 'dialog' : null"
            x-bind:aria-modal="compact ? 'true' : null"
            x-bind:aria-label="compact ? @js($title) : null"
            x-bind:tabindex="compact ? '-1' : null"
            x-on:keydown="trap($event)"
        >
            <div class="milled-shell__scrim" aria-hidden="true" x-on:click="outside($event)"></div>
            <div class="milled-shell__close">
                <milled:close-button label="{{ __('milled::milled.common.close') }}" x-on:click="closeMenu()" />
            </div>
            {{ $sidebar }}
        </div>
    @endif

    <div class="milled-shell__body">
        @if ($hasTopbar)
            {{ $topbar }}
        @elseif ($hasSidebar)
            <div class="milled-shell__mobilebar">
                <milled:button :icon="true" variant="ghost" :label="__('milled::milled.common.open_menu')" aria-haspopup="dialog" aria-controls="{{ $sidebarId }}" aria-expanded="false" x-bind:aria-expanded="menuOpen ? 'true' : 'false'" x-on:click="openMenu()">
                    <milled:icon name="bars-3" />
                </milled:button>
                @isset($mobile){{ $mobile }}@endisset
            </div>
        @endif

        @isset($header){{ $header }}@endisset

        <milled:main :inset="$inset" :container="$container" id="{{ $mainId }}" tabindex="-1">{{ $slot }}</milled:main>
    </div>
</div>