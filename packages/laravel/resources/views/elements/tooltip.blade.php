{{--
    Milled – Tooltip

    Was: Kleine Erklärung, die bei Hover und Tastaturfokus erscheint (Anzeige per CSS). Escape blendet sie aus, ohne Zeiger
         oder Fokus zu bewegen (WCAG 1.4.13); beim nächsten Hover oder Fokus erscheint sie wieder. Fehlt in der gewünschten
         Richtung der Platz, klappt die Blase auf die andere Seite, am Fensterrand rückt sie nach innen (milledTooltip).
    Props:
      text       Tooltip-Text
      shortcut   Tastenkürzel neben dem Text, Tasten mit + getrennt, z. B. "mod+S" (mod = Strg bzw. ⌘ je nach System)
      placement  top | bottom (Standard: top); bevorzugte Richtung, ohne Platz wird umgeklappt
      describe   true = der Text beschreibt den Auslöser (aria-describedby, Standard: true). false bei Icon-Knöpfen, deren
                 aria-label schon denselben Text trägt: Die Blase ist dann nur sichtbar (aria-hidden), Screenreader sagen den
                 Text nicht doppelt an (Befund C6-22)
    Der Inhalt (Slot) sollte ein fokussierbares Element sein (Button, Link), damit der Tooltip per Tastatur erscheint.
--}}
@props(['text', 'shortcut' => null, 'placement' => 'top', 'describe' => true])

@php
    // Stabile ID (gleich nach einem Livewire-Update); ein id-Attribut gehört dem Wurzelelement, die Blase hängt -tip an
    $id = $attributes->get('id') ? $attributes->get('id').'-tip' : \Milled\Milled::id('tip', $attributes);
    $placement = $placement === 'bottom' ? 'bottom' : 'top';
    $describe = \Milled\Props::bool($describe);

    // aria-describedby steht im Server-HTML (Vertrag 3.3): am ersten fokussierbaren Element im Slot (Button, Link, Feld oder
    // Element mit tabindex), eine vorhandene Beschreibung bleibt davor stehen; ohne solches Element am Umschlag selbst
    $describedOnSlot = false;
    $slotHtml = preg_replace_callback(
        '/<([a-z][\w:-]*)((?:\s+[^\s=>\/"\']+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]+))?)*)(\s*\/?>)/i',
        function (array $tag) use ($id, $describe, &$describedOnSlot): string {
            $focusable = in_array(strtolower($tag[1]), ['button', 'input', 'select', 'textarea'], true)
                || (strtolower($tag[1]) === 'a' && preg_match('/\shref\s*=/i', $tag[2]))
                || preg_match('/\stabindex\s*=/i', $tag[2]);
            if (! $describe || $describedOnSlot || ! $focusable) {
                return $tag[0];
            }
            $describedOnSlot = true;
            if (preg_match('/\saria-describedby\s*=\s*"([^"]*)"/i', $tag[2])) {
                return '<'.$tag[1].preg_replace('/(\saria-describedby\s*=\s*")([^"]*)"/i', '$1$2 '.e($id).'"', $tag[2], 1).$tag[3];
            }

            return '<'.$tag[1].' aria-describedby="'.e($id).'"'.$tag[2].$tag[3];
        },
        (string) $slot,
    );
@endphp

{{-- Die Richtung steht im Server-HTML; milledTooltip setzt sie nur um, wenn der Platz fehlt (Klasse und --milled-tooltip-shift) --}}
<span
    x-data="milledTooltip(@js($placement))"
    x-bind:data-dismissed="dismissed ? 'true' : null"
    x-bind:class="{ 'milled-tooltip--bottom': placement === 'bottom' }"
    x-bind:style="{ '--milled-tooltip-shift': shift + 'px' }"
    x-on:keydown.escape.window="dismissed = true"
    x-on:mouseenter="show()"
    x-on:focusin="show()"
    @if ($describe && ! $describedOnSlot) aria-describedby="{{ $id }}" @endif
    {{ $attributes->class(['milled-tooltip', 'milled-tooltip--bottom' => $placement === 'bottom']) }}
>
    {!! $slotHtml !!}
    <span id="{{ $id }}" role="tooltip" class="milled-tooltip__bubble" @unless ($describe) aria-hidden="true" @endunless>
        <span>{{ $text }}</span>
        @if ($shortcut)
            <milled:kbd-group :keys="$shortcut" size="xs" />
        @endif
    </span>
</span>
