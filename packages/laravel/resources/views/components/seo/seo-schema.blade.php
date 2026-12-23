{{--
    Milled - Structured Data (JSON-LD): Website, Organisation, Artikel, Brotkrumen, FAQ oder eigene Daten

    Gibt nur ein <script type="application/ld+json"> aus; es gehört in den <head> (oder in den <body>) der App. Pro Aufruf ein Block;
    für mehrere Arten die Komponente mehrfach aufrufen. Angaben, die fehlen oder ungültig sind, fallen weg; fehlt etwas Wesentliches
    (zum Beispiel die Überschrift eines Artikels), steht gar nichts da. Adressen müssen http oder https sein; das JSON ist maskiert.
    Gib in den Daten nur an, was auf der Seite auch zu sehen ist (Suchmaschinen verlangen das).

    Props:
      type         website | organization | article | breadcrumbs | faq | custom
      items        breadcrumbs: Liste aus ['name' => …, 'url' => …] (beim letzten darf url fehlen); faq: Liste aus ['question' => …, 'answer' => …] (wie bei <milled:faq>, Kurzform q/a geht auch)
      name         website und organization: Name
      url          website und organization: Adresse; article: Adresse der Seite
      logo         organization: Adresse des Logos
      same-as      organization: Liste mit Adressen von Profilen (GitHub, LinkedIn, Mastodon …)
      description  organization und article: Beschreibung
      search-url   website: Adresse der Suche mit {search_term_string}, z. B. https://example.com/suche?q={search_term_string}
      headline     article: Überschrift (Pflicht)
      image        article: Bild
      published    article: Veröffentlicht am
      modified     article: Geändert am
      author       article: Name des Autors
      author-url   article: Adresse des Autors
      publisher    article: Name des Herausgebers
      article-type  Article | NewsArticle | BlogPosting | TechArticle (Standard: Article)
      schema       custom: eigene Daten als Liste, "@type" ist Pflicht ("@context" wird ergänzt)
--}}
@props([
    'type' => 'website', 'items' => [], 'name' => null, 'url' => null, 'logo' => null, 'sameAs' => [], 'description' => null, 'searchUrl' => null,
    'headline' => null, 'image' => null, 'published' => null, 'modified' => null, 'author' => null, 'authorUrl' => null, 'publisher' => null,
    'articleType' => 'Article', 'schema' => [],
])

@php
    $data = match ($type) {
        'website' => \Milled\Schema::website($name ?? \Milled\Seo::siteName(), $url ?? url('/'), $searchUrl),
        'organization' => \Milled\Schema::organization($name ?? \Milled\Seo::siteName(), $url ?? url('/'), $logo, (array) $sameAs, $description),
        'article' => \Milled\Schema::article($headline, $description, $image, $published, $modified, $author, $authorUrl, $publisher, $url, (string) $articleType),
        'breadcrumbs' => \Milled\Schema::breadcrumbs((array) $items),
        'faq' => \Milled\Schema::faq((array) $items),
        'custom' => \Milled\Schema::custom((array) $schema),
        default => null,
    };
    $json = \Milled\Schema::json($data);
@endphp

@if ($json)<script type="application/ld+json">{!! $json !!}</script>
@endif
