{{--
    Milled - Item

    Eine Zeile mit Überschrift, Hilfetext und einem Bedienelement am Ende. Mehrere Items in einer <milled:item-group>
    ergeben Einstellungsseiten, Kontodetails oder Listen von Personen und Verbindungen. Ein einzelnes Item zeichnet
    dieselbe Fläche wie eine Gruppe.

    Aufbau: <milled:item-media>, <milled:item-heading>, <milled:item-subheading>, <milled:item-actions>.
    Bei schmaler Breite rutschen beschriftete Buttons unter den Text (die Breite des Items zählt, nicht die des Bildschirms).

    Props:
      href  Adresse; macht die ganze Zeile klickbar. Der Link sitzt auf der Überschrift und deckt die Zeile ab („Stretched Link“),
            Buttons, Switch oder Menü in <milled:item-actions> bleiben eigene Bedienelemente (kein Link um interaktive Elemente).
            Ohne <milled:item-heading> wird die ganze Zeile zum Link.
    Slots:
      default  Medien, Überschrift, Unterzeile, Aktionen
--}}
@props(['href' => null])

@php
    $content = (string) $slot;
    $stretched = false;
    if ($href) {
        // Den Link in die erste Überschrift setzen; ihr Inhalt ist Text (keine verschachtelten Blöcke)
        $linked = preg_replace(
            '~(<div\b[^>]*class="[^"]*\bmilled-item__heading\b[^"]*"[^>]*>)(.*?)(</div>)~s',
            '$1<a href="'.e($href).'" class="milled-item__link">$2</a>$3',
            $content,
            1,
            $count,
        );
        if ($count === 1 && $linked !== null) {
            $content = $linked;
            $stretched = true;
        }
    }
@endphp

@if ($href && ! $stretched)
    <a href="{{ $href }}" {{ $attributes->class('milled-item milled-item--link') }}><div class="milled-item__inner">{!! $content !!}</div></a>
@else
    <div {{ $attributes->class(['milled-item', 'milled-item--link milled-item--stretched' => $stretched]) }}><div class="milled-item__inner">{!! $content !!}</div></div>
@endif
