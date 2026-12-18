{{--
    Milled - Open-Graph-Tags (Facebook, LinkedIn, WhatsApp, Slack usw.)

    Gibt nur <meta property="og:…">-Tags aus; sie gehören in den <head> der App. Angaben ohne Wert (und ungültige Adressen) fehlen im Ergebnis.
    Bilder brauchen eine absolute Adresse; mit / beginnende werden mit der Adresse der App ergänzt (empfohlen: 1200 × 630 Pixel).

    Props:
      title        Titel der Vorschau (ohne Zusatz wie den Namen der Website)
      description  Beschreibung der Vorschau
      image        Bild der Vorschau (Standard: config milled.seo.image)
      image-alt    Beschreibung des Bildes für Screenreader
      type         website | article | profile | product … (Standard: website)
      url          Adresse der Seite (Standard: aktuelle Adresse ohne Suchparameter)
      site-name    Name der Website (Standard: config milled.seo.site_name, sonst app.name)
      locale       Sprache, z. B. "de_DE" (Standard: Sprache der App)
      published    nur bei article: Veröffentlicht am (Datum oder Text im ISO-Format)
      modified     nur bei article: Geändert am
      section      nur bei article: Rubrik
      tags         nur bei article: Schlagwörter als Liste
--}}
@props(['title' => null, 'description' => null, 'image' => null, 'imageAlt' => null, 'type' => 'website', 'url' => null, 'siteName' => null, 'locale' => null, 'published' => null, 'modified' => null, 'section' => null, 'tags' => []])

@php
    $typeText = preg_match('/^[a-z]+(\.[a-z_]+)?$/', (string) $type) ? $type : 'website';
    $titleText = trim((string) $title);
    $descriptionText = \Milled\Seo::description($description);
    $imageUrl = \Milled\Seo::absoluteUrl($image ?? config('milled.seo.image'));
    $pageUrl = \Milled\Seo::canonical($url);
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
<meta property="og:locale" content="{{ \Milled\Seo::locale($locale) }}">
@if ($imageUrl)<meta property="og:image" content="{{ $imageUrl }}">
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
@foreach (array_filter((array) $tags) as $tag)<meta property="article:tag" content="{{ $tag }}">
@endforeach
@endif
