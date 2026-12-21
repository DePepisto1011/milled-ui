{{--
    Milled – Rich Text (gespeicherten Text formatiert ausgeben)

    Was: Gibt Text aus, der mit dem Editor (<milled:editor>) erstellt und in der Datenbank gespeichert wurde, als gestalteten Inhalt: Überschriften, Absätze, Fett,
         Kursiv, Listen, Zitate, Links und Code. Markdown ist der Standard; HTML (aus dem Editor im HTML-Modus) wird vorher bereinigt.
    Warum: Gespeicherter Text ist nicht vertrauenswürdig. Markdown wird mit Milled\Markdown umgewandelt (HTML im Text wird entfernt, unsichere Links werden entschärft,
           externe Links öffnen mit noopener in einem neuen Tab); HTML geht durch Milled\Html::sanitize() (Positivliste). Die Umwandlung passiert auf dem Server, es
           lädt kein zusätzliches JavaScript. Die Gestaltung ist dieselbe wie bei <milled:markdown>, der Text sieht also im Editor und in der Ausgabe gleich aus.

    Beispiel:
      <milled:rich-text :content="$artikel->text" />                 Markdown (Standard)
      <milled:rich-text :content="$artikel->text" format="html" />   bereinigtes HTML

    Props:
      content  der gespeicherte Text (alternativ als Slot)
      format   markdown | html: Format des gespeicherten Textes (Standard: markdown)
      new-tab  false = externe Links im selben Tab öffnen (Standard: true)
    Slots:
      default  der Text, wenn content fehlt (Einrückung wird entfernt)
--}}
@props(['content' => null, 'format' => 'markdown', 'newTab' => true])

@php
    $newTab = filter_var($newTab, FILTER_VALIDATE_BOOLEAN);
    $source = (string) ($content ?? \Milled\Markdown::dedent((string) $slot));
    $html = $format === 'html'
        ? \Milled\Html::sanitize($source, $newTab)
        : \Milled\Markdown::toHtml($source, false, $newTab);
@endphp

<div {{ $attributes->class('milled-markdown milled-rich-text') }}>{!! $html !!}</div>
