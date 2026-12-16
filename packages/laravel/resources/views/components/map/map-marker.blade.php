{{--
    Milled - Map Marker (Markierung auf einer <milled:map>)

    Was: Ein Punkt an einem Ort, optional mit Beschriftung, Tooltip beim Darüberfahren und einem Fenster mit Inhalt (Slot).
    Warum: Der Punkt ist ein echter Knopf: per Tastatur erreichbar, mit Namen für Screenreader. Hat die Markierung Inhalt, öffnet Enter oder
           ein Klick ein Fenster (aria-expanded); Esc oder ein Klick daneben schließt es.

    Props:
      latitude        Breitengrad, z. B. 52.52 (Pflicht)
      longitude       Längengrad, z. B. 13.405 (Pflicht)
      label           Beschriftung am Punkt, z. B. "Berlin"
      label-position  bottom | top: Beschriftung unter oder über dem Punkt (Standard: bottom)
      name            Zugänglicher Name des Punktes (Standard: label, sonst tooltip, sonst "Ort")
      tooltip         kurzer Text beim Darüberfahren und bei Tastaturfokus
      color           Farbe des Punktes als CSS-Wert, z. B. "var(--color-milled-danger)" (Standard: Primärfarbe)
      ring-color      Farbe des Rings um den Punkt (Standard: Flächenfarbe)
      pulse           true = pulsierender Ring, z. B. für "live" (Standard: false)
      open            true = Fenster ist anfangs offen (Standard: false)
      close-button    true = Fenster mit Schließen-Knopf (Standard: false)
      draggable       true = Punkt lässt sich verschieben; Ereignis milled-map-marker-drag (Standard: false)
    Slots:
      default  Inhalt des Fensters; ohne Inhalt gibt es kein Fenster
--}}
@props(['latitude', 'longitude', 'label' => null, 'labelPosition' => 'bottom', 'name' => null, 'tooltip' => null, 'color' => null, 'ringColor' => null, 'pulse' => false, 'open' => false, 'closeButton' => false, 'draggable' => false])

@php
    $safe = fn ($value) => preg_match('/^[#a-zA-Z0-9(),.%\s\-\/_]+$/', (string) $value) ? $value : null;
    $accessibleName = $name ?? $label ?? $tooltip ?? __('milled::milled.map.place');
    $flag = fn ($value) => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false';
@endphp

<div hidden data-milled-map-item="marker" data-lat="{{ (float) $latitude }}" data-lng="{{ (float) $longitude }}" data-name="{{ $accessibleName }}" data-label-position="{{ $labelPosition === 'top' ? 'top' : 'bottom' }}" data-pulse="{{ $flag($pulse) }}" data-open="{{ $flag($open) }}" data-close-button="{{ $flag($closeButton) }}" data-draggable="{{ $flag($draggable) }}" @if ($safe($color)) data-color="{{ $safe($color) }}" @endif @if ($safe($ringColor)) data-ring="{{ $safe($ringColor) }}" @endif>
    @if ($label)<span data-part="label">{{ $label }}</span>@endif
    @if ($tooltip)<span data-part="tooltip">{{ $tooltip }}</span>@endif
    @if (trim((string) $slot) !== '')<div data-part="popup">{{ $slot }}</div>@endif
</div>
