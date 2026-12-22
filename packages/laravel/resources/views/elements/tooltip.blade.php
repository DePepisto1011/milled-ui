{{--
    Milled – Tooltip

    Was: Kleine Erklärung, die bei Hover und Tastaturfokus erscheint (Anzeige per CSS). Escape blendet sie aus, ohne Zeiger
         oder Fokus zu bewegen (WCAG 1.4.13); beim nächsten Hover oder Fokus erscheint sie wieder.
    Props:
      text       Tooltip-Text
      shortcut   Tastenkürzel neben dem Text, Tasten mit + getrennt, z. B. "mod+S" (mod = Strg bzw. ⌘ je nach System)
      placement  top | bottom (Standard: top)
    Der Inhalt (Slot) sollte ein fokussierbares Element sein (Button, Link), damit der Tooltip per Tastatur erscheint.
--}}
@props(['text', 'shortcut' => null, 'placement' => 'top'])

@php
    // Stabile ID (gleich nach einem Livewire-Update); ein id-Attribut gehört dem Wurzelelement, die Blase hängt -tip an
    $id = $attributes->get('id') ? $attributes->get('id').'-tip' : \Milled\Milled::id('tip', $attributes);

    // aria-describedby steht im Server-HTML (Vertrag 3.3): am ersten fokussierbaren Element im Slot (Button, Link, Feld oder
    // Element mit tabindex), eine vorhandene Beschreibung bleibt davor stehen; ohne solches Element am Umschlag selbst
    $describedOnSlot = false;
    $slotHtml = preg_replace_callback(
        '/<([a-z][\w:-]*)((?:\s+[^\s=>\/"\']+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]+))?)*)(\s*\/?>)/i',
        function (array $tag) use ($id, &$describedOnSlot): string {
            $focusable = in_array(strtolower($tag[1]), ['button', 'input', 'select', 'textarea'], true)
                || (strtolower($tag[1]) === 'a' && preg_match('/\shref\s*=/i', $tag[2]))
                || preg_match('/\stabindex\s*=/i', $tag[2]);
            if ($describedOnSlot || ! $focusable) {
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

<span x-data="{ dismissed: false }" x-bind:data-dismissed="dismissed ? 'true' : null" x-on:keydown.escape.window="dismissed = true" x-on:mouseenter="dismissed = false" x-on:focusin="dismissed = false" @unless ($describedOnSlot) aria-describedby="{{ $id }}" @endunless {{ $attributes->class(['milled-tooltip', 'milled-tooltip--bottom' => $placement === 'bottom']) }}>
    {!! $slotHtml !!}
    <span id="{{ $id }}" role="tooltip" class="milled-tooltip__bubble">
        <span>{{ $text }}</span>
        @if ($shortcut)
            <milled:kbd-group :keys="$shortcut" size="xs" />
        @endif
    </span>
</span>
