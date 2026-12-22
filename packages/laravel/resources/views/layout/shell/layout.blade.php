{{--
    Milled – Layout (Seitengerüst)

    Das Gerüst einer App: optional eine Sidebar links (ab lg fest, darunter als Drawer), eine Kopfzeile (Header) und der
    Hauptbereich. Beides lässt sich kombinieren: Sidebar-Layout, Header-Layout oder beides (z. B. Sidebar mit zweiter Kopfzeile).

    Sidebar-Layout:  Slot "sidebar" mit <milled:sidebar> (oder nur deren Inhalt). Auf kleinen Bildschirmen erscheint eine
                     schmale Leiste mit Menü-Knopf (und dem Slot "mobile") und die Sidebar als Drawer.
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
      name         Name des Mobil-Menüs (Drawer), Standard: milled-menu; nötig, wenn mehrere Layouts vorkommen
      title        Titel im Kopf des Mobil-Menüs (Standard: Menü)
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
@endphp

<div
    {{ $attributes->class(['milled-shell', 'milled-shell--inset' => $inset, 'milled-shell--has-sidebar' => $hasSidebar]) }}
    x-data="milledShell({ collapsible: @js((bool) $collapsible), name: @js($name) })"
    x-bind:data-collapsed="collapsed ? 'true' : 'false'"
    data-collapsed="false"
    x-on:milled-sidebar-collapse.window="toggle()"
>
    @if ($hasSidebar)
        <div class="milled-shell__sidebar">{{ $sidebar }}</div>

        <milled:drawer :name="$name" side="left" :title="$title" :hide-title="true" width="18rem" class="milled-shell__drawer">
            {{ $sidebar }}
        </milled:drawer>
    @endif

    <div class="milled-shell__body">
        @if ($hasTopbar)
            {{ $topbar }}
        @elseif ($hasSidebar)
            <div class="milled-shell__mobilebar">
                <milled:button :icon="true" variant="ghost" :label="__('milled::milled.common.open_menu')" x-data x-on:click="$dispatch('milled-modal-open', '{{ $name }}')">
                    <milled:icon name="bars-3" class="size-5" />
                </milled:button>
                @isset($mobile){{ $mobile }}@endisset
            </div>
        @endif

        @isset($header){{ $header }}@endisset

        <milled:main :inset="$inset" :container="$container">{{ $slot }}</milled:main>
    </div>
</div>