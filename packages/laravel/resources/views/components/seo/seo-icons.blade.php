{{--
    Milled - Favicon, Apple-Touch-Icon und Manifest

    Gibt nur <link>-Tags aus; sie gehören in den <head> der App. Ohne Angabe sucht die Komponente die üblichen Dateien in public/
    (favicon.ico, favicon.svg, apple-touch-icon.png, site.webmanifest) und verweist nur auf die, die es gibt. Pfade beginnen mit /
    oder sind absolute Adressen.

    Props:
      ico               Favicon als .ico, 32 × 32 Pixel (Standard: /favicon.ico, wenn vorhanden)
      svg               Favicon als SVG, wird von aktuellen Browsern bevorzugt (Standard: /favicon.svg, wenn vorhanden)
      apple-touch-icon  Symbol für den Home-Bildschirm auf iPhone und iPad, 180 × 180 Pixel (Standard: /apple-touch-icon.png, wenn vorhanden)
      manifest          Web-App-Manifest (Standard: /site.webmanifest, wenn vorhanden)
--}}
@props(['ico' => null, 'svg' => null, 'appleTouchIcon' => null, 'manifest' => null])

@php
    $icoUrl = \Milled\Seo::icon($ico, '/favicon.ico');
    $svgUrl = \Milled\Seo::icon($svg, '/favicon.svg');
    $touchUrl = \Milled\Seo::icon($appleTouchIcon, '/apple-touch-icon.png');
    $manifestUrl = \Milled\Seo::icon($manifest, '/site.webmanifest');
@endphp

{{-- sizes="32x32" statt "any": sonst bevorzugt Chromium das ICO vor dem SVG (Befund C7-54) --}}
@if ($icoUrl)<link rel="icon" href="{{ $icoUrl }}" sizes="32x32">
@endif
@if ($svgUrl)<link rel="icon" href="{{ $svgUrl }}" type="image/svg+xml">
@endif
@if ($touchUrl)<link rel="apple-touch-icon" href="{{ $touchUrl }}">
@endif
@if ($manifestUrl)<link rel="manifest" href="{{ $manifestUrl }}">
@endif
