{{--
    Milled – Unterebene im Handy-Menü

    Zeigt einen Eintrag mit Pfeil; ein Tipp schiebt die Unterebene mit Zurück-Knopf herein. Unterebenen lassen sich schachteln.
    Im Akkordeon (<milled:mobile-nav variant="accordion">) klappt die Gruppe mit Plus/Minus untereinander auf; mit href ist der
    Titel zusätzlich ein Link, und nur das Plus/Minus klappt auf.

    Props:
      label        Beschriftung (Eintrag und Überschrift der Unterebene)
      icon         Icon-Name vor der Beschriftung (optional)
      description  kleine Zeile unter der Beschriftung (optional)
      href         nur im Akkordeon: Ziel, wenn der Titel selbst ein Link sein soll (optional)
      open         nur im Akkordeon: true = anfangs aufgeklappt (Standard: false)
    Slots:
      default  Einträge der Unterebene (mobile-nav-item, mobile-nav-group)
--}}
@aware(['variant' => 'drilldown'])
@props(['label', 'icon' => null, 'description' => null, 'href' => null, 'open' => false])

@php
    $name = ($attributes->get('id') ? $attributes->get('id').'-sub' : \Milled\Milled::id('mobile-nav-'.(\Illuminate\Support\Str::slug($label) ?: 'group'), $attributes));
    $accordion = $variant === 'accordion';
@endphp

@if ($accordion)
    <div class="milled-mobile-nav__group milled-mobile-nav__group--accordion" x-data="{ open: @js((bool) $open) }">
        <div class="milled-mobile-nav__split" x-bind:data-open="open ? 'true' : 'false'" data-open="{{ $open ? 'true' : 'false' }}">
            @if ($href)
                <a href="{{ $href }}" class="milled-mobile-nav__row">
                    @if ($icon)<span class="milled-mobile-nav__icon" aria-hidden="true"><milled:icon :name="$icon" class="size-5" /></span>@endif
                    <span class="milled-mobile-nav__text">
                        <span>{{ $label }}</span>
                        @if ($description)<span class="milled-mobile-nav__description">{{ $description }}</span>@endif
                    </span>
                </a>
                <button type="button" class="milled-mobile-nav__toggle" aria-controls="{{ $name }}" x-bind:aria-expanded="open ? 'true' : 'false'" aria-expanded="{{ $open ? 'true' : 'false' }}" x-bind:aria-label="open ? @js(__('milled::milled.common.collapse', ['name' => $label])) : @js(__('milled::milled.common.expand', ['name' => $label]))" aria-label="{{ __('milled::milled.common.expand', ['name' => $label]) }}" x-on:click="open = !open">
                    <milled:icon name="plus" class="size-5" x-show="!open" />
                    <milled:icon name="minus" class="size-5" x-show="open" x-cloak />
                </button>
            @else
                <button type="button" class="milled-mobile-nav__row" aria-controls="{{ $name }}" x-bind:aria-expanded="open ? 'true' : 'false'" aria-expanded="{{ $open ? 'true' : 'false' }}" x-on:click="open = !open">
                    @if ($icon)<span class="milled-mobile-nav__icon" aria-hidden="true"><milled:icon :name="$icon" class="size-5" /></span>@endif
                    <span class="milled-mobile-nav__text">
                        <span>{{ $label }}</span>
                        @if ($description)<span class="milled-mobile-nav__description">{{ $description }}</span>@endif
                    </span>
                    <span class="milled-mobile-nav__toggle" aria-hidden="true">
                        <milled:icon name="plus" class="size-5" x-show="!open" />
                        <milled:icon name="minus" class="size-5" x-show="open" x-cloak />
                    </span>
                </button>
            @endif
        </div>
        <div id="{{ $name }}" class="milled-mobile-nav__sub" x-bind:data-open="open ? 'true' : 'false'" data-open="{{ $open ? 'true' : 'false' }}" x-bind:inert="!open" @unless ($open) inert @endunless role="group" aria-label="{{ $label }}">
            <div class="milled-mobile-nav__sub-inner">{{ $slot }}</div>
        </div>
    </div>
@else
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
            <button type="button" class="milled-mobile-nav__row milled-mobile-nav__back" data-milled-mobile-back aria-label="{{ __('milled::milled.common.back') }}" title="{{ __('milled::milled.common.back') }}" x-on:click="back()">
                <span class="milled-mobile-nav__icon" aria-hidden="true"><milled:icon name="chevron-left" class="size-5" /></span>
            </button>
            <p class="milled-mobile-nav__heading">{{ $label }}</p>
        </div>
        <div class="milled-mobile-nav__list milled-scroll-fade" x-data="milledScrollFade">{{ $slot }}</div>
    </div>
</div>
@endif
