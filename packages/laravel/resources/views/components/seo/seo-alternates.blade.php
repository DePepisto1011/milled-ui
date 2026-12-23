{{--
    Milled - Sprachvarianten einer Seite (<link rel="alternate" hreflang="…">)

    Gibt nur <link>-Tags aus; sie gehören in den <head> der App. Ohne Angaben steht die aktuelle Seite mit ihrer Sprache und als "x-default"
    da (gültig auch für Websites mit nur einer Sprache). Jede Sprachvariante muss auf die anderen zurückverweisen, also auf allen Varianten
    dieselbe Liste ausgeben. Ungültige Sprachcodes und Adressen fallen weg.

    Props:
      languages  Liste Sprachcode => Adresse, z. B. ['de' => 'https://example.com/de/preise', 'en' => 'https://example.com/en/pricing']
      default    Adresse für "x-default" (Sprachauswahl oder Hauptsprache); false = keine. Ohne Angabe: bei einer Sprache deren
                 Adresse, bei mehreren die der Ersatzsprache der App (config app.fallback_locale), wenn sie in languages steht
      self       true = die aktuelle Sprache mit der aktuellen Adresse ergänzen, wenn sie in languages fehlt (Standard: true); "de" gilt
                 auch für eine App in "de_DE" als vorhanden. Die Schreibweise der Codes wird vereinheitlicht ("en-gb" wird "en-GB")
--}}
@props(['languages' => [], 'default' => null, 'self' => true])

@foreach (\Milled\Seo::alternates((array) $languages, $default, \Milled\Props::bool($self)) as [$code, $address])<link rel="alternate" hreflang="{{ $code }}" href="{{ $address }}">
@endforeach
