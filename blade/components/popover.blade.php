{{--
    Milled – Popover

    Was: Ein Auslöser (Slot "trigger") öffnet ein frei befüllbares Fenster (Standard-Slot).
    Props:
      align  start | end (Standard: start) – an welcher Kante das Fenster ausgerichtet wird
--}}
@props(['align' => 'start'])

<div
    x-data="milledPopover"
    x-on:keydown.escape.window="open && close(true)"
    x-on:click.outside="open && close()"
    {{ $attributes->class('milled-popover') }}
>
    <div x-ref="trigger" x-on:click="toggle()" aria-haspopup="dialog" x-bind:aria-expanded="open">{{ $trigger }}</div>
    <div x-show="open" x-cloak x-transition.opacity.duration.100ms role="dialog" @class(['milled-popover__panel', 'milled-popover__panel--end' => $align === 'end'])>{{ $slot }}</div>
</div>
