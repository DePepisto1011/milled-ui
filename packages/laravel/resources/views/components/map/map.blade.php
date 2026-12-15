{{--
    Milled - Map (Karte ohne Kartenkacheln und ohne Fremdserver)

    Was: Eine Weltkarte oder Europakarte als SVG mit Ländern, Markierungen (map-marker), Routen (map-route) und Bögen (map-arc).
         Ziehen verschiebt, Knöpfe, Tasten (Pfeile, + und -, 0), Strg + Mausrad und Doppelklick zoomen, Markierungen öffnen ein Fenster.
    Warum: Die Karte kommt komplett aus dem Paket: Die Länderumrisse (Natural Earth, Public Domain) stehen auf dem Server, es werden
           keine Kacheln und keine Skripte eines Kartenanbieters geladen, es gibt kein Tracking und nichts, wofür man in der
           Datenschutzerklärung einen Kartendienst nennen müsste. Dafür ist sie eine Übersichtskarte: Länder, keine Straßen und Orte.
           Markierungen sind echte Knöpfe (Tastatur, Screenreader). Orte werden mit Längengrad und Breitengrad angegeben.

    Props:
      region       world | europe: Weltkarte oder Europa in feinerer Auflösung (Standard: world)
      center       Mitte des Ausschnitts als [Länge, Breite], z. B. [10.4, 51.1] (Standard: Mitte der Karte)
      zoom         Zoomstufe ab 1; 1 zeigt die ganze Breite der Karte, jede Stufe halbiert sie (Standard: 1)
      max-zoom     stärkster Zoom, den man einstellen kann (Standard: 6)
      ratio        Seitenverhältnis des Ausschnitts, z. B. 16/9, 4/3 oder 1 (Standard: 16/9)
      highlight    Länder, die getönt erscheinen, als Liste von Ländercodes, z. B. ['DE', 'AT', 'CH']
      controls     bottom-right | bottom-left | top-right | top-left | none: Ort der Zoom-Knöpfe (Standard: bottom-right)
      interactive  false = nur ansehen: kein Ziehen, Zoomen und keine Tastatur (Standard: true)
      label        Zugänglicher Name der Karte (Standard: "Karte")
    Slots:
      default  <milled:map-marker>, <milled:map-route> und <milled:map-arc>
--}}
@props(['region' => 'world', 'center' => null, 'zoom' => 1, 'maxZoom' => 6, 'ratio' => '16/9', 'highlight' => [], 'controls' => 'bottom-right', 'interactive' => true, 'label' => null])

@php
    $atlas = \Milled\Map\Atlas::load((string) $region);
    $region = $atlas['name'];
    $center = is_array($center) && count($center) === 2 ? [(float) $center[0], (float) $center[1]] : null;
    $view = \Milled\Map\Projection::viewFor((string) $region, $center, (float) $zoom, $ratio);
    $box = \Milled\Map\Projection::viewBox($view);
    $highlight = array_map('strtoupper', (array) $highlight);
    $controls = in_array($controls, ['bottom-right', 'bottom-left', 'top-right', 'top-left', 'none'], true) ? $controls : 'bottom-right';
    $interactive = filter_var($interactive, FILTER_VALIDATE_BOOLEAN);
    $maxZoom = max(1, min(10, (int) $maxZoom));
    $options = ['view' => $view, 'bounds' => $atlas['bounds'], 'maxZoom' => $maxZoom, 'interactive' => $interactive];
@endphp

<div
    {{ $attributes->class(['milled-map', 'milled-map--static' => ! $interactive]) }}
    style="--milled-map-ratio: {{ round($view['w'] / $view['h'], 4) }}"
    role="group"
    aria-roledescription="{{ __('milled::milled.map.role') }}"
    aria-label="{{ $label ?? __('milled::milled.map.label') }}"
    @if ($interactive) tabindex="0" @endif
    x-data="milledMap(@js($options))"
    x-bind:data-dragging="dragging ? 'true' : 'false'"
    x-on:pointerdown="onPointerDown($event)"
    x-on:pointermove="onPointerMove($event)"
    x-on:pointerup="onPointerUp()"
    x-on:pointercancel="onPointerUp()"
    x-on:wheel="onWheel($event)"
    x-on:dblclick="onDoubleClick($event)"
    x-on:keydown="onKey($event)"
    x-on:keydown.escape="closePopups()"
    x-on:click="if (!$event.target.closest('.milled-map__marker')) closePopups()"
>
    <svg class="milled-map__land" data-milled-layer x-ref="land" viewBox="{{ $box }}" aria-hidden="true" focusable="false">
        @foreach ($atlas['countries'] as $country)
            @php $on = in_array($country['id'], $highlight, true); @endphp
            <path d="{{ $country['d'] }}" data-id="{{ $country['id'] }}" @class(['milled-map__country', 'milled-map__country--on' => $on])>@if ($on)<title>{{ $country['name'] }}</title>@endif</path>
        @endforeach
    </svg>

    <div class="milled-map__layers">{{ $slot }}</div>

    @if ($controls !== 'none' && $interactive)
        <div class="milled-map__controls milled-map__controls--{{ $controls }}">
            <div class="milled-map__control-group">
                <button type="button" class="milled-map__control" aria-label="{{ __('milled::milled.map.zoom_in') }}" x-bind:disabled="!canZoomIn" x-on:click="zoomIn()"><milled:icon name="plus" class="size-4" /></button>
                <button type="button" class="milled-map__control" aria-label="{{ __('milled::milled.map.zoom_out') }}" x-bind:disabled="!canZoomOut" x-on:click="zoomOut()"><milled:icon name="minus" class="size-4" /></button>
            </div>
            <div class="milled-map__control-group">
                <button type="button" class="milled-map__control" aria-label="{{ __('milled::milled.map.reset') }}" x-on:click="reset()"><milled:icon name="globe-europe-africa" class="size-4" /></button>
                <button type="button" class="milled-map__control" aria-label="{{ __('milled::milled.map.fullscreen') }}" x-bind:aria-pressed="fullscreen ? 'true' : 'false'" x-on:click="toggleFullscreen()"><milled:icon name="arrows-pointing-out" class="size-4" /></button>
            </div>
        </div>
    @endif
</div>
