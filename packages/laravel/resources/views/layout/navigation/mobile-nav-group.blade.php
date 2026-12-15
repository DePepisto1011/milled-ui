{{--
    Milled – Unterebene im Handy-Menü

    Zeigt einen Eintrag mit Pfeil; ein Tipp schiebt die Unterebene mit Zurück-Knopf herein. Unterebenen lassen sich schachteln.

    Props:
      label        Beschriftung (Eintrag und Überschrift der Unterebene)
      icon         Icon-Name vor der Beschriftung (optional)
      description  kleine Zeile unter der Beschriftung (optional)
    Slots:
      default  Einträge der Unterebene (mobile-nav-item, mobile-nav-group)
--}}
@props(['label', 'icon' => null, 'description' => null])

@php
    $name = \Illuminate\Support\Str::slug($label).'-'.substr(md5(uniqid('', true)), 0, 6);
@endphp

<div class="milled-mobile-nav__group">
    <button type="button" class="milled-mobile-nav__row" data-milled-mobile-open="{{ $name }}" x-on:click="go(@js($name))" x-bind:aria-expanded="isOpen(@js($name)) ? 'true' : 'false'" aria-expanded="false">
        @if ($icon)<span class="milled-mobile-nav__icon" aria-hidden="true"><milled:icon :name="$icon" class="size-5" /></span>@endif
        <span class="milled-mobile-nav__text">
            <span>{{ $label }}</span>
            @if ($description)<span class="milled-mobile-nav__description">{{ $description }}</span>@endif
        </span>
        <milled:icon name="chevron-right" class="milled-mobile-nav__chevron" />
    </button>

    <div
        class="milled-mobile-nav__level"
        data-milled-mobile-level="{{ $name }}"
        role="group"
        aria-label="{{ $label }}"
        x-show="isOpen(@js($name))"
        x-cloak
        x-transition:enter="milled-mobile-nav__slide"
        x-transition:enter-start="milled-mobile-nav__slide-out"
        x-transition:leave="milled-mobile-nav__slide"
        x-transition:leave-end="milled-mobile-nav__slide-out"
        x-bind:class="{ 'is-covered': stack.at(-1) !== @js($name) }"
    >
        <div class="milled-mobile-nav__head">
            <button type="button" class="milled-mobile-nav__back" data-milled-mobile-back x-on:click="back()">
                <milled:icon name="chevron-left" class="size-5" /> {{ __('milled::milled.common.back') }}
            </button>
            <p class="milled-mobile-nav__heading">{{ $label }}</p>
        </div>
        <div class="milled-mobile-nav__list">{{ $slot }}</div>
    </div>
</div>
