{{--
    Milled - Context-Menu

    Was: Ein Rechtsklick (oder Umschalt+F10 bzw. die Kontext-Taste) auf den Inhalt öffnet ein Menü an der Mausposition.
    Warum: Das Menü wird mit "fixed" positioniert und bleibt dadurch auch in scrollenden Containern an der richtigen Stelle.
           Im Menü: Pfeile, Home, Ende, Typeahead per Buchstabe; Esc, Tab und ein Klick auf einen Eintrag schließen es, der Fokus
           kehrt dann auf den Bereich zurück.

    Props:
      label  zugänglicher Name des Bereichs und des Menüs (Standard: „Kontextmenü“)

    Slots:
      default  Der Bereich, in dem der Rechtsklick wirkt
      menu  Menüeinträge
--}}
@props(['label' => null])

@php
    $label = filled($label) ? (string) $label : __('milled::milled.common.context_menu');
@endphp

<div
    x-data="milledContextMenu"
    x-on:contextmenu.prevent="show($event)"
    x-on:keydown.shift.f10.prevent="show({ clientX: $el.getBoundingClientRect().left + 16, clientY: $el.getBoundingClientRect().top + 16 })"
    tabindex="0"
    role="group"
    aria-label="{{ $label }}"
    {{-- Ein Bereich mit Namen; aria-haspopup ist an role="group" nicht erlaubt, den Kurzbefehl nennt aria-keyshortcuts (C3-29) --}}
    aria-keyshortcuts="Shift+F10"
    x-milled-dismiss.window="open"
    x-on:milled-dismiss="close($event.detail.returnFocus)"
    x-on:scroll.window.passive="open && close(false)"
    {{ $attributes }}
>
    {{ $slot }}

    <div
        x-ref="menu"
        x-show="open"
        x-cloak
        x-transition:enter="milled-float--enter"
        x-transition:enter-start="milled-float--out"
        x-transition:enter-end="milled-float--in"
        x-transition:leave="milled-float--leave"
        x-transition:leave-start="milled-float--in"
        x-transition:leave-end="milled-float--out"
        role="menu"
        aria-label="{{ $label }}"
        class="milled-panel milled-menu milled-menu--fixed"
        x-bind:style="`left:${x}px;top:${y}px`"
        x-on:keydown.arrow-down.prevent="moveFocus(1)"
        x-on:keydown.arrow-up.prevent="moveFocus(-1)"
        x-on:keydown.home.prevent="focusItem(0)"
        x-on:keydown.end.prevent="focusItem(-1)"
        x-on:keydown.tab="close(false)"
        x-on:keydown="typeahead($event)"
        x-on:click="$event.target.closest('[role=menuitem]') && close()"
    >{{ $menu }}</div>
</div>
