{{--
    Milled – Stat-Card (Kennzahl mit Trend)

    Props:
      label  Beschriftung (z. B. "Umsatz heute")
      value  große Zahl
      trend  Veränderung als Text, z. B. "+12,4 %" oder "-3 %" (Richtung wird am Vorzeichen erkannt)
      hint   kleiner Text darunter (z. B. "gegenüber letzter Woche")
    Slot: optional, z. B. eine Sparkline unter der Zahl.
--}}
@props(['label', 'value', 'trend' => null, 'hint' => null])

@php
    $direction = $trend === null ? null : (str_starts_with(trim($trend), '-') || str_starts_with(trim($trend), '−') ? 'down' : (str_starts_with(trim($trend), '+') ? 'up' : 'flat'));
@endphp

<div {{ $attributes->class('milled-stat-card') }}>
    <span class="milled-stat-card__label">{{ $label }}</span>
    <div class="milled-stat-card__row">
        <span class="milled-stat-card__value">{{ $value }}</span>
        @if ($trend !== null)
            <span class="milled-trend milled-trend--{{ $direction }}">
                {{-- Jede Richtung hat ein Symbol, nicht nur eine Farbe (Befund C5-77) --}}
                <milled:icon :name="['up' => 'arrow-up-right', 'down' => 'arrow-down-right', 'flat' => 'minus'][$direction]" />{{ $trend }}
            </span>
        @endif
    </div>
    @if ($hint)<span class="milled-stat-card__hint">{{ $hint }}</span>@endif
    {{ $slot }}
</div>
