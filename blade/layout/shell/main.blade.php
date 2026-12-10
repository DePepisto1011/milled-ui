{{--
    Milled – Main (Hauptbereich einer Seite)

    Der Inhaltsbereich neben oder unter der Navigation. Mit inset erscheint er als Fläche mit Rand und runden Ecken;
    auf großen Bildschirmen scrollt dann der Inhalt innerhalb der Fläche, auf kleinen ist sie volle Breite mit normalem Scrollen.
    Meist steckt er in <x-milled::layout>, funktioniert aber auch allein.

    Props:
      inset      true = Inhalt in einer Fläche mit Rand, runden Ecken und Abstand außen (ab lg)
      container  true = Inhalt auf Containerbreite begrenzt und zentriert
    Slots:
      default  Inhalt der Seite
--}}
@props(['inset' => false, 'container' => false])

<main {{ $attributes->class(['milled-main', 'milled-main--inset' => $inset]) }}>
    @if ($container)
        <div class="milled-main__container">{{ $slot }}</div>
    @else
        {{ $slot }}
    @endif
</main>