{{--
    Milled – Navbar (horizontale Leiste)

    Marke links, Einträge in der Mitte, Aktionen rechts. Die Einträge sind <milled:nav-item>; ein Eintrag ohne href
    wird ein Button und kann ein Dropdown öffnen. Mit collapsible klappt die Navigation auf kleinen Bildschirmen
    hinter einen Menü-Knopf.

    Props:
      label        Zugänglicher Name der Navigation (Standard: Hauptnavigation); wichtig, wenn mehrere Navigationen auf einer Seite stehen
      variant      pill (abgerundete Leiste, Standard) | flat (volle Breite, nur Linie darunter)
      sticky       true = bleibt beim Scrollen oben am Rand haften
      collapsible  true = unterhalb von 48rem (768 px) Breite wird die Navigation per Menü-Knopf ein- und ausgeklappt
      vertical     true = senkrechte Navigation (Marke oben, Einträge untereinander, Aktionen unten), z. B. als Seitenleiste ohne Gruppen
      align        start | center | end: Ausrichtung der Einträge (Standard: start)
      tag          header | div: Element der Leiste (Standard: header). div, wenn die Navbar in einem Seitenabschnitt
                   oder unter einer Topbar steht, damit es nur einen banner-Bereich gibt
    Slots:
      brand    Logo oder Name
      default  Einträge (nav-item)
      actions  Buttons rechts
--}}
@props(['label' => __('milled::milled.common.main_navigation'), 'variant' => 'pill', 'sticky' => false, 'collapsible' => false, 'vertical' => false, 'align' => 'start', 'tag' => 'header'])

@php
    $variant = $variant === 'flat' ? 'flat' : 'pill';
    $align = in_array($align, ['start', 'center', 'end'], true) ? $align : 'start';
    // Senkrecht gibt es nichts einzuklappen
    $collapsible = $collapsible && ! $vertical;
    $navId = $attributes->get('id') ? $attributes->get('id').'-nav' : \Milled\Milled::id('navbar', $attributes);
    $tag = $tag === 'div' ? 'div' : 'header';
@endphp

<{{ $tag }}
    {{ $attributes->class(['milled-navbar', "milled-navbar--{$variant}", "milled-navbar--align-{$align}", 'milled-navbar--sticky' => $sticky, 'milled-navbar--collapsible' => $collapsible, 'milled-navbar--vertical' => $vertical]) }}
    @if ($collapsible) x-data="{ open: false }" x-on:keydown.escape="open = false" @endif
>
    @isset($brand)
        <div class="milled-navbar__brand">{{ $brand }}</div>
    @endisset
    @if ($collapsible)
        <milled:menu-toggle icon="two-lines" size="sm" :controls="$navId" x-model="open" class="milled-navbar__toggle" />
    @endif
    <nav id="{{ $navId }}" class="milled-navbar__nav" aria-label="{{ $label }}" @if ($collapsible) x-bind:data-open="open ? 'true' : 'false'" data-open="false" x-on:click="$event.target.closest('a') && (open = false)" @endif>{{ $slot }}</nav>
    @isset($actions)
        <div class="milled-navbar__actions">{{ $actions }}</div>
    @endisset
</{{ $tag }}>