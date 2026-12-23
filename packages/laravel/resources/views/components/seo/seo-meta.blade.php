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
      canonical    Kanonische Adresse (absolut oder mit / beginnend); ohne Angabe die aktuelle Adresse ohne Suchparameter außer page
                   (Seite 2 einer Liste zeigt auf sich selbst; weitere Parameter über config milled.seo.canonical_query), false = keine
      keywords     Schlüsselwörter als Text oder Liste (von Suchmaschinen kaum beachtet)
      theme-color  Farbe der Browserleiste auf dem Handy als Hex-Wert (#rgb, #rgba, #rrggbb, #rrggbbaa) oder Farbname, z. B. "#0b1220"
                   (Standard: config milled.seo.theme_color)
      theme-color-dark  Farbe der Browserleiste im dunklen Modus (Standard: config milled.seo.theme_color_dark); dann stehen zwei Tags mit media da
--}}
@props(['description' => null, 'author' => null, 'robots' => null, 'noindex' => false, 'nofollow' => false, 'canonical' => null, 'keywords' => null, 'themeColor' => null, 'themeColorDark' => null])

@php
    $descriptionText = \Milled\Seo::description($description);
    $authorText = trim((string) ($author ?? config('milled.seo.author')));
    $robotsText = \Milled\Seo::robots(\Milled\Props::bool($noindex), \Milled\Props::bool($nofollow), $robots);
    $canonicalUrl = \Milled\Seo::canonical($canonical);
    $keywordsText = trim(implode(', ', array_filter(array_map('trim', is_array($keywords) ? $keywords : explode(',', (string) $keywords)))));
    // Nur gültige Hex-Längen (3, 4, 6, 8) oder ein Farbname (C7-50)
    $color = fn ($value) => preg_match('/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$|^[a-z]{3,20}$/i', $value = trim((string) $value)) === 1 ? $value : '';
    $themeColorText = $color($themeColor ?? config('milled.seo.theme_color'));
    $themeColorDarkText = $color($themeColorDark ?? config('milled.seo.theme_color_dark'));
@endphp

@if ($descriptionText)<meta name="description" content="{{ $descriptionText }}">
@endif
@if ($authorText !== '')<meta name="author" content="{{ $authorText }}">
@endif
@if ($keywordsText !== '')<meta name="keywords" content="{{ $keywordsText }}">
@endif
@if ($robotsText)<meta name="robots" content="{{ $robotsText }}">
@endif
@if ($themeColorText !== '' && $themeColorDarkText !== '')<meta name="theme-color" content="{{ $themeColorText }}" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="{{ $themeColorDarkText }}" media="(prefers-color-scheme: dark)">
@elseif ($themeColorText !== '')<meta name="theme-color" content="{{ $themeColorText }}">
@elseif ($themeColorDarkText !== '')<meta name="theme-color" content="{{ $themeColorDarkText }}" media="(prefers-color-scheme: dark)">
@endif
@if ($canonicalUrl)<link rel="canonical" href="{{ $canonicalUrl }}">
@endif
