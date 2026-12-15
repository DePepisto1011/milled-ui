{{--
    Milled – Fortschritts-Karte

    Props:
      title  Titel
      value  Aktueller Wert
      max  Höchstwert (Standard: 100)
      hint  Hinweistext darunter
      variant  primary | accent | success | warning | danger
--}}
@props(['title', 'value' => 0, 'max' => 100, 'hint' => null, 'variant' => 'primary'])

<div {{ $attributes->class('milled-stat-card') }}>
    <div class="flex items-center justify-between gap-3">
        <span class="milled-stat-card__label">{{ $title }}</span>
        <span class="font-milled-mono text-xs text-milled-muted">{{ (int) round(min(100, max(0, ((float) $value / max(1, (float) $max)) * 100))) }} %</span>
    </div>
    <milled:progress :value="$value" :max="$max" :variant="$variant" />
    @if ($hint)<span class="milled-stat-card__hint">{{ $hint }}</span>@endif
</div>
