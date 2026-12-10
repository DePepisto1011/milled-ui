{{--
    Milled – Navigationsgruppe (Eintrag mit Unterpunkten)

    Ein Navigationseintrag, der seine Unterpunkte (<x-milled::nav-item>) auf- und zuklappt. Ist ein Unterpunkt die
    aktuelle Seite, ist die Gruppe beim Laden offen. In einer eingeklappten Sidebar (<x-milled::layout collapsible>)
    erscheinen die Unterpunkte als Liste neben dem Symbol; Esc oder ein Klick daneben schließt sie.

    Props:
      label  Beschriftung
      icon   Icon-Name (optional; in der eingeklappten Sidebar sichtbar)
      open   true = beim Laden aufgeklappt
      badge  kleine Zahl oder Text rechts (optional)
    Slots:
      default  die Unterpunkte (nav-item)
--}}
@props(['label', 'icon' => null, 'open' => false, 'badge' => null])

@php
    $itemsId = 'milled-nav-group-'.substr(md5(uniqid('', true)), 0, 8);
@endphp

<div
    x-data="milledNavGroup({ open: @js((bool) $open) })"
    x-bind:data-open="open ? 'true' : 'false'"
    x-bind:data-flyout="flyout ? 'true' : 'false'"
    data-open="{{ $open ? 'true' : 'false' }}"
    x-on:click.outside="closeFlyout()"
    x-on:keydown.escape="closeFlyout(true)"
    {{ $attributes->class('milled-nav-group') }}
>
    <button
        type="button"
        x-ref="trigger"
        class="milled-nav-item milled-nav-group__trigger"
        aria-controls="{{ $itemsId }}"
        aria-expanded="{{ $open ? 'true' : 'false' }}"
        x-bind:aria-expanded="expanded() ? 'true' : 'false'"
        x-on:click="toggle()"
    >
        @if ($icon)<x-milled::icon :name="$icon" class="milled-nav-item__icon" />@endif
        <span class="milled-nav-item__label">{{ $label }}</span>
        @if ($badge !== null)<span class="milled-nav-item__badge">{{ $badge }}</span>@endif
        <x-milled::icon name="chevron-right" class="milled-nav-group__chevron" />
    </button>
    <div id="{{ $itemsId }}" class="milled-nav-group__items" x-on:click="$event.target.closest('a') && closeFlyout()">
        <span class="milled-nav-group__title" aria-hidden="true">{{ $label }}</span>
        {{ $slot }}
    </div>
</div>