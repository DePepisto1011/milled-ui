{{--
    Milled – Marquee-Reihen (mehrere Marquees, leicht versetzt)

    Was: Legt mehrere <milled:marquee> untereinander (oder bei vertical nebeneinander als Spalten). Jede zweite Reihe läuft gegenläufig,
         und jede Reihe startet um einen Bruchteil eines Durchlaufs versetzt, so entsteht das lebendige Bild einer Wand aus Karten, Logos oder Bildern.
    Warum: Die Versetzung ist reines CSS (negative Startverzögerung je Reihe), es braucht kein JavaScript. Jede Reihe ist ein normales Marquee und
           behält ihre eigenen Einstellungen (duration, direction, offset …); unterschiedliche duration je Reihe wirkt zusätzlich lebendig.
           Die Versetzung gilt für beliebig viele Reihen in Browsern mit sibling-index(), sonst für bis zu sechs Reihen.

    Props:
      alternate  true = jede zweite Reihe läuft gegenläufig zur Richtung des Marquees (Standard: true)
      stagger    0–1: Versatz je Reihe als Anteil eines Durchlaufs (Standard: 0.2)
      gap        Abstand zwischen den Reihen als CSS-Länge (Standard: 1rem)
      vertical   true = senkrechte Marquees nebeneinander als Spalten (Standard: false); jedes braucht eine Höhe
    Slots:
      default  Die <milled:marquee>-Reihen
--}}
@props(['alternate' => true, 'stagger' => 0.2, 'gap' => '1rem', 'vertical' => false])

@php
    $stagger = max(0, min(1, (float) $stagger));
    $gap = is_string($gap) && preg_match('/^\d*\.?\d+(px|rem|em)$/', trim($gap)) ? trim($gap) : '1rem';
@endphp

<div {{ $attributes->class(['milled-marquee-rows', 'milled-marquee-rows--alternate' => \Milled\Props::bool($alternate), 'milled-marquee-rows--vertical' => \Milled\Props::bool($vertical)]) }} style="--milled-marquee-rows-gap: {{ $gap }}; --milled-marquee-stagger: {{ $stagger }}">{{ $slot }}</div>
