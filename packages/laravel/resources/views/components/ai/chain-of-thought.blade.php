{{--
    Milled – Chain of Thought (Schritte eines Agenten mit Statusmarke)

    Was: Eine geordnete Liste von Schritten, z. B. „Web durchsucht“, „3 Dateien gelesen“, „Datei geändert“, mit Linie dazwischen.
    Warum: Gedacht für das Innere von <milled:reasoning>. Dort gilt: Ist der Lauf gestoppt oder fehlgeschlagen, erscheint der
           laufende Schritt als unterbrochen und offene Schritte entfallen. Einzelne Schritte schreibt man als <milled:chain-of-thought-step>.
           Für Schritte mit Aufklappen und Details eignet sich stattdessen <milled:trace>.

    Props:
      label  Zugänglicher Name der Liste (optional)
    Slots:
      default  die <milled:chain-of-thought-step>-Schritte
--}}
@props(['label' => null])

<ol {{ $attributes->class('milled-cot') }} @if ($label) aria-label="{{ $label }}" @endif>
    {{ $slot }}
</ol>
