{{--
    Milled - Dropdown

    Was: Ein Auslöser (Slot "trigger") öffnet ein Menü mit Einträgen (Standard-Slot).
    Warum: Tastaturbedienung (APG Menu Button: Pfeil runter/hoch am Auslöser öffnet und fokussiert den ersten/letzten Eintrag,
           im Menü Pfeile, Home, Ende, Typeahead per Buchstabe, Esc und Tab schließen) und Schließen bei Klick daneben sind eingebaut.
           aria-haspopup, aria-expanded und aria-controls stehen im Server-HTML am ersten Knopf oder Link des Auslösers.

    Props:
      placement  bottom-start | bottom-end | top-start | top-end | right-start (Standard: bottom-start);
                 right-start öffnet rechts neben dem Auslöser (ab 64rem Breite, sonst darunter)

    Slots:
      trigger  Auslöser, z. B. ein Button
      default  Menüeinträge (menu-item, menu-group, menu-label, menu-separator)
--}}
@props(['placement' => 'bottom-start'])

@php
    $placement = in_array($placement, ['bottom-start', 'bottom-end', 'top-start', 'top-end', 'right-start'], true) ? $placement : 'bottom-start';
    // Eigene id am Dropdown gehört dem Wurzelelement; das Menü bekommt eine abgeleitete
    $menuId = $attributes->get('id') ? $attributes->get('id').'-menu' : \Milled\Milled::id('menu', $attributes);
    $triggerId = $menuId.'-trigger';
    $linked = false;
    // ARIA im Server-HTML (Vertrag 3.3): der erste Knopf oder Link im Auslöser bekommt id, aria-haspopup, aria-expanded (per x-bind)
    // und aria-controls. Hat er schon eine id, wird sie übernommen; bringt er schon aria-haspopup mit, bleibt er unverändert.
    $triggerHtml = preg_replace_callback('/<(button|a)(?=[\s>])((?:\s+[^\s=>\/"\']+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]+))?)*)/i', function (array $tag) use (&$triggerId, &$linked, $menuId): string {
        if (preg_match('/\saria-haspopup\s*=/i', $tag[2])) {
            return $tag[0];
        }
        $id = ' id="'.e($triggerId).'"';
        if (preg_match('/\sid\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $tag[2], $existing)) {
            $triggerId = html_entity_decode($existing[1] !== '' ? $existing[1] : ($existing[2] ?? ''));
            $id = '';
        }
        $linked = true;

        return '<'.$tag[1].$id.' aria-haspopup="menu" aria-expanded="false" x-bind:aria-expanded="open ? \'true\' : \'false\'" aria-controls="'.e($menuId).'"'.$tag[2];
    }, (string) $trigger, 1);
@endphp

<div
    x-data="milledDropdown"
    x-milled-dismiss.window="open"
    x-on:milled-dismiss="close($event.detail.returnFocus)"
    {{ $attributes->class('milled-dropdown') }}
>
    <div
        x-ref="trigger"
        x-on:click="toggle()"
        x-on:keydown.arrow-down.prevent="show()"
        x-on:keydown.arrow-up.prevent="show(-1)"
    >{!! $triggerHtml !!}</div>

    <div
        x-ref="menu"
        id="{{ $menuId }}"
        x-show="open"
        x-cloak
        x-transition:enter="milled-float--enter"
        x-transition:enter-start="milled-float--out"
        x-transition:enter-end="milled-float--in"
        x-transition:leave="milled-float--leave"
        x-transition:leave-start="milled-float--in"
        x-transition:leave-end="milled-float--out"
        role="menu"
        @if ($linked) aria-labelledby="{{ $triggerId }}" @endif
        class="milled-panel milled-menu milled-float milled-float--{{ $placement }}"
        x-on:keydown.arrow-down.prevent.stop="moveFocus(1)"
        x-on:keydown.arrow-up.prevent.stop="moveFocus(-1)"
        x-on:keydown.home.prevent="focusItem(0)"
        x-on:keydown.end.prevent="focusItem(-1)"
        x-on:keydown.tab="close(false)"
        x-on:keydown="typeahead($event)"
        x-on:click="$event.target.closest('[role=menuitem]') && close()"
    >{{ $slot }}</div>
</div>
