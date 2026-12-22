{{--
    Milled – Avatar-Gruppe (überlappende Avatare)

    Props:
      extra  Anzahl weiterer, nicht gezeigter Personen (zeigt "+N" am Ende)
      size   xs | sm | md | lg | xl: Größe aller Avatare der Gruppe und des "+N"-Kreises (Standard: jeder Avatar behält seine
             eigene Größe, "+N" ist md)
      label  Zugänglicher Name der Gruppe (aria-label), z. B. "Teilnehmende"
--}}
@props(['extra' => 0, 'size' => null, 'label' => null])

@php
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : null;
    $extra = max(0, (int) $extra);
@endphp

<div role="group" {{ $attributes->class(['milled-avatar-group', "milled-avatar-group--{$size}" => $size !== null])->merge(['aria-label' => $label]) }}>
    {{ $slot }}
    @if ($extra > 0)
        <span class="milled-avatar milled-avatar--{{ $size ?? 'md' }} milled-avatar--more" role="img" aria-label="{{ __('milled::milled.avatar.more', ['count' => $extra]) }}">+{{ $extra }}</span>
    @endif
</div>
