{{--
    Milled – Widget Grid (12-Spalten-Raster für Widgets)

    Was: Ordnet mehrere <milled:widget> in einem Raster mit zwölf Spalten an. Jedes Widget bestimmt mit span, wie viele
         Spalten es belegt (z. B. 8 und 4 nebeneinander, 6 und 6, 12 für die ganze Breite). Mit resizable am Widget
         kann man die Breite selbst ändern. Auf kleinen Bildschirmen steht jedes Widget in ganzer Breite.
    Warum: Ein Dashboard braucht überall denselben Abstand und dieselben Spalten; so ist die Breite pro Widget nur eine Zahl.

    Props:
      equal  true = Höhe angleichen: Widgets einer Reihe sind gleich hoch, die Inhaltsfläche wächst mit (Standard: false = jedes so hoch wie sein Inhalt)
    Slots:
      default  die <milled:widget>-Einträge (andere Elemente belegen die ganze Breite)
--}}
@props(['equal' => false])

<div {{ $attributes->class(['milled-widget-grid', 'milled-widget-grid--equal' => filter_var($equal, FILTER_VALIDATE_BOOLEAN)]) }}>{{ $slot }}</div>
