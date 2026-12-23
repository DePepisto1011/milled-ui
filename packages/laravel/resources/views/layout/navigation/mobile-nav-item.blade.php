{{--
    Milled - Eintrag im Handy-Menü

    Großer Link (mindestens 48 px hoch) mit optionalem Icon, Beschreibung und Badge.
    Der aktuelle Eintrag wird wie bei <milled:nav-item> automatisch erkannt, wenn href zur aufgerufenen Adresse passt.

    Props:
      href         Ziel
      icon         Icon-Name vor der Beschriftung (optional)
      description  kleine Zeile unter der Beschriftung (optional)
      badge        kleiner Hinweis rechts, z. B. "Neu" oder eine Anzahl (optional)
      badge-tone   Farbe des Badges: neutral | primary | accent | info | success | warning | danger (Standard: primary)
      badge-variant  veraltet, alter Name für badge-tone (gilt noch eine Minor-Version, Befund C4-33)
      current      true = aktuelle Seite (aria-current); weglassen = automatisch erkennen
    Slots:
      default  Beschriftung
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

<a href="{{ $href }}" {{ $attributes->class('milled-mobile-nav__row')->merge(['aria-current' => $isCurrent ? 'page' : null]) }}>
    @if ($icon)<span class="milled-mobile-nav__icon" aria-hidden="true"><milled:icon :name="$icon" /></span>@endif
    <span class="milled-mobile-nav__text">
        <span>{{ $slot }}</span>
        @if ($description)<span class="milled-mobile-nav__description">{{ $description }}</span>@endif
    </span>
    @if ($badge)<milled:badge :tone="$badgeTone" size="sm">{{ $badge }}</milled:badge>@endif
</a>
