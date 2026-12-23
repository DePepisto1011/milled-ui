{{--
    Milled - Link in Nav-Menü und Mega-Menü

    Ein Link mit optionalem Icon und einer Zeile Beschreibung darunter.
    Der aktuelle Eintrag wird wie bei <milled:nav-item> automatisch erkannt, wenn href zur aufgerufenen Adresse passt.

    Props:
      href         Ziel
      icon         Icon-Name; erscheint in einem kleinen Feld links (optional)
      description  Beschreibung unter dem Titel (optional)
      badge        kleiner Hinweis neben dem Titel, z. B. "Neu" (optional)
      badge-tone   Farbe des Badges: neutral | primary | accent | info | success | warning | danger (Standard: primary)
      badge-variant  veraltet, alter Name für badge-tone (gilt noch eine Minor-Version, Befund C4-33)
      current      true = aktuelle Seite (aria-current); weglassen = automatisch erkennen
    Slots:
      default  Titel des Links
--}}
@props(['href', 'icon' => null, 'description' => null, 'badge' => null, 'badgeTone' => null, 'badgeVariant' => null, 'current' => null])

@php
    // Aktuell: ausdrücklich gesetzt oder die Adresse entspricht der aufgerufenen Seite (wie nav-item, Befund C4-32)
    $isCurrent = $current;
    if ($isCurrent === null && $href && ! str_starts_with($href, '#') && ! str_starts_with($href, 'javascript:')) {
        $isCurrent = rtrim(request()->url(), '/') === rtrim(url($href), '/');
    }
    $isCurrent = \Milled\Props::bool($isCurrent);
    // badge-tone ist die Farbe; badge-variant hieß hier früher die Farbe und bleibt dafür als Alias (Befund C4-33)
    $badgeTone = \Milled\Props::toneOr($badgeTone, $badgeVariant, 'badge-variant', 'primary');
@endphp

<a href="{{ $href }}" {{ $attributes->class(['milled-nav-link', 'milled-nav-link--plain' => ! $icon])->merge(['aria-current' => $isCurrent ? 'page' : null]) }}>
    @if ($icon)
        <span class="milled-nav-link__icon" aria-hidden="true"><milled:icon :name="$icon" /></span>
    @endif
    <span class="milled-nav-link__text">
        <span class="milled-nav-link__title">{{ $slot }}@if ($badge)<milled:badge :tone="$badgeTone" size="sm">{{ $badge }}</milled:badge>@endif</span>
        @if ($description)<span class="milled-nav-link__description">{{ $description }}</span>@endif
    </span>
</a>
