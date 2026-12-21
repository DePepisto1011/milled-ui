{{--
    Milled – Main (Hauptbereich einer Seite)

    Der Inhaltsbereich neben oder unter der Navigation. Mit inset erscheint er als Fläche mit Rand und runden Ecken;
    auf großen Bildschirmen scrollt dann der Inhalt innerhalb der Fläche, auf kleinen ist sie volle Breite mit normalem Scrollen.
    Meist steckt er in <milled:layout>, funktioniert aber auch allein.

    Props:
      inset      true = Inhalt in einer Fläche mit Rand, runden Ecken und Abstand außen (ab lg)
      container  true = Inhalt auf Containerbreite begrenzt und zentriert
    Slots:
      default  Inhalt der Seite
--}}
@props(['inset' => false, 'container' => false])

<main {{ $attributes->class(['milled-main', 'milled-main--inset' => $inset]) }}>
    @if ($inset)
        {{-- Als Fläche scrollt der Inhalt (ab lg) in der Fläche: die Scroll-Area von Milled selbst; der Innenabstand liegt im Inhalt, damit die Leiste am Rand der Fläche sitzt --}}
        <milled:scroll-area variant="hover" :shadow="true" class="milled-main__scroll">
            <div class="milled-main__body">
                @if ($container)
                    <div class="milled-main__container">{{ $slot }}</div>
                @else
                    {{ $slot }}
                @endif
            </div>
        </milled:scroll-area>
    @elseif ($container)
        <div class="milled-main__container">{{ $slot }}</div>
    @else
        {{ $slot }}
    @endif
</main>