{{--
    Milled – Avatar-Gruppe (überlappende Avatare)

    Props:
      extra  Anzahl weiterer, nicht gezeigter Personen (zeigt "+N" am Ende)
      size   Größe des "+N"-Kreises, passend zu den Avataren (Standard: md)
--}}
@props(['extra' => 0, 'size' => 'md'])

<div role="group" {{ $attributes->class('milled-avatar-group') }}>
    {{ $slot }}
    @if ((int) $extra > 0)
        <span class="milled-avatar milled-avatar--{{ in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'md' }}" style="color: var(--color-milled-muted)" role="img" aria-label="{{ (int) $extra }} weitere">+{{ (int) $extra }}</span>
    @endif
</div>
