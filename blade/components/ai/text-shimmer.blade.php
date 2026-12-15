{{--
    Milled – Text Shimmer (schimmernder Text für „denkt nach …“, „lädt …“)

    Was: Ein kurzer Text, über den ein heller Streifen wandert. Gedacht für Beschriftungen, die laufende Arbeit anzeigen.
    Warum: Reines CSS (nur eine Maske bewegt sich). Die Farbe kommt vom Text: <milled:text-shimmer class="text-milled-muted">.
           Bei „Bewegung reduzieren“ steht der Text ruhig und in voller Stärke. Für Screenreader zählt nur der Text selbst.

    Slots:
      default  der Text (kurz, ohne HTML)
--}}
@php
    $text = trim(html_entity_decode(strip_tags((string) $slot)));
@endphp

<span {{ $attributes->class('milled-shimmer') }} data-text="{{ $text }}"><span class="milled-shimmer__base">{{ $slot }}</span></span>
