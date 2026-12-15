{{--
    Milled – Item-Unterzeile

    Kleiner Hilfetext unter der Überschrift eines Items. Ohne Unterzeile bleibt die Zeile einzeilig, aber gleich hoch.

    Slots:
      default  Text der Unterzeile
--}}
<div {{ $attributes->class('milled-item__subheading') }}>{{ $slot }}</div>