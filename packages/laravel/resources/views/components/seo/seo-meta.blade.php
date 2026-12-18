{{--
    Milled - Meta-Tags: Beschreibung, Autor, Robots, Canonical, Schlüsselwörter, Themenfarbe

    Gibt nur <meta>- und <link>-Tags aus; sie gehören in den <head> der App. Angaben ohne Wert (und ungültige Adressen) fehlen im Ergebnis.
    Ein Dokument hat nur ein <link rel="canonical">: wer diese Komponente nutzt, lässt das eigene Tag weg.

    Props:
      description  Beschreibung der Seite (Zeilenumbrüche werden entfernt, höchstens 300 Zeichen)
      author       Autor (Standard: config milled.seo.author)
      robots       eigener Text für das robots-Tag, z. B. "noindex, follow"; hat Vorrang vor noindex und nofollow
      noindex      true = Suchmaschinen sollen die Seite nicht aufnehmen
      nofollow     true = Suchmaschinen sollen den Links der Seite nicht folgen
      canonical    Kanonische Adresse (absolut oder mit / beginnend); ohne Angabe die aktuelle Adresse ohne Suchparameter, false = keine
      keywords     Schlüsselwörter als Text oder Liste (von Suchmaschinen kaum beachtet)
      theme-color  Farbe der Browserleiste auf dem Handy, z. B. "#0b1220" (Standard: config milled.seo.theme_color)
--}}
@props(['description' => null, 'author' => null, 'robots' => null, 'noindex' => false, 'nofollow' => false, 'canonical' => null, 'keywords' => null, 'themeColor' => null])

@php
    $descriptionText = \Milled\Seo::description($description);
    $authorText = trim((string) ($author ?? config('milled.seo.author')));
    $robotsText = \Milled\Seo::robots((bool) $noindex, (bool) $nofollow, $robots);
    $canonicalUrl = \Milled\Seo::canonical($canonical);
    $keywordsText = trim(implode(', ', array_filter(array_map('trim', is_array($keywords) ? $keywords : explode(',', (string) $keywords)))));
    $themeColorText = trim((string) ($themeColor ?? config('milled.seo.theme_color')));
@endphp

@if ($descriptionText)<meta name="description" content="{{ $descriptionText }}">
@endif
@if ($authorText !== '')<meta name="author" content="{{ $authorText }}">
@endif
@if ($keywordsText !== '')<meta name="keywords" content="{{ $keywordsText }}">
@endif
@if ($robotsText)<meta name="robots" content="{{ $robotsText }}">
@endif
@if ($themeColorText !== '' && preg_match('/^#[0-9a-fA-F]{3,8}$|^[a-zA-Z]+$/', $themeColorText))<meta name="theme-color" content="{{ $themeColorText }}">
@endif
@if ($canonicalUrl)<link rel="canonical" href="{{ $canonicalUrl }}">
@endif
