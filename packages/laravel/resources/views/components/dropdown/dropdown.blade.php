{{--
    Milled – Dropdown

    Was: Ein Auslöser (Slot "trigger") öffnet ein Menü mit Einträgen (Standard-Slot).
    Warum: Tastaturbedienung (Pfeile, Esc) und Schließen bei Klick daneben sind eingebaut.

    Props:
      placement  bottom-start | bottom-end | top-start | top-end | right-start (Standard: bottom-start);
                 right-start öffnet rechts neben dem Auslöser (ab 64rem Breite, sonst darunter)

    Slots:
      trigger  Auslöser, z. B. ein Button
      default  Menüeinträge (menu-item, menu-label, menu-separator)
--}}
@props(['placement' => 'bottom-start'])

@php
    $placement = in_array($placement, ['bottom-start', 'bottom-end', 'top-start', 'top-end', 'right-start'], true) ? $placement : 'bottom-start';
@endphp

<div
    x-data="milledDropdown"
    x-on:keydown.escape.window="open && close()"
    x-on:click.outside="open && close(false)"
    {{ $attributes->class('milled-dropdown') }}
>
    <div x-ref="trigger" x-on:click="toggle()">{{ $trigger }}</div>

    <div
        x-ref="menu"
        x-show="open"
        x-cloak
        x-transition.opacity.duration.100ms
        role="menu"
        class="milled-panel milled-menu milled-menu--{{ $placement }}"
        x-on:keydown.arrow-down.prevent="moveFocus(1)"
        x-on:keydown.arrow-up.prevent="moveFocus(-1)"
        x-on:keydown.home.prevent="focusItem(0)"
        x-on:keydown.end.prevent="focusItem(-1)"
        x-on:keydown.tab="close(false)"
        x-on:click="$event.target.closest('[role=menuitem]') && close()"
    >{{ $slot }}</div>
</div>
