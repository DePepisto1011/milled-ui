{{--
    Milled - Map (Karte mit MapLibre und OpenFreeMap)

    Was: Eine echte Vektorkarte mit Straßen, Orten und Gebäuden: Ziehen verschiebt, Zoomen per Mausrad (mit Strg/Cmd),
         Doppelklick, Tasten oder Knöpfen, Drehen und Neigen. Dazu Markierungen (map-marker), Fenster (map-popup), Routen
         (map-route), Bögen (map-arc) und Cluster (map-cluster-layer). Hell und dunkel folgen dem Look der Seite.
    Warum: Die Karte ist MapLibre GL (BSD-3) mit den freien Stilen von OpenFreeMap (https://openfreemap.org): ohne Schlüssel, ohne
           Anmeldung, auch kommerziell nutzbar, Daten von OpenStreetMap. Der Browser lädt dafür Stile und Kacheln von
           tiles.openfreemap.org (die IP-Adresse geht an diesen Dienst, es gibt laut Betreiber keine Cookies); wer das nicht will,
           hostet OpenFreeMap selbst oder nutzt einen anderen MapLibre-Stil (Prop style/styles). Die Namensnennung unten in der Karte
           (© OpenMapTiles, OpenStreetMap) ist Pflicht und wird automatisch angezeigt. MapLibre wird erst geladen, wenn die Karte
           ins Bild kommt. Orte werden mit Längengrad und Breitengrad angegeben.

    Props:
      center       Mitte als [Länge, Breite], z. B. [10.4, 51.1] (Standard: [0, 20])
      zoom         Zoomstufe (Standard: 1; Stadt etwa 11, Straße etwa 15)
      min-zoom     kleinste Zoomstufe (Standard: 0)
      max-zoom     größte Zoomstufe (Standard: 18)
      pitch        Neigung in Grad, 0 bis 85 (Standard: 0)
      bearing      Drehung in Grad (Standard: 0)
      style        ein MapLibre-Stil (URL), gilt für hell und dunkel und überstimmt styles
      styles       Stile je Look: ['light' => 'https://…', 'dark' => 'https://…'] (Standard: OpenFreeMap Positron und Dark)
      theme        light | dark: Look der Karte erzwingen (Standard: folgt der Seite)
      ratio        Seitenverhältnis, z. B. 16/9, 4/3 oder 1 (Standard: 16/9)
      height       feste Höhe statt Seitenverhältnis, z. B. 24rem
      controls     bottom-right | bottom-left | top-right | top-left | none: Ort der Bedienknöpfe (Standard: bottom-right)
      tools        Welche Knöpfe: Liste aus zoom, compass, locate, fullscreen (Standard: alle vier)
      interactive  false = nur ansehen: kein Ziehen, Zoomen und keine Tastatur (Standard: true)
      cooperative  true = Mausrad zoomt nur mit Strg/Cmd, auf dem Handy verschieben zwei Finger (Standard: true)
      label        Zugänglicher Name der Karte (Standard: "Karte")
    Slots:
      default  <milled:map-marker>, <milled:map-popup>, <milled:map-route>, <milled:map-arc> und <milled:map-cluster-layer>

    Ereignisse (an die Karte, mit bubbles): milled-map-move { zoom, center, bearing, pitch } nach jeder Bewegung,
    milled-map-locate { longitude, latitude }, milled-map-marker-drag { name, longitude, latitude }, milled-map-popup-close { name }.
    Die MapLibre-Karte selbst steht am Element als element.milledMap (für eigene Aufrufe wie flyTo).

    Livewire: Die Kartenfläche steht in wire:ignore und bleibt beim Neurendern erhalten. Markierungen und Fenster werden nach
    jedem Update neu gesetzt, wenn sich ihre Vorlagen geändert haben (Ausschnitt und Zoom bleiben). Routen, Bögen und Cluster
    werden nur beim Start gelesen; geänderte Ebenen setzt man über element.milledMap oder mit einem neuen wire:key an der Karte.
--}}
@props(['center' => null, 'zoom' => 1, 'minZoom' => 0, 'maxZoom' => 18, 'pitch' => 0, 'bearing' => 0, 'style' => null, 'styles' => null, 'theme' => null, 'ratio' => '16/9', 'height' => null, 'controls' => 'bottom-right', 'tools' => ['zoom', 'compass', 'locate', 'fullscreen'], 'interactive' => true, 'cooperative' => true, 'label' => null])

@php
    $center = is_array($center) && count($center) === 2 ? [(float) $center[0], (float) $center[1]] : [0.0, 20.0];
    $controls = in_array($controls, ['bottom-right', 'bottom-left', 'top-right', 'top-left', 'none'], true) ? $controls : 'bottom-right';
    $interactive = filter_var($interactive, FILTER_VALIDATE_BOOLEAN);
    $tools = array_values(array_intersect(['zoom', 'compass', 'locate', 'fullscreen'], (array) $tools));
    $theme = in_array($theme, ['light', 'dark'], true) ? $theme : null;
    $ratio = str_contains((string) $ratio, '/') ? array_map('floatval', explode('/', (string) $ratio)) : [(float) $ratio, 1.0];
    $ratioValue = ($ratio[1] ?? 1) > 0 && ($ratio[0] ?? 0) > 0 ? round($ratio[0] / $ratio[1], 4) : 1.7778;
    // Die Namensnennung (MapLibre) steht auf der Seite, die den Knöpfen gegenüberliegt
    $attribution = str_ends_with($controls, 'left') ? 'bottom-right' : 'bottom-left';
    $options = [
        'center' => $center,
        'zoom' => (float) $zoom,
        'minZoom' => (float) $minZoom,
        'maxZoom' => (float) $maxZoom,
        'pitch' => (float) $pitch,
        'bearing' => (float) $bearing,
        'style' => $style,
        'styles' => $styles,
        'theme' => $theme,
        'interactive' => $interactive,
        'cooperative' => filter_var($cooperative, FILTER_VALIDATE_BOOLEAN),
        'attribution' => $attribution,
        'texts' => [
            'CooperativeGesturesHandler.WindowsHelpText' => __('milled::milled.map.gesture_windows'),
            'CooperativeGesturesHandler.MacHelpText' => __('milled::milled.map.gesture_mac'),
            'CooperativeGesturesHandler.MobileHelpText' => __('milled::milled.map.gesture_mobile'),
            'Popup.Close' => __('milled::milled.map.close'),
            'AttributionControl.ToggleAttribution' => __('milled::milled.map.attribution'),
        ],
    ];
    // Nur Variablen im style (Vertrag 3.2): feste Höhe über --milled-map-height und data-height (map.css)
    $height = $height ? preg_replace('/[^0-9a-z.%()+\- ]/i', '', (string) $height) : null;
    $inlineStyle = '--milled-map-ratio: '.$ratioValue.($height ? '; --milled-map-height: '.$height : '');
    // Textalternativen der Ebenen im Canvas (Routen, Bögen, Cluster mit label; Befunde C5-49, C5-50)
    preg_match_all('/data-milled-map-item="(?:route|arc|cluster)"\s+data-label="([^"]*)"/', (string) $slot, $layerMatches);
    $layerLabels = array_map(fn ($text) => html_entity_decode($text, ENT_QUOTES | ENT_HTML5), $layerMatches[1] ?? []);
@endphp

<div
    {{ $attributes->class(['milled-map']) }}
    @if ($height) data-height @endif
    style="{{ $inlineStyle }}"
    role="group"
    aria-roledescription="{{ __('milled::milled.map.role') }}"
    aria-label="{{ $label ?? __('milled::milled.map.label') }}"
    x-data="milledMap(@js($options))"
    x-on:keydown.escape="closePopups()"
>
    {{-- MapLibre setzt hier Canvas, Markierungen und Fenster ein: Livewire darf das beim Neurendern nicht leeren --}}
    <div x-ref="canvas" class="milled-map__canvas" wire:ignore></div>

    {{-- Markierungen, Fenster, Routen, Bögen und Cluster als Daten: MapLibre übernimmt sie, sobald die Karte bereit ist --}}
    <div class="milled-map__items" hidden>{{ $slot }}</div>
    @if ($layerLabels !== [])
        <ul class="milled-sr-only" aria-label="{{ __('milled::milled.map.layers') }}">
            @foreach ($layerLabels as $layerLabel)<li>{{ $layerLabel }}</li>@endforeach
        </ul>
    @endif

    <div class="milled-map__loader" x-show="!ready" x-transition.opacity.duration.200ms role="status">
        <span class="milled-map__loader-spinner" x-show="!failed" aria-hidden="true"></span>
        <span x-text="failed ? @js(__('milled::milled.map.failed')) : @js(__('milled::milled.map.loading'))">{{ __('milled::milled.map.loading') }}</span>
    </div>

    @if ($controls !== 'none' && $interactive && $tools !== [])
        <div class="milled-map__controls milled-map__controls--{{ $controls }}">
            @if (in_array('zoom', $tools, true))
                <div class="milled-map__control-group">
                    <button type="button" class="milled-map__control" aria-label="{{ __('milled::milled.map.zoom_in') }}" x-bind:disabled="!ready || !canZoomIn" disabled x-on:click="zoomIn()"><milled:icon name="plus" /></button>
                    <button type="button" class="milled-map__control" aria-label="{{ __('milled::milled.map.zoom_out') }}" x-bind:disabled="!ready || !canZoomOut" disabled x-on:click="zoomOut()"><milled:icon name="minus" /></button>
                </div>
            @endif
            @if (array_intersect(['compass', 'locate', 'fullscreen'], $tools) !== [])
                <div class="milled-map__control-group">
                    @if (in_array('compass', $tools, true))
                        <button type="button" class="milled-map__control" aria-label="{{ __('milled::milled.map.compass') }}" x-bind:disabled="!ready" disabled x-on:click="resetNorth()">
                            <svg class="milled-map__compass" viewBox="0 0 24 24" aria-hidden="true" x-bind:style="'transform: rotate(' + (-bearing) + 'deg)'"><path class="milled-map__compass-north" d="M12 3 16.5 12h-9L12 3Z"/><path class="milled-map__compass-south" d="M12 21 7.5 12h9L12 21Z"/></svg>
                        </button>
                    @endif
                    @if (in_array('locate', $tools, true))
                        <button type="button" class="milled-map__control" aria-label="{{ __('milled::milled.map.locate') }}" x-bind:disabled="!ready || locating" disabled x-on:click="locate()">
                            <span class="milled-map__spinner" x-show="locating" x-cloak aria-hidden="true"></span>
                            <span x-show="!locating"><milled:icon name="map-pin" /></span>
                        </button>
                    @endif
                    @if (in_array('fullscreen', $tools, true))
                        <button type="button" class="milled-map__control" aria-label="{{ __('milled::milled.map.fullscreen') }}" x-bind:aria-pressed="fullscreen ? 'true' : 'false'" x-on:click="toggleFullscreen()"><milled:icon name="arrows-pointing-out" /></button>
                    @endif
                </div>
            @endif
        </div>
    @endif
</div>
