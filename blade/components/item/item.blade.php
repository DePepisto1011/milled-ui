{{--
    Milled – Item

    Eine Zeile mit Überschrift, Hilfetext und einem Bedienelement am Ende. Mehrere Items in einer <x-milled::item-group>
    ergeben Einstellungsseiten, Kontodetails oder Listen von Personen und Verbindungen. Ein einzelnes Item zeichnet
    dieselbe Fläche wie eine Gruppe.

    Aufbau: <x-milled::item-media>, <x-milled::item-heading>, <x-milled::item-subheading>, <x-milled::item-actions>.
    Bei schmaler Breite rutschen beschriftete Buttons unter den Text (die Breite des Items zählt, nicht die des Bildschirms).

    Props:
      href  Adresse; macht die ganze Zeile zu einem Link
    Slots:
      default  Medien, Überschrift, Unterzeile, Aktionen
--}}
@props(['href' => null])

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class('milled-item milled-item--link') }}><div class="milled-item__inner">{{ $slot }}</div></a>
@else
    <div {{ $attributes->class('milled-item') }}><div class="milled-item__inner">{{ $slot }}</div></div>
@endif