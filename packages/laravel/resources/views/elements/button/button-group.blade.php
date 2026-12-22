{{--
    Milled – Button-Gruppe (Blade-Komponente)

    Was: Fasst mehrere <milled:button> zu einer verbundenen Einheit zusammen.
    Warum: role="group" macht die Zusammengehörigkeit für Screenreader klar.

    Props:
      label     Zugänglicher Name der Gruppe (aria-label), nötig bei mehreren Gruppen auf einer Seite
      vertical  true = Buttons untereinander statt nebeneinander (Standard: false)
--}}
@props(['label' => null, 'vertical' => false])

<div role="group" {{ $attributes->class(['milled-btn-group', 'milled-btn-group--vertical' => \Milled\Props::bool($vertical)])->merge(['aria-label' => $label]) }}>{{ $slot }}</div>
