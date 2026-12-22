{{--
    Milled - Popover

    Was: Ein Auslöser (Slot "trigger") öffnet ein frei befüllbares Fenster (Standard-Slot).
    Warum: Beim Öffnen springt der Fokus in das Fenster; Esc und Klick daneben schließen es, ebenso wenn der Fokus es per Tab
           verlässt. aria-haspopup, aria-expanded und aria-controls stehen im Server-HTML am ersten Knopf oder Link des Auslösers.

    Props:
      placement  bottom-start | bottom-end | top-start | top-end | right-start (Standard: bottom-start), wie beim Dropdown
      align      start | end: ältere Schreibweise für bottom-start bzw. bottom-end (gilt, wenn placement fehlt)

    Slots:
      trigger  Auslöser, z. B. ein Button
      default  Inhalt des Fensters
--}}
@props(['placement' => null, 'align' => 'start'])

@php
    $placements = ['bottom-start', 'bottom-end', 'top-start', 'top-end', 'right-start'];
    $placement = in_array($placement, $placements, true) ? $placement : ($align === 'end' ? 'bottom-end' : 'bottom-start');
    $panelId = $attributes->get('id') ? $attributes->get('id').'-panel' : \Milled\Milled::id('popover', $attributes);
    $triggerId = $panelId.'-trigger';
    $linked = false;
    // ARIA im Server-HTML (Vertrag 3.3), wie beim Dropdown: erster Knopf oder Link im Auslöser
    $triggerHtml = preg_replace_callback('/<(button|a)(?=[\s>])((?:\s+[^\s=>\/"\']+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]+))?)*)/i', function (array $tag) use (&$triggerId, &$linked, $panelId): string {
        if (preg_match('/\saria-haspopup\s*=/i', $tag[2])) {
            return $tag[0];
        }
        $id = ' id="'.e($triggerId).'"';
        if (preg_match('/\sid\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $tag[2], $existing)) {
            $triggerId = html_entity_decode($existing[1] !== '' ? $existing[1] : ($existing[2] ?? ''));
            $id = '';
        }
        $linked = true;

        return '<'.$tag[1].$id.' aria-haspopup="dialog" aria-expanded="false" x-bind:aria-expanded="open ? \'true\' : \'false\'" aria-controls="'.e($panelId).'"'.$tag[2];
    }, (string) $trigger, 1);
@endphp

<div
    x-data="milledPopover"
    x-milled-dismiss.window="open"
    x-on:milled-dismiss="close($event.detail.returnFocus)"
    x-on:focusout="leave($event)"
    {{ $attributes->class('milled-popover') }}
>
    <div x-ref="trigger" x-on:click="toggle()">{!! $triggerHtml !!}</div>
    <div
        x-ref="panel"
        id="{{ $panelId }}"
        x-show="open"
        x-cloak
        x-transition:enter="milled-float--enter"
        x-transition:enter-start="milled-float--out"
        x-transition:enter-end="milled-float--in"
        x-transition:leave="milled-float--leave"
        x-transition:leave-start="milled-float--in"
        x-transition:leave-end="milled-float--out"
        role="dialog"
        tabindex="-1"
        @if ($linked) aria-labelledby="{{ $triggerId }}" @endif
        @class(['milled-panel', 'milled-popover__panel', 'milled-float', 'milled-float--'.$placement, 'milled-popover__panel--end' => str_ends_with($placement, '-end')])
    >{{ $slot }}</div>
</div>
