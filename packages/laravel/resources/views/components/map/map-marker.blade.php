{{--
    Milled - Map Marker (Markierung auf einer <milled:map>)

    Was: Ein Punkt an einem Ort, optional mit Beschriftung daneben, Tooltip beim Darüberfahren und einem Fenster mit Inhalt (Slot).
    Warum: Der Punkt ist ein echter Knopf: per Tastatur erreichbar, mit Namen für Screenreader. Hat die Markierung Inhalt, öffnet Enter oder
           ein Klick ein Fenster (aria-expanded); Esc oder ein Klick daneben schließt es. Der Ort wird auf dem Server berechnet und steht
           deshalb schon richtig, bevor JavaScript läuft.

    Props:
      latitude   Breitengrad, z. B. 52.52 (Pflicht)
      longitude  Längengrad, z. B. 13.405 (Pflicht)
      label      Beschriftung neben dem Punkt, z. B. "Berlin"
      name       Zugänglicher Name des Punktes (Standard: label, sonst tooltip, sonst "Ort")
      tooltip    kurzer Text beim Darüberfahren und bei Tastaturfokus
      color      Farbe des Punktes als CSS-Wert, z. B. "var(--color-milled-danger)" (Standard: Primärfarbe)
      pulse      true = pulsierender Ring, z. B. für "live" (Standard: false)
      open       true = Fenster ist anfangs offen (Standard: false)
    Slots:
      default  Inhalt des Fensters; ohne Inhalt gibt es kein Fenster
--}}
@aware(['region' => 'world', 'center' => null, 'zoom' => 1, 'ratio' => '16/9'])
@props(['latitude', 'longitude', 'label' => null, 'name' => null, 'tooltip' => null, 'color' => null, 'pulse' => false, 'open' => false])

@php
    $center = is_array($center) && count($center) === 2 ? [(float) $center[0], (float) $center[1]] : null;
    $view = \Milled\Map\Projection::viewFor((string) $region, $center, (float) $zoom, $ratio);
    [$x, $y] = \Milled\Map\Projection::project((float) $longitude, (float) $latitude);
    $position = \Milled\Map\Projection::percent($x, $y, $view);
    $outside = $position['left'] < -2 || $position['left'] > 102 || $position['top'] < -2 || $position['top'] > 102;
    $hasPopup = trim((string) $slot) !== '';
    $accessibleName = $name ?? $label ?? $tooltip ?? __('milled::milled.map.place');
    $safeColor = preg_match('/^[#a-zA-Z0-9(),.%\s\-\/_]+$/', (string) $color) ? $color : null;
    $isOpen = $hasPopup && filter_var($open, FILTER_VALIDATE_BOOLEAN);
@endphp

<div {{ $attributes->class('milled-map__marker') }} style="left: {{ round($position['left'], 3) }}%; top: {{ round($position['top'], 3) }}%" data-x="{{ round($x, 3) }}" data-y="{{ round($y, 3) }}" data-open="{{ $isOpen ? 'true' : 'false' }}" @if ($outside) hidden @endif>
    <button
        type="button"
        @class(['milled-map__pin', 'milled-map__pin--pulse' => $pulse])
        aria-label="{{ $accessibleName }}"
        @if ($safeColor) style="--milled-map-pin: {{ $safeColor }}" @endif
        @if ($hasPopup) aria-haspopup="true" aria-expanded="{{ $isOpen ? 'true' : 'false' }}" x-on:click.stop="togglePopup($el.closest('.milled-map__marker'))" @endif
    ><span class="milled-map__dot" aria-hidden="true"></span></button>
    @if ($label)<span class="milled-map__label" aria-hidden="true">{{ $label }}</span>@endif
    @if ($tooltip)<span class="milled-map__tooltip" role="tooltip">{{ $tooltip }}</span>@endif
    @if ($hasPopup)
        <div class="milled-map__popup" role="group" aria-label="{{ $accessibleName }}">
            {{ $slot }}
            <button type="button" class="milled-map__popup-close" aria-label="{{ __('milled::milled.map.close') }}" x-on:click.stop="togglePopup($el.closest('.milled-map__marker'))"><milled:icon name="x-mark" class="size-4" /></button>
        </div>
    @endif
</div>
