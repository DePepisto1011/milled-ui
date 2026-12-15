{{--
    Milled – Eintrag im Handy-Menü

    Großer Link (mindestens 48 px hoch) mit optionalem Icon, Beschreibung und Badge.

    Props:
      href         Ziel
      icon         Icon-Name vor der Beschriftung (optional)
      description  kleine Zeile unter der Beschriftung (optional)
      badge        kleiner Hinweis rechts, z. B. "Neu" oder eine Anzahl (optional)
      badge-variant  Farbe des Badges: neutral | primary | accent | success | warning | danger (Standard: primary)
      current      true = aktuelle Seite (aria-current)
    Slots:
      default  Beschriftung
--}}
@props(['href', 'icon' => null, 'description' => null, 'badge' => null, 'badgeVariant' => 'primary', 'current' => false])

<a href="{{ $href }}" {{ $attributes->class('milled-mobile-nav__row')->merge(['aria-current' => $current ? 'page' : null]) }}>
    @if ($icon)<span class="milled-mobile-nav__icon" aria-hidden="true"><milled:icon :name="$icon" class="size-5" /></span>@endif
    <span class="milled-mobile-nav__text">
        <span>{{ $slot }}</span>
        @if ($description)<span class="milled-mobile-nav__description">{{ $description }}</span>@endif
    </span>
    @if ($badge)<milled:badge :variant="$badgeVariant" size="sm">{{ $badge }}</milled:badge>@endif
</a>
