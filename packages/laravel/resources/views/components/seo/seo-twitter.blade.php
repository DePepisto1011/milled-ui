{{--
    Milled - Twitter-/X-Karte

    Gibt nur <meta name="twitter:…">-Tags aus; sie gehören in den <head> der App. Fehlende Angaben nimmt X aus den Open-Graph-Tags
    (<milled:seo-open-graph>). Steht Open Graph schon da (open-graph = true, so ruft <milled:seo> die Komponente auf), ergänzt sie
    nur, was dort nicht steht (Kartenart, Konten), und wiederholt Titel, Beschreibung und Bild nicht. Angaben ohne Wert fehlen im Ergebnis.

    Props:
      card         summary | summary_large_image | app | player (Standard: summary_large_image mit Bild, sonst summary)
      site         Konto der Website, z. B. "@milledui" (Standard: config milled.seo.twitter_site)
      creator      Konto des Autors (Standard: config milled.seo.twitter_creator)
      title        Titel der Karte
      description  Beschreibung der Karte
      image        Bild der Karte (Standard: config milled.seo.image); bestimmt auch die Kartenart
      image-alt    Beschreibung des Bildes für Screenreader
      open-graph   true = die Open-Graph-Tags stehen schon im <head>: title, description und image nicht als twitter:* wiederholen
--}}
@props(['card' => null, 'site' => null, 'creator' => null, 'title' => null, 'description' => null, 'image' => null, 'imageAlt' => null, 'openGraph' => false])

@php
    $withOpenGraph = \Milled\Props::bool($openGraph);
    $imageUrl = \Milled\Seo::absoluteUrl($image ?? config('milled.seo.image'));
    $titleText = $withOpenGraph ? '' : trim((string) $title);
    $descriptionText = $withOpenGraph ? null : \Milled\Seo::description($description);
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
@if ($imageUrl && ! $withOpenGraph)<meta name="twitter:image" content="{{ $imageUrl }}">
@if (filled($imageAlt))<meta name="twitter:image:alt" content="{{ trim((string) $imageAlt) }}">
@endif
@endif
