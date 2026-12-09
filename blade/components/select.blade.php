{{--
    Milled – Auswahlliste (natives <select>, daher voll tastatur- und mobiltauglich)

    Die <option>-Elemente (auch in <optgroup>) kommen als Inhalt. Für eine durchsuchbare Liste mit eigenem Aussehen
    gibt es die Combobox. Ein Label, Hilfetext und Fehler liefert das Field drumherum.

    Props:
      size         sm | md | lg (Standard: md)
      variant      filled | outline (Standard: filled = getönte Fläche; outline = weiße Fläche mit Rahmen)
      placeholder  Hinweis, solange nichts gewählt ist (erste, nicht wählbare Option; Wert leer)
      invalid      true = roter Rahmen und aria-invalid
    Slots:
      default  die <option>- und <optgroup>-Elemente
--}}
@props(['size' => 'md', 'variant' => 'filled', 'placeholder' => null, 'invalid' => false])

@php
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $variant = $variant === 'outline' ? 'outline' : 'filled';
@endphp

<select {{ $attributes->class(['milled-select', "milled-select--{$size}" => $size !== 'md', 'milled-select--outline' => $variant === 'outline'])->merge(['aria-invalid' => $invalid ? 'true' : null]) }}>
    @if ($placeholder !== null)
        <option value="" disabled @selected(! $attributes->has('multiple')) hidden>{{ $placeholder }}</option>
    @endif
    {{ $slot }}
</select>