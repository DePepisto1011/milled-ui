{{--
    Milled – Context-Menu

    Was: Ein Rechtsklick (oder langes Drücken per Kontext-Taste) auf den Inhalt öffnet ein Menü an der Mausposition.
    Warum: Das Menü wird mit "fixed" positioniert und bleibt dadurch auch in scrollenden Containern an der richtigen Stelle.

    Slots:
      default  Der Bereich, in dem der Rechtsklick wirkt
      menu  Menüeinträge
--}}
<div
    x-data="milledContextMenu"
    x-on:contextmenu.prevent="show($event)"
    x-on:keydown.shift.f10.prevent="show({ clientX: $el.getBoundingClientRect().left + 16, clientY: $el.getBoundingClientRect().top + 16 })"
    tabindex="0"
    aria-haspopup="menu"
    x-on:keydown.escape.window="open && close()"
    x-on:click.outside="open && close()"
    x-on:scroll.window.passive="open && close()"
    {{ $attributes }}
>
    {{ $slot }}

    <div
        x-ref="menu"
        x-show="open"
        x-cloak
        role="menu"
        class="milled-panel milled-menu milled-menu--fixed"
        x-bind:style="`left:${x}px;top:${y}px`"
        x-on:keydown.arrow-down.prevent="moveFocus(1)"
        x-on:keydown.arrow-up.prevent="moveFocus(-1)"
        x-on:keydown.home.prevent="focusItem(0)"
        x-on:keydown.end.prevent="focusItem(-1)"
        x-on:click="$event.target.closest('[role=menuitem]') && close()"
    >{{ $menu }}</div>
</div>
