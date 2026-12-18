{{--
    Milled - SEO in einem Aufruf: Titel, Meta-Tags, Open Graph und Twitter-Karte

    Gibt nur Tags aus, die in den <head> der App gehören (der <head> selbst bleibt beim Host). Die Komponente ruft nur die Bausteine
    <milled:seo-title>, <milled:seo-meta>, <milled:seo-open-graph> und <milled:seo-twitter> auf; wer einzelne Tags selbst setzt,
    nimmt stattdessen nur die passenden Bausteine. Standardwerte (Seitenname, Zusatz, Bild, Autor, Twitter-Konto) stehen in
    config('milled.seo.*'), siehe die Seite "SEO" in der Dokumentation.

    Props:
      title        Titel der Seite (im Fenstertitel mit Zusatz, in Open Graph und Twitter ohne)
      description  Beschreibung der Seite
      image        Bild für Vorschauen (absolut oder mit / beginnend)
      image-alt    Beschreibung des Bildes für Screenreader
      type         Open-Graph-Typ: website | article | … (Standard: website)
      url          Adresse der Seite für Open Graph (Standard: aktuelle Adresse ohne Suchparameter)
      canonical    Kanonische Adresse; false = keine (Standard: aktuelle Adresse ohne Suchparameter)
      noindex      true = Seite nicht in Suchmaschinen aufnehmen
      nofollow     true = Links der Seite nicht verfolgen
      robots       eigener Text für das robots-Tag (hat Vorrang vor noindex und nofollow)
      author       Autor
      site-name    Name der Website für Open Graph
      suffix       Zusatz im Fenstertitel; false = ohne
      separator    Trennzeichen im Fenstertitel
      keywords     Schlüsselwörter als Text oder Liste
      theme-color  Farbe der Browserleiste auf dem Handy
      locale       Sprache für Open Graph, z. B. "de_DE"
      published    nur bei type="article": Veröffentlicht am
      modified     nur bei type="article": Geändert am
      section      nur bei type="article": Rubrik
      tags         nur bei type="article": Schlagwörter als Liste
      twitter-card  summary | summary_large_image | app | player
      twitter-site  Twitter-Konto der Website
      twitter-creator  Twitter-Konto des Autors
--}}
@props([
    'title' => null, 'description' => null, 'image' => null, 'imageAlt' => null, 'type' => 'website', 'url' => null, 'canonical' => null,
    'noindex' => false, 'nofollow' => false, 'robots' => null, 'author' => null, 'siteName' => null, 'suffix' => null, 'separator' => null,
    'keywords' => null, 'themeColor' => null, 'locale' => null, 'published' => null, 'modified' => null, 'section' => null, 'tags' => [],
    'twitterCard' => null, 'twitterSite' => null, 'twitterCreator' => null,
])

<milled:seo-title :title="$title" :suffix="$suffix" :separator="$separator" />
<milled:seo-meta :description="$description" :author="$author" :robots="$robots" :noindex="$noindex" :nofollow="$nofollow" :canonical="$canonical" :keywords="$keywords" :theme-color="$themeColor" />
<milled:seo-open-graph :title="$title" :description="$description" :image="$image" :image-alt="$imageAlt" :type="$type" :url="$url ?? $canonical" :site-name="$siteName" :locale="$locale" :published="$published" :modified="$modified" :section="$section" :tags="$tags" />
<milled:seo-twitter :card="$twitterCard" :site="$twitterSite" :creator="$twitterCreator" :title="$title" :description="$description" :image="$image" :image-alt="$imageAlt" />
