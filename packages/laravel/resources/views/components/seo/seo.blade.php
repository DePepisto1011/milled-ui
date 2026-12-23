{{--
    Milled - SEO in einem Aufruf: Titel, Meta-Tags, Open Graph und Twitter-Karte

    Gibt nur Tags aus, die in den <head> der App gehören (der <head> selbst bleibt beim Host). Die Komponente ruft nur die Bausteine
    <milled:seo-title>, <milled:seo-meta>, <milled:seo-open-graph> und <milled:seo-twitter> auf; wer einzelne Tags selbst setzt,
    nimmt stattdessen nur die passenden Bausteine. Standardwerte (Seitenname, Zusatz, Bild, Autor, Twitter-Konto) stehen in
    config('milled.seo.*'), siehe die Seite "SEO" in der Dokumentation.
    Titel, Beschreibung und Bild stehen nur einmal da (als Open Graph); X liest sie von dort, die Twitter-Karte ergänzt nur
    Kartenart und Konten.

    Props:
      title        Titel der Seite (im Fenstertitel mit Zusatz, in Open Graph ohne)
      description  Beschreibung der Seite
      image        Bild für Vorschauen (absolut oder mit / beginnend)
      image-alt    Beschreibung des Bildes für Screenreader
      image-width  Breite des Bildes in Pixeln (Standard beim Bild aus der Config: 1200)
      image-height  Höhe des Bildes in Pixeln (Standard beim Bild aus der Config: 630)
      type         Open-Graph-Typ: website | article | … (Standard: website)
      url          Adresse der Seite für Open Graph (Standard: das Canonical; auch mit canonical="false" die aktuelle Adresse)
      canonical    Kanonische Adresse; false = keine (Standard: aktuelle Adresse ohne Suchparameter außer page)
      noindex      true = Seite nicht in Suchmaschinen aufnehmen
      nofollow     true = Links der Seite nicht verfolgen
      robots       eigener Text für das robots-Tag (hat Vorrang vor noindex und nofollow)
      author       Autor
      site-name    Name der Website für Open Graph
      suffix       Zusatz im Fenstertitel; false = ohne
      separator    Trennzeichen im Fenstertitel
      keywords     Schlüsselwörter als Text oder Liste
      theme-color  Farbe der Browserleiste auf dem Handy
      theme-color-dark  Farbe der Browserleiste im dunklen Modus
      locale       Sprache für Open Graph, z. B. "de_DE"
      alternate-locales  weitere Sprachen der Seite für Open Graph als Liste, z. B. ['en']
      published    nur bei type="article": Veröffentlicht am
      modified     nur bei type="article": Geändert am
      section      nur bei type="article": Rubrik
      tags         nur bei type="article": Schlagwörter als Liste
      twitter-card  summary | summary_large_image | app | player
      twitter-site  Twitter-Konto der Website
      twitter-creator  Twitter-Konto des Autors
--}}
@props([
    'title' => null, 'description' => null, 'image' => null, 'imageAlt' => null, 'imageWidth' => null, 'imageHeight' => null, 'type' => 'website',
    'url' => null, 'canonical' => null, 'noindex' => false, 'nofollow' => false, 'robots' => null, 'author' => null, 'siteName' => null,
    'suffix' => null, 'separator' => null, 'keywords' => null, 'themeColor' => null, 'themeColorDark' => null, 'locale' => null,
    'alternateLocales' => [], 'published' => null, 'modified' => null, 'section' => null, 'tags' => [],
    'twitterCard' => null, 'twitterSite' => null, 'twitterCreator' => null,
])

@php
    // Ohne Canonical (canonical="false", etwa bei noindex) behält die geteilte Vorschau trotzdem ihre Adresse (Befund C7-49)
    $noCanonical = $canonical === false || $canonical === 'false';
    $pageUrl = $url ?? ($noCanonical ? null : $canonical);
@endphp

<milled:seo-title :title="$title" :suffix="$suffix" :separator="$separator" />
<milled:seo-meta :description="$description" :author="$author" :robots="$robots" :noindex="$noindex" :nofollow="$nofollow" :canonical="$noCanonical ? false : $canonical" :keywords="$keywords" :theme-color="$themeColor" :theme-color-dark="$themeColorDark" />
<milled:seo-open-graph :title="$title" :description="$description" :image="$image" :image-alt="$imageAlt" :image-width="$imageWidth" :image-height="$imageHeight" :type="$type" :url="$pageUrl" :site-name="$siteName" :locale="$locale" :alternate-locales="$alternateLocales" :published="$published" :modified="$modified" :section="$section" :tags="$tags" />
<milled:seo-twitter :card="$twitterCard" :site="$twitterSite" :creator="$twitterCreator" :image="$image" :open-graph="true" />
