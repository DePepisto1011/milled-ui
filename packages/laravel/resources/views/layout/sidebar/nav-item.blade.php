{{--
    Milled – Navigationseintrag (für Sidebar und Navbar)

    Ohne href wird der Eintrag ein Button, z. B. als Auslöser eines Dropdowns in der Navbar.
    Der aktuelle Eintrag wird automatisch erkannt, wenn href zur aufgerufenen Adresse passt; mit current lässt sich das
    festlegen (true/false) oder aus eigener Logik steuern, z. B. :current="request()->is('konto*')".

    Props:
      href           Ziel (ohne href: Button)
      icon           Icon-Name am Anfang (optional)
      icon-trailing  Icon-Name am Ende (optional), z. B. chevron-down bei Dropdown-Auslösern
      current        true = aktuelle Seite (weiße Pille, aria-current); weglassen = automatisch erkennen
      active         Alte Schreibweise von current (gleiche Wirkung)
      badge          kleine Zahl oder Text rechts (optional)
      badge-tone     primary | accent | neutral | info | success | warning | danger (Standard: primary)
      badge-color    veraltet, alter Name für badge-tone (gilt noch eine Minor-Version)
      badge-variant  solid (getönte Fläche) | outline (nur Rahmen) (Standard: solid)
      badge-label    Text für Screenreader, wenn badge=true nur einen Punkt zeigt (Standard: Neu)
      disabled       true = nicht bedienbar
    Slots:
      default  Beschriftung
--}}
@props(['href' => null, 'icon' => null, 'iconTrailing' => null, 'current' => null, 'active' => null, 'badge' => null, 'badgeTone' => null, 'badgeColor' => null, 'badgeVariant' => 'solid', 'badgeLabel' => null, 'disabled' => false])

@php
    // badge-tone ist die Farbe, badge-variant die Form (solid, outline); badge-color ist der alte Name für badge-tone (Befund C4-33)
    $badgeTone = \Milled\Props::toneOr($badgeTone, $badgeColor, 'badge-color', 'primary');
    $badgeVariant = $badgeVariant === 'outline' ? 'outline' : 'solid';

    // Aktuell: ausdrücklich gesetzt (current/active) oder die Adresse des Eintrags entspricht der aufgerufenen Seite
    $isCurrent = $current ?? $active;
    if ($isCurrent === null && $href && ! str_starts_with($href, '#') && ! str_starts_with($href, 'javascript:')) {
        $isCurrent = rtrim(request()->url(), '/') === rtrim(url($href), '/');
    }
    $isCurrent = \Milled\Props::bool($isCurrent);
    $disabled = \Milled\Props::bool($disabled);

    $classes = \Illuminate\Support\Arr::toCssClasses(['milled-nav-item', 'milled-nav-item--disabled' => $disabled]);

    // In der eingeklappten Sidebar bleibt nur das Symbol: die Beschriftung ist dann nur noch für Screenreader da
    // (zugänglicher Name), der Tooltip (title) zeigt sie beim Zeigen mit der Maus (nicht in der Liste einer Nav-Group, dort steht sie sichtbar)
    $labelText = $icon ? trim(preg_replace('/\s+/', ' ', strip_tags((string) $slot))) : '';
    $collapsedTitle = $labelText !== ''
        ? "typeof collapsed !== 'undefined' && collapsed && ! (typeof compact !== 'undefined' && compact) && \$el.closest('.milled-shell__sidebar') && ! \$el.closest('.milled-nav-group__items') ? ".\Illuminate\Support\Js::from($labelText).' : null'
        : null;
@endphp

@if ($href)
    <a href="{{ $disabled ? '#' : $href }}" @if ($collapsedTitle) x-bind:title="{{ $collapsedTitle }}" @endif {{ $attributes->class($classes)->merge(['aria-current' => $isCurrent ? 'page' : null, 'aria-disabled' => $disabled ? 'true' : null, 'tabindex' => $disabled ? '-1' : null]) }}>
@else
    <button type="button" @disabled($disabled) @if ($collapsedTitle) x-bind:title="{{ $collapsedTitle }}" @endif {{ $attributes->class($classes)->merge(['aria-current' => $isCurrent ? 'page' : null]) }}>
@endif
    @if ($icon)<milled:icon :name="$icon" class="milled-nav-item__icon" />@endif
    <span class="milled-nav-item__label">{{ $slot }}</span>
    @if ($badge !== null && $badge !== false)
        @if ($badge === true)
            {{-- Punkt ohne Text: die Bedeutung steht für Screenreader in badge-label (Befund C4-31) --}}
            <span class="milled-nav-item__badge milled-nav-item__badge--dot milled-nav-item__badge--tone-{{ $badgeTone }} milled-nav-item__badge--{{ $badgeVariant }}"><span class="milled-sr-only">{{ $badgeLabel ?? __('milled::milled.common.new') }}</span></span>
        @else
            <span class="milled-nav-item__badge milled-nav-item__badge--tone-{{ $badgeTone }} milled-nav-item__badge--{{ $badgeVariant }}">{{ $badge }}</span>
        @endif
    @endif
    @if ($iconTrailing)<milled:icon :name="$iconTrailing" class="milled-nav-item__icon milled-nav-item__icon--trailing" />@endif
@if ($href)
    </a>
@else
    </button>
@endif