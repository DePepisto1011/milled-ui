{{--
    Milled - Open-Graph-Tags (Facebook, LinkedIn, WhatsApp, Slack usw.)

    Gibt nur <meta property="og:…">-Tags aus; sie gehören in den <head> der App. Angaben ohne Wert (und ungültige Adressen) fehlen im Ergebnis.
    Bilder brauchen eine absolute Adresse; mit / beginnende werden mit der Adresse der App ergänzt (empfohlen: 1200 × 630 Pixel).

    Props:
      title        Titel der Vorschau (ohne Zusatz wie den Namen der Website)
      description  Beschreibung der Vorschau
      image        Bild der Vorschau (Standard: config milled.seo.image)
      image-alt    Beschreibung des Bildes für Screenreader
      image-width  Breite des Bildes in Pixeln (Standard beim Bild aus der Config: 1200, config milled.seo.image_width); hilft Facebook und LinkedIn, die erste Vorschau mit Bild zu zeigen
      image-height  Höhe des Bildes in Pixeln (Standard beim Bild aus der Config: 630, config milled.seo.image_height)
      type         website | article | profile | product … (Standard: website)
      url          Adresse der Seite (Standard: aktuelle Adresse ohne Suchparameter außer page, wie das Canonical)
      site-name    Name der Website (Standard: config milled.seo.site_name, sonst app.name)
      locale       Sprache, z. B. "de_DE" (Standard: Sprache der App)
      alternate-locales  weitere Sprachen der Seite als Liste, z. B. ['en', 'fr_FR'] (dieselben wie in seo-alternates); ergibt og:locale:alternate
      published    nur bei article: Veröffentlicht am (Datum oder Text im ISO-Format)
      modified     nur bei article: Geändert am
      section      nur bei article: Rubrik
      tags         nur bei article: Schlagwörter als Liste
--}}
@props(['title' => null, 'description' => null, 'image' => null, 'imageAlt' => null, 'imageWidth' => null, 'imageHeight' => null, 'type' => 'website', 'url' => null, 'siteName' => null, 'locale' => null, 'alternateLocales' => [], 'published' => null, 'modified' => null, 'section' => null, 'tags' => []])

@php
    $typeText = preg_match('/^[a-z]+(\.[a-z_]+)?$/', (string) $type) ? $type : 'website';
    $titleText = trim((string) $title);
    $descriptionText = \Milled\Seo::description($description);
    $imageUrl = \Milled\Seo::absoluteUrl($image ?? config('milled.seo.image'));
    // Maße des Bildes (C7-52): ausdrücklich angegeben, sonst beim Standardbild aus der Config 1200 × 630
    $usesConfigImage = blank($image) && $imageUrl !== null;
    $dimension = fn ($value, $fallback) => (is_numeric($value) && (int) $value > 0) ? (int) $value : ($usesConfigImage ? $fallback : null);
    $imageWidthValue = $dimension($imageWidth, (int) config('milled.seo.image_width', 1200));
    $imageHeightValue = $dimension($imageHeight, (int) config('milled.seo.image_height', 630));
    $localeText = \Milled\Seo::locale($locale);
    $alternateLocaleTexts = array_values(array_unique(array_filter(
        array_map(fn ($code) => is_string($code) && trim($code) !== '' ? \Milled\Seo::locale(trim($code)) : null, (array) $alternateLocales),
        fn ($code) => $code !== null && $code !== $localeText && preg_match('/^[a-z]{2,3}(_[A-Za-z0-9]{2,8})*$/', $code) === 1,
    )));
    $pageUrl = \Milled\Seo::canonical($url === 'false' ? false : $url);
    $siteNameText = trim((string) ($siteName ?? \Milled\Seo::siteName()));
    $date = fn ($value) => $value instanceof \DateTimeInterface ? $value->format(\DateTimeInterface::ATOM) : trim((string) $value);
@endphp

@if ($titleText !== '')<meta property="og:title" content="{{ $titleText }}">
@endif
@if ($descriptionText)<meta property="og:description" content="{{ $descriptionText }}">
@endif
<meta property="og:type" content="{{ $typeText }}">
@if ($pageUrl)<meta property="og:url" content="{{ $pageUrl }}">
@endif
@if ($siteNameText !== '')<meta property="og:site_name" content="{{ $siteNameText }}">
@endif
<meta property="og:locale" content="{{ $localeText }}">
@foreach ($alternateLocaleTexts as $alternateLocale)<meta property="og:locale:alternate" content="{{ $alternateLocale }}">
@endforeach
@if ($imageUrl)<meta property="og:image" content="{{ $imageUrl }}">
@if ($imageWidthValue && $imageHeightValue)<meta property="og:image:width" content="{{ $imageWidthValue }}">
<meta property="og:image:height" content="{{ $imageHeightValue }}">
@endif
@if (filled($imageAlt))<meta property="og:image:alt" content="{{ trim((string) $imageAlt) }}">
@endif
@endif
@if ($typeText === 'article')
@if ($date($published) !== '')<meta property="article:published_time" content="{{ $date($published) }}">
@endif
@if ($date($modified) !== '')<meta property="article:modified_time" content="{{ $date($modified) }}">
@endif
@if (filled($section))<meta property="article:section" content="{{ trim((string) $section) }}">
@endif
@foreach (array_filter(array_map(fn ($tag) => trim((string) $tag), (array) $tags), fn ($tag) => $tag !== '') as $tag)<meta property="article:tag" content="{{ $tag }}">
@endforeach
@endif
