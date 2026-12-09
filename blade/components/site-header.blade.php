{{--
    Milled – Site-Header (Kopfzeile einer Webseite mit Mobil-Menü)

    Auf kleinen Bildschirmen öffnet ein Menü-Knopf die Einträge untereinander.

    Props:
      sticky  true = bleibt beim Scrollen oben
    Slots:
      brand  Logo oder Name
      default  Navigationseinträge (nav-item)
      actions  Buttons rechts
--}}
@props(['sticky' => false])

<header x-data="{ open: false }" x-on:keydown.escape.window="open = false" {{ $attributes->class(['milled-site-header', 'milled-site-header--sticky' => $sticky]) }}>
    <div class="milled-site-header__bar">
        @isset($brand)<div class="milled-site-header__brand">{{ $brand }}</div>@endisset
        <nav class="milled-site-header__nav" aria-label="Hauptnavigation">{{ $slot }}</nav>
        @isset($actions)<div class="milled-site-header__actions">{{ $actions }}</div>@endisset
        <button type="button" class="milled-btn milled-btn--ghost milled-btn--icon milled-site-header__toggle" aria-label="Menü" aria-controls="milled-site-menu" x-bind:aria-expanded="open" x-on:click="open = !open">
            <x-milled::icon name="bars-3" x-show="!open" />
            <x-milled::icon name="x-mark" x-show="open" x-cloak />
        </button>
    </div>
    <div class="milled-site-header__mobile" id="milled-site-menu" x-show="open" x-cloak>
        {{ $slot }}
        @isset($actions)<div class="mt-2 flex gap-2">{{ $actions }}</div>@endisset
    </div>
</header>
