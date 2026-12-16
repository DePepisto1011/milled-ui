{{--
    Milled – Popover

    Was: Ein Auslöser (Slot "trigger") öffnet ein frei befüllbares Fenster (Standard-Slot).
    Props:
      align  start | end (Standard: start) – an welcher Kante das Fenster ausgerichtet wird

    Slots:
      trigger  Auslöser, z. B. ein Button
      default  Inhalt des Fensters
--}}
@props(['align' => 'start'])

<div
    x-data="milledPopover"
    x-on:keydown.escape.window="open && close(true)"
    x-on:click.outside="open && close()"
    {{ $attributes->class('milled-popover') }}
>
    <div x-ref="trigger" x-on:click="toggle()">{{ $trigger }}</div>
    <div x-ref="panel" x-show="open" x-cloak x-transition.opacity.duration.100ms role="dialog" @class(['milled-panel', 'milled-popover__panel', 'milled-popover__panel--end' => $align === 'end'])>{{ $slot }}</div>
</div>
