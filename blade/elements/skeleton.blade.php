{{--
    Milled – Skeleton (Platzhalter beim Laden)

    Props:
      lines  Anzahl Textzeilen; die letzte ist kürzer. 0 = ein einzelner Block
      circle  true = Kreis (z. B. für Avatare)
      width  Breite als CSS-Wert, z. B. "8rem"
      height  Höhe als CSS-Wert
--}}
@props(['lines' => 0, 'circle' => false, 'width' => null, 'height' => null])

@php
    $style = trim(($width ? "width:{$width};" : '').($height ? "height:{$height};" : ''));
@endphp

@if ((int) $lines > 0)
    <div class="grid gap-2" aria-hidden="true" {{ $attributes }}>
        @for ($i = 1; $i <= (int) $lines; $i++)
            <span class="milled-skeleton" style="{{ $i === (int) $lines && $lines > 1 ? 'width:60%' : '' }}"></span>
        @endfor
    </div>
@else
    <span aria-hidden="true" {{ $attributes->class(['milled-skeleton', 'milled-skeleton--circle' => $circle])->merge(['style' => $style ?: null]) }}></span>
@endif
