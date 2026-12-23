{{--
    Milled - Fenstertitel (<title>) mit Zusatz für die ganze Website

    Gibt nur das <title>-Tag aus; es gehört in den <head> der App (der <head> selbst bleibt beim Host).
    Ein Dokument hat nur ein <title>: wer diese Komponente nutzt (auch über <milled:seo>), lässt das eigene Tag weg.

    Props:
      title      Titel der Seite; ohne Angabe steht nur der Zusatz, ebenso wenn Titel und Zusatz gleich sind (Startseite: nicht "Milled - Milled")
      suffix     Zusatz hinter dem Titel, z. B. der Name der Website (Standard: config milled.seo.title_suffix, sonst app.name); false = ohne
      separator  Trennzeichen zwischen Titel und Zusatz (Standard: config milled.seo.separator, sonst " - ")
--}}
@props(['title' => null, 'suffix' => null, 'separator' => null])

<title>{{ \Milled\Seo::title($title, $suffix, $separator) }}</title>
