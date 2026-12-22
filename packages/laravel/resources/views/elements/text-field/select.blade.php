{{--
    Milled – Auswahlliste (natives <select>, daher voll tastatur- und mobiltauglich)

    Die <option>-Elemente (auch in <optgroup>) kommen als Inhalt. Für eine durchsuchbare Liste mit eigenem Aussehen
    gibt es das Select Menu, für freie Eingabe mit Vorschlägen das Autocomplete. Ein Label, Hilfetext und Fehler liefert das Field drumherum.

    Props:
      size         xs | sm | md | lg (Standard: md) – Höhe 24/32/40/48/56 px, gleich wie Buttons derselben Größe
      variant      filled | outline (Standard: filled = getönte Fläche; outline = weiße Fläche mit Rahmen)
      placeholder  Hinweis, solange nichts gewählt ist (erste, nicht wählbare Option; Wert leer)
      invalid      true = roter Rahmen und aria-invalid
    Slots:
      default  die <option>- und <optgroup>-Elemente
--}}
@props(['size' => 'md', 'variant' => 'filled', 'placeholder' => null, 'invalid' => false])

@php
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'md';
    $variant = $variant === 'outline' ? 'outline' : 'filled';
@endphp

{{-- Der Pfeil ist ein eigenes SVG neben dem Feld (nicht als Hintergrundbild), damit er in jedem Browser erscheint; class landet am Rahmen --}}
<span class="{{ \Illuminate\Support\Arr::toCssClasses(['milled-select-wrap', $attributes->get('class')]) }}">
<select {{ $attributes->except('class')->class(['milled-select', "milled-select--{$size}" => $size !== 'md', 'milled-select--outline' => $variant === 'outline'])->merge(['aria-invalid' => $invalid ? 'true' : null]) }}>
    @if ($placeholder !== null)
        <option value="" disabled @selected(! $attributes->has('multiple')) hidden>{{ $placeholder }}</option>
    @endif
    {{ $slot }}
</select>
<svg class="milled-select-wrap__icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 8l5 5 5-5" /></svg>
</span>