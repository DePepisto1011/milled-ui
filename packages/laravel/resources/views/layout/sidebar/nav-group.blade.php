{{--
    Milled – Navigationsgruppe (Eintrag mit Unterpunkten)

    Ein Navigationseintrag, der seine Unterpunkte (<milled:nav-item>) auf- und zuklappt. Ist ein Unterpunkt die
    aktuelle Seite, ist die Gruppe beim Laden offen. In einer eingeklappten Sidebar (<milled:layout collapsible>)
    erscheinen die Unterpunkte als Liste neben dem Symbol; Esc oder ein Klick daneben schließt sie.

    Props:
      label       Beschriftung
      icon        Icon-Name (optional; in der eingeklappten Sidebar sichtbar)
      open        true = beim Laden aufgeklappt
      badge       kleine Zahl oder Text rechts (optional)
      badge-tone  primary | accent | neutral | info | success | warning | danger (Standard: primary)
    Slots:
      default  die Unterpunkte (nav-item)
--}}
@props(['label', 'icon' => null, 'open' => false, 'badge' => null, 'badgeTone' => 'primary'])

@php
    // Stabile ID (gleich nach einem Livewire-Update); ein id-Attribut gehört dem Wurzelelement, die Unterpunkte hängen -items an
    $itemsId = $attributes->get('id') ? $attributes->get('id').'-items' : \Milled\Milled::id('nav-group', $attributes);
    // Startzustand schon im Server-HTML: offen, wenn gewünscht oder ein Unterpunkt die aktuelle Seite ist (wie nav-group.js init)
    $badgeTone = \Milled\Props::tone($badgeTone, 'primary');
    $isOpen = \Milled\Props::bool($open) || str_contains((string) $slot, 'aria-current="page"');
@endphp

<div
    x-data="milledNavGroup({ open: @js($isOpen) })"
    x-bind:data-open="open ? 'true' : 'false'"
    x-bind:data-flyout="flyout ? 'true' : 'false'"
    data-open="{{ $isOpen ? 'true' : 'false' }}"
    data-flyout="false"
    x-on:click.outside="closeFlyout()"
    x-on:keydown.escape="closeFlyout(true)"
    {{-- Verlässt der Fokus die schwebende Liste (Tab), schließt sie (Befund C4-29) --}}
    x-on:focusout="if ($event.relatedTarget && ! $el.contains($event.relatedTarget)) closeFlyout()"
    {{ $attributes->class('milled-nav-group') }}
>
    <button
        type="button"
        x-ref="trigger"
        class="milled-nav-item milled-nav-group__trigger"
        aria-controls="{{ $itemsId }}"
        aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
        x-bind:aria-expanded="expanded() ? 'true' : 'false'"
        {{-- Eingeklappt bleibt nur das Symbol: Beschriftung nur für Screenreader (zugänglicher Name), Tooltip für die Maus --}}
        x-bind:title="typeof collapsed !== 'undefined' && collapsed && ! (typeof compact !== 'undefined' && compact) && $el.closest('.milled-shell__sidebar') ? @js($label) : null"
        x-on:click="toggle()"
    >
        @if ($icon)<milled:icon :name="$icon" class="milled-nav-item__icon" />@endif
        <span class="milled-nav-item__label">{{ $label }}</span>
        @if ($badge !== null)<span class="milled-nav-item__badge milled-nav-item__badge--tone-{{ $badgeTone }}">{{ $badge }}</span>@endif
        <milled:icon name="chevron-right" class="milled-nav-group__chevron" />
    </button>
    {{-- Die Unterpunkte heißen wie die Gruppe (der Titel ist nur in der schwebenden Liste sichtbar, Screenreader lesen ihn über aria-labelledby) --}}
    <div id="{{ $itemsId }}" class="milled-nav-group__items" role="group" aria-labelledby="{{ $itemsId }}-title" x-on:click="$event.target.closest('a') && closeFlyout()">
        <span id="{{ $itemsId }}-title" class="milled-nav-group__title" aria-hidden="true">{{ $label }}</span>
        {{ $slot }}
    </div>
</div>