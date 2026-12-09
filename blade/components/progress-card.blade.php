{{--
    Milled – Fortschritts-Karte
    Props: title, value, max (Standard 100), hint (z. B. "3 von 5 Aufgaben"), variant (wie bei progress)
--}}
@props(['title', 'value' => 0, 'max' => 100, 'hint' => null, 'variant' => 'accent'])

<div {{ $attributes->class('milled-stat-card') }}>
    <div class="flex items-center justify-between gap-3">
        <span class="milled-stat-card__label">{{ $title }}</span>
        <span class="font-milled-mono text-xs text-milled-muted">{{ (int) round(min(100, max(0, ((float) $value / max(1, (float) $max)) * 100))) }} %</span>
    </div>
    <x-milled::progress :value="$value" :max="$max" :variant="$variant" />
    @if ($hint)<span class="milled-stat-card__hint">{{ $hint }}</span>@endif
</div>
