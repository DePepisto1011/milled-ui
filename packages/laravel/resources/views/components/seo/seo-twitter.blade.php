{{--
    Milled - Twitter-/X-Karte

    Gibt nur <meta name="twitter:…">-Tags aus; sie gehören in den <head> der App. Fehlende Angaben nimmt X aus den Open-Graph-Tags
    (<milled:seo-open-graph>); diese Komponente ergänzt nur, was dort nicht steht (Kartenart, Konto). Angaben ohne Wert fehlen im Ergebnis.

    Props:
      card         summary | summary_large_image | app | player (Standard: summary_large_image mit Bild, sonst summary)
      site         Konto der Website, z. B. "@milledui" (Standard: config milled.seo.twitter_site)
      creator      Konto des Autors (Standard: config milled.seo.twitter_creator)
      title        Titel der Karte
      description  Beschreibung der Karte
      image        Bild der Karte (Standard: config milled.seo.image)
      image-alt    Beschreibung des Bildes für Screenreader
--}}
@props(['card' => null, 'site' => null, 'creator' => null, 'title' => null, 'description' => null, 'image' => null, 'imageAlt' => null])

@php
    $imageUrl = \Milled\Seo::absoluteUrl($image ?? config('milled.seo.image'));
    $titleText = trim((string) $title);
    $descriptionText = \Milled\Seo::description($description);
    $siteHandle = \Milled\Seo::handle($site ?? config('milled.seo.twitter_site'));
    $creatorHandle = \Milled\Seo::handle($creator ?? config('milled.seo.twitter_creator'));
@endphp

<meta name="twitter:card" content="{{ \Milled\Seo::twitterCard($card, $imageUrl !== null) }}">
@if ($siteHandle)<meta name="twitter:site" content="{{ $siteHandle }}">
@endif
@if ($creatorHandle)<meta name="twitter:creator" content="{{ $creatorHandle }}">
@endif
@if ($titleText !== '')<meta name="twitter:title" content="{{ $titleText }}">
@endif
@if ($descriptionText)<meta name="twitter:description" content="{{ $descriptionText }}">
@endif
@if ($imageUrl)<meta name="twitter:image" content="{{ $imageUrl }}">
@if (filled($imageAlt))<meta name="twitter:image:alt" content="{{ trim((string) $imageAlt) }}">
@endif
@endif
