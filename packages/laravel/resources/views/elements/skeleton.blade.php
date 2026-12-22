{{--
    Milled – Skeleton (Platzhalter beim Laden)

    Props:
      lines   Anzahl Textzeilen; die letzte ist kürzer. 0 = ein einzelner Block
      circle  true = Kreis (z. B. für Avatare)
      width   Breite als CSS-Länge, z. B. "8rem" oder "60%" (bei lines: Breite des ganzen Blocks)
      height  Höhe als CSS-Länge (bei lines: Höhe jeder Zeile)
      label   true oder ein Text: sagt Screenreadern einmal „Wird geladen“ (bzw. den Text) an. Ohne label ist der Platzhalter
              stumm; dann am Container, der lädt, aria-busy="true" setzen.
--}}
@props(['lines' => 0, 'circle' => false, 'width' => null, 'height' => null, 'label' => null])

@php
    // Nur einfache Längen (Zahl mit Einheit oder Prozent) gehen als CSS-Variable ans Element
    $length = fn ($value) => is_string($value) && preg_match('/^\d*\.?\d+(px|rem|em|%|ch|vw|vh|svh|dvh)$/', trim($value)) ? trim($value) : null;
    $vars = collect(['--milled-skeleton-width' => $length($width), '--milled-skeleton-height' => $length($height)])
        ->filter()
        ->map(fn ($value, $name) => "{$name}: {$value}")
        ->implode('; ');
    $lines = max(0, (int) $lines);
    $labelText = $label === null || $label === false || $label === 'false' ? null : (is_string($label) && ! in_array($label, ['', 'true', '1'], true) ? $label : __('milled::milled.common.loading'));
@endphp

@if ($lines > 0)
    <div {{ $attributes->class('milled-skeleton-lines')->merge(['style' => $vars ?: null]) }}>
        @for ($i = 1; $i <= $lines; $i++)
            <span class="milled-skeleton" aria-hidden="true"></span>
        @endfor
        @if ($labelText)<span class="milled-sr-only" role="status">{{ $labelText }}</span>@endif
    </div>
@elseif ($labelText)
    <span {{ $attributes->class(['milled-skeleton', 'milled-skeleton--circle' => \Milled\Props::bool($circle)])->merge(['style' => $vars ?: null]) }}><span class="milled-sr-only" role="status">{{ $labelText }}</span></span>
@else
    <span aria-hidden="true" {{ $attributes->class(['milled-skeleton', 'milled-skeleton--circle' => \Milled\Props::bool($circle)])->merge(['style' => $vars ?: null]) }}></span>
@endif
