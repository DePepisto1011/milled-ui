{{--
    Milled - Markdown (Antworten einer KI als gestalteter Text)

    Was: Zeigt Markdown-Text als Überschriften, Absätze, Listen, Tabellen, Zitate, Aufgabenlisten und Code. Codeblöcke erscheinen als
         <milled:code-block> mit Sprache als Titel und Kopieren-Knopf. Gedacht für den Inhalt von <milled:chat-message>.
    Warum: Der Text einer KI ist nicht vertrauenswürdig: HTML im Text wird entfernt, unsichere Links werden entschärft, externe Links
           öffnen in einem neuen Tab (noopener). Die Umwandlung passiert auf dem Server (Klasse Milled\Markdown, nur league/commonmark),
           es lädt kein zusätzliches JavaScript. Läuft die Antwort noch (streaming), werden offene Codeblöcke, Inline-Code und Fettdruck
           geschlossen und ein Cursor angehängt, damit nichts flackert; mit Livewire wächst text einfach weiter, bereits gerenderte
           Blöcke bleiben stehen und nur neue blenden ein.

    Props:
      text       der Markdown-Text (alternativ als Slot)
      streaming  true = die Antwort ist noch unvollständig: Offenes reparieren, Cursor zeigen (Standard: false)
      new-tab    false = externe Links im selben Tab öffnen (Standard: true)
    Slots:
      default  der Markdown-Text, wenn text fehlt (Einrückung wird entfernt)
--}}
@props(['text' => null, 'streaming' => false, 'newTab' => true])

@php
    $source = $text ?? \Milled\Markdown::dedent((string) $slot);
    $html = \Milled\Markdown::toHtml((string) $source, filter_var($streaming, FILTER_VALIDATE_BOOLEAN), filter_var($newTab, FILTER_VALIDATE_BOOLEAN));
@endphp

<div {{ $attributes->class('milled-markdown') }} @if (filter_var($streaming, FILTER_VALIDATE_BOOLEAN)) aria-busy="true" @endif>{!! $html !!}</div>
