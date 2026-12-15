{{--
    Milled – Link in Nav-Menü und Mega-Menü

    Ein Link mit optionalem Icon und einer Zeile Beschreibung darunter.

    Props:
      href         Ziel
      icon         Icon-Name; erscheint in einem kleinen Feld links (optional)
      description  Beschreibung unter dem Titel (optional)
      badge        kleiner Hinweis neben dem Titel, z. B. "Neu" (optional)
      badge-variant  Farbe des Badges: neutral | primary | accent | success | warning | danger (Standard: primary)
      current      true = aktuelle Seite (aria-current)
    Slots:
      default  Titel des Links
--}}
@props(['href', 'icon' => null, 'description' => null, 'badge' => null, 'badgeVariant' => 'primary', 'current' => false])

<a href="{{ $href }}" {{ $attributes->class(['milled-nav-link', 'milled-nav-link--plain' => ! $icon])->merge(['aria-current' => $current ? 'page' : null]) }}>
    @if ($icon)
        <span class="milled-nav-link__icon" aria-hidden="true"><milled:icon :name="$icon" class="size-5" /></span>
    @endif
    <span class="milled-nav-link__text">
        <span class="milled-nav-link__title">{{ $slot }}@if ($badge)<milled:badge :variant="$badgeVariant" size="sm">{{ $badge }}</milled:badge>@endif</span>
        @if ($description)<span class="milled-nav-link__description">{{ $description }}</span>@endif
    </span>
</a>
